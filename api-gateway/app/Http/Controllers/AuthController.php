<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthRefreshRequest;
use App\Supports\AuthCookie;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public string $authServiceUrl;

    public function __construct()
    {
        $this->authServiceUrl = rtrim(config('services.auth.url'), '/');
    }

    public function systemAuthRefresh(Request $request)
    {
       $refreshToken = $request->cookie(config('authentication.system_cookie_name'));

        if(!$refreshToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token not found',
            ], 401);
        }

        // refresh token assigned
        $request->merge(['refresh_token' => $refreshToken]);

        $res = forward( $this->authServiceUrl .'/api/auth/refresh', $request);
        $body = json_decode($res->getContent(), true);

        $valid = $res->getStatusCode() === 201 &&
            isset($body['data']['refresh_token']);

        if($valid) {

            $refresh = $body['data']['refresh_token'];

            unset($body['data']['refresh_token']);

            return response()->json($body)->withCookie(
                AuthCookie::make($refresh, config('authentication.system_cookie_name'))
            );
        }


        return response()->json($body);
    }

    public function refresh(AuthRefreshRequest $request)
    {
        $isWeb = $request->device_type === 'web';

        $refreshToken = $isWeb
            ? $request->cookie(config('authentication.cookie_name'))
            : $request->refresh_token;

        if(!$refreshToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token not found',
            ], 401);
        }

        // refresh token assigned
        $request->merge(['refresh_token' => $refreshToken]);

        $res = forward( $this->authServiceUrl .'/api/auth/refresh', $request);
        $body = json_decode($res->getContent(), true);

        $valid = $res->getStatusCode() === 201 &&
            isset($body['data']['refresh_token']);

        if($valid && $isWeb) {

            $refresh = $body['data']['refresh_token'];

            unset($body['data']['refresh_token']);

            return response()->json($body)->withCookie(
                AuthCookie::make($refresh, config('authentication.cookie_name'))
            );
        }

        if ($valid) {
            return response()->json([
                'success' => true,
                'message' => 'Refresh token successful',
                'data' => $body,
            ]);
        }

        return response()->json($body);
    }

    public function login(Request $request)
    {
        $res = forward( $this->authServiceUrl .'/api/v1/auth/login', $request);
        $body = json_decode($res->getContent(), true);

        if(
            $res->getStatusCode() === 200 &&
            $request->device_type === 'web' &&
            isset($body['data']['refresh_token'])
        ) {
            $refresh = $body['data']['refresh_token'];

            unset($body['data']['refresh_token']);

            return response()->json($body)->withCookie(
                AuthCookie::make($refresh, config('authentication.cookie_name'))
            );
        }

        return $res;
    }

    public function systemLogin(Request $request)
    {
        $res = forward( $this->authServiceUrl .'/api/v1/system/login', $request);
        $body = json_decode($res->getContent(), true);

        logger($body);

        if(
            $res->getStatusCode() === 200 &&
            isset($body['data']['refresh_token'])
        ) {
            $refresh = $body['data']['refresh_token'];

            unset($body['data']['refresh_token']);

            return response()->json($body)->withCookie(
                AuthCookie::make($refresh, config('authentication.system_cookie_name'))
            );
        }

        return $res;
    }

    public function register(Request $request)
    {
        return forward( $this->authServiceUrl .'/api/v1/auth/register', $request);
    }
}
