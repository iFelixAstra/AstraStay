<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ReservasTourModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use DomainException;

class ReservasTourController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de reserva de tour inválido.'
            ], 400);
        }

        $reserva = ReservasTourModel::find($id);

        if (!$reserva) {
            return $this->json($response, [
                'error' => 'Reserva de tour no encontrada.'
            ], 404);
        }

        return $this->json($response, [
            'data' => $reserva
        ], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $params = $request->getQueryParams();

        $offset = max(0, (int) ($args['offset'] ?? 0));
        $limit = (int) ($args['limit'] ?? 10);

        if ($limit <= 0) {
            $limit = 10;
        }

        $limit = min($limit, 100);

        $query = $eloquent->table('reservas_tour as rt')
            ->join(
                'reservas_hospedaje as rh',
                'rh.id_reserva_hospedaje',
                '=',
                'rt.id_reserva_hospedaje'
            )
            ->join(
                'usuarios as u',
                'u.id_usuario',
                '=',
                'rh.id_usuario'
            )
            ->join(
                'salidas_tour as st',
                'st.id_salida',
                '=',
                'rt.id_salida'
            )
            ->join(
                'tours as t',
                't.id_tour',
                '=',
                'st.id_tour'
            )
            ->join(
                'habitaciones as h',
                'h.id_habitacion',
                '=',
                'rh.id_habitacion'
            )
            ->join(
                'hospedajes as hp',
                'hp.id_hospedaje',
                '=',
                'h.id_hospedaje'
            )
            ->select([
                'rt.*',
                'rh.id_usuario',
                'u.nombre as nombre_usuario',
                'u.apellidos as apellidos_usuario',
                'rh.id_habitacion',
                'hp.id_hospedaje',
                'hp.nombre as nombre_hospedaje',
                'st.fecha_hora_inicio',
                'st.fecha_hora_fin',
                'st.cupo_total',
                'st.estado as estado_salida',
                't.id_tour',
                't.nombre as nombre_tour',
                't.ubicacion as ubicacion_tour',
                't.duracion_minutos'
            ]);

        if (!empty($params['id_usuario'])) {
            $query->where('rh.id_usuario', $params['id_usuario']);
        }

        if (!empty($params['id_reserva_hospedaje'])) {
            $query->where(
                'rt.id_reserva_hospedaje',
                $params['id_reserva_hospedaje']
            );
        }

        if (!empty($params['id_salida'])) {
            $query->where('rt.id_salida', $params['id_salida']);
        }

        if (!empty($params['estado'])) {
            $query->where('rt.estado', $params['estado']);
        }

        $total = (clone $query)->count('rt.id_reserva_tour');

        $reservas = $query
            ->orderBy('rt.id_reserva_tour')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return $this->json($response, [
            'data' => $reservas,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }


    public function create(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $data = $request->getParsedBody();

        if (!is_array($data)) {
            return $this->json($response, [
                'error' => 'Los datos enviados no son válidos.'
            ], 400);
        }

        $idReserva = filter_var(
            $data['id_reserva_hospedaje'] ?? null,
            FILTER_VALIDATE_INT
        );

        $idSalida = filter_var(
            $data['id_salida'] ?? null,
            FILTER_VALIDATE_INT
        );

        $cantidad = filter_var(
            $data['cantidad_personas'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !$idReserva || $idReserva <= 0 ||
            !$idSalida || $idSalida <= 0
        ) {
            return $this->json($response, [
                'error' => 'Los identificadores de reserva y salida deben ser válidos.'
            ], 400);
        }

        if ($cantidad === false || $cantidad <= 0) {
            return $this->json($response, [
                'error' => 'La cantidad de personas debe ser un entero mayor que cero.'
            ], 400);
        }

        try {
            $reserva = $eloquent->transaction(function () use ($eloquent, $idReserva, $idSalida, $cantidad) {
                // Bloquear la reserva de hospedaje y la salida
                // para evitar cambios simultáneos durante la operación
                $contexto = $this->obtenerContexto(
                    $eloquent,
                    $idReserva,
                    $idSalida,
                    true
                );

                $salida = $contexto['salida'];
                $tour = $contexto['tour'];

                // Esto es para evitar que el cliente reserve tours en horarios superpuestos
                $this->validarCruceHorario(
                    $eloquent,
                    (int) $contexto['reserva_hospedaje']->id_usuario,
                    $salida
                );

                // Contar las personas que ocupan cupo
                // Las canceladas liberan espacio y las completadas no.
                $reservados = $eloquent->table('reservas_tour')
                    ->where('id_salida', $idSalida)
                    ->whereIn('estado', ['reservada', 'completada'])
                    ->sum('cantidad_personas');

                $disponibles = (int) $salida->cupo_total - (int) $reservados;

                if ($cantidad > $disponibles) {
                    throw new DomainException(
                        'No hay suficiente cupo disponible para esta salida.',
                        409
                    );
                }

                $precioTotal = (float) $tour->precio_persona * $cantidad;

                return ReservasTourModel::create([
                    'id_reserva_hospedaje' => $idReserva,
                    'id_salida' => $idSalida,
                    'cantidad_personas' => $cantidad,
                    'precio_total' => $precioTotal,
                    'estado' => 'reservada'
                ]);
            });

            return $this->json($response, [
                'mensaje' => 'Reserva de tour registrada correctamente.',
                'data' => $reserva
            ], 201);

        } catch (DomainException $e) {
            return $this->json($response, [
                'error' => $e->getMessage()
            ], $e->getCode() ?: 400);

        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible registrar la reserva de tour. Compruebe que no exista una reserva para esta misma salida.'
            ], 409);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de reserva de tour inválido.'
            ], 400);
        }

        $data = $request->getParsedBody();

        if (!is_array($data) || $data === []) {
            return $this->json($response, [
                'error' => 'No se recibieron datos para actualizar.'
            ], 400);
        }

        if (
            array_key_exists('estado', $data) ||
            array_key_exists('precio_total', $data)
        ) {
            return $this->json($response, [
                'error' => 'El estado y el precio total no pueden modificarse directamente.'
            ], 400);
        }

        $idReserva = filter_var(
            $data['id_reserva_hospedaje'] ?? null,
            FILTER_VALIDATE_INT
        );

        $idSalida = filter_var(
            $data['id_salida'] ?? null,
            FILTER_VALIDATE_INT
        );

        $cantidad = filter_var(
            $data['cantidad_personas'] ?? null,
            FILTER_VALIDATE_INT
        );

        try {
            $reserva = $eloquent->transaction(function () use ($eloquent, $id, $data, $idReserva, $idSalida, $cantidad) {
                $reserva = ReservasTourModel::where(
                    'id_reserva_tour',
                    $id
                )->lockForUpdate()->first();

                if (!$reserva) {
                    throw new DomainException(
                        'Reserva de tour no encontrada.',
                        404
                    );
                }

                if ($reserva->estado !== 'reservada') {
                    throw new DomainException(
                        'Solo se pueden modificar reservas que estén reservadas.',
                        409
                    );
                }

                $nuevoIdReserva = array_key_exists(
                    'id_reserva_hospedaje',
                    $data
                ) ? $idReserva : (int) $reserva->id_reserva_hospedaje;

                $nuevoIdSalida = array_key_exists(
                    'id_salida',
                    $data
                ) ? $idSalida : (int) $reserva->id_salida;

                $nuevaCantidad = array_key_exists(
                    'cantidad_personas',
                    $data
                ) ? $cantidad : (int) $reserva->cantidad_personas;

                if (!$nuevoIdReserva || $nuevoIdReserva <= 0) {
                    throw new DomainException(
                        'El identificador de reserva de hospedaje no es válido.',
                        400
                    );
                }

                if (!$nuevoIdSalida || $nuevoIdSalida <= 0) {
                    throw new DomainException(
                        'El identificador de salida no es válido.',
                        400
                    );
                }

                if ($nuevaCantidad === false || $nuevaCantidad <= 0) {
                    throw new DomainException(
                        'La cantidad de personas debe ser un entero mayor que cero.',
                        400
                    );
                }

                $contexto = $this->obtenerContexto(
                    $eloquent,
                    $nuevoIdReserva,
                    $nuevoIdSalida,
                    true
                );

                $salida = $contexto['salida'];
                $tour = $contexto['tour'];

                $this->validarCruceHorario(
                    $eloquent,
                    (int) $contexto['reserva_hospedaje']->id_usuario,
                    $salida,
                    $id
                );

                $reservados = $eloquent->table('reservas_tour')
                    ->where('id_salida', $nuevoIdSalida)
                    ->where('id_reserva_tour', '<>', $id)
                    ->whereIn('estado', ['reservada', 'completada'])
                    ->sum('cantidad_personas');

                $disponibles = (int) $salida->cupo_total - (int) $reservados;

                if ($nuevaCantidad > $disponibles) {
                    throw new DomainException(
                        'No hay suficiente cupo disponible para esta salida.',
                        409
                    );
                }

                $reserva->id_reserva_hospedaje = $nuevoIdReserva;
                $reserva->id_salida = $nuevoIdSalida;
                $reserva->cantidad_personas = $nuevaCantidad;

                // El precio siempre se calcula desde el tour
                $reserva->precio_total =
                    (float) $tour->precio_persona * $nuevaCantidad;

                $reserva->save();

                return $reserva;
            });

            return $this->json($response, [
                'mensaje' => 'Reserva de tour actualizada correctamente.',
                'data' => $reserva
            ], 200);

        } catch (DomainException $e) {
            return $this->json($response, [
                'error' => $e->getMessage()
            ], $e->getCode() ?: 400);

        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible actualizar la reserva de tour. Compruebe que no exista otra reserva para esta misma salida.'
            ], 409);
        }
    }

    public function cancelar(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de reserva de tour inválido.'
            ], 400);
        }

        try {
            $reserva = $eloquent->transaction(function () use ($id) {
                $reserva = ReservasTourModel::where(
                    'id_reserva_tour',
                    $id
                )->lockForUpdate()->first();

                if (!$reserva) {
                    throw new DomainException(
                        'Reserva de tour no encontrada.',
                        404
                    );
                }

                if ($reserva->estado !== 'reservada') {
                    throw new DomainException(
                        'Solo se pueden cancelar reservas que estén reservadas.',
                        409
                    );
                }

                $reserva->estado = 'cancelada';
                $reserva->save();

                return $reserva;
            });

            return $this->json($response, [
                'mensaje' => 'Reserva de tour cancelada correctamente.',
                'data' => $reserva
            ], 200);

        } catch (DomainException $e) {
            return $this->json($response, [
                'error' => $e->getMessage()
            ], $e->getCode() ?: 400);

        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible cancelar la reserva de tour.'
            ], 500);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de reserva de tour inválido.'
            ], 400);
        }

        try {
            $reserva = ReservasTourModel::find($id);

            if (!$reserva) {
                return $this->json($response, [
                    'error' => 'Reserva de tour no encontrada.'
                ], 404);
            }

            if ($reserva->estado !== 'cancelada') {
                return $this->json($response, [
                    'error' => 'Solo se pueden eliminar reservas que estén canceladas.'
                ], 409);
            }

            $reserva->delete();

            return $this->json($response, [
                'mensaje' => 'Reserva de tour eliminada correctamente.'
            ], 200);

        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible eliminar la reserva de tour.'
            ], 500);
        }
    }

    private function obtenerContexto(
        $eloquent,
        int $idReserva,
        int $idSalida,
        bool $bloquear = false
    ): array {
        $consultaReserva = $eloquent->table('reservas_hospedaje')
            ->where('id_reserva_hospedaje', $idReserva);

        if ($bloquear) {
            $consultaReserva->lockForUpdate();
        }

        $reservaHospedaje = $consultaReserva->first();

        if (!$reservaHospedaje) {
            throw new DomainException(
                'La reserva de hospedaje indicada no existe.',
                404
            );
        }

        if ($reservaHospedaje->estado !== 'confirmada') {
            throw new DomainException(
                'Solo se pueden reservar tours utilizando una reserva de hospedaje confirmada.',
                409
            );
        }

        $consultaSalida = $eloquent->table('salidas_tour')
            ->where('id_salida', $idSalida);

        if ($bloquear) {
            $consultaSalida->lockForUpdate();
        }

        $salida = $consultaSalida->first();

        if (!$salida) {
            throw new DomainException(
                'La salida de tour indicada no existe.',
                404
            );
        }

        if ($salida->estado !== 'programada') {
            throw new DomainException(
                'No se pueden reservar tours cuya salida no esté programada.',
                409
            );
        }

        $tour = $eloquent->table('tours')
            ->join(
                'hospedajes',
                'tours.id_hospedaje',
                '=',
                'hospedajes.id_hospedaje'
            )
            ->where('tours.id_tour', $salida->id_tour)
            ->select(
                'tours.*',
                'hospedajes.estado as hospedaje_estado'
            )
            ->first();

        if (!$tour) {
            throw new DomainException(
                'El tour asociado a la salida no existe.',
                404
            );
        }

        if (
            $tour->estado !== 'activo' ||
            $tour->hospedaje_estado !== 'activo'
        ) {
            throw new DomainException(
                'No se pueden reservar tours de un tour o hospedaje inactivo.',
                409
            );
        }

        // Obtener el hospedaje al que pertenece la habitación reservada
        $habitacion = $eloquent->table('habitaciones')
            ->where('id_habitacion', $reservaHospedaje->id_habitacion)
            ->first();

        if (!$habitacion) {
            throw new DomainException(
                'No se encontró la habitación de la reserva de hospedaje.',
                404
            );
        }

        if ((int) $habitacion->id_hospedaje !== (int) $tour->id_hospedaje) {
            throw new DomainException(
                'El tour seleccionado no pertenece al mismo hospedaje de la reserva.',
                409
            );
        }

        // Comprobar que el tour ocurra durante la estadía
        $fechaEntrada = substr((string) $reservaHospedaje->fecha_entrada, 0, 10);
        $fechaSalida = substr((string) $reservaHospedaje->fecha_salida, 0, 10);

        $fechaInicioTour = substr((string) $salida->fecha_hora_inicio, 0, 10);
        $fechaFinTour = substr((string) $salida->fecha_hora_fin, 0, 10);

        if (
            $fechaInicioTour < $fechaEntrada ||
            $fechaFinTour > $fechaSalida
        ) {
            throw new DomainException(
                'El tour debe realizarse dentro de las fechas de hospedaje.',
                400
            );
        }

        return [
            'reserva_hospedaje' => $reservaHospedaje,
            'salida' => $salida,
            'tour' => $tour,
            'habitacion' => $habitacion
        ];
    }

    private function validarCruceHorario($eloquent, int $idUsuario, object $salida, ?int $idReservaTour = null): void
    {

        $query = $eloquent->table('reservas_tour as rt')
            ->join(
                'reservas_hospedaje as rh',
                'rh.id_reserva_hospedaje',
                '=',
                'rt.id_reserva_hospedaje'
            )
            ->join(
                'salidas_tour as st',
                'st.id_salida',
                '=',
                'rt.id_salida'
            )
            ->where('rh.id_usuario', $idUsuario)
            ->where('rt.estado', 'reservada')
            ->whereColumn(
                'st.fecha_hora_inicio',
                '<',
                'st.fecha_hora_fin'
            );

        if ($idReservaTour !== null) {
            $query->where('rt.id_reserva_tour', '<>', $idReservaTour);
        }

        // Para ver el cruce
        // inicio existente < fin nuevo
        // y fin existente > inicio nuevo.
        $query
            ->where('st.fecha_hora_inicio', '<', $salida->fecha_hora_fin)
            ->where('st.fecha_hora_fin', '>', $salida->fecha_hora_inicio);

        if ($query->exists()) {
            throw new DomainException(
                'El cliente ya tiene otro tour reservado en ese horario.',
                409
            );
        }
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(
            json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )
        );

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
