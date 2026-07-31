<?php

return [
    'default' => env('DB_DATABASE', 'pgsql'),
    'connections' => [
        'pgsql' => [
            'driver' => 'pgsql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', 5432),
            'database' => env('DB_DATABASE', 'voyage_ai'),
            'username' => env('DB_USERNAME', 'voyage'),
            'password' => env('DB_PASSWORD', ''),
            'prefix' => '',
            'timezone' => 'UTC',
            'charset' => 'utf8',
        ],
    ],
];