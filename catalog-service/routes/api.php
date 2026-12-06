<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;

Route::middleware('auth:sanctum')->group(function () {
});

Route::prefix('v1')->group(function () {
    Route::get('/categories', [CategoryController::class, 'getAllCategories']);
    Route::get('/exclusive-products', [ProductController::class, 'getExclusiveProducts']);
    Route::get('/trending-products', [ProductController::class, 'getTrendingProducts']);
    Route::get('/category-products', [ProductController::class, 'getCategoryProducts']);
    Route::get('/sub-category-products', [ProductController::class, 'getSubCategoryProducts']);
    Route::get('/search-products', [SearchController::class, 'getSearchProducts']);

// get products slug for ssg
    Route::get('/products/slugs', [ProductController::class, 'getProductsSlugs']);
});


