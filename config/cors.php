<?php

/*
 * Allow-list only: the web app origin(s) and the Capacitor app origins.
 * Set CORS_ALLOWED_ORIGINS in .env as a comma-separated list.
 */
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'CORS_ALLOWED_ORIGINS',
        'http://localhost:4200,capacitor://localhost,http://localhost,https://localhost'
    ))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-Requested-With'],
    'exposed_headers' => ['Content-Disposition', 'X-Request-Id'],
    'max_age' => 7200,
    // Needed so the browser sends/stores the HttpOnly refresh cookie cross-origin.
    'supports_credentials' => true,
];
