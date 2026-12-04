<?php

use App\Http\Controllers\Api\V1\Auth\TenantAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\OutletController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SaleController;
use App\Http\Controllers\Api\V1\EmployeeController;

Route::prefix('v1')->group(function () {

    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => 'Bless POS API is running.',
            'version' => '1.0.0',
        ]);
    });

    Route::post('/login', [TenantAuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/user', [TenantAuthController::class, 'user']);

        Route::post('/logout', [TenantAuthController::class, 'logout']);
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/outlets', [OutletController::class, 'index']);
        Route::get('/outlets/{outlet}/employees', [EmployeeController::class, 'index']);
        Route::get('/outlets/{outlet}/products', [ProductController::class, 'index']);
        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/sales', [SaleController::class, 'store']);
        Route::get('/sales', [SaleController::class, 'index']);

    });

});