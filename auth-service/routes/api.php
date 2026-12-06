<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\AuthController;

// retrieve user + access token
Route::post('/auth/refresh', [AuthController::class, 'refresh']);

Route::prefix('v1')->group(function () {

    Route::prefix('auth')->controller(AuthController::class)->group(function () {

        // Public
        Route::post('/login', 'login');
        Route::post('/register', 'register');

        // Protected
        Route::middleware(['auth:api', 'session.active'])->group(function () {
            // auth refresh

            Route::post('/logout', 'logout');

            Route::post('/logout-all', 'logoutAll');

            Route::delete('/sessions/{sessionId}', 'revokeSession');
        });
    });

    Route::prefix('system')->group(function () {
        Route::post('/login', [AuthController::class, 'systemLogin']);

    });


    Route::post('/seller/register', [SellerController::class, 'register']);
});
