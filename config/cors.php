<?php

$configuredOrigins = array_map(
    static fn (string $origin): string => trim($origin),
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
);

$localDevOrigins = env('APP_ENV', 'local') !== 'production'
    ? ['http://localhost:5173', 'http://127.0.0.1:5173']
    : [];

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'broadcasting/auth'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_unique(array_filter([
        env('APP_URL'),
        env('FRONTEND_URL', env('APP_ENV', 'local') === 'production' ? null : 'http://localhost:5173'),
        ...$configuredOrigins,
        ...$localDevOrigins,
    ]))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];
