<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ToursModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Models\HospedajesModel;

class ToursController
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
                'error' => 'Identificador de tour inválido.'
            ], 400);
        }

        $tour = ToursModel::query()
            ->join(
                'hospedajes',
                'tours.id_hospedaje',
                '=',
                'hospedajes.id_hospedaje'
            )
            ->select([
                'tours.id_tour',
                'tours.id_hospedaje',
                'hospedajes.nombre as hospedaje',
                'hospedajes.estado as hospedaje_estado',
                'tours.nombre',
                'tours.descripcion',
                'tours.ubicacion',
                'tours.duracion_minutos',
                'tours.precio_persona',
                'tours.edad_minima',
                'tours.estado'
            ])
            ->where('tours.id_tour', $id)
            ->first();

        if (!$tour) {
            return $this->json($response, [
                'error' => 'Tour no encontrado.'
            ], 404);
        }

        return $this->json($response, [
            'data' => $tour
        ], 200);
    }



    public function filter(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $params = $request->getQueryParams();

        $offset = max(0, (int) ($args['offset'] ?? 0));
        $limit = (int) ($args['limit'] ?? 10);

        if ($limit <= 0) {
            $limit = 10;
        }

        $limit = min($limit, 100);

        $query = ToursModel::query()
            ->join(
                'hospedajes',
                'tours.id_hospedaje',
                '=',
                'hospedajes.id_hospedaje'
            )
            ->select([
                'tours.id_tour',
                'tours.id_hospedaje',
                'hospedajes.nombre as hospedaje',
                'hospedajes.estado as hospedaje_estado',
                'tours.nombre',
                'tours.descripcion',
                'tours.ubicacion',
                'tours.duracion_minutos',
                'tours.precio_persona',
                'tours.edad_minima',
                'tours.estado'
            ]);

        if (!empty($params['nombre'])) {
            $query->where(
                'tours.nombre',
                'LIKE',
                '%' . $params['nombre'] . '%'
            );
        }

        if (!empty($params['ubicacion'])) {
            $query->where(
                'tours.ubicacion',
                'LIKE',
                '%' . $params['ubicacion'] . '%'
            );
        }

        if (!empty($params['estado'])) {
            $query->where('tours.estado', $params['estado']);
        }

        if (!empty($params['id_hospedaje'])) {
            $query->where(
                'tours.id_hospedaje',
                $params['id_hospedaje']
            );
        }

        if (!empty($params['hospedaje_estado'])) {
            $query->where(
                'hospedajes.estado',
                $params['hospedaje_estado']
            );
        }

        $total = (clone $query)->count('tours.id_tour');

        $tours = $query
            ->orderBy('tours.id_tour')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return $this->json($response, [
            'data' => $tours,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }


    public function create(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $data = $request->getParsedBody();

        if (!is_array($data)) {
            return $this->json($response, [
                'error' => 'Los datos enviados no son válidos.'
            ], 400);
        }

        $camposObligatorios = [
            'id_hospedaje',
            'nombre',
            'ubicacion',
            'duracion_minutos',
            'precio_persona'
        ];

        foreach ($camposObligatorios as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                return $this->json($response, [
                    'error' => "El campo {$campo} es obligatorio."
                ], 400);
            }
        }

        $idHospedaje = filter_var(
            $data['id_hospedaje'],
            FILTER_VALIDATE_INT
        );

        if ($idHospedaje === false || $idHospedaje <= 0) {
            return $this->json($response, [
                'error' => 'El identificador del hospedaje debe ser un entero positivo.'
            ], 400);
        }

        $hospedaje = HospedajesModel::find($idHospedaje);

        if (!$hospedaje) {
            return $this->json($response, [
                'error' => 'El hospedaje indicado no existe.'
            ], 404);
        }

        if ($hospedaje->estado !== 'activo') {
            return $this->json($response, [
                'error' => 'No se pueden registrar tours en un hospedaje inactivo.'
            ], 409);
        }

        $duracion = filter_var(
            $data['duracion_minutos'],
            FILTER_VALIDATE_INT
        );

        if ($duracion === false || $duracion <= 0) {
            return $this->json($response, [
                'error' => 'La duración debe ser un entero mayor que cero.'
            ], 400);
        }

        if (
            !is_numeric($data['precio_persona']) ||
            $data['precio_persona'] < 0
        ) {
            return $this->json($response, [
                'error' => 'El precio por persona debe ser un número igual o mayor que cero.'
            ], 400);
        }

        $edadMinima = 0;

        if (isset($data['edad_minima'])) {
            $edadMinima = filter_var(
                $data['edad_minima'],
                FILTER_VALIDATE_INT
            );

            if ($edadMinima === false || $edadMinima < 0) {
                return $this->json($response, [
                    'error' => 'La edad mínima debe ser un entero igual o mayor que cero.'
                ], 400);
            }
        }

        $estado = $data['estado'] ?? 'activo';

        if (!in_array($estado, ['activo', 'inactivo'], true)) {
            return $this->json($response, [
                'error' => 'El estado debe ser activo o inactivo.'
            ], 400);
        }

        try {
            $tour = ToursModel::create([
                'id_hospedaje' => $idHospedaje,
                'nombre' => trim($data['nombre']),
                'descripcion' => $data['descripcion'] ?? null,
                'ubicacion' => trim($data['ubicacion']),
                'duracion_minutos' => $duracion,
                'precio_persona' => $data['precio_persona'],
                'edad_minima' => $edadMinima,
                'estado' => $estado
            ]);

            return $this->json($response, [
                'mensaje' => 'Tour registrado correctamente.',
                'data' => $tour
            ], 201);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible registrar el tour.',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de tour inválido.'
            ], 400);
        }

        $tour = ToursModel::find($id);

        if (!$tour) {
            return $this->json($response, [
                'error' => 'Tour no encontrado.'
            ], 404);
        }

        $data = $request->getParsedBody();

        if (!is_array($data) || empty($data)) {
            return $this->json($response, [
                'error' => 'No se recibieron datos para actualizar.'
            ], 400);
        }

        if (isset($data['duracion_minutos'])) {
            $duracion = filter_var(
                $data['duracion_minutos'],
                FILTER_VALIDATE_INT
            );

            if ($duracion === false || $duracion <= 0) {
                return $this->json($response, [
                    'error' => 'La duración debe ser un entero mayor que cero.'
                ], 400);
            }

            $tour->duracion_minutos = $duracion;
        }

        if (isset($data['precio_persona'])) {
            if (
                !is_numeric($data['precio_persona']) ||
                $data['precio_persona'] < 0
            ) {
                return $this->json($response, [
                    'error' => 'El precio por persona debe ser un número igual o mayor que cero.'
                ], 400);
            }

            $tour->precio_persona = $data['precio_persona'];
        }

        if (isset($data['edad_minima'])) {
            $edadMinima = filter_var(
                $data['edad_minima'],
                FILTER_VALIDATE_INT
            );

            if ($edadMinima === false || $edadMinima < 0) {
                return $this->json($response, [
                    'error' => 'La edad mínima debe ser un entero igual o mayor que cero.'
                ], 400);
            }

            $tour->edad_minima = $edadMinima;
        }

        if (array_key_exists('id_hospedaje', $data)) {

            $idHospedaje = filter_var(
                $data['id_hospedaje'],
                FILTER_VALIDATE_INT
            );

            if ($idHospedaje === false || $idHospedaje <= 0) {
                return $this->json($response, [
                    'error' => 'El identificador del hospedaje debe ser un entero positivo.'
                ], 400);
            }

            $hospedaje = HospedajesModel::find($idHospedaje);

            if (!$hospedaje) {
                return $this->json($response, [
                    'error' => 'El hospedaje indicado no existe.'
                ], 404);
            }

            if ($hospedaje->estado !== 'activo') {
                return $this->json($response, [
                    'error' => 'No se pueden asignar tours a un hospedaje inactivo.'
                ], 409);
            }

            if ($idHospedaje !== (int) $tour->id_hospedaje) {

                $tieneSalidas = $eloquent->table('salidas_tour')
                    ->where('id_tour', $id)
                    ->exists();

                if ($tieneSalidas) {
                    return $this->json($response, [
                        'error' => 'No se puede cambiar el hospedaje de un tour que ya tiene salidas registradas.'
                    ], 409);
                }

                $tour->id_hospedaje = $idHospedaje;
            }
        }

        if (isset($data['estado'])) {
            if (!in_array($data['estado'], ['activo', 'inactivo'], true)) {
                return $this->json($response, [
                    'error' => 'El estado debe ser activo o inactivo.'
                ], 400);
            }
        }

        $campos = [
            'nombre',
            'descripcion',
            'ubicacion',
            'estado'
        ];

        foreach ($campos as $campo) {
            if (array_key_exists($campo, $data)) {
                $tour->$campo = $data[$campo];
            }
        }

        try {
            $tour->save();

            return $this->json($response, [
                'mensaje' => 'Tour actualizado correctamente.',
                'data' => $tour
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible actualizar el tour.',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de tour inválido.'
            ], 400);
        }

        $tour = ToursModel::find($id);

        if (!$tour) {
            return $this->json($response, [
                'error' => 'Tour no encontrado.'
            ], 404);
        }

        $tieneSalidas = $eloquent->table('salidas_tour')
            ->where('id_tour', $id)
            ->exists();

        if ($tieneSalidas) {
            return $this->json($response, [
                'error' => 'No se puede eliminar el tour porque tiene salidas registradas.'
            ], 409);
        }

        try {
            $tour->delete();

            return $this->json($response, [
                'mensaje' => 'Tour eliminado correctamente.'
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible eliminar el tour.',
                'detalle' => $e->getMessage()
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
