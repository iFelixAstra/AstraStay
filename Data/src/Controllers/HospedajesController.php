<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\HospedajesModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class HospedajesController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        if (!isset($args['id'])) {
            $hospedajes = HospedajesModel::orderBy('id_hospedaje')->get();

            return $this->json($response, [
                'data' => $hospedajes
            ], 200);
        }

        $id = filter_var($args['id'], FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de hospedaje inválido.'
            ], 400);
        }

        $hospedaje = HospedajesModel::find($id);

        if (!$hospedaje) {
            return $this->json($response, [
                'error' => 'Hospedaje no encontrado.'
            ], 404);
        }

        return $this->json($response, [
            'data' => $hospedaje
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

        $query = HospedajesModel::query();

        if (!empty($params['nombre'])) {
            $query->where('nombre', 'LIKE', '%' . $params['nombre'] . '%');
        }

        if (!empty($params['tipo'])) {
            $query->where('tipo', $params['tipo']);
        }

        if (!empty($params['provincia'])) {
            $query->where('provincia', $params['provincia']);
        }

        if (!empty($params['canton'])) {
            $query->where('canton', $params['canton']);
        }

        if (!empty($params['estado'])) {
            $query->where('estado', $params['estado']);
        }

        $total = (clone $query)->count();

        $hospedajes = $query
            ->orderBy('id_hospedaje')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return $this->json($response, [
            'data' => $hospedajes,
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
            'nombre',
            'tipo',
            'direccion',
            'provincia',
            'capacidad_maxima'
        ];

        foreach ($camposObligatorios as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                return $this->json($response, [
                    'error' => "El campo {$campo} es obligatorio."
                ], 400);
            }
        }

        $capacidad = filter_var(
            $data['capacidad_maxima'],
            FILTER_VALIDATE_INT
        );

        if ($capacidad === false || $capacidad <= 0) {
            return $this->json($response, [
                'error' => 'La capacidad máxima debe ser un número entero mayor que cero.'
            ], 400);
        }

        if (
            isset($data['precio_referencia']) &&
            (!is_numeric($data['precio_referencia']) || $data['precio_referencia'] < 0)
        ) {
            return $this->json($response, [
                'error' => 'El precio de referencia debe ser un número igual o mayor que cero.'
            ], 400);
        }

        if (
            !empty($data['correo']) &&
            !filter_var($data['correo'], FILTER_VALIDATE_EMAIL)
        ) {
            return $this->json($response, [
                'error' => 'El correo electrónico no tiene un formato válido.'
            ], 400);
        }

        try {
            $hospedaje = HospedajesModel::create([
                'nombre' => trim($data['nombre']),
                'descripcion' => $data['descripcion'] ?? null,
                'tipo' => trim($data['tipo']),
                'direccion' => trim($data['direccion']),
                'provincia' => trim($data['provincia']),
                'canton' => isset($data['canton']) ? trim($data['canton']) : null,
                'capacidad_maxima' => $capacidad,
                'telefono' => $data['telefono'] ?? null,
                'correo' => $data['correo'] ?? null,
                'precio_referencia' => $data['precio_referencia'] ?? null,
                'estado' => $data['estado'] ?? 'activo'
            ]);

            return $this->json($response, [
                'mensaje' => 'Hospedaje registrado correctamente.',
                'data' => $hospedaje
            ], 201);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible realizar la operación.'
            ], 500);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de hospedaje inválido.'
            ], 400);
        }

        $hospedaje = HospedajesModel::find($id);

        if (!$hospedaje) {
            return $this->json($response, [
                'error' => 'Hospedaje no encontrado.'
            ], 404);
        }

        $data = $request->getParsedBody();

        if (!is_array($data) || empty($data)) {
            return $this->json($response, [
                'error' => 'No se recibieron datos para actualizar.'
            ], 400);
        }

        if (isset($data['capacidad_maxima'])) {
            $capacidad = filter_var(
                $data['capacidad_maxima'],
                FILTER_VALIDATE_INT
            );

            if ($capacidad === false || $capacidad <= 0) {
                return $this->json($response, [
                    'error' => 'La capacidad máxima debe ser un número entero mayor que cero.'
                ], 400);
            }

            $hospedaje->capacidad_maxima = $capacidad;
        }

        if (isset($data['precio_referencia'])) {
            if (
                !is_numeric($data['precio_referencia']) ||
                $data['precio_referencia'] < 0
            ) {
                return $this->json($response, [
                    'error' => 'El precio de referencia debe ser un número igual o mayor que cero.'
                ], 400);
            }

            $hospedaje->precio_referencia = $data['precio_referencia'];
        }

        if (isset($data['correo']) && $data['correo'] !== '') {
            if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
                return $this->json($response, [
                    'error' => 'El correo electrónico no tiene un formato válido.'
                ], 400);
            }

            $hospedaje->correo = $data['correo'];
        } elseif (isset($data['correo'])) {
            $hospedaje->correo = null;
        }

        $campos = [
            'nombre',
            'descripcion',
            'tipo',
            'direccion',
            'provincia',
            'canton',
            'telefono',
            'estado'
        ];

        foreach ($campos as $campo) {
            if (array_key_exists($campo, $data)) {
                $hospedaje->$campo = $data[$campo];
            }
        }

        try {
            $hospedaje->save();

            return $this->json($response, [
                'mensaje' => 'Hospedaje actualizado correctamente.',
                'data' => $hospedaje
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible realizar la operación.'
            ], 500);
        }
    }


    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de hospedaje inválido.'
            ], 400);
        }

        $hospedaje = HospedajesModel::find($id);

        if (!$hospedaje) {
            return $this->json($response, [
                'error' => 'Hospedaje no encontrado.'
            ], 404);
        }

        $tieneHabitaciones = $eloquent->table('habitaciones')
            ->where('id_hospedaje', $id)
            ->exists();

        if ($tieneHabitaciones) {
            return $this->json($response, [
                'error' => 'No se puede eliminar el hospedaje porque tiene habitaciones registradas.'
            ], 409);
        }

        try {
            $hospedaje->delete();

            return $this->json($response, [
                'mensaje' => 'Hospedaje eliminado correctamente.'
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible realizar la operación.'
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
