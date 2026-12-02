<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use App\Validators\UsuariosValidator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

class UsuariosController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $path = isset($args['id'])
                ? 'usuarios/' . rawurlencode($args['id'])
                : 'usuarios';

            $upstream = $dataService->get($path);

            $response->getBody()->write((string) $upstream->getBody());

            return $response
                ->withHeader(
                    'Content-Type',
                    $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8'
                )
                ->withStatus($upstream->getStatusCode());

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

    public function filter(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $path = 'usuarios/filter/'
                . rawurlencode($args['offset'])
                . '/'
                . rawurlencode($args['limit']);

            $upstream = $dataService->get($path, $request->getQueryParams());

            $response->getBody()->write((string) $upstream->getBody());

            return $response
                ->withHeader(
                    'Content-Type',
                    $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8'
                )
                ->withStatus($upstream->getStatusCode());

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

    public function create(Request $request, Response $response, array $args): Response
    {
        try {
            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
                return $this->json($response, [
                    'errors' => [
                        'body' => 'Debe enviar un objeto JSON válido.'
                    ]
                ], 400);
            }

            $errors = (new UsuariosValidator())->validate($data);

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

            // El registro público únicamente permite crear clientes.
            $data['rol'] = 'cliente';
            $data['estado'] = 'activo';

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->post(
                'usuarios',
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            $resultado = json_decode((string) $upstream->getBody(), true);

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
                'error' => 'No se pudo registrar el usuario.'
            ], 502);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
                return $this->json($response, [
                    'errors' => [
                        'body' => 'Debe enviar un objeto JSON válido.'
                    ]
                ], 400);
            }

            if ($data === []) {
                return $this->json($response, [
                    'error' => 'No se recibieron datos para actualizar.'
                ], 400);
            }

            $errors = (new UsuariosValidator())->validate($data, true);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            if (isset($data['password']) && $data['password'] !== '') {
                $data['password_hash'] = password_hash(
                    $data['password'],
                    PASSWORD_DEFAULT
                );
            }

            unset($data['password']);

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->put(
                'usuarios/' . rawurlencode($args['id']),
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            $resultado = json_decode((string) $upstream->getBody(), true);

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
                'error' => 'No se pudo actualizar el usuario.'
            ], 502);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->delete(
                'usuarios/' . rawurlencode($args['id'])
            );

            $resultado = json_decode((string) $upstream->getBody(), true);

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
                'error' => 'No se pudo eliminar el usuario.'
            ], 502);
        }
    }

    private function esAdministrador(Request $request): bool
    {
        $token = $request->getAttribute('token');

        return is_array($token)
            && ($token['rol'] ?? '') === 'administrador';
    }

    private function sinPermisos(Response $response): Response
    {
        return $this->json($response, [
            'error' => 'No tiene permisos para realizar esta operación.'
        ], 403);
    }

    private function json(Response $response, array $payload, int $status = 400): Response
    {
        $response->getBody()->write(
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}