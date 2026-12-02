<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use App\Validators\ToursValidator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

class ToursController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        try {
            $dataService = $this->container->get(DataService::class);

            $path = isset($args['id'])
                ? 'tours/' . rawurlencode($args['id'])
                : 'tours';

            $upstream = $dataService->get($path);

            $resultado = json_decode((string) $upstream->getBody(), true);

            if (
                !$this->esAdministrador($request) &&
                $upstream->getStatusCode() === 200 &&
                isset($args['id'])
            ) {
                $tour = $resultado['data'] ?? null;

                if (
                    !is_array($tour) ||
                    ($tour['estado'] ?? '') !== 'activo' ||
                    ($tour['hospedaje_estado'] ?? '') !== 'activo'
                ) {
                    return $this->json($response, [
                        'error' => 'Tour no encontrado.'
                    ], 404);
                }
            }

            return $this->json(
                $response,
                is_array($resultado) ? $resultado : [],
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->json($response, [
                'error' => 'El servicio de datos no está disponible'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo consultar el servicio de datos'
            ], 502);
        }
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        try {
            $dataService = $this->container->get(DataService::class);

            $params = $request->getQueryParams();

            if (!$this->esAdministrador($request)) {
                $params['estado'] = 'activo';
                $params['hospedaje_estado'] = 'activo';
            }

            $path = 'tours/filter/'
                . rawurlencode($args['offset'])
                . '/'
                . rawurlencode($args['limit']);

            $upstream = $dataService->get($path, $params);

            $resultado = json_decode((string) $upstream->getBody(), true);

            return $this->json(
                $response,
                is_array($resultado) ? $resultado : [],
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->json($response, [
                'error' => 'El servicio de datos no está disponible'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo consultar el servicio de datos'
            ], 502);
        }
    }

    public function create(Request $request, Response $response, array $args): Response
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
                ], 422);
            }

            $errors = (new ToursValidator())->validate($data);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->post(
                'tours',
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            return $this->json(
                $response,
                json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->json($response, [
                'error' => 'El servicio de datos no está disponible'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo consultar el servicio de datos'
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
                ], 422);
            }

            if ($data === []) {
                return $this->json($response, [
                    'error' => 'No se recibieron datos para actualizar.'
                ], 400);
            }

            $errors = (new ToursValidator())->validate($data, true);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->put(
                'tours/' . rawurlencode($args['id']),
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            return $this->json(
                $response,
                json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->json($response, [
                'error' => 'El servicio de datos no está disponible'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo consultar el servicio de datos'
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
                'tours/' . rawurlencode($args['id'])
            );

            return $this->json(
                $response,
                json_decode((string) $upstream->getBody(), true) ?? [],
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->json($response, [
                'error' => 'El servicio de datos no está disponible'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo consultar el servicio de datos'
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
        $response->getBody()->write(json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
