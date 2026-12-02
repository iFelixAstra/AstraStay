<?php

declare(strict_types=1);

use DI\Container;
use Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';


$dotenv = Dotenv::createImmutable('/var/www/html');
$dotenv->load();
$container = new Container();

require __DIR__ . '/../src/App/config.php';
require __DIR__ . '/../src/App/eloquent.php';

$capsule = $container->get('eloquent');
$connection = $capsule->getConnection();

try {
    $resultados = $connection->transaction(function () use ($connection): array {

        $connection->statement("SET time_zone = '-06:00'");

        $salidasFinalizadas = $connection
            ->table('salidas_tour')
            ->where('estado', 'programada')
            ->where('fecha_hora_fin', '<=', $connection->raw('NOW()'))
            ->update([
                'estado' => 'finalizada'
            ]);


        $reservasTourCompletadas = $connection
            ->table('reservas_tour')
            ->where('estado', 'reservada')
            ->whereIn('id_salida', function ($query) use ($connection) {
                $query
                    ->select('id_salida')
                    ->from('salidas_tour')
                    ->where('fecha_hora_fin', '<=', $connection->raw('NOW()'));
            })
            ->update([
                'estado' => 'completada'
            ]);


        // Finaliza reservas de hospedaje cuya fecha de salida ya pasó
        // Se utiliza < y no <= para permitir que el huesped permanezca
        // durante todo el día indicado como fecha de salida.
        $reservasHospedajeFinalizadas = $connection
            ->table('reservas_hospedaje')
            ->where('estado', 'confirmada')
            ->where('fecha_salida', '<', $connection->raw('CURDATE()'))
            ->update([
                'estado' => 'finalizada'
            ]);

        return [
            'salidas_tour' => $salidasFinalizadas,
            'reservas_tour' => $reservasTourCompletadas,
            'reservas_hospedaje' => $reservasHospedajeFinalizadas
        ];
    });

    echo '[' . date('Y-m-d H:i:s') . '] Finalización automática: '
        . json_encode($resultados, JSON_UNESCAPED_UNICODE)
        . PHP_EOL;

} catch (Throwable $e) {
    fwrite(
        STDERR,
        '[' . date('Y-m-d H:i:s') . '] Error al finalizar reservas: '
        . $e->getMessage()
        . PHP_EOL
    );

    exit(1);
}
