<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\ReservasHospedajeValidator;

class ReservasHospedajeController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        try {
            $administrador = $this->esAdministrador($request);
            $cliente = $this->esCliente($request);

            if (!$administrador && !$cliente) {
                return $this->sinPermisos($response);
            }

            if (!isset($args['id']) && !$administrador) {
                return $this->sinPermisos($response);
            }

            $dataService = $this->container->get(DataService::class);

            $path = isset($args['id'])
                ? 'reservas-hospedaje/' . rawurlencode($args['id'])
                : 'reservas-hospedaje';

            $upstream = $dataService->get($path);

            $status = $upstream->getStatusCode();
            $body = (string) $upstream->getBody();

            if ($status >= 400) {
                return $this->respuestaUpstream($response, $body, $status);
            }

            // El cliente solo puede consultar sus propias reservas
            if ($cliente) {
                $payload = json_decode($body, true);
                $reserva = $this->extraerReserva($payload);

                if (
                    !is_array($reserva)
                    || !isset($reserva['id_usuario'])
                ) {
                    return $this->json(
                        $response,
                        ['error' => 'No se pudo verificar la propiedad de la reserva.'],
                        502
                    );
                }

                if (
                    (int) $reserva['id_usuario']
                    !== $this->obtenerIdUsuario($request)
                ) {
                    return $this->sinPermisos($response);
                }
            }

            return $this->respuestaUpstream($response, $body, $status);

        } catch (ConnectException) {
            return $this->servicioNoDisponible($response);
        } catch (RequestException $e) {
            return $this->errorSolicitud($response, $e);
        }
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        try {
            $administrador = $this->esAdministrador($request);
            $cliente = $this->esCliente($request);

            if (!$administrador && !$cliente) {
                return $this->sinPermisos($response);
            }

            $dataService = $this->container->get(DataService::class);

            $params = $request->getQueryParams();

            // El cliente nunca puede consultar reservas de otro usuario
            if ($cliente) {
                $idUsuario = $this->obtenerIdUsuario($request);

                if ($idUsuario === null) {
                    return $this->sinPermisos($response);
                }

                $params['id_usuario'] = $idUsuario;
            }

            $path = 'reservas-hospedaje/filter/'
                . rawurlencode($args['offset'])
                . '/'
                . rawurlencode($args['limit']);

            $upstream = $dataService->get($path, $params);

            return $this->respuestaUpstream(
                $response,
                (string) $upstream->getBody(),
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->servicioNoDisponible($response);
        } catch (RequestException $e) {
            return $this->errorSolicitud($response, $e);
        }
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        try {
            $administrador = $this->esAdministrador($request);
            $cliente = $this->esCliente($request);

            if (!$administrador && !$cliente) {
                return $this->sinPermisos($response);
            }

            $data = $this->obtenerBodyJson($request);

            if ($data === null) {
                return $this->json(
                    $response,
                    ['errors' => ['body' => 'Debe enviar un objeto JSON válido']],
                    400
                );
            }

            // El cliente siempre crea la reserva a su propio nombre
            if ($cliente) {
                $idUsuario = $this->obtenerIdUsuario($request);

                if ($idUsuario === null) {
                    return $this->sinPermisos($response);
                }

                $data['id_usuario'] = $idUsuario;
            }

            unset($data['estado']);

            $errors = (new ReservasHospedajeValidator())->validate($data);

            if ($errors !== []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->post(
                'reservas-hospedaje',
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            return $this->respuestaUpstream(
                $response,
                (string) $upstream->getBody(),
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->servicioNoDisponible($response);
        } catch (RequestException $e) {
            return $this->errorSolicitud($response, $e);
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        // Solo administradores pueden actualizar reservas
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $data = $this->obtenerBodyJson($request);

            if ($data === null) {
                return $this->json(
                    $response,
                    ['errors' => ['body' => 'Debe enviar un objeto JSON válido']],
                    400
                );
            }

            if ($data === []) {
                return $this->json(
                    $response,
                    ['error' => 'No se recibieron datos para actualizar.'],
                    400
                );
            }

            $errors = (new ReservasHospedajeValidator())->validate($data, true);

            if ($errors !== []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->put(
                'reservas-hospedaje/' . rawurlencode($args['id']),
                json_encode($data, JSON_THROW_ON_ERROR)
            );

            return $this->respuestaUpstream(
                $response,
                (string) $upstream->getBody(),
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->servicioNoDisponible($response);
        } catch (RequestException $e) {
            return $this->errorSolicitud($response, $e);
        }
    }

    public function cancelar(Request $request, Response $response, array $args): Response
    {
        try {
            $administrador = $this->esAdministrador($request);
            $cliente = $this->esCliente($request);

            if (!$administrador && !$cliente) {
                return $this->sinPermisos($response);
            }

            $dataService = $this->container->get(DataService::class);

            $id = rawurlencode($args['id']);
            $consulta = $dataService->get('reservas-hospedaje/' . $id);

            $status = $consulta->getStatusCode();
            $body = (string) $consulta->getBody();

            if ($status >= 400) {
                return $this->respuestaUpstream($response, $body, $status);
            }

            $payload = json_decode($body, true);
            $reserva = $this->extraerReserva($payload);

            if (
                !is_array($reserva)
                || !isset($reserva['id_usuario'])
            ) {
                return $this->json(
                    $response,
                    ['error' => 'No se pudo verificar la reserva.'],
                    502
                );
            }

            if (
                $cliente
                && (int) $reserva['id_usuario']
                !== $this->obtenerIdUsuario($request)
            ) {
                return $this->sinPermisos($response);
            }

            if (($reserva['estado'] ?? '') !== 'confirmada') {
                return $this->json(
                    $response,
                    ['error' => 'Solo se pueden cancelar reservas confirmadas.'],
                    409
                );
            }

            $upstream = $dataService->patch(
                'reservas-hospedaje/' . $id . '/cancelar'
            );

            return $this->respuestaUpstream(
                $response,
                (string) $upstream->getBody(),
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->servicioNoDisponible($response);
        } catch (RequestException $e) {
            return $this->errorSolicitud($response, $e);
        }
    }


    public function delete(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $dataService = $this->container->get(DataService::class);

            $id = rawurlencode($args['id']);

            $consulta = $dataService->get('reservas-hospedaje/' . $id);

            $status = $consulta->getStatusCode();
            $body = (string) $consulta->getBody();

            if ($status >= 400) {
                return $this->respuestaUpstream($response, $body, $status);
            }

            $payload = json_decode($body, true);
            $reserva = $this->extraerReserva($payload);

            if (!is_array($reserva)) {
                return $this->json(
                    $response,
                    ['error' => 'No se pudo verificar la reserva.'],
                    502
                );
            }

            if (($reserva['estado'] ?? '') !== 'cancelada') {
                return $this->json(
                    $response,
                    ['error' => 'Solo se pueden eliminar reservas canceladas.'],
                    409
                );
            }

            $upstream = $dataService->delete('reservas-hospedaje/' . $id);

            return $this->respuestaUpstream(
                $response,
                (string) $upstream->getBody(),
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->servicioNoDisponible($response);
        } catch (RequestException $e) {
            return $this->errorSolicitud($response, $e);
        }
    }


    public function disponibles(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request) && !$this->esCliente($request)) {
            return $this->sinPermisos($response);
        }

        try {
            $params = $request->getQueryParams();

            $idHospedaje = filter_var(
                $params['id_hospedaje'] ?? null,
                FILTER_VALIDATE_INT
            );

            $cantidad = filter_var(
                $params['cantidad_personas'] ?? null,
                FILTER_VALIDATE_INT
            );

            $fechaEntrada = $params['fecha_entrada'] ?? null;
            $fechaSalida = $params['fecha_salida'] ?? null;

            if (
                $idHospedaje === false || $idHospedaje === null || $idHospedaje < 1
            ) {
                return $this->json($response, [
                    'error' => 'Debe indicar un hospedaje válido.'
                ], 422);
            }

            if ($cantidad === false || $cantidad === null || $cantidad < 1) {
                return $this->json($response, [
                    'error' => 'La cantidad de personas debe ser un entero mayor que cero.'
                ], 422);
            }

            if (
                !$this->fechaValida($fechaEntrada) ||
                !$this->fechaValida($fechaSalida)
            ) {
                return $this->json($response, [
                    'error' => 'Las fechas deben tener el formato YYYY-MM-DD y ser válidas.'
                ], 422);
            }

            if ($fechaSalida <= $fechaEntrada) {
                return $this->json($response, [
                    'error' => 'La fecha de salida debe ser posterior a la fecha de entrada.'
                ], 422);
            }

            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->get(
                'reservas-hospedaje/disponibles',
                [
                    'id_hospedaje' => $idHospedaje,
                    'fecha_entrada' => $fechaEntrada,
                    'fecha_salida' => $fechaSalida,
                    'cantidad_personas' => $cantidad
                ]
            );

            return $this->respuestaUpstream(
                $response,
                (string) $upstream->getBody(),
                $upstream->getStatusCode()
            );

        } catch (ConnectException) {
            return $this->servicioNoDisponible($response);
        } catch (RequestException $e) {
            return $this->errorSolicitud($response, $e);
        }
    }

    private function fechaValida(mixed $fecha): bool
    {
        if (!is_string($fecha)) {
            return false;
        }

        $resultado = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        return $resultado !== false
            && $resultado->format('Y-m-d') === $fecha;
    }



    private function obtenerBodyJson(Request $request): ?array
    {
        $request->getBody()->rewind();

        $data = json_decode((string) $request->getBody(), true);

        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        return $data;
    }

    private function extraerReserva(mixed $payload): ?array
    {
        if (!is_array($payload)) {
            return null;
        }

        if (isset($payload['data']) && is_array($payload['data'])) {
            return $payload['data'];
        }

        return $payload;
    }

    private function respuestaUpstream(
        Response $response,
        string $body,
        int $status
    ): Response {
        $response->getBody()->write($body);

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }

    private function servicioNoDisponible(Response $response): Response
    {
        return $this->json(
            $response,
            ['error' => 'El servicio de datos no está disponible'],
            502
        );
    }

    private function errorSolicitud(
        Response $response,
        RequestException $e
    ): Response {
        $upstream = $e->getResponse();

        if ($upstream !== null) {
            return $this->respuestaUpstream(
                $response,
                (string) $upstream->getBody(),
                $upstream->getStatusCode()
            );
        }

        return $this->json(
            $response,
            ['error' => 'No se pudo consultar el servicio de datos'],
            502
        );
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

    private function sinPermisos(Response $response): Response
    {
        return $this->json(
            $response,
            ['error' => 'No tiene permisos para realizar esta operación.'],
            403
        );
    }

    private function obtenerIdUsuario(Request $request): ?int
    {
        $token = $request->getAttribute('token');

        if (
            !is_array($token)
            || !isset($token['sub'])
            || !is_numeric($token['sub'])
        ) {
            return null;
        }

        return (int) $token['sub'];
    }

    private function json(
        Response $response,
        array $payload,
        int $status
    ): Response {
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
