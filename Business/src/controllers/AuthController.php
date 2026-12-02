<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\DataService;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

final class AuthController
{
    public function __construct(
        private ContainerInterface $container
    ) {
    }

    public function register(
        Request $request,
        Response $response,
        array $args
    ): Response {

        try {
            $request->getBody()->rewind();
            $data = json_decode(
                (string) $request->getBody(),
                true
            );

            if (!is_array($data)) {
                return $this->json($response, [
                    'error' => 'Debe enviar un objeto JSON válido.'
                ], 400);
            }

            $data = array_intersect_key($data, array_flip([
                'nombre',
                'apellidos',
                'correo',
                'telefono',
                'password'
            ]));

            $errors = (new \App\Validators\UsuariosValidator())
                ->validate($data);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            $data['password_hash'] = password_hash(
                $data['password'],
                PASSWORD_DEFAULT
            );

            unset($data['password']);

            $data['rol'] = 'cliente';
            $data['estado'] = 'activo';

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->post(
                'usuarios',
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            $resultado = json_decode(
                (string) $upstream->getBody(),
                true
            );

            return $this->json(
                $response,
                is_array($resultado) ? $resultado : [
                    'error' => 'Respuesta no válida del servicio de datos.'
                ],
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->json($response, [
                'error' => 'El servicio de datos no está disponible.'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo consultar el servicio de datos.'
            ], 502);
        }
    }

    public function login(
        Request $request,
        Response $response,
        array $args
    ): Response {

        try {
            $request->getBody()->rewind();
            $data = json_decode(
                (string) $request->getBody(),
                true
            );

            if (
                !is_array($data)
                || empty($data['correo'])
                || empty($data['password'])
            ) {
                return $this->json($response, [
                    'error' => 'El correo y la contraseña son obligatorios.'
                ], 400);
            }

            if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
                return $this->json($response, [
                    'error' => 'El correo electrónico no es válido.'
                ], 400);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->get(
                'usuarios/auth/' . rawurlencode(trim($data['correo']))
            );

            $resultado = json_decode(
                (string) $upstream->getBody(),
                true
            );

            if ($upstream->getStatusCode() === 404) {
                return $this->json($response, [
                    'error' => 'Credenciales incorrectas.'
                ], 401);
            }

            if (
                $upstream->getStatusCode() !== 200
                || !is_array($resultado)
                || !isset($resultado['data'])
            ) {
                return $this->json($response, [
                    'error' => 'No fue posible verificar las credenciales.'
                ], 502);
            }

            $usuario = $resultado['data'];

            if (
                !isset($usuario['password_hash'])
                || !password_verify(
                    $data['password'],
                    $usuario['password_hash']
                )
            ) {
                return $this->json($response, [
                    'error' => 'Credenciales incorrectas.'
                ], 401);
            }

            if (($usuario['estado'] ?? '') !== 'activo') {
                return $this->json($response, [
                    'error' => 'Esta cuenta se encuentra inactiva.'
                ], 403);
            }

            $ahora = time();
            $duracion = (int) ($_ENV['JWT_TTL'] ?? 3600);
            $clave = $_ENV['KEY'] ?? '';

            if ($clave === '') {
                return $this->json($response, [
                    'error' => 'La autenticación no está configurada.'
                ], 500);
            }

            $payload = [
                'iat' => $ahora,
                'exp' => $ahora + $duracion,
                'sub' => (string) $usuario['id_usuario'],
                'rol' => $usuario['rol'],
                'nombre' => $usuario['nombre'],
                'correo' => $usuario['correo']
            ];

            $token = JWT::encode($payload, $clave, 'HS256');

            unset($usuario['password_hash']);

            return $this->json($response, [
                'mensaje' => 'Inicio de sesión correcto.',
                'token' => $token,
                'tipo' => 'Bearer',
                'expira_en' => $duracion,
                'usuario' => $usuario
            ], 200);

        } catch (ConnectException) {
            return $this->json($response, [
                'error' => 'El servicio de datos no está disponible.'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo consultar el servicio de datos.'
            ], 502);
        }
    }

    private function json(
        Response $response,
        array $payload,
        int $status = 200
    ): Response {

        $response->getBody()->write(
            json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )
        );

        return $response
            ->withHeader(
                'Content-Type',
                'application/json; charset=utf-8'
            )
            ->withStatus($status);
    }
}
