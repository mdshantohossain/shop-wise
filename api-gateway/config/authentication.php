<?php

return [
    'access_ttl' => (int) env(
        'ACCESS_TOKEN_TTL',
        600
    ),

    'refresh_ttl' => (int) env(
        'REFRESH_TOKEN_TTL',
        2592000
    ),

    'system_cookie_name' => env('SYSTEM_COOKIE_NAME', ''),

    'cookie_name' => env('COOKIE_NAME'),

    'cookie_domain' => env('COOKIE_DOMAIN') ?: null,

    'cookie_secure' => (bool) env(
        'COOKIE_SECURE',
        true
    ),

    'cookie_same_site' => env(
        'COOKIE_SAME_SITE',
        'lax'
    ),

    'cookie_http_only' => (bool) env(
        'COOKIE_HTTP_ONLY',
        'false'
    ),

    'web_origins' => array_values(array_filter(
        array_map(
            'trim',
            explode(',', env('WEB_ORIGINS', ''))
        )
    )),
    'jwt_public_key' => env('JWT_PUBLIC_KEY', ''),
    'jwt_iss' => env('JWT_ISSUER', ''),
];
