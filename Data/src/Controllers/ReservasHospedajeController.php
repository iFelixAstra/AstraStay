<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ReservasHospedajeModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class ReservasHospedajeController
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
                'error' => 'Identificador de reserva inválido.'
            ], 400);
        }

        $reserva = ReservasHospedajeModel::find($id);

        if (!$reserva) {
            return $this->json($response, [
                'error' => 'Reserva no encontrada.'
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

        $query = $eloquent->table('reservas_hospedaje as r')
            ->join('habitaciones as h', 'h.id_habitacion', '=', 'r.id_habitacion')
            ->join('hospedajes as hp', 'hp.id_hospedaje', '=', 'h.id_hospedaje')
            ->join('usuarios as u', 'u.id_usuario', '=', 'r.id_usuario')
            ->select([
                'r.*',
                'h.numero as numero_habitacion',
                'h.tipo as tipo_habitacion',
                'hp.id_hospedaje',
                'hp.nombre as nombre_hospedaje',
                'u.nombre as nombre_usuario',
                'u.apellidos as apellidos_usuario'
            ]);

        if (!empty($params['id_usuario'])) {
            $query->where('r.id_usuario', $params['id_usuario']);
        }

        if (!empty($params['id_habitacion'])) {
            $query->where('r.id_habitacion', $params['id_habitacion']);
        }

        if (!empty($params['estado'])) {
            $query->where('r.estado', $params['estado']);
        }

        if (!empty($params['fecha_entrada'])) {
            $query->where('r.fecha_entrada', $params['fecha_entrada']);
        }

        if (!empty($params['fecha_salida'])) {
            $query->where('r.fecha_salida', $params['fecha_salida']);
        }

        $total = (clone $query)->count('r.id_reserva_hospedaje');

        $reservas = $query
            ->orderBy('r.id_reserva_hospedaje')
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

        $camposObligatorios = [
            'id_usuario',
            'id_habitacion',
            'fecha_entrada',
            'fecha_salida',
            'cantidad_personas',
            'precio_total'
        ];

        foreach ($camposObligatorios as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                return $this->json($response, [
                    'error' => "El campo {$campo} es obligatorio."
                ], 400);
            }
        }

        $idUsuario = filter_var($data['id_usuario'], FILTER_VALIDATE_INT);
        $idHabitacion = filter_var($data['id_habitacion'], FILTER_VALIDATE_INT);
        $cantidad = filter_var($data['cantidad_personas'], FILTER_VALIDATE_INT);

        if (
            !$idUsuario || $idUsuario <= 0 ||
            !$idHabitacion || $idHabitacion <= 0
        ) {
            return $this->json($response, [
                'error' => 'El usuario y la habitación deben tener identificadores válidos.'
            ], 400);
        }

        if ($cantidad === false || $cantidad <= 0) {
            return $this->json($response, [
                'error' => 'La cantidad de personas debe ser un entero mayor que cero.'
            ], 400);
        }

        if (!is_numeric($data['precio_total']) || $data['precio_total'] < 0) {
            return $this->json($response, [
                'error' => 'El precio total debe ser un número igual o mayor que cero.'
            ], 400);
        }

        $fechaEntrada = $data['fecha_entrada'];
        $fechaSalida = $data['fecha_salida'];

        if (
            !$this->fechaValida($fechaEntrada) ||
            !$this->fechaValida($fechaSalida)
        ) {
            return $this->json($response, [
                'error' => 'Las fechas deben tener el formato YYYY-MM-DD y ser válidas.'
            ], 400);
        }

        if ($fechaSalida <= $fechaEntrada) {
            return $this->json($response, [
                'error' => 'La fecha de salida debe ser posterior a la fecha de entrada.'
            ], 400);
        }

        $hoy = new \DateTimeImmutable('today');
        $entrada = new \DateTimeImmutable($fechaEntrada);

        if ($entrada < $hoy) {
            return $this->json($response, [
                'error' => 'La fecha de entrada no puede ser anterior al día actual.'
            ], 400);
        }

        if (
            array_key_exists('observaciones', $data) &&
            $data['observaciones'] !== null &&
            !is_string($data['observaciones'])
        ) {
            return $this->json($response, [
                'error' => 'Las observaciones deben ser texto.'
            ], 400);
        }

        $usuarioExiste = $eloquent->table('usuarios')
            ->where('id_usuario', $idUsuario)
            ->exists();

        if (!$usuarioExiste) {
            return $this->json($response, [
                'error' => 'El usuario indicado no existe.'
            ], 404);
        }

        try {
            $resultado = $eloquent->transaction(function () use ($eloquent, $idHabitacion, $idUsuario, $cantidad, $fechaEntrada, $fechaSalida, $data) {
                // Bloquea la habitación mientras se verifica la disponibilidad.
                $habitacion = $eloquent->table('habitaciones')
                    ->where('id_habitacion', $idHabitacion)
                    ->lockForUpdate()
                    ->first();

                if (!$habitacion) {
                    return [
                        'error' => 'La habitación indicada no existe.',
                        'status' => 404
                    ];
                }

                if ($habitacion->estado !== 'disponible') {
                    return [
                        'error' => 'La habitación no se encuentra disponible.',
                        'status' => 409
                    ];
                }

                if ($cantidad > $habitacion->capacidad) {
                    return [
                        'error' => 'La cantidad de personas supera la capacidad de la habitación.',
                        'status' => 400
                    ];
                }

                $hospedajeActivo = $eloquent->table('hospedajes')
                    ->where('id_hospedaje', $habitacion->id_hospedaje)
                    ->where('estado', 'activo')
                    ->exists();

                if (!$hospedajeActivo) {
                    return [
                        'error' => 'El hospedaje no se encuentra activo.',
                        'status' => 409
                    ];
                }

                if (
                    $this->haySolapamiento(
                        $eloquent,
                        $idHabitacion,
                        $fechaEntrada,
                        $fechaSalida
                    )
                ) {
                    return [
                        'error' => 'La habitación ya tiene una reserva confirmada para esas fechas.',
                        'status' => 409
                    ];
                }

                $reserva = ReservasHospedajeModel::create([
                    'id_usuario' => $idUsuario,
                    'id_habitacion' => $idHabitacion,
                    'fecha_entrada' => $fechaEntrada,
                    'fecha_salida' => $fechaSalida,
                    'cantidad_personas' => $cantidad,
                    'precio_total' => $data['precio_total'],
                    'observaciones' => $data['observaciones'] ?? null
                ]);

                // El estado se asigna exclusivamente desde el backend.
                $reserva->estado = 'confirmada';
                $reserva->save();

                return ['data' => $reserva];
            });

            if (isset($resultado['error'])) {
                return $this->json($response, [
                    'error' => $resultado['error']
                ], $resultado['status']);
            }

            return $this->json($response, [
                'mensaje' => 'Reserva registrada correctamente.',
                'data' => $resultado['data']
            ], 201);

        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible registrar la reserva.'
            ], 500);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de reserva inválido.'
            ], 400);
        }

        $reserva = ReservasHospedajeModel::find($id);

        if (!$reserva) {
            return $this->json($response, [
                'error' => 'Reserva no encontrada.'
            ], 404);
        }

        $data = $request->getParsedBody();

        if (!is_array($data) || $data === []) {
            return $this->json($response, [
                'error' => 'No se recibieron datos para actualizar.'
            ], 400);
        }

        $idUsuario = $reserva->id_usuario;
        $idHabitacion = $reserva->id_habitacion;
        $fechaEntrada = $reserva->fecha_entrada->format('Y-m-d');
        $fechaSalida = $reserva->fecha_salida->format('Y-m-d');
        $cantidad = $reserva->cantidad_personas;

        if (isset($data['id_usuario'])) {
            $idUsuario = filter_var($data['id_usuario'], FILTER_VALIDATE_INT);

            if (!$idUsuario || $idUsuario <= 0) {
                return $this->json($response, [
                    'error' => 'El identificador del usuario no es válido.'
                ], 400);
            }

            $usuarioExiste = $eloquent->table('usuarios')
                ->where('id_usuario', $idUsuario)
                ->exists();

            if (!$usuarioExiste) {
                return $this->json($response, [
                    'error' => 'El usuario indicado no existe.'
                ], 404);
            }
        }

        if (isset($data['id_habitacion'])) {
            $idHabitacion = filter_var($data['id_habitacion'], FILTER_VALIDATE_INT);

            if (!$idHabitacion || $idHabitacion <= 0) {
                return $this->json($response, [
                    'error' => 'El identificador de la habitación no es válido.'
                ], 400);
            }
        }

        if (isset($data['fecha_entrada'])) {
            $fechaEntrada = $data['fecha_entrada'];
        }

        if (isset($data['fecha_salida'])) {
            $fechaSalida = $data['fecha_salida'];
        }

        if (
            !$this->fechaValida($fechaEntrada) ||
            !$this->fechaValida($fechaSalida)
        ) {
            return $this->json($response, [
                'error' => 'Las fechas deben tener el formato YYYY-MM-DD y ser válidas.'
            ], 400);
        }

        if ($fechaSalida <= $fechaEntrada) {
            return $this->json($response, [
                'error' => 'La fecha de salida debe ser posterior a la fecha de entrada.'
            ], 400);
        }

        if (isset($data['fecha_entrada'])) {
            $fechaEntrada = $data['fecha_entrada'];

            if (!$this->fechaValida($fechaEntrada)) {
                return $this->json($response, [
                    'error' => 'La fecha de entrada debe tener el formato YYYY-MM-DD y ser válida.'
                ], 400);
            }

            $hoy = new \DateTimeImmutable('today');
            $entrada = new \DateTimeImmutable($fechaEntrada);

            if ($entrada < $hoy) {
                return $this->json($response, [
                    'error' => 'La fecha de entrada no puede ser anterior al día actual.'
                ], 400);
            }
        }

        if (isset($data['cantidad_personas'])) {
            $cantidad = filter_var(
                $data['cantidad_personas'],
                FILTER_VALIDATE_INT
            );

            if ($cantidad === false || $cantidad <= 0) {
                return $this->json($response, [
                    'error' => 'La cantidad de personas debe ser un entero mayor que cero.'
                ], 400);
            }
        }

        if (isset($data['precio_total'])) {
            if (!is_numeric($data['precio_total']) || $data['precio_total'] < 0) {
                return $this->json($response, [
                    'error' => 'El precio total debe ser un número igual o mayor que cero.'
                ], 400);
            }
        }

        if (
            array_key_exists('observaciones', $data) &&
            $data['observaciones'] !== null &&
            !is_string($data['observaciones'])
        ) {
            return $this->json($response, [
                'error' => 'Las observaciones deben ser texto.'
            ], 400);
        }

        try {
            $resultado = $eloquent->transaction(function () use ($eloquent, $reserva, $id, $idUsuario, $idHabitacion, $fechaEntrada, $fechaSalida, $cantidad, $data) {
                $habitacion = $eloquent->table('habitaciones')
                    ->where('id_habitacion', $idHabitacion)
                    ->lockForUpdate()
                    ->first();

                if (!$habitacion) {
                    return [
                        'error' => 'La habitación indicada no existe.',
                        'status' => 404
                    ];
                }

                if ($habitacion->estado !== 'disponible') {
                    return [
                        'error' => 'La habitación no se encuentra disponible.',
                        'status' => 409
                    ];
                }

                if ($cantidad > $habitacion->capacidad) {
                    return [
                        'error' => 'La cantidad de personas supera la capacidad de la habitación.',
                        'status' => 400
                    ];
                }

                $hospedajeActivo = $eloquent->table('hospedajes')
                    ->where('id_hospedaje', $habitacion->id_hospedaje)
                    ->where('estado', 'activo')
                    ->exists();

                if (!$hospedajeActivo) {
                    return [
                        'error' => 'El hospedaje no se encuentra activo.',
                        'status' => 409
                    ];
                }

                if (
                    $reserva->estado === 'confirmada' &&
                    $this->haySolapamiento(
                        $eloquent,
                        $idHabitacion,
                        $fechaEntrada,
                        $fechaSalida,
                        $id
                    )
                ) {
                    return [
                        'error' => 'La habitación ya tiene una reserva confirmada para esas fechas.',
                        'status' => 409
                    ];
                }

                $reserva->id_usuario = $idUsuario;
                $reserva->id_habitacion = $idHabitacion;
                $reserva->fecha_entrada = $fechaEntrada;
                $reserva->fecha_salida = $fechaSalida;
                $reserva->cantidad_personas = $cantidad;

                if (isset($data['precio_total'])) {
                    $reserva->precio_total = $data['precio_total'];
                }

                if (array_key_exists('observaciones', $data)) {
                    $reserva->observaciones = $data['observaciones'];
                }

                $reserva->save();

                return ['data' => $reserva];
            });

            if (isset($resultado['error'])) {
                return $this->json($response, [
                    'error' => $resultado['error']
                ], $resultado['status']);
            }

            return $this->json($response, [
                'mensaje' => 'Reserva actualizada correctamente.',
                'data' => $resultado['data']
            ], 200);

        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible actualizar la reserva.'
            ], 500);
        }
    }

    public function cancelar(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de reserva inválido.'
            ], 400);
        }

        try {
            $resultado = $eloquent->transaction(function () use ($id) {
                $reserva = ReservasHospedajeModel::where(
                    'id_reserva_hospedaje',
                    $id
                )->lockForUpdate()->first();

                if (!$reserva) {
                    return [
                        'error' => 'Reserva no encontrada.',
                        'status' => 404
                    ];
                }

                if ($reserva->estado !== 'confirmada') {
                    return [
                        'error' => 'Solo se pueden cancelar reservas confirmadas.',
                        'status' => 409
                    ];
                }

                $reserva->estado = 'cancelada';
                $reserva->save();

                return ['data' => $reserva];
            });

            if (isset($resultado['error'])) {
                return $this->json($response, [
                    'error' => $resultado['error']
                ], $resultado['status']);
            }

            return $this->json($response, [
                'mensaje' => 'Reserva cancelada correctamente.',
                'data' => $resultado['data']
            ], 200);

        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible cancelar la reserva.'
            ], 500);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de reserva inválido.'
            ], 400);
        }

        $reserva = ReservasHospedajeModel::find($id);

        if (!$reserva) {
            return $this->json($response, [
                'error' => 'Reserva no encontrada.'
            ], 404);
        }

        if ($reserva->estado !== 'cancelada') {
            return $this->json($response, [
                'error' => 'Solo se pueden eliminar reservas canceladas.'
            ], 409);
        }

        $tieneTours = $eloquent->table('reservas_tour')
            ->where('id_reserva_hospedaje', $id)
            ->exists();

        if ($tieneTours) {
            return $this->json($response, [
                'error' => 'No se puede eliminar la reserva porque tiene tours asociados.'
            ], 409);
        }

        try {
            $reserva->delete();

            return $this->json($response, [
                'mensaje' => 'Reserva eliminada correctamente.'
            ], 200);

        } catch (QueryException) {
            return $this->json($response, [
                'error' => 'No fue posible eliminar la reserva.'
            ], 500);
        }
    }


    public function disponibles(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $params = $request->getQueryParams();

        $idHospedaje = filter_var(
            $params['id_hospedaje'] ?? null,
            FILTER_VALIDATE_INT
        );

        $cantidad = filter_var(
            $params['cantidad_personas'] ?? null,
            FILTER_VALIDATE_INT
        );

        $fechaEntrada = $params['fecha_entrada'] ?? null;
        $fechaSalida = $params['fecha_salida'] ?? null;

        if ($idHospedaje === false || $idHospedaje === null || $idHospedaje < 1) {
            return $this->json($response, [
                'error' => 'Debe indicar un hospedaje válido.'
            ], 422);
        }

        if ($cantidad === false || $cantidad === null || $cantidad < 1) {
            return $this->json($response, [
                'error' => 'La cantidad de personas debe ser un entero mayor que cero.'
            ], 422);
        }

        if (
            !$this->fechaValida($fechaEntrada) ||
            !$this->fechaValida($fechaSalida)
        ) {
            return $this->json($response, [
                'error' => 'Las fechas deben tener el formato YYYY-MM-DD y ser válidas.'
            ], 422);
        }

        if ($fechaSalida <= $fechaEntrada) {
            return $this->json($response, [
                'error' => 'La fecha de salida debe ser posterior a la fecha de entrada.'
            ], 422);
        }

        $hoy = new \DateTimeImmutable('today');
        $entrada = new \DateTimeImmutable($fechaEntrada);

        if ($entrada < $hoy) {
            return $this->json($response, [
                'error' => 'La fecha de entrada no puede ser anterior al día actual.'
            ], 422);
        }

        $hospedajeExiste = $eloquent->table('hospedajes')
            ->where('id_hospedaje', $idHospedaje)
            ->where('estado', 'activo')
            ->exists();

        if (!$hospedajeExiste) {
            return $this->json($response, [
                'error' => 'El hospedaje no existe o no se encuentra activo.'
            ], 404);
        }

        $habitaciones = $eloquent->table('habitaciones as h')
            ->join('hospedajes as hp', 'hp.id_hospedaje', '=', 'h.id_hospedaje')
            ->select([
                'h.id_habitacion',
                'h.id_hospedaje',
                'h.numero',
                'h.tipo',
                'h.descripcion',
                'h.capacidad',
                'h.precio_noche',
                'h.estado'
            ])
            ->where('h.id_hospedaje', $idHospedaje)
            ->where('hp.estado', 'activo')
            ->where('h.estado', 'disponible')
            ->where('h.capacidad', '>=', $cantidad)
            ->whereNotExists(function ($query) use ($idHospedaje, $fechaEntrada, $fechaSalida) {
                $query->selectRaw('1')
                    ->from('reservas_hospedaje as r')
                    ->whereColumn('r.id_habitacion', 'h.id_habitacion')
                    ->where('r.estado', 'confirmada')
                    ->where('r.fecha_entrada', '<', $fechaSalida)
                    ->where('r.fecha_salida', '>', $fechaEntrada);
            })
            ->orderBy('h.precio_noche')
            ->get();

        return $this->json($response, [
            'data' => $habitaciones,
            'filtros' => [
                'id_hospedaje' => $idHospedaje,
                'fecha_entrada' => $fechaEntrada,
                'fecha_salida' => $fechaSalida,
                'cantidad_personas' => $cantidad
            ],
            'total' => $habitaciones->count()
        ], 200);
    }


    private function haySolapamiento(
        $eloquent,
        int $idHabitacion,
        string $fechaEntrada,
        string $fechaSalida,
        ?int $idExcluir = null
    ): bool {
        $query = $eloquent->table('reservas_hospedaje')
            ->where('id_habitacion', $idHabitacion)
            ->where('estado', 'confirmada')
            ->where('fecha_entrada', '<', $fechaSalida)
            ->where('fecha_salida', '>', $fechaEntrada);

        if ($idExcluir !== null) {
            $query->where('id_reserva_hospedaje', '<>', $idExcluir);
        }

        return $query->exists();
    }

    private function fechaValida(mixed $fecha): bool
    {
        if (!is_string($fecha)) {
            return false;
        }

        $resultado = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        return $resultado !== false
            && $resultado->format('Y-m-d') === $fecha;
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
