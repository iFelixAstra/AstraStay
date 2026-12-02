<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use App\Validators\HospedajesValidator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

class HospedajesController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        if (!$this->tienePermisos($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $esAdministrador = $this->esAdministrador($request);

            $path = isset($args['id'])
                ? 'hospedajes/' . rawurlencode($args['id'])
                : 'hospedajes';

            $upstream = $dataService->get($path);

            $contenido = (string) $upstream->getBody();

            if ($upstream->getStatusCode() !== 200) {
                $response->getBody()->write($contenido);

                return $response
                    ->withHeader(
                        'Content-Type',
                        $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8'
                    )
                    ->withStatus($upstream->getStatusCode());
            }

            if (!$esAdministrador) {
                $resultado = json_decode($contenido, true);

                if (
                    !is_array($resultado)
                    || !isset($resultado['data'])
                ) {
                    return $this->json($response, [
                        'error' => 'Respuesta no válida del servicio de datos.'
                    ], 502);
                }

                if (isset($args['id'])) {
                    if (($resultado['data']['estado'] ?? '') !== 'activo') {
                        return $this->json($response, [
                            'error' => 'Hospedaje no encontrado.'
                        ], 404);
                    }
                } else {
                    $resultado['data'] = array_values(array_filter(
                        $resultado['data'],
                        fn($hospedaje) =>
                            ($hospedaje['estado'] ?? '') === 'activo'
                    ));
                }

                return $this->json($response, $resultado, 200);
            }

            $response->getBody()->write($contenido);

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
        if (!$this->tienePermisos($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $path = 'hospedajes/filter/'
                . rawurlencode($args['offset'])
                . '/'
                . rawurlencode($args['limit']);

            $params = $request->getQueryParams();

            if (!$this->esAdministrador($request)) {
                $params['estado'] = 'activo';
            }

            $upstream = $dataService->get($path, $params);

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

            $errors = (new HospedajesValidator())->validate($data);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->post(
                'hospedajes',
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
                'error' => 'No se pudo registrar el hospedaje.'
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

            $errors = (new HospedajesValidator())->validate($data, true);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->put(
                'hospedajes/' . rawurlencode($args['id']),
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
                'error' => 'No se pudo actualizar el hospedaje.'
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
                'hospedajes/' . rawurlencode($args['id'])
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
                'error' => 'No se pudo eliminar el hospedaje.'
            ], 502);
        }
    }

    private function esAdministrador(Request $request): bool
    {
        $token = $request->getAttribute('token');

        return is_array($token)
            && ($token['rol'] ?? '') === 'administrador';
    }

    private function esCliente(Request $request): bool
    {
        $token = $request->getAttribute('token');

        return is_array($token)
            && ($token['rol'] ?? '') === 'cliente';
    }

    private function tienePermisos(Request $request): bool
    {
        return $this->esAdministrador($request)
            || $this->esCliente($request);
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
