<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VerifyJwtMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if(!$token){
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
                ], 401);
        }

        try {

            $publicKey = file_get_contents(config('authentication.jwt_public_key'));

            // clock skew
            JWT::$leeway = 10;

            $payload = JWT::decode($token, new Key($publicKey, 'RS256'));

            if(($payload->iss ?? null) !== config('authentication.jwt_iss')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid issuer'
                ], 401);
            }

        } catch (ExpiredException) {
            return response()->json([
                'success' => false,
                'message' => 'Token expired'
            ], 401);
        }
        catch (Throwable) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid Token'
            ], 401);
        }

        $request->attributes->set('payload', $payload);
        $request->attributes->set('user_id', $payload->sub);

        return $next($request);
    }
}
