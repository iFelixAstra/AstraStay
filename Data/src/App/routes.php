<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use App\Controllers\HabitacionesController;
use App\Controllers\HospedajesController;
use App\Controllers\ReservasHospedajeController;
use App\Controllers\ReservasTourController;
use App\Controllers\SalidasTourController;
use App\Controllers\ToursController;
use App\Controllers\UsuariosController;
use App\Controllers\ReportesController;

$app->get('/', function (Request $request, Response $response, array $args) {
    $response->getBody()->write("Hola Slim");
    return $response;
});

$app->get('/hello/{name}', function (Request $request, Response $response, array $args) {
    $name = $args['name'];
    $response->getBody()->write("Hello, $name");
    return $response;
});


$app->group('/api', function (RouteCollectorProxy $api) {

    $api->group('/habitaciones', function (RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', HabitacionesController::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', HabitacionesController::class . ':filter');
        $endpoint->post('', HabitacionesController::class . ':create');
        $endpoint->put('/{id}', HabitacionesController::class . ':update');
        $endpoint->delete('/{id}', HabitacionesController::class . ':delete');
    });

    $api->group('/hospedajes', function (RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', HospedajesController::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', HospedajesController::class . ':filter');
        $endpoint->post('', HospedajesController::class . ':create');
        $endpoint->put('/{id}', HospedajesController::class . ':update');
        $endpoint->delete('/{id}', HospedajesController::class . ':delete');

    });

    $api->group('/reservas-hospedaje', function (RouteCollectorProxy $endpoint) {
        $endpoint->get('/disponibles', ReservasHospedajeController::class . ':disponibles');
        $endpoint->get('[/{id}]', ReservasHospedajeController::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', ReservasHospedajeController::class . ':filter');
        $endpoint->post('', ReservasHospedajeController::class . ':create');
        $endpoint->put('/{id}', ReservasHospedajeController::class . ':update');
        $endpoint->delete('/{id}', ReservasHospedajeController::class . ':delete');
        $endpoint->patch('/{id}/cancelar', ReservasHospedajeController::class . ':cancelar');
    });

    $api->group('/reservas-tour', function (RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', ReservasTourController::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', ReservasTourController::class . ':filter');
        $endpoint->post('', ReservasTourController::class . ':create');
        $endpoint->put('/{id}', ReservasTourController::class . ':update');
        $endpoint->delete('/{id}', ReservasTourController::class . ':delete');
        $endpoint->patch('/{id}/cancelar', ReservasTourController::class . ':cancelar');
    });



    $api->group('/salidas-tour', function (RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', SalidasTourController::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', SalidasTourController::class . ':filter');
        $endpoint->post('', SalidasTourController::class . ':create');
        $endpoint->put('/{id}', SalidasTourController::class . ':update');
        $endpoint->delete('/{id}', SalidasTourController::class . ':delete');
        $endpoint->patch('/{id}/cancelar', SalidasTourController::class . ':cancelar');

    });

    $api->group('/tours', function (RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', ToursController::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', ToursController::class . ':filter');
        $endpoint->post('', ToursController::class . ':create');
        $endpoint->put('/{id}', ToursController::class . ':update');
        $endpoint->delete('/{id}', ToursController::class . ':delete');

    });


    $api->group('/usuarios', function (RouteCollectorProxy $endpoint) {
        $endpoint->get('/auth/{correo}', UsuariosController::class . ':findForAuth');
        $endpoint->get('[/{id}]', UsuariosController::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', UsuariosController::class . ':filter');
        $endpoint->post('', UsuariosController::class . ':create');
        $endpoint->put('/{id}', UsuariosController::class . ':update');
        $endpoint->delete('/{id}', UsuariosController::class . ':delete');
    });

    $api->group('/reportes', function (RouteCollectorProxy $endpoint) {
        $endpoint->get('/ingresos', ReportesController::class . ':ingresos');
        $endpoint->get('/reservas-hospedaje', ReportesController::class . ':reservasHospedaje');
        $endpoint->get('/rendimiento-tours', ReportesController::class . ':rendimientoTours');
        $endpoint->get('/actividad-usuarios', ReportesController::class . ':actividadUsuarios');
    });

});
