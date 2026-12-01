<?php

// CORS for the public API. Set CORS_ALLOWED_ORIGINS in .env as a comma list:
// CORS_ALLOWED_ORIGINS=https://jazzesl.com.pk,https://zvictoryleague.pk
// Per-client origin checks are also done in ApiKeyMiddleware.

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', '*'))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Content-Type', 'X-API-KEY'],

    'exposed_headers' => ['Content-Disposition'],

    'max_age' => 3600,

    'supports_credentials' => false,
];
