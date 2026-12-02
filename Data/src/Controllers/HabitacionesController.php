<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\HabitacionesModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class HabitacionesController
{

    public function __construct(private ContainerInterface $container)
    {

    }


    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $query = HabitacionesModel::query()
            ->join(
                'hospedajes',
                'habitaciones.id_hospedaje',
                '=',
                'hospedajes.id_hospedaje'
            )
            ->select([
                'habitaciones.id_habitacion',
                'habitaciones.id_hospedaje',
                'hospedajes.nombre as hospedaje',
                'habitaciones.numero',
                'habitaciones.tipo',
                'habitaciones.descripcion',
                'habitaciones.capacidad',
                'habitaciones.precio_noche',
                'habitaciones.estado'
            ]);

        if (isset($args['id'])) {
            $id = filter_var($args['id'], FILTER_VALIDATE_INT);

            if ($id === false || $id < 1) {
                return $this->json($response, [
                    'error' => 'El identificador debe ser un entero positivo.'
                ], 422);
            }

            $habitacion = $query
                ->where('habitaciones.id_habitacion', $id)
                ->first();

            if ($habitacion === null) {
                return $this->json($response, [
                    'error' => 'Habitación no encontrada.'
                ], 404);
            }

            return $this->json($response, [
                'data' => $habitacion->toArray()
            ], 200);
        }

        $habitaciones = $query
            ->orderBy('habitaciones.id_habitacion')
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $habitaciones
        ], 200);
    }



    public function filter(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);

        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json($response, [
                'error' => 'El offset debe ser mayor o igual a 0 y el límite debe estar entre 1 y 100.'
            ], 422);
        }

        $params = $request->getQueryParams();

        $numero = trim((string) ($params['numero'] ?? ''));
        $tipo = trim((string) ($params['tipo'] ?? ''));
        $estado = trim((string) ($params['estado'] ?? ''));
        $idHospedaje = trim((string) ($params['id_hospedaje'] ?? ''));

        $query = HabitacionesModel::query()
            ->join(
                'hospedajes',
                'habitaciones.id_hospedaje',
                '=',
                'hospedajes.id_hospedaje'
            )
            ->select([
                'habitaciones.id_habitacion',
                'habitaciones.id_hospedaje',
                'hospedajes.nombre as hospedaje',
                'habitaciones.numero',
                'habitaciones.tipo',
                'habitaciones.descripcion',
                'habitaciones.capacidad',
                'habitaciones.precio_noche',
                'habitaciones.estado'
            ]);

        if ($numero !== '') {
            $query->where('habitaciones.numero', 'like', "%{$numero}%");
        }

        if ($tipo !== '') {
            $query->where('habitaciones.tipo', 'like', "%{$tipo}%");
        }

        if ($estado !== '') {
            $query->where('habitaciones.estado', $estado);
        }

        if ($idHospedaje !== '') {
            $idHospedaje = filter_var($idHospedaje, FILTER_VALIDATE_INT);

            if ($idHospedaje === false || $idHospedaje < 1) {
                return $this->json($response, [
                    'error' => 'El identificador del hospedaje debe ser un entero positivo.'
                ], 422);
            }

            $query->where('habitaciones.id_hospedaje', $idHospedaje);
        }

        $total = (clone $query)->count('habitaciones.id_habitacion');

        $habitaciones = $query
            ->orderBy('habitaciones.id_habitacion')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $habitaciones,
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
        $data = is_array($data) ? $data : [];

        $errors = [];

        $idHospedaje = filter_var($data['id_hospedaje'] ?? null, FILTER_VALIDATE_INT);
        $numero = trim((string) ($data['numero'] ?? ''));
        $tipo = trim((string) ($data['tipo'] ?? ''));
        $descripcion = isset($data['descripcion']) ? trim((string) $data['descripcion']) : null;
        $capacidad = filter_var($data['capacidad'] ?? null, FILTER_VALIDATE_INT);
        $precioNoche = $data['precio_noche'] ?? null;
        $estado = trim((string) ($data['estado'] ?? 'disponible'));

        if ($idHospedaje === false || $idHospedaje === null || $idHospedaje < 1) {
            $errors['id_hospedaje'] = 'Debe indicar un hospedaje válido.';
        }

        if ($numero === '' || mb_strlen($numero) > 30) {
            $errors['numero'] = 'Es obligatorio y debe tener máximo 30 caracteres.';
        }

        if ($tipo === '' || mb_strlen($tipo) > 50) {
            $errors['tipo'] = 'Es obligatorio y debe tener máximo 50 caracteres.';
        }

        if ($descripcion !== null && mb_strlen($descripcion) > 500) {
            $errors['descripcion'] = 'Debe tener máximo 500 caracteres.';
        }

        if ($capacidad === false || $capacidad === null || $capacidad < 1) {
            $errors['capacidad'] = 'Debe ser un número entero mayor que cero.';
        }

        if (!is_numeric($precioNoche) || (float) $precioNoche < 0) {
            $errors['precio_noche'] = 'Debe ser un precio numérico mayor o igual a cero.';
        }

        if (!in_array($estado, ['disponible', 'mantenimiento'], true)) {
            $errors['estado'] = 'El estado debe ser disponible o mantenimiento.';
        }

        if ($errors !== []) {
            return $this->json($response, [
                'errors' => $errors
            ], 422);
        }

        try {
            $eloquent = $this->container->get('eloquent');

            $hospedajeExiste = $eloquent->table('hospedajes')
                ->where('id_hospedaje', $idHospedaje)
                ->exists();

            if (!$hospedajeExiste) {
                return $this->json($response, [
                    'error' => 'El hospedaje indicado no existe.'
                ], 404);
            }

            $habitacion = HabitacionesModel::create([
                'id_hospedaje' => $idHospedaje,
                'numero' => $numero,
                'tipo' => $tipo,
                'descripcion' => $descripcion,
                'capacidad' => $capacidad,
                'precio_noche' => $precioNoche,
                'estado' => $estado
            ]);

        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, [
                    'error' => 'Ya existe una habitación con ese número en el hospedaje indicado.'
                ], 409);
            }

            throw $exception;
        }

        return $this->json($response, [
            'data' => $habitacion->toArray()
        ], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        if (!isset($args['id'])) {
            return $this->json($response, [
                'error' => 'Debe indicar el identificador de la habitación.'
            ], 400);
        }

        $id = filter_var($args['id'], FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            return $this->json($response, [
                'error' => 'El identificador debe ser un entero positivo.'
            ], 422);
        }

        $habitacion = HabitacionesModel::find($id);

        if ($habitacion === null) {
            return $this->json($response, [
                'error' => 'Habitación no encontrada.'
            ], 404);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        if (isset($data['id_hospedaje'])) {
            $idHospedaje = filter_var($data['id_hospedaje'], FILTER_VALIDATE_INT);

            if ($idHospedaje === false || $idHospedaje < 1) {
                return $this->json($response, [
                    'error' => 'El identificador del hospedaje debe ser válido.'
                ], 422);
            }

            $existe = $this->container->get('eloquent')->table('hospedajes')
                ->where('id_hospedaje', $idHospedaje)
                ->exists();

            if (!$existe) {
                return $this->json($response, [
                    'error' => 'El hospedaje indicado no existe.'
                ], 404);
            }

            $habitacion->id_hospedaje = $idHospedaje;
        }

        if (isset($data['numero'])) {
            $numero = trim((string) $data['numero']);

            if ($numero === '' || mb_strlen($numero) > 30) {
                return $this->json($response, [
                    'error' => 'Número de habitación inválido.'
                ], 422);
            }

            $habitacion->numero = $numero;
        }

        if (isset($data['tipo'])) {
            $tipo = trim((string) $data['tipo']);

            if ($tipo === '' || mb_strlen($tipo) > 50) {
                return $this->json($response, [
                    'error' => 'Tipo de habitación inválido.'
                ], 422);
            }

            $habitacion->tipo = $tipo;
        }

        if (array_key_exists('descripcion', $data)) {
            $descripcion = trim((string) $data['descripcion']);

            if (mb_strlen($descripcion) > 500) {
                return $this->json($response, [
                    'error' => 'La descripción debe tener máximo 500 caracteres.'
                ], 422);
            }

            $habitacion->descripcion = $descripcion === '' ? null : $descripcion;
        }

        if (isset($data['capacidad'])) {
            $capacidad = filter_var($data['capacidad'], FILTER_VALIDATE_INT);

            if ($capacidad === false || $capacidad < 1) {
                return $this->json($response, [
                    'error' => 'La capacidad debe ser un entero mayor que cero.'
                ], 422);
            }

            $habitacion->capacidad = $capacidad;
        }

        if (isset($data['precio_noche'])) {
            if (!is_numeric($data['precio_noche']) || (float) $data['precio_noche'] < 0) {
                return $this->json($response, [
                    'error' => 'El precio por noche debe ser numérico y mayor o igual a cero.'
                ], 422);
            }

            $habitacion->precio_noche = $data['precio_noche'];
        }

        if (isset($data['estado'])) {
            $estado = trim((string) $data['estado']);

            if (!in_array($estado, ['disponible', 'mantenimiento'], true)) {
                return $this->json($response, [
                    'error' => 'El estado debe ser disponible o mantenimiento.'
                ], 422);
            }

            $habitacion->estado = $estado;
        }

        try {
            $habitacion->save();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, [
                    'error' => 'Ya existe una habitación con ese número en el hospedaje indicado.'
                ], 409);
            }

            throw $exception;
        }

        return $this->json($response, [
            'data' => $habitacion->toArray()
        ], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        if (!isset($args['id'])) {
            return $this->json($response, [
                'error' => 'Debe indicar el identificador de la habitación.'
            ], 400);
        }

        $id = filter_var($args['id'], FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            return $this->json($response, [
                'error' => 'El identificador debe ser un entero positivo.'
            ], 422);
        }

        $habitacion = HabitacionesModel::find($id);

        if ($habitacion === null) {
            return $this->json($response, [
                'error' => 'Habitación no encontrada.'
            ], 404);
        }

        $reservasCount = $eloquent->table('reservas_hospedaje')
            ->where('id_habitacion', $habitacion->id_habitacion)
            ->count();

        if ($reservasCount > 0) {
            return $this->json($response, [
                'error' => 'No se puede eliminar la habitación porque tiene reservas asociadas.'
            ], 409);
        }

        $habitacion->delete();

        return $this->json($response, [
            'message' => 'Habitación eliminada exitosamente.'
        ], 200);
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
