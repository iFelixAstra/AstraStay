<?php

declare(strict_types=1);

namespace App\Tests\Services;

use App\Services\DataService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class DataServiceTest extends TestCase
{
    private function crearServicio(array $respuestas, array &$historial): DataService
    {
        $mock = new MockHandler($respuestas);

        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($historial));

        $client = new Client([
            'base_uri' => 'http://data.test/',
            'handler' => $stack
        ]);

        $config = (object) [
            'api_data' => 'http://data.test',
            'timeout' => 5
        ];

        return new DataService($config, $client);
    }

    public function testGetRealizaSolicitudConParametros(): void
    {
        $historial = [];

        $servicio = $this->crearServicio([
            new Response(200, [], '{"mensaje":"Correcto"}')
        ], $historial);

        $respuesta = $servicio->get('/usuarios', [
            'pagina' => 2,
            'limite' => 10
        ]);

        parse_str($historial[0]['request']->getUri()->getQuery(), $parametros);

        $this->assertSame(200, $respuesta->getStatusCode());
        $this->assertSame('GET', $historial[0]['request']->getMethod());
        $this->assertSame('/usuarios', $historial[0]['request']->getUri()->getPath());
        $this->assertSame('2', $parametros['pagina']);
        $this->assertSame('10', $parametros['limite']);
    }

    public function testPostEnviaCuerpoJson(): void
    {
        $historial = [];

        $servicio = $this->crearServicio([
            new Response(201, [], '{"mensaje":"Creado"}')
        ], $historial);

        $body = '{"nombre":"Felix"}';

        $respuesta = $servicio->post('/usuarios', $body);

        $this->assertSame(201, $respuesta->getStatusCode());
        $this->assertSame('POST', $historial[0]['request']->getMethod());
        $this->assertSame($body, (string) $historial[0]['request']->getBody());
        $this->assertSame(
            'application/json',
            $historial[0]['request']->getHeaderLine('Content-Type')
        );
    }

    public function testPutActualizaRecurso(): void
    {
        $historial = [];

        $servicio = $this->crearServicio([
            new Response(200, [], '{"mensaje":"Actualizado"}')
        ], $historial);

        $body = '{"nombre":"Nuevo nombre"}';

        $respuesta = $servicio->put('/usuarios/1', $body);

        $this->assertSame(200, $respuesta->getStatusCode());
        $this->assertSame('PUT', $historial[0]['request']->getMethod());
        $this->assertSame($body, (string) $historial[0]['request']->getBody());
        $this->assertSame(
            'application/json',
            $historial[0]['request']->getHeaderLine('Content-Type')
        );
    }

    public function testPatchActualizaParcialmenteRecurso(): void
    {
        $historial = [];

        $servicio = $this->crearServicio([
            new Response(200, [], '{"mensaje":"Actualizado parcialmente"}')
        ], $historial);

        $body = '{"estado":"inactivo"}';

        $respuesta = $servicio->patch('/usuarios/1', $body);

        $this->assertSame(200, $respuesta->getStatusCode());
        $this->assertSame('PATCH', $historial[0]['request']->getMethod());
        $this->assertSame($body, (string) $historial[0]['request']->getBody());
        $this->assertSame(
            'application/json',
            $historial[0]['request']->getHeaderLine('Content-Type')
        );
    }

    public function testDeleteEliminaRecurso(): void
    {
        $historial = [];

        $servicio = $this->crearServicio([
            new Response(200, [], '{"mensaje":"Eliminado"}')
        ], $historial);

        $respuesta = $servicio->delete('/usuarios/1');

        $this->assertSame(200, $respuesta->getStatusCode());
        $this->assertSame('DELETE', $historial[0]['request']->getMethod());
        $this->assertSame('/usuarios/1', $historial[0]['request']->getUri()->getPath());
    }
}
