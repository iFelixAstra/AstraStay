<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UsuariosModel;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class UsuariosController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    // =====================================================
// CONSULTAR USUARIO PARA AUTENTICACIÓN
// =====================================================
public function findForAuth(
    Request $request,
    Response $response,
    array $args
): Response {

    $this->container->get('eloquent');

    // Verificar que la solicitud provenga de Business.
    $internalKey = $_ENV['INTERNAL_KEY'] ?? '';
    $receivedKey = $request->getHeaderLine('X-Internal-Key');

    if (
        $internalKey === ''
        || $receivedKey === ''
        || !hash_equals($internalKey, $receivedKey)
    ) {
        return $this->json($response, [
            'error' => 'No autorizado.'
        ], 403);
    }

    $correo = trim(urldecode($args['correo'] ?? ''));

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        return $this->json($response, [
            'error' => 'El correo electrónico no es válido.'
        ], 400);
    }

    $usuario = UsuariosModel::where('correo', $correo)->first();

    if (!$usuario) {
        return $this->json($response, [
            'error' => 'Usuario no encontrado.'
        ], 404);
    }

    return $this->json($response, [
        'data' => $usuario->makeVisible(['password_hash'])
    ], 200);
}



    // =====================================================
    // CONSULTAR UN USUARIO
    // =====================================================
    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de usuario inválido.'
            ], 400);
        }

        $usuario = UsuariosModel::find($id);

        if (!$usuario) {
            return $this->json($response, [
                'error' => 'Usuario no encontrado.'
            ], 404);
        }

        $usuario->makeHidden(['password_hash']);

        return $this->json($response, [
            'data' => $usuario
        ], 200);
    }

    // =====================================================
    // FILTRAR USUARIOS
    // =====================================================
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

        $query = UsuariosModel::query();

        if (!empty($params['nombre'])) {
            $query->where('nombre', 'LIKE', '%' . $params['nombre'] . '%');
        }

        if (!empty($params['apellidos'])) {
            $query->where('apellidos', 'LIKE', '%' . $params['apellidos'] . '%');
        }

        if (!empty($params['correo'])) {
            $query->where('correo', 'LIKE', '%' . $params['correo'] . '%');
        }

        if (!empty($params['rol'])) {
            $query->where('rol', $params['rol']);
        }

        if (!empty($params['estado'])) {
            $query->where('estado', $params['estado']);
        }

        $total = (clone $query)->count();

        $usuarios = $query
            ->select([
                'id_usuario',
                'nombre',
                'apellidos',
                'correo',
                'telefono',
                'rol',
                'estado',
                'created_at',
                'updated_at'
            ])
            ->orderBy('id_usuario')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return $this->json($response, [
            'data' => $usuarios,
            'total' => $total,
            'offset' => $offset,
            'limit' => $limit
        ], 200);
    }

    // =====================================================
    // REGISTRAR UN USUARIO
    // =====================================================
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
            'apellidos',
            'correo',
            'password_hash'
        ];

        foreach ($camposObligatorios as $campo) {
            if (
                !isset($data[$campo])
                || trim((string) $data[$campo]) === ''
            ) {
                return $this->json($response, [
                    'error' => "El campo {$campo} es obligatorio."
                ], 400);
            }
        }

        if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            return $this->json($response, [
                'error' => 'El correo electrónico no tiene un formato válido.'
            ], 400);
        }

        // Verificar que Business envió un hash válido.
        if (
            !is_string($data['password_hash'])
            || password_get_info($data['password_hash'])['algo'] === null
        ) {
            return $this->json($response, [
                'error' => 'El hash de la contraseña no es válido.'
            ], 400);
        }

        $rol = $data['rol'] ?? 'cliente';

        if (!in_array($rol, ['cliente', 'administrador'], true)) {
            return $this->json($response, [
                'error' => 'El rol indicado no es válido.'
            ], 400);
        }

        try {
            $usuario = UsuariosModel::create([
                'nombre' => trim($data['nombre']),
                'apellidos' => trim($data['apellidos']),
                'correo' => trim($data['correo']),
                'telefono' => $data['telefono'] ?? null,
                'password_hash' => $data['password_hash'],
                'rol' => $rol,
                'estado' => $data['estado'] ?? 'activo'
            ]);

            $usuario->makeHidden(['password_hash']);

            return $this->json($response, [
                'mensaje' => 'Usuario registrado correctamente.',
                'data' => $usuario
            ], 201);

        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return $this->json($response, [
                    'error' => 'El correo electrónico ya está registrado.'
                ], 409);
            }

            return $this->json($response, [
                'error' => 'No fue posible registrar el usuario.'
            ], 500);
        }
    }

    // =====================================================
    // ACTUALIZAR UN USUARIO
    // =====================================================
    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de usuario inválido.'
            ], 400);
        }

        $usuario = UsuariosModel::find($id);

        if (!$usuario) {
            return $this->json($response, [
                'error' => 'Usuario no encontrado.'
            ], 404);
        }

        $data = $request->getParsedBody();

        if (!is_array($data) || empty($data)) {
            return $this->json($response, [
                'error' => 'No se recibieron datos para actualizar.'
            ], 400);
        }

        if (isset($data['correo'])) {
            if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
                return $this->json($response, [
                    'error' => 'El correo electrónico no tiene un formato válido.'
                ], 400);
            }

            $correoExiste = UsuariosModel::where('correo', $data['correo'])
                ->where('id_usuario', '<>', $id)
                ->exists();

            if ($correoExiste) {
                return $this->json($response, [
                    'error' => 'El correo electrónico ya pertenece a otro usuario.'
                ], 409);
            }

            $usuario->correo = trim($data['correo']);
        }

        if (isset($data['rol'])) {
            if (!in_array($data['rol'], ['cliente', 'administrador'], true)) {
                return $this->json($response, [
                    'error' => 'El rol indicado no es válido.'
                ], 400);
            }

            $usuario->rol = $data['rol'];
        }

        if (isset($data['password']) && $data['password'] !== '') {
            if (strlen($data['password']) < 8) {
                return $this->json($response, [
                    'error' => 'La contraseña debe tener al menos 8 caracteres.'
                ], 400);
            }

            $usuario->password_hash = password_hash(
                $data['password'],
                PASSWORD_DEFAULT
            );
        }

        $campos = [
            'nombre',
            'apellidos',
            'telefono',
            'estado'
        ];

        foreach ($campos as $campo) {
            if (array_key_exists($campo, $data)) {
                $usuario->$campo = $data[$campo];
            }
        }

        try {
            $usuario->save();

            $usuario->makeHidden(['password_hash']);

            return $this->json($response, [
                'mensaje' => 'Usuario actualizado correctamente.',
                'data' => $usuario
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible actualizar el usuario.',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    // =====================================================
    // ELIMINAR UN USUARIO
    // =====================================================
    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');

        $id = filter_var($args['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            return $this->json($response, [
                'error' => 'Identificador de usuario inválido.'
            ], 400);
        }

        $usuario = UsuariosModel::find($id);

        if (!$usuario) {
            return $this->json($response, [
                'error' => 'Usuario no encontrado.'
            ], 404);
        }

        $tieneReservas = $eloquent->table('reservas_hospedaje')
            ->where('id_usuario', $id)
            ->exists();

        if ($tieneReservas) {
            return $this->json($response, [
                'error' => 'No se puede eliminar el usuario porque tiene reservas de hospedaje registradas.'
            ], 409);
        }

        try {
            $usuario->delete();

            return $this->json($response, [
                'mensaje' => 'Usuario eliminado correctamente.'
            ], 200);

        } catch (QueryException $e) {
            return $this->json($response, [
                'error' => 'No fue posible eliminar el usuario.',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    // =====================================================
    // RESPUESTA JSON
    // =====================================================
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
