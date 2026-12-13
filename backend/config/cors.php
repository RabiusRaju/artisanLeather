<?php

$defaultAllowedOrigins = [
    'http://localhost:5173',
    'http://localhost:5174',
    'https://artisanleatherom.com',
    'https://www.artisanleatherom.com',
];

$allowedOrigins = array_values(array_filter(array_map(
    'trim',
    explode(',', env('CORS_ALLOWED_ORIGINS', implode(',', $defaultAllowedOrigins)))
)));

return [
    'paths'                    => ['api/*'],
    'allowed_methods'          => ['*'],
    'allowed_origins'          => $allowedOrigins,
    'allowed_origins_patterns' => [],
    'allowed_headers'          => ['*'],
    'exposed_headers'          => [],
    'max_age'                  => 0,
    'supports_credentials'     => false,
];
