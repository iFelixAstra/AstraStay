<?php

declare(strict_types=1);

namespace App\Controllers;

use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class ReportesController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function ingresos(Request $request, Response $response, array $args): Response
    {
        [$fechaInicio, $fechaFin] = $this->obtenerFechas($request);

        if (!$this->rangoValido($fechaInicio, $fechaFin)) {
            return $this->json($response, [
                'error' => 'El rango de fechas no es válido.'
            ], 400);
        }

        $eloquent = $this->container->get('eloquent');

        try {
            $ingresosHospedajes = (float) $eloquent
                ->table('reservas_hospedaje')
                ->where('estado', '<>', 'cancelada')
                ->whereDate('created_at', '>=', $fechaInicio)
                ->whereDate('created_at', '<=', $fechaFin)
                ->sum('precio_total');

            $ingresosTours = (float) $eloquent
                ->table('reservas_tour')
                ->where('estado', '<>', 'cancelada')
                ->whereDate('created_at', '>=', $fechaInicio)
                ->whereDate('created_at', '<=', $fechaFin)
                ->sum('precio_total');

            $mensualHospedajes = $eloquent
                ->table('reservas_hospedaje')
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS periodo")
                ->selectRaw('SUM(precio_total) AS total')
                ->where('estado', '<>', 'cancelada')
                ->whereDate('created_at', '>=', $fechaInicio)
                ->whereDate('created_at', '<=', $fechaFin)
                ->groupBy('periodo')
                ->orderBy('periodo')
                ->get();

            $mensualTours = $eloquent
                ->table('reservas_tour')
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS periodo")
                ->selectRaw('SUM(precio_total) AS total')
                ->where('estado', '<>', 'cancelada')
                ->whereDate('created_at', '>=', $fechaInicio)
                ->whereDate('created_at', '<=', $fechaFin)
                ->groupBy('periodo')
                ->orderBy('periodo')
                ->get();

            $mensual = [];

            foreach ($mensualHospedajes as $registro) {
                $mensual[$registro->periodo] = [
                    'periodo' => $registro->periodo,
                    'hospedajes' => (float) $registro->total,
                    'tours' => 0.0,
                    'total' => (float) $registro->total
                ];
            }

            foreach ($mensualTours as $registro) {
                if (!isset($mensual[$registro->periodo])) {
                    $mensual[$registro->periodo] = [
                        'periodo' => $registro->periodo,
                        'hospedajes' => 0.0,
                        'tours' => 0.0,
                        'total' => 0.0
                    ];
                }

                $mensual[$registro->periodo]['tours'] = (float) $registro->total;

                $mensual[$registro->periodo]['total'] =
                    $mensual[$registro->periodo]['hospedajes'] +
                    $mensual[$registro->periodo]['tours'];
            }

            ksort($mensual);

            return $this->json($response, [
                'data' => [
                    'fecha_inicio' => $fechaInicio,
                    'fecha_fin' => $fechaFin,
                    'ingresos_totales' => $ingresosHospedajes + $ingresosTours,
                    'ingresos_por_tipo' => [
                        'hospedajes' => $ingresosHospedajes,
                        'tours' => $ingresosTours
                    ],
                    'ingresos_mensuales' => array_values($mensual)
                ]
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible generar el reporte de ingresos.'
            ], 500);
        }
    }

    public function reservasHospedaje(Request $request, Response $response, array $args): Response
    {
        [$fechaInicio, $fechaFin] = $this->obtenerFechas($request);

        if (!$this->rangoValido($fechaInicio, $fechaFin)) {
            return $this->json($response, [
                'error' => 'El rango de fechas no es válido.'
            ], 400);
        }

        $eloquent = $this->container->get('eloquent');

        try {

            $consultaReservas = $eloquent
                ->table('reservas_hospedaje')
                ->whereDate('created_at', '>=', $fechaInicio)
                ->whereDate('created_at', '<=', $fechaFin);

            $totalReservas = (clone $consultaReservas)->count();

            $reservasPorEstado = (clone $consultaReservas)
                ->select('estado')
                ->selectRaw('COUNT(*) AS cantidad')
                ->groupBy('estado')
                ->orderBy('estado')
                ->get();

            $hospedajesPopulares = $eloquent
                ->table('reservas_hospedaje as rh')
                ->join('habitaciones as ha', 'rh.id_habitacion', '=', 'ha.id_habitacion')
                ->join('hospedajes as ho', 'ha.id_hospedaje', '=', 'ho.id_hospedaje')
                ->select('ho.id_hospedaje', 'ho.nombre')
                ->selectRaw('COUNT(rh.id_reserva_hospedaje) AS total_reservas')
                ->whereDate('rh.created_at', '>=', $fechaInicio)
                ->whereDate('rh.created_at', '<=', $fechaFin)
                ->where('rh.estado', '<>', 'cancelada')
                ->groupBy('ho.id_hospedaje', 'ho.nombre')
                ->orderByDesc('total_reservas')
                ->limit(10)
                ->get();

            $fechaFinExclusiva = (new DateTimeImmutable($fechaFin))
                ->modify('+1 day')
                ->format('Y-m-d');

            $inicio = new DateTimeImmutable($fechaInicio);
            $fin = new DateTimeImmutable($fechaFinExclusiva);

            $diasPeriodo = (int) $inicio->diff($fin)->days;

            $totalHabitaciones = (int) $eloquent
                ->table('habitaciones')
                ->count();

            $nochesDisponibles = $totalHabitaciones * $diasPeriodo;

            $nochesOcupadas = (float) $eloquent
                ->table('reservas_hospedaje as rh')
                ->where('rh.estado', '<>', 'cancelada')
                ->where('rh.fecha_entrada', '<', $fechaFinExclusiva)
                ->where('rh.fecha_salida', '>', $fechaInicio)
                ->selectRaw(
                    'SUM(GREATEST(
                        DATEDIFF(
                            LEAST(rh.fecha_salida, ?),
                            GREATEST(rh.fecha_entrada, ?)
                        ), 0
                    )) AS noches',
                    [$fechaFinExclusiva, $fechaInicio]
                )
                ->value('noches');

            $nochesOcupadas = (float) ($nochesOcupadas ?? 0);

            $porcentajeOcupacion = $nochesDisponibles > 0
                ? round(($nochesOcupadas / $nochesDisponibles) * 100, 2)
                : 0;

            return $this->json($response, [
                'data' => [
                    'fecha_inicio' => $fechaInicio,
                    'fecha_fin' => $fechaFin,
                    'total_reservas' => $totalReservas,
                    'reservas_por_estado' => $reservasPorEstado,
                    'hospedajes_mas_reservados' => $hospedajesPopulares,
                    'ocupacion' => [
                        'total_habitaciones' => $totalHabitaciones,
                        'dias_periodo' => $diasPeriodo,
                        'noches_disponibles' => $nochesDisponibles,
                        'noches_ocupadas' => $nochesOcupadas,
                        'porcentaje_ocupacion' => $porcentajeOcupacion
                    ]
                ]
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible generar el reporte de reservas de hospedaje.'
            ], 500);
        }
    }

    public function rendimientoTours(Request $request, Response $response, array $args): Response
    {
        [$fechaInicio, $fechaFin] = $this->obtenerFechas($request);

        if (!$this->rangoValido($fechaInicio, $fechaFin)) {
            return $this->json($response, [
                'error' => 'El rango de fechas no es válido.'
            ], 400);
        }

        $eloquent = $this->container->get('eloquent');

        try {
            $consulta = $eloquent
                ->table('reservas_tour as rt')
                ->join('salidas_tour as st', 'rt.id_salida', '=', 'st.id_salida')
                ->join('tours as t', 'st.id_tour', '=', 't.id_tour')
                ->where('rt.estado', '<>', 'cancelada')
                ->where('st.estado', '<>', 'cancelada')
                ->whereDate('st.fecha_hora_inicio', '>=', $fechaInicio)
                ->whereDate('st.fecha_hora_inicio', '<=', $fechaFin);

            $resumen = (clone $consulta)
                ->selectRaw('COUNT(DISTINCT rt.id_reserva_tour) AS total_reservas')
                ->selectRaw('SUM(rt.cantidad_personas) AS total_participantes')
                ->selectRaw('SUM(rt.precio_total) AS ingresos_totales')
                ->first();

            $toursPopulares = (clone $consulta)
                ->select('t.id_tour', 't.nombre', 't.ubicacion')
                ->selectRaw('COUNT(DISTINCT rt.id_reserva_tour) AS total_reservas')
                ->selectRaw('SUM(rt.cantidad_personas) AS total_participantes')
                ->selectRaw('SUM(rt.precio_total) AS ingresos')
                ->groupBy('t.id_tour', 't.nombre', 't.ubicacion')
                ->orderByDesc('total_participantes')
                ->limit(10)
                ->get();

            $salidasPopulares = (clone $consulta)
                ->select(
                    'st.id_salida',
                    't.nombre as tour',
                    'st.fecha_hora_inicio',
                    'st.fecha_hora_fin',
                    'st.cupo_total'
                )
                ->selectRaw('SUM(rt.cantidad_personas) AS participantes')
                ->selectRaw('SUM(rt.precio_total) AS ingresos')
                ->selectRaw(
                    'ROUND(
                        SUM(rt.cantidad_personas) / st.cupo_total * 100,
                        2
                    ) AS porcentaje_ocupacion'
                )
                ->groupBy(
                    'st.id_salida',
                    't.nombre',
                    'st.fecha_hora_inicio',
                    'st.fecha_hora_fin',
                    'st.cupo_total'
                )
                ->orderByDesc('participantes')
                ->limit(10)
                ->get();

            return $this->json($response, [
                'data' => [
                    'fecha_inicio' => $fechaInicio,
                    'fecha_fin' => $fechaFin,
                    'resumen' => [
                        'total_reservas' => (int) ($resumen->total_reservas ?? 0),
                        'total_participantes' => (int) ($resumen->total_participantes ?? 0),
                        'ingresos_totales' => (float) ($resumen->ingresos_totales ?? 0)
                    ],
                    'tours_populares' => $toursPopulares,
                    'salidas_mayor_demanda' => $salidasPopulares
                ]
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible generar el reporte de rendimiento de tours.'
            ], 500);
        }
    }

    public function actividadUsuarios(Request $request, Response $response, array $args): Response
    {
        [$fechaInicio, $fechaFin] = $this->obtenerFechas($request);

        if (!$this->rangoValido($fechaInicio, $fechaFin)) {
            return $this->json($response, [
                'error' => 'El rango de fechas no es válido.'
            ], 400);
        }

        $eloquent = $this->container->get('eloquent');

        try {
            $consulta = $eloquent
                ->table('usuarios')
                ->whereDate('created_at', '>=', $fechaInicio)
                ->whereDate('created_at', '<=', $fechaFin);

            $totalUsuarios = (clone $consulta)->count();

            $usuariosPorRol = (clone $consulta)
                ->select('rol')
                ->selectRaw('COUNT(*) AS cantidad')
                ->groupBy('rol')
                ->orderBy('rol')
                ->get();

            $usuariosPorEstado = (clone $consulta)
                ->select('estado')
                ->selectRaw('COUNT(*) AS cantidad')
                ->groupBy('estado')
                ->orderBy('estado')
                ->get();

            $registrosMensuales = (clone $consulta)
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS periodo")
                ->selectRaw('COUNT(*) AS cantidad')
                ->groupBy('periodo')
                ->orderBy('periodo')
                ->get();

            $totalGeneral = (int) $eloquent
                ->table('usuarios')
                ->count();

            return $this->json($response, [
                'data' => [
                    'fecha_inicio' => $fechaInicio,
                    'fecha_fin' => $fechaFin,
                    'total_usuarios_periodo' => $totalUsuarios,
                    'total_usuarios_sistema' => $totalGeneral,
                    'usuarios_por_rol' => $usuariosPorRol,
                    'usuarios_por_estado' => $usuariosPorEstado,
                    'registros_mensuales' => $registrosMensuales
                ]
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible generar el reporte de actividad de usuarios.'
            ], 500);
        }
    }

    private function obtenerFechas(Request $request): array
    {
        $params = $request->getQueryParams();

        return [
            $params['fecha_inicio'] ?? date('Y-m-01'),
            $params['fecha_fin'] ?? date('Y-m-d')
        ];
    }

    private function rangoValido(mixed $fechaInicio, mixed $fechaFin): bool
    {
        if (
            !is_string($fechaInicio) ||
            !is_string($fechaFin) ||
            !$this->fechaValida($fechaInicio) ||
            !$this->fechaValida($fechaFin)
        ) {
            return false;
        }

        return $fechaInicio <= $fechaFin;
    }

    private function fechaValida(string $fecha): bool
    {
        $resultado = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        return $resultado !== false &&
            $resultado->format('Y-m-d') === $fecha;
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
