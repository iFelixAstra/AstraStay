<?php

declare(strict_types=1);

use App\Services\DataService;

$container->set('config', function () {

    return (object) [
        'api_data' => rtrim($_ENV['API_DATA'], '/'),
        'key' => $_ENV['KEY'],
        'timeout' => (float) ($_ENV['API_TIMEOUT'] ?? 5),
        'jwt_ttl' => (int) ($_ENV['JWT_TTL'] ?? 3600)
    ];
});

$container->set(DataService::class, function ($container) {

    return new DataService(
        $container->get('config')
    );
});
