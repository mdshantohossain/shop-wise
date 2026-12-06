<?php

namespace App\Supports;

use Symfony\Component\HttpFoundation\Cookie;

class AuthCookie
{
    public static function make(string $token, string $cookieName): Cookie
    {
        return cookie(
            $cookieName,
            $token,
            (int) ceil(
                config('authentication.refresh_ttl') / 60
            ),
            path: '/',
            secure: config('authentication.cookie_secure'),
            httpOnly: config('authentication.cookie_http_only'),
            sameSite: config('authentication.cookie_same_site')
        );
    }

    public static function forget(string $tokenName): Cookie
    {
        return cookie()->forget(
            name: $tokenName,
            path: '/',
            domain: config('authentication.cookie_domain')
        );
    }
}
