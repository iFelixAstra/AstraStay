<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\SalidasTourModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class SalidasTourController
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
                'error' => 'Identificador de salida inválido.'
            ], 400);
        }

        $salida = SalidasTourModel::find($id);

        if (!$salida) {
            return $this->json($response, [
                'error' => 'Salida de tour no encontrada.'
            ], 404);
        }

        return $this->json($response, [
            'data' => $salida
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

        $query = SalidasTourModel::query();

        if (!empty($params['id_tour'])) {
            $query->where('salidas_tour.id_tour', $params['id_tour']);
        }

        if (!empty($params['estado'])) {
            $query->where('salidas_tour.estado', $params['estado']);
        }

        if (!empty($params['fecha'])) {
            $query->whereDate(
                'salidas_tour.fecha_hora_inicio',
                $params['fecha']
            );
        }

        if (!empty($params['id_reserva_hospedaje'])) {

            $idReserva = filter_var(
                $params['id_reserva_hospedaje'],
                FILTER_VALIDATE_INT
            );

            if (!$idReserva || $idReserva <= 0) {
                return $this->json($response, [
                    'error' => 'El identificador de la reserva de hospedaje no es válido.'
                ], 400);
            }

            $reserva = $eloquent->table('reservas_hospedaje as rh')
                ->join(
                    'habitaciones as hab',
                    'hab.id_habitacion',
                    '=',
                    'rh.id_habitacion'
                )
                ->where('rh.id_reserva_hospedaje', $idReserva)
                ->select(
                    'rh.id_usuario',
                    'rh.fecha_entrada',
                    'rh.fecha_salida',
                    'rh.estado',
                    'hab.id_hospedaje'
                )
                ->first();

            if (!$reserva) {
                return $this->json($response, [
                    'error' => 'La reserva de hospedaje no existe.'
                ], 404);
            }

            if ($reserva->estado !== 'confirmada') {
                return $this->json($response, [
                    'error' => 'La reserva de hospedaje debe estar confirmada.'
                ], 409);
            }

            $query
                ->join(
                    'tours as t',
                    't.id_tour',
                    '=',
                    'salidas_tour.id_tour'
                )
                ->join(
                    'hospedajes as h',
                    'h.id_hospedaje',
                    '=',
                    't.id_hospedaje'
                )
                ->where('t.id_hospedaje', $reserva->id_hospedaje)
                ->where('t.estado', 'activo')
                ->where('h.estado', 'activo')
                ->where('salidas_tour.estado', 'programada')
                ->whereDate(
                    'salidas_tour.fecha_hora_inicio',
                    '>=',
                    $reserva->fecha_entrada
                )
                ->whereDate(
                    'salidas_tour.fecha_hora_fin',
                    '<=',
                    $reserva->fecha_salida
                );

            $query->whereNotExists(function ($subquery) use ($reserva, $params) {

                $subquery
                    ->selectRaw('1')
                    ->from('reservas_tour as rt')
                    ->join(
                        'reservas_hospedaje as rh2',
                        'rh2.id_reserva_hospedaje',
                        '=',
                        'rt.id_reserva_hospedaje'
                    )
                    ->join(
                        'salidas_tour as st2',
                        'st2.id_salida',
                        '=',
                        'rt.id_salida'
                    )
                    ->where('rh2.id_usuario', $reserva->id_usuario)
                    ->where('rt.estado', 'reservada')
                    ->whereColumn(
                        'st2.fecha_hora_inicio',
                        '<',
                        'salidas_tour.fecha_hora_fin'
                    )
                    ->whereColumn(
                        'st2.fecha_hora_fin',
                        '>',
                        'salidas_tour.fecha_hora_inicio'
                    );

                if (!empty($params['id_reserva_tour'])) {
                    $subquery->where(
                        'rt.id_reserva_tour',
                        '<>',
                        (int) $params['id_reserva_tour']
                    );
                }
            });
        }

        $total = (clone $query)->count();

        $salidas = $query
            ->select('salidas_tour.*')
            ->orderBy('salidas_tour.fecha_hora_inicio')
            ->offset($offset)
            ->limit($limit)
            ->get();

        // Calcula los cupos restantes de cada salida
        foreach ($salidas as $salida) {

            $reservados = $eloquent->table('reservas_tour')
                ->where('id_salida', $salida->id_salida)
                ->whereIn('estado', ['reservada', 'completada'])
                ->sum('cantidad_personas');

            $salida->personas_reservadas = (int) $reservados;

            $salida->cupos_disponibles = max(
                0,
                (int) $salida->cupo_total - (int) $reservados
            );
        }

        return $this->json($response, [
            'data' => $salidas,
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

        if (array_key_exists('estado', $data)) {
            return $this->json($response, [
                'error' => 'El estado de una salida se asigna automáticamente.'
            ], 400);
        }

        $camposObligatorios = [
            'id_tour',
            'fecha_hora_inicio',
            'fecha_hora_fin',
            'cupo_total'
        ];

        foreach ($camposObligatorios as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                return $this->json($response, [
                    'error' => "El campo {$campo} es obligatorio."
                ], 400);
            }
        }

        $idTour = filter_var($data['id_tour'], FILTER_VALIDATE_INT);
        $cupo = filter_var($data['cupo_total'], FILTER_VALIDATE_INT);

        if (!$idTour || $idTour <= 0) {
            return $this->json($response, [
                'error' => 'El identificador del tour no es válido.'
            ], 400);
        }

        if ($cupo === false || $cupo <= 0) {
            return $this->json($response, [
                'error' => 'El cupo total debe ser un entero mayor que cero.'
            ], 400);
        }

        try {
            $inicio = new \DateTimeImmutable($data['fecha_hora_inicio']);
            $fin = new \DateTimeImmutable($data['fecha_hora_fin']);
        } catch (\Exception $e) {
            return $this->json($response, [
                'error' => 'Las fechas y horas no tienen un formato válido.'
            ], 400);
        }

        if ($fin <= $inicio) {
            return $this->json($response, [
                'error' => 'La fecha y hora de finalización debe ser posterior al inicio.'
            ], 400);
        }

        $ahora = new \DateTimeImmutable('now');

        if ($inicio < $ahora) {
            return $this->json($response, [
                'error' => 'No se pueden registrar salidas con una fecha y hora de inicio anteriores al momento actual.'
            ], 400);
        }

        try {
            $salida = $eloquent->transaction(function () use ($eloquent, $idTour, $cupo, $inicio, $fin) {
                $tour = $eloquent->table('tours as t')
                    ->join('hospedajes as h', 'h.id_hospedaje', '=', 't.id_hospedaje')
                    ->where('t.id_tour', $idTour)
                    ->lockForUpdate()
                    ->select(
                        't.id_tour',
                        't.estado as estado_tour',
                        'h.estado as estado_hospedaje'
                    )
                    ->first();

                if (!$tour) {
                    throw new \DomainException('TOUR_NO_ENCONTRADO');
                }

                if ($tour->estado_tour !== 'activo') {
                    throw new \DomainException('TOUR_INACTIVO');
                }

                if ($tour->estado_hospedaje !== 'activo') {
                    throw new \DomainException('HOSPEDAJE_INACTIVO');
                }

                return SalidasTourModel::create([
                    'id_tour' => $idTour,
                    'fecha_hora_inicio' => $inicio->format('Y-m-d H:i:s'),
                    'fecha_hora_fin' => $fin->format('Y-m-d H:i:s'),
                    'cupo_total' => $cupo,
                    'estado' => 'programada'
                ]);
            });

            return $this->json($response, [
                'mensaje' => 'Salida de tour registrada correctamente.',
                'data' => $salida
            ], 201);

        } catch (\DomainException $e) {
            return match ($e->getMessage()) {
                'TOUR_NO_ENCONTRADO' => $this->json($response, [
                    'error' => 'El tour indicado no existe.'
                ], 404),

                'TOUR_INACTIVO' => $this->json($response, [
                    'error' => 'No se pueden registrar salidas para un tour inactivo.'
                ], 409),

                'HOSPEDAJE_INACTIVO' => $this->json($response, [
                    'error' => 'No se pueden registrar salidas para un hospedaje inactivo.'
                ], 409),

                default => $this->json($response, [
                    'error' => 'No fue posible registrar la salida.'
                ], 500)
            };

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible registrar la salida.'
            ], 500);
        }
    }


    public function update(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de salida inválido.'
            ], 400);
        }

        $data = $request->getParsedBody();

        if (!is_array($data) || empty($data)) {
            return $this->json($response, [
                'error' => 'No se recibieron datos para actualizar.'
            ], 400);
        }

        if (array_key_exists('estado', $data)) {
            return $this->json($response, [
                'error' => 'El estado de una salida debe modificarse mediante su operación correspondiente.'
            ], 400);
        }

        try {
            $salida = $eloquent->transaction(function () use ($eloquent, $id, $data) {
                $salida = SalidasTourModel::where('id_salida', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$salida) {
                    throw new \DomainException('SALIDA_NO_ENCONTRADA');
                }

                if (isset($data['id_tour'])) {
                    $idTour = filter_var($data['id_tour'], FILTER_VALIDATE_INT);

                    if (!$idTour || $idTour <= 0) {
                        throw new \DomainException('TOUR_INVALIDO');
                    }

                    if ($idTour !== (int) $salida->id_tour) {
                        $tieneReservas = $eloquent->table('reservas_tour')
                            ->where('id_salida', $id)
                            ->exists();

                        if ($tieneReservas) {
                            throw new \DomainException('SALIDA_CON_RESERVAS');
                        }

                        $tour = $eloquent->table('tours as t')
                            ->join('hospedajes as h', 'h.id_hospedaje', '=', 't.id_hospedaje')
                            ->where('t.id_tour', $idTour)
                            ->select(
                                't.id_tour',
                                't.estado as estado_tour',
                                'h.estado as estado_hospedaje'
                            )
                            ->first();

                        if (!$tour) {
                            throw new \DomainException('TOUR_NO_ENCONTRADO');
                        }

                        if ($tour->estado_tour !== 'activo') {
                            throw new \DomainException('TOUR_INACTIVO');
                        }

                        if ($tour->estado_hospedaje !== 'activo') {
                            throw new \DomainException('HOSPEDAJE_INACTIVO');
                        }

                        $salida->id_tour = $idTour;
                    }
                }

                $fechaInicio = $salida->fecha_hora_inicio->format('Y-m-d H:i:s');
                $fechaFin = $salida->fecha_hora_fin->format('Y-m-d H:i:s');

                if (isset($data['fecha_hora_inicio'])) {
                    $fechaInicio = $data['fecha_hora_inicio'];
                }

                if (isset($data['fecha_hora_fin'])) {
                    $fechaFin = $data['fecha_hora_fin'];
                }

                try {
                    $inicio = new \DateTimeImmutable($fechaInicio);
                    $fin = new \DateTimeImmutable($fechaFin);
                } catch (\Exception $e) {
                    throw new \DomainException('FECHAS_INVALIDAS');
                }

                if (isset($data['fecha_hora_inicio'])) {
                    $ahora = new \DateTimeImmutable('now');

                    if ($inicio < $ahora) {
                        throw new \DomainException('INICIO_PASADO');
                    }
                }

                if ($fin <= $inicio) {
                    throw new \DomainException('FIN_ANTERIOR_INICIO');
                }

                $salida->fecha_hora_inicio = $inicio->format('Y-m-d H:i:s');
                $salida->fecha_hora_fin = $fin->format('Y-m-d H:i:s');

                if (isset($data['cupo_total'])) {
                    $cupo = filter_var($data['cupo_total'], FILTER_VALIDATE_INT);

                    if ($cupo === false || $cupo <= 0) {
                        throw new \DomainException('CUPO_INVALIDO');
                    }

                    $reservados = $eloquent->table('reservas_tour')
                        ->where('id_salida', $id)
                        ->where('estado', 'reservada')
                        ->sum('cantidad_personas');

                    if ($cupo < $reservados) {
                        throw new \DomainException('CUPO_INSUFICIENTE');
                    }

                    $salida->cupo_total = $cupo;
                }

                $salida->save();

                return $salida;
            });

            return $this->json($response, [
                'mensaje' => 'Salida de tour actualizada correctamente.',
                'data' => $salida
            ], 200);

        } catch (\DomainException $e) {
            return match ($e->getMessage()) {
                'SALIDA_NO_ENCONTRADA' => $this->json($response, [
                    'error' => 'Salida de tour no encontrada.'
                ], 404),

                'TOUR_INVALIDO' => $this->json($response, [
                    'error' => 'El identificador del tour no es válido.'
                ], 400),

                'SALIDA_CON_RESERVAS' => $this->json($response, [
                    'error' => 'No se puede cambiar el tour de una salida que tiene reservas asociadas.'
                ], 409),

                'TOUR_NO_ENCONTRADO' => $this->json($response, [
                    'error' => 'El tour indicado no existe.'
                ], 404),

                'TOUR_INACTIVO' => $this->json($response, [
                    'error' => 'No se puede asignar un tour inactivo a la salida.'
                ], 409),

                'HOSPEDAJE_INACTIVO' => $this->json($response, [
                    'error' => 'No se puede asignar un tour de un hospedaje inactivo.'
                ], 409),

                'FECHAS_INVALIDAS' => $this->json($response, [
                    'error' => 'Las fechas y horas no tienen un formato válido.'
                ], 400),

                'INICIO_PASADO' => $this->json($response, [
                    'error' => 'No se puede modificar la salida para establecer una fecha y hora de inicio anteriores al momento actual.'
                ], 400),

                'FIN_ANTERIOR_INICIO' => $this->json($response, [
                    'error' => 'La fecha y hora de finalización debe ser posterior al inicio.'
                ], 400),

                'CUPO_INVALIDO' => $this->json($response, [
                    'error' => 'El cupo total debe ser un entero mayor que cero.'
                ], 400),

                'CUPO_INSUFICIENTE' => $this->json($response, [
                    'error' => 'El nuevo cupo no puede ser menor que la cantidad de personas con reservas activas.'
                ], 409),

                default => $this->json($response, [
                    'error' => 'No fue posible actualizar la salida.'
                ], 500)
            };

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible actualizar la salida.'
            ], 500);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de salida inválido.'
            ], 400);
        }

        $salida = SalidasTourModel::find($id);

        if (!$salida) {
            return $this->json($response, [
                'error' => 'Salida de tour no encontrada.'
            ], 404);
        }

        $tieneReservas = $eloquent->table('reservas_tour')
            ->where('id_salida', $id)
            ->exists();

        if ($tieneReservas) {
            return $this->json($response, [
                'error' => 'No se puede eliminar la salida porque tiene reservas asociadas.'
            ], 409);
        }

        try {
            $salida->delete();

            return $this->json($response, [
                'mensaje' => 'Salida de tour eliminada correctamente.'
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible eliminar la salida.',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function cancelar(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de salida inválido.'
            ], 400);
        }

        try {
            $resultado = $eloquent->transaction(function () use ($id, $eloquent) {

                $salida = SalidasTourModel::where('id_salida', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$salida) {
                    throw new \DomainException('SALIDA_NO_ENCONTRADA');
                }

                if ($salida->estado !== 'programada') {
                    throw new \DomainException('SALIDA_NO_PROGRAMADA');
                }

                $salida->estado = 'cancelada';
                $salida->save();

                $reservasCanceladas = $eloquent->table('reservas_tour')
                    ->where('id_salida', $id)
                    ->where('estado', 'reservada')
                    ->update([
                        'estado' => 'cancelada'
                    ]);

                return [
                    'salida' => $salida,
                    'reservas_canceladas' => $reservasCanceladas
                ];
            });

            return $this->json($response, [
                'mensaje' => 'Salida de tour cancelada correctamente.',
                'data' => $resultado['salida'],
                'reservas_canceladas' => $resultado['reservas_canceladas']
            ], 200);

        } catch (\DomainException $e) {
            return match ($e->getMessage()) {
                'SALIDA_NO_ENCONTRADA' => $this->json($response, [
                    'error' => 'Salida de tour no encontrada.'
                ], 404),

                'SALIDA_NO_PROGRAMADA' => $this->json($response, [
                    'error' => 'Solo se pueden cancelar salidas que estén programadas.'
                ], 409),

                default => $this->json($response, [
                    'error' => 'No fue posible cancelar la salida.'
                ], 500)
            };

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible cancelar la salida.'
            ], 500);
        }
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
