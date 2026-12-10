<?php
// Only what differs from Laravel's default database settings: MySQL works in UTC, so the dates
// in the answers (listed_at, requested_at) come out as 2026-10-17T09:40:00+00:00 like the API documentation.
// The connection details (DB_HOST, DB_DATABASE, ...) come from the .env file.
return [
    'connections' => [
        'mysql' => [
            'driver' => 'mysql',
            'timezone' => '+00:00',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'car_dealership'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ],
    ],
];
