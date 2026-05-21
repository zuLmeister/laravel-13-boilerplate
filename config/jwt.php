<?php

return [
    'secret' => env('JWT_SECRET', env('APP_KEY')),
    'algorithm' => env('JWT_ALGORITHM', 'HS256'),
    'ttl' => env('JWT_TTL', 15),
    'refresh_ttl' => env('JWT_REFRESH_TTL', 1440),

    'access_cookie' => env('JWT_ACCESS_COOKIE', 'jwt_access_token'),
    'refresh_cookie' => env('JWT_REFRESH_COOKIE', 'jwt_refresh_token'),
    'cookie_secure' => env('JWT_COOKIE_SECURE', env('APP_ENV') !== 'local'),
    'cookie_http_only' => env('JWT_COOKIE_HTTP_ONLY', true),
    'cookie_same_site' => env('JWT_COOKIE_SAME_SITE', 'Strict'),
    'cookie_path' => env('JWT_COOKIE_PATH', '/'),
    'cookie_domain' => env('JWT_COOKIE_DOMAIN', null),
];
