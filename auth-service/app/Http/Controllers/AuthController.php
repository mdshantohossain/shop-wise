<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\LogoutRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Http\Requests\RefreshTokenRequest as AuthRefreshTokenRequest;
use App\Http\Requests\UserRegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\UserSession;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    /**
     * @throws \Throwable
     */
    public function register(UserRegisterRequest $request, AuthService $authService)
    {
        $inputs = $request->validated();

        $inputs['role'] = 'user';

        $authService->register($inputs);

        return response()->json([
            'success' => true,
            'message' => 'Registration successfully'
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function login(LoginRequest $request, AuthService $authService)
    {
        $inputs = $request->validated();

        // login
        $res = $authService->login($inputs, ['seller', 'user']);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => new UserResource($res['user']),
                'access_token' => $res['access_token'],
                'refresh_token' => $res['refresh_token'],
                'expires_at' => $res['expires_at']
            ]
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function systemLogin(LoginRequest $request, AuthService $authService)
    {
        $inputs = $request->validated();

        // login
        $res = $authService->login($inputs, ['system']);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => new UserResource($res['user']),
                'access_token' => $res['access_token'],
                'refresh_token' => $res['refresh_token'],
                'expires_at' => $res['expires_at']
            ]
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function refresh(RefreshTokenRequest $request, AuthService $authService)
    {
        $res = $authService->refresh($request->refresh_token);

        return response()->json([
            'success' => true,
            'message' => 'Refresh token successful',
            'data' => [
                'user' => new UserResource($res['user']),
                'access_token' => $res['access_token'],
                'refresh_token' => $res['refresh_token'],
                'expires_at' => $res['expires_at']
            ],
        ], 201);
    }

    /**
     * @throws \Throwable
     */
    public function logout(LogoutRequest $request, AuthService $authService)
    {
        $tokenName = $request->user()->role === 'system'
            ? config('authentication.admin_refresh_token')
            : config('authentication.refresh_token');

        $isWeb = $request->device_type === 'web';

        $refreshToken = $isWeb
            ? $request->cookie($tokenName)
            : $request->refresh_token;

        if ($refreshToken) {
            $authService->logout($refreshToken);
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function logoutAll(Request $request, AuthService $authService)
    {
        $authService->logoutAll($request->user());

        return response()->json([
            'success' => true,
            'message' => 'All sessions revoked.',
        ]);
    }

    public function sessions(Request $request)
    {
        $sessions = UserSession::where(
            'user_id',
            $request->user()->id
        )
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->latest('last_used_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $sessions,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function revokeSession(
        Request $request,
        string $sessionId
    ) {
        DB::transaction(function () use ($request, $sessionId) {

            $session = UserSession::where(
                'user_id',
                $request->user()->id
            )
                ->where('session_id', $sessionId)
                ->lockForUpdate()
                ->firstOrFail();

            $session->update([
                'revoked_at' => now(),
                'token_id' => null,
            ]);

            $session->tokens()
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Session revoked successfully.',
        ]);
    }
}
