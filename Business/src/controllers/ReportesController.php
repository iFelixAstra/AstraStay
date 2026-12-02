<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;

class ReportesController
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function ingresos(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        return $this->consultarReporte(
            $request,
            $response,
            'reportes/ingresos'
        );
    }

    public function reservasHospedaje(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        return $this->consultarReporte(
            $request,
            $response,
            'reportes/reservas-hospedaje'
        );
    }

    public function rendimientoTours(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        return $this->consultarReporte(
            $request,
            $response,
            'reportes/rendimiento-tours'
        );
    }

    public function actividadUsuarios(Request $request, Response $response, array $args): Response
    {
        if (!$this->esAdministrador($request)) {
            return $this->sinPermisos($response);
        }

        return $this->consultarReporte(
            $request,
            $response,
            'reportes/actividad-usuarios'
        );
    }

    private function consultarReporte(
        Request $request,
        Response $response,
        string $path
    ): Response {
        try {
            $dataService = $this->container->get(DataService::class);

            $upstream = $dataService->get(
                $path,
                $request->getQueryParams()
            );

            $response->getBody()->write(
                (string) $upstream->getBody()
            );

            return $response
                ->withHeader(
                    'Content-Type',
                    $upstream->getHeaderLine('Content-Type')
                    ?: 'application/json; charset=utf-8'
                )
                ->withStatus($upstream->getStatusCode());

        } catch (ConnectException) {
            return $this->json(
                $response,
                ['error' => 'El servicio de datos no está disponible.'],
                502
            );

        } catch (RequestException) {
            return $this->json(
                $response,
                ['error' => 'No se pudo consultar el reporte.'],
                502
            );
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