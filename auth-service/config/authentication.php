<?php

return [
    'refresh_ttl' => (int) env(
        'REFRESH_TOKEN_TTL',
        2592000
    ),
    'refresh_ttl_days' => (int) env(
        'REFRESH_TTL_DAYS',
        1
    ),
    'jwt_iss' => env('JWT_ISSUER'),
    'public' => env('JWT_PUBLIC_KEY'),
    'private' => env('JWT_PRIVATE_KEY'),
    'passphrase' => env('JWT_PASSPHRASE', ''),
];
