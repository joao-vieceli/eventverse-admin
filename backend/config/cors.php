<?php

/*
| CORS por contexto (ADR-001): apenas as origens do Site e do Admin.
| Configure SITE_URL / ADMIN_URL / API_URL no .env de produção
| (ex.: https://eventverse.com, https://admin.eventverse.com).
*/
$origins = array_filter(array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', ''))));

if ($origins === []) {
    $origins = [
        env('SITE_URL', 'http://localhost:8000'),
        env('ADMIN_URL', 'http://localhost:8001'),
        'http://localhost:5173',
        'http://localhost:5174',
        'http://admin.localhost:8000',
    ];
}

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_unique($origins)),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
