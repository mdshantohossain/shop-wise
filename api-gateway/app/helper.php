<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

function forward(string $url, Request $request)
{
    try {
        $http = Http::withHeaders([
            'Authorization'   => $request->header('Authorization'),
            'X-Forwarded-For' => $request->ip(),
            'Cookie'          => $request->header('Cookie'),
        ])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(3)
            ->timeout(10)
            ->retry(
                3,
                100,
                fn ($exception) => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && $exception->response->serverError()),
                throw: false
            );

        $options = $request->isMethod('GET')
            ? ['query' => $request->query()]
            : ['json' => $request->all()];

        $res = $http->send($request->method(), $url, $options);

        $response = response($res->body(), $res->status())
            ->header('Content-Type', 'application/json');

        foreach ($res->headers()['Set-Cookie'] ?? [] as $cookie) {
            $response->headers->set('Set-Cookie', $cookie, false);
        }

        return $response;

    } catch (ConnectionException $e) {
        logger()->error($e);

        return response()->json([
            'message' => 'Auth service unavailable',
        ], 503);

    } catch (\Throwable $th) {
        logger()->error($th);

        return response()->json([
            'message' => 'Gateway error',
        ], 500);
    }
}
