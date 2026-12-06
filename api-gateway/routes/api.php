<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Catalog\CategoryController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\Catalog\SubCategoryController;
use App\Http\Controllers\Catalog\BrandController;
use App\Http\Controllers\Catalog\UnitController;
use App\Http\Controllers\Catalog\ProductController;
use App\Http\Controllers\CatalogController;
use App\Http\Middleware\VerifyJwtMiddleware;

Route::prefix('v1')->group(function () {

    /*
     * ==================================================
     *                    SHOP ROUTES
     * ==================================================
     */

    Route::get('/exclusive-products', [CatalogController::class, 'exclusiveProducts']);
    Route::get('/trending-products', [CatalogController::class, 'trendingProducts']);

    Route::resource('categories', CategoryController::class);
    Route::resource('sub-categories', SubCategoryController::class);
    Route::resource('brands', BrandController::class);
    Route::resource('units', UnitController::class);
    Route::resource('products', ProductController::class);

    /*
    * ==================================================
    *                    AUTH ROUTES
    * ==================================================
    */
    Route::prefix('auth')->group(function () {
        // token refresh the user every opening or reload the browser
        Route::post('/refresh', [AuthController::class, 'refresh']);

        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

    });


    /*
     * ==================================================
     *                    SELLER ROUTES
     * ==================================================
     */
    Route::prefix('seller')->group(function () {

        Route::post('/register', [SellerController::class, 'register']);
        Route::post('/update/seller-info', [SellerController::class, 'updateInfo']);

    });

    /*
     * ==================================================
     *                    ADMIN ROUTES
     * ==================================================
     */

    Route::prefix('system')->group(function () {
        Route::post('/login', [AuthController::class, 'systemLogin']);
        Route::post('/auth/refresh', [AuthController::class, 'systemAuthRefresh']);

        Route::middleware(VerifyJwtMiddleware::class)->group(function () {
            // catalog

            // Route::resource('categories', CategoryController::class);
//        Route::resource('sub-categories', SubCategoryController::class);
//        Route::resource('brands', BrandController::class);
//        Route::resource('units', UnitController::class);
//        Route::resource('products', ProductController::class);
        });
    });
});
