<?php

$rawOrigins = env('CORS_ALLOWED_ORIGINS');
$defaultOrigins = env('APP_ENV', 'local') === 'production' ? [] : ['*'];

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $rawOrigins !== null && trim((string) $rawOrigins) !== ''
        ? array_values(array_filter(array_map('trim', explode(',', (string) $rawOrigins))))
        : $defaultOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => (bool) env('CORS_SUPPORTS_CREDENTIALS', false),
];
