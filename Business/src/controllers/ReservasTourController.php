<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\ReservasTourValidator;

class ReservasTourController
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

            $upstream = $dataService->get(
                'reservas-tour/' . rawurlencode($args['id'])
            );

            $resultado = json_decode((string) $upstream->getBody(), true);

            if ($upstream->getStatusCode() !== 200) {
                return $this->json(
                    $response,
                    is_array($resultado) ? $resultado : [],
                    $upstream->getStatusCode()
                );
            }

            $reserva = $resultado['data'] ?? null;

            if (!is_array($reserva)) {
                return $this->json($response, [
                    'error' => 'Respuesta no válida del servicio de datos.'
                ], 502);
            }

            // Los administradores pueden consultar cualquier reserva.
            if ($this->esCliente($request)) {
                $propiedad = $this->comprobarPropiedad(
                    $dataService,
                    (int) $reserva['id_reserva_hospedaje']
                );

                if ($propiedad['status'] !== 200) {
                    return $this->json(
                        $response,
                        $propiedad['data'],
                        $propiedad['status']
                    );
                }

                $token = $request->getAttribute('token');

                if (
                    (int) ($propiedad['data']['id_usuario'] ?? 0)
                    !== (int) ($token['sub'] ?? 0)
                ) {
                    return $this->sinPermisos($response);
                }
            }

            return $this->json(
                $response,
                $resultado,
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
        if (!$this->tienePermisos($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $params = $request->getQueryParams();

            // El cliente solo puede consultar sus propias reservas.
            if ($this->esCliente($request)) {
                $token = $request->getAttribute('token');
                $params['id_usuario'] = (int) $token['sub'];
            }

            $path = 'reservas-tour/filter/'
                . rawurlencode($args['offset'])
                . '/'
                . rawurlencode($args['limit']);

            $upstream = $dataService->get($path, $params);

            $response->getBody()->write((string) $upstream->getBody());

            return $response
                ->withHeader(
                    'Content-Type',
                    $upstream->getHeaderLine('Content-Type')
                        ?: 'application/json; charset=utf-8'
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
        if (!$this->tienePermisos($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $request->getBody()->rewind();
            $body = (string) $request->getBody();

            $data = json_decode($body, true);

            if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
                return $this->json($response, [
                    'errors' => [
                        'body' => 'Debe enviar un objeto JSON válido'
                    ]
                ], 400);
            }

            $errors = (new ReservasTourValidator())->validate($data);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            $dataService = $this->container->get(DataService::class);

            // El cliente solamente puede reservar utilizando
            // una reserva de hospedaje de su propiedad.
            if ($this->esCliente($request)) {
                $propiedad = $this->comprobarPropiedad(
                    $dataService,
                    (int) $data['id_reserva_hospedaje']
                );

                if ($propiedad['status'] !== 200) {
                    return $this->json(
                        $response,
                        $propiedad['data'],
                        $propiedad['status']
                    );
                }

                $token = $request->getAttribute('token');

                if (
                    (int) ($propiedad['data']['id_usuario'] ?? 0)
                    !== (int) ($token['sub'] ?? 0)
                ) {
                    return $this->sinPermisos($response);
                }
            }

            // El precio y el estado son responsabilidad de Data.
            unset($data['precio_total'], $data['estado']);

            $upstream = $dataService->post(
                'reservas-tour',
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
                'error' => 'No se pudo registrar la reserva de tour'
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
                        'body' => 'Debe enviar un objeto JSON válido'
                    ]
                ], 400);
            }

            if ($data === []) {
                return $this->json($response, [
                    'error' => 'No se recibieron datos para actualizar.'
                ], 400);
            }

            $errors = (new ReservasTourValidator())->validate($data, true);

            if ($errors !== []) {
                return $this->json($response, [
                    'errors' => $errors
                ], 422);
            }

            if (
                array_key_exists('estado', $data) ||
                array_key_exists('precio_total', $data)
            ) {
                return $this->json($response, [
                    'error' => 'El estado y el precio total no pueden modificarse directamente.'
                ], 400);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->put(
                'reservas-tour/' . rawurlencode($args['id']),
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
                'error' => 'No se pudo actualizar la reserva de tour'
            ], 502);
        }
    }

    public function cancelar(Request $request, Response $response, array $args): Response
    {
        if (!$this->tienePermisos($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            // El administrador puede cancelar cualquier reserva.
            // El cliente únicamente las que le pertenecen.
            if ($this->esCliente($request)) {
                $upstreamReserva = $dataService->get(
                    'reservas-tour/' . rawurlencode($args['id'])
                );

                $resultado = json_decode(
                    (string) $upstreamReserva->getBody(),
                    true
                );

                if ($upstreamReserva->getStatusCode() !== 200) {
                    return $this->json(
                        $response,
                        is_array($resultado) ? $resultado : [],
                        $upstreamReserva->getStatusCode()
                    );
                }

                $reserva = $resultado['data'] ?? null;

                if (!is_array($reserva)) {
                    return $this->json($response, [
                        'error' => 'Respuesta no válida del servicio de datos.'
                    ], 502);
                }

                $propiedad = $this->comprobarPropiedad(
                    $dataService,
                    (int) $reserva['id_reserva_hospedaje']
                );

                if ($propiedad['status'] !== 200) {
                    return $this->json(
                        $response,
                        $propiedad['data'],
                        $propiedad['status']
                    );
                }

                $token = $request->getAttribute('token');

                if (
                    (int) ($propiedad['data']['id_usuario'] ?? 0)
                    !== (int) ($token['sub'] ?? 0)
                ) {
                    return $this->sinPermisos($response);
                }
            }

            $upstream = $dataService->patch(
                'reservas-tour/' . rawurlencode($args['id']) . '/cancelar'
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
                'error' => 'No se pudo cancelar la reserva de tour'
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
                'reservas-tour/' . rawurlencode($args['id'])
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
                'error' => 'No se pudo eliminar la reserva de tour'
            ], 502);
        }
    }

    /**
     * Consulta una reserva de hospedaje y devuelve sus datos.
     */
    private function comprobarPropiedad(
        DataService $dataService,
        int $idReservaHospedaje
    ): array {
        $upstream = $dataService->get(
            'reservas-hospedaje/' . $idReservaHospedaje
        );

        $resultado = json_decode((string) $upstream->getBody(), true);

        if ($upstream->getStatusCode() !== 200) {
            return [
                'status' => $upstream->getStatusCode(),
                'data' => is_array($resultado) ? $resultado : [
                    'error' => 'No se pudo consultar la reserva de hospedaje.'
                ]
            ];
        }

        $reserva = $resultado['data'] ?? null;

        if (!is_array($reserva)) {
            return [
                'status' => 502,
                'data' => [
                    'error' => 'Respuesta no válida del servicio de datos.'
                ]
            ];
        }

        return [
            'status' => 200,
            'data' => $reserva
        ];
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

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(
            json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )
        );

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
