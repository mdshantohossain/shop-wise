<?php

namespace App\Services;

use App\Events\SellerRegisteredEvent;
use App\Models\User;
use App\Models\UserSession;
use App\Models\RefreshToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Random\RandomException;
use Illuminate\Http\Exceptions\HttpResponseException;

class AuthService
{
    protected RabbitMQPublisher $publisher;

    public function __construct(RabbitMQPublisher $publisher)
    {
        $this->publisher = $publisher;
    }

    /**
     * @param array{
     *      name: string,
     *      email: string,
     *      password: string,
     *      role: string
     * } $inputs
     * @throws \Throwable
     */
    public function register(array $inputs): User
    {
        $user = DB::transaction(function () use ($inputs) {

            // create user
            $user = User::create([
                'name' => $inputs['name'],
                'email' => $inputs['email'],
                'password' => bcrypt($inputs['password']),
                'role' => $inputs['role'],
            ]);

            // create seller
            if($user->role === 'seller') {

                // dispatch to create seller account
                SellerRegisteredEvent::dispatch([
                    'user_id' => $user->id,
                    'store_name' => $inputs['store_name'],
                    'seller_type' => $inputs['seller_type'],
                    'store_phone' => $inputs['store_phone'],
                    'store_email' => $inputs['store_email'],
                    'description' => $inputs['description'],
                    'city' => $inputs['city'],
                    'state' => $inputs['state'],
                    'address' => $inputs['address'],
                ]);
            }

            return $user;

        });

        // message broker
        $this->publisher->publish('user.registered', [
            'event_id' => (string) Str::uuid(),
            'event' => 'UserRegistered',
            'data' => $user,
        ]);

        return $user;
    }

    /**
     * @param array{
     *      email: string,
     *      password: string,
     * } $inputs
     * @param array $portal
     * @return array
     * @throws \Throwable
     */
    public function login(array $inputs, array $portal): array
    {
        $user = User::where('email', $inputs['email'])->first();

        if($user && !in_array($user->role, $portal)) {

            $message = $user->role === 'system'
                ? "Please use the admin portal (www.admin.shopwise.com) to sign in with an administrator account."
                : "This portal is restricted to administrators only.";

            throw new HttpResponseException(
                response()->json([
                    'status'  => false,
                    'message' => $message,
                ], 403)
            );
        }

        // Check authentication
        if (!$user || !Hash::check(
                $inputs['password'],
                $user->password
            )) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        // Check pending account
        if ($user->status === 0) {
            throw ValidationException::withMessages([
                'email' => ['Please verify your email first.'],
            ]);
        }

        // Check suspended account
        if ($user->status === 2) {
            throw ValidationException::withMessages([
                'email' => ['Your account has been suspended.'],
            ]);
        }

        return DB::transaction(function () use ($user, $inputs) {

            $session = UserSession::create([
                'user_id' => $user->id,
                'session_id' => (string) Str::uuid(),
                'device_name' => $inputs['device_name'],
                'device_type' => $inputs['device_type'],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'expires_at' => now()->addSeconds(config('authentication.refresh_ttl') ?? 100),
                'used_at' => now(),
            ]);

            return $this->issueCredentials($user, $session);
        });
    }

    /**
     * @throws RandomException
     */
    public function issueCredentials(
        User $user,
        UserSession $session
    ): array
    {
        $accessToken = auth('api')
            ->claims([
                'sub' => $user->id,
                'sid' => $session->session_id,
                'iss' => config('authentication.jwt_iss'),
                'aud' => 'shopwise-api',
            ])
            ->login($user);

        $payload = auth('api')->payload();

        $jti = $payload->get('jti');

        $refreshToken = bin2hex(random_bytes(48));

        $newToken = RefreshToken::create([
            'user_session_id' => $session->id,
            'refresh_token' => hash('sha256', $refreshToken),
            'expires_at' => $session->expires_at,
        ]);

        $session->update([
            'token_id' => $jti
        ]);

        return [
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at' => $newToken->expires_at
        ];
    }

    /**
     * Rotate refresh token and issue a new access token.
     * @throws \Throwable
     */
    public function refresh(string $refreshToken): array
    {
        $hashedToken = hash('sha256', $refreshToken);

        $result = DB::transaction(function () use ($hashedToken) {

            $oldRefreshToken = RefreshToken::where('refresh_token', $hashedToken)
                ->lockForUpdate()
                ->first();

            if (!$oldRefreshToken) {
                return [
                    'invalid' => true,
                    'message' => 'Refresh token not found.',
                ];
            }

            $session = UserSession::whereKey($oldRefreshToken->user_session_id)
                ->lockForUpdate()
                ->first();

            if (!$session) {
                return [
                    'invalid' => true,
                    'message' => 'Session not found.',
                ];
            }

            $user = $session->user;

            // Detect refresh token reuse
            if ($oldRefreshToken->used_at !== null) {

                if ($session->revoked_at === null) {
                    $session->update([
                        'revoked_at' => now(),
                        'token_id' => null,
                    ]);

                    $session->tokens()
                        ->whereNull('revoked_at')
                        ->update([
                            'revoked_at' => now(),
                        ]);
                }

                // remove all sessions
                $this->logoutAll($user);

                return [
                    'reuse_detected' => true,
                    'message' => 'Refresh token reuse detected. Please login again.',
                ];
            }

            if (
                $session->revoked_at !== null ||
                $session->expires_at->isPast() ||
                $oldRefreshToken->expires_at->isPast()
            ) {
                return [
                    'invalid' => true,
                    'message' => 'Session expired.'
                ];
            }

            // account suspended
            if (!$user || (int) $user->status !== 1) {
                $session->update([
                    'revoked_at' => now(),
                    'token_id' => null,
                ]);

                return [
                    'invalid' => true,
                    'message' => 'Account suspended',
                ];
            }

            // Mark previous refresh token as used
            $oldRefreshToken->update([
                'used_at' => now(),
            ]);

            // Generate next token pair
            $credentials = $this->issueCredentials($user, $session);

            // Link old token to new token
            $newTokenRecord = RefreshToken::where(
                'refresh_token',
                hash('sha256', $credentials['refresh_token'])
            )->firstOrFail();

            $newTokenRecord->update([
                'parent_id' => $oldRefreshToken->id,
            ]);

            $session->update([
                'last_used_at' => now(),
            ]);

            return [
                'credentials' => $credentials,
            ];
        });

        if (isset($result['invalid'])) {
            throw new HttpResponseException(
                response()->json([
                    'status'  => false,
                    'message' => $result['message'],
                ], 401)
            );
        }

        if (isset($result['reuse_detected'])) {
            throw new HttpResponseException(
                response()->json([
                    'status' => false,
                    'message' => $result['message'],
                ], 401)
            );
        }

        return $result['credentials'];
    }

    /**
     * Revoke a device session.
     * @throws \Throwable
     */
    public function logout(string $refreshToken): void
    {
        DB::transaction(function () use ($refreshToken) {

            $token = RefreshToken::where(
                'refresh_token',
                hash('sha256', $refreshToken)
            )->lockForUpdate()->first();

            if (!$token) {
                return;
            }

            $session = UserSession::whereKey(
                $token->user_session_id
            )->lockForUpdate()->first();

            if (!$session) {
                return;
            }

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
    }

    /**
     * Revoke all active sessions of a user.
     * @throws \Throwable
     */
    public function logoutAll(User $user): void
    {
        DB::transaction(function () use ($user) {

            $sessions = UserSession::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->lockForUpdate()
                ->get();

            foreach ($sessions as $session) {

                $session->update([
                    'revoked_at' => now(),
                    'token_id' => null,
                ]);

                $session->tokens()
                    ->whereNull('revoked_at')
                    ->update([
                        'revoked_at' => now(),
                    ]);
            }
        });
    }

}
