
<?php

use Slim\Factory\AppFactory;
use DI\Container;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface;

require __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable('/var/www/html');
$dotenv->load();

$container = new Container();

AppFactory::setContainer($container);

$app = AppFactory::create();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/eloquent.php';

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

require_once __DIR__ . '/routes.php';

// Protección de acceso interno a la capa de datos
$app->add(function (
    Request $request,
    RequestHandlerInterface $handler
): Response {
    $internalKey = $_ENV['INTERNAL_KEY']
        ?? $_SERVER['INTERNAL_KEY']
        ?? getenv('INTERNAL_KEY')
        ?: '';

    $receivedKey = $request->getHeaderLine('X-Internal-Key');

    // Si no existe una clave configurada, se bloquea el acceso
    if ($internalKey === '') {
        $response = new \Slim\Psr7\Response();

        $response->getBody()->write(json_encode([
            'error' => 'Servicio interno no configurado.'
        ]));

        return $response
            ->withStatus(500)
            ->withHeader('Content-Type', 'application/json');
    }

    // Verifica la clave enviada por la capa de negocio
    if (
        $receivedKey === '' ||
        !hash_equals($internalKey, $receivedKey)
    ) {
        $response = new \Slim\Psr7\Response();

        $response->getBody()->write(json_encode([
            'error' => 'Acceso no autorizado.'
        ]));

        return $response
            ->withStatus(401)
            ->withHeader('Content-Type', 'application/json');
    }

    return $handler->handle($request);
});

$app->run();
