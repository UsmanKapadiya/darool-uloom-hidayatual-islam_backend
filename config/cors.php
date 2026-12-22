<?php

/*
| Only the website and admin panel may call the API from a browser.
| FRONTEND_URL / ADMIN_URL / CORS_EXTRA_ORIGINS may contain comma-separated origins.
| Trailing slashes and spaces are stripped automatically — a browser Origin never
| ends with "/", so "https://site.com/" would otherwise never match.
*/
$origins = collect([env('FRONTEND_URL', 'http://localhost:5173'), env('ADMIN_URL', 'http://localhost:5174'), env('CORS_EXTRA_ORIGINS', '')])
    ->flatMap(fn ($v) => explode(',', (string) $v))
    ->map(fn ($o) => rtrim(trim($o), '/'))
    ->filter()
    ->unique()
    ->values()
    ->all();

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => $origins,
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'Authorization', 'Accept', 'X-Requested-With', 'Origin', 'Cache-Control'],
    'exposed_headers' => ['Content-Disposition', 'Retry-After'],
    'max_age' => 7200,
    'supports_credentials' => false,
];
