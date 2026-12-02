<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use App\Validators\SalidasTourValidator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

class SalidasTourController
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
                ? 'salidas-tour/' . rawurlencode($args['id'])
                : 'salidas-tour';

            $params = [];

            if (!$esAdministrador) {
                $params['estado'] = 'programada';
            }

            $upstream = $dataService->get($path, $params);
            $contenido = (string) $upstream->getBody();

            if (
                !$esAdministrador
                && isset($args['id'])
                && $upstream->getStatusCode() === 200
            ) {
                $resultado = json_decode($contenido, true);

                if (
                    !is_array($resultado)
                    || !isset($resultado['data'])
                    || !is_array($resultado['data'])
                ) {
                    return $this->json($response, [
                        'error' => 'Respuesta no válida del servicio de datos.'
                    ], 502);
                }

                if (($resultado['data']['estado'] ?? '') !== 'programada') {
                    return $this->json($response, [
                        'error' => 'Salida de tour no encontrada.'
                    ], 404);
                }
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
        if (!$this->tienePermisos($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $path = 'salidas-tour/filter/'
                . rawurlencode($args['offset'])
                . '/'
                . rawurlencode($args['limit']);

            $params = $request->getQueryParams();

            if (!$this->esAdministrador($request)) {
                $params['estado'] = 'programada';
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
                ], 400);
            }

            $errors = (new SalidasTourValidator())->validate($data);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->post(
                'salidas-tour',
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
                ], 400);
            }

            if ($data === []) {
                return $this->json($response, [
                    'error' => 'No se recibieron datos para actualizar.'
                ], 400);
            }

            $errors = (new SalidasTourValidator())->validate($data, true);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->put(
                'salidas-tour/' . rawurlencode($args['id']),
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
                'salidas-tour/' . rawurlencode($args['id'])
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
                'error' => 'El servicio de datos no está disponible'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo consultar el servicio de datos'
            ], 502);
        }
    }


    public function cancelar(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->patch(
                'salidas-tour/' . rawurlencode($args['id']) . '/cancelar'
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
                'error' => 'El servicio de datos no está disponible'
            ], 502);

        } catch (RequestException) {
            return $this->json($response, [
                'error' => 'No se pudo cancelar la salida de tour'
            ], 502);
        }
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

}