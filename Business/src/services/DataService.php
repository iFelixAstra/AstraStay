<?php

declare(strict_types=1);

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Psr\Http\Message\ResponseInterface;

final class DataService
{
    private ClientInterface $client;

    public function __construct(object $config, ?ClientInterface $client = null)
{
    $headers = [
        'Accept' => 'application/json'
    ];

    $internalKey = $_ENV['INTERNAL_KEY'] ?? '';

    if ($internalKey !== '') {
        $headers['X-Internal-Key'] = $internalKey;
    }

    $this->client = $client ?? new Client([
        'base_uri' => rtrim($config->api_data, '/') . '/',
        'timeout' => $config->timeout,
        'connect_timeout' => $config->timeout,
        'http_errors' => false,
        'headers' => $headers
    ]);
}

    public function get(string $path, array $query = []): ResponseInterface
    {

        return $this->client->request(
            'GET',
            ltrim($path, '/'),
            [
                'query' => $query
            ]
        );
    }

    public function post(string $path, string $body): ResponseInterface
    {

        return $this->client->request(
            'POST',
            ltrim($path, '/'),
            [
                'body' => $body,
                'headers' => [
                    'Content-Type' => 'application/json'
                ]
            ]
        );
    }
    public function put(string $path, string $body): ResponseInterface
    {

        return $this->client->request(
            'PUT',
            ltrim($path, '/'),
            [
                'body' => $body,
                'headers' => [
                    'Content-Type' => 'application/json'
                ]
            ]
        );
    }


    public function patch(string $path, string $body = ''): ResponseInterface
    {
        return $this->client->request(
            'PATCH',
            ltrim($path, '/'),
            [
                'body' => $body,
                'headers' => [
                    'Content-Type' => 'application/json'
                ]
            ]
        );
    }


    public function delete(string $path): ResponseInterface
    {
        return $this->client->request('DELETE', ltrim($path, '/'));
    }
}
