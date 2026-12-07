<?php

use App\Http\Controllers\Api\V1\Auth\TenantAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\OutletController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SaleController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\OperationsController;
use App\Http\Middleware\EnsureTenantIsActive;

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

    Route::middleware(['auth:sanctum', EnsureTenantIsActive::class])->group(function () {

        Route::get('/user', [TenantAuthController::class, 'user']);

        Route::post('/logout', [TenantAuthController::class, 'logout']);
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/foodcourts', [OutletController::class, 'foodcourts']);
        Route::get('/outlets', [OutletController::class, 'index']);
        Route::get('/outlets/{outlet}/employees', [EmployeeController::class, 'index']);
        Route::post('/outlets/{outlet}/employees', [EmployeeController::class, 'store']);
        Route::patch('/outlets/{outlet}/employees/{employee}', [EmployeeController::class, 'updateStatus']);
        Route::post('/outlets/{outlet}/employees/{employee}/verify-pin', [EmployeeController::class, 'verifyPin']);
        Route::get('/outlets/{outlet}/products', [ProductController::class, 'index']);
        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/sales', [SaleController::class, 'store']);
        Route::get('/sales', [SaleController::class, 'index']);
        Route::get('/sales/{sale}', [SaleController::class, 'show']);
        Route::get('/categories', [OperationsController::class, 'categories']);
        Route::post('/categories', [OperationsController::class, 'storeCategory']);
        Route::get('/warehouses', [OperationsController::class, 'warehouses']);
        Route::post('/products', [OperationsController::class, 'storeProduct']);
        Route::get('/suppliers', [OperationsController::class, 'suppliers']);
        Route::post('/suppliers', [OperationsController::class, 'storeSupplier']);
        Route::get('/customers', [OperationsController::class, 'customers']);
        Route::post('/customers', [OperationsController::class, 'storeCustomer']);
        Route::patch('/customers/{customer}/status', [OperationsController::class, 'updateCustomerStatus']);
        Route::get('/outlets/{outlet}/reservations', [OperationsController::class, 'reservations']);
        Route::post('/outlets/{outlet}/reservations', [OperationsController::class, 'storeReservation']);
        Route::get('/loyalty/programs', [OperationsController::class, 'loyaltyPrograms']);
        Route::post('/loyalty/programs', [OperationsController::class, 'storeLoyaltyProgram']);
        Route::get('/outlets/{outlet}/gift-cards', [OperationsController::class, 'giftCards']);
        Route::post('/outlets/{outlet}/gift-cards', [OperationsController::class, 'storeGiftCard']);
        Route::get('/outlets/{outlet}/inventory', [OperationsController::class, 'inventory']);
        Route::post('/outlets/{outlet}/inventory/adjustments', [OperationsController::class, 'adjustInventory']);
        Route::get('/outlets/{outlet}/settings', [OperationsController::class, 'settings']);
        Route::patch('/outlets/{outlet}/settings', [OperationsController::class, 'updateSettings']);
        Route::get('/outlets/{outlet}/attendances', [OperationsController::class, 'attendances']);
        Route::post('/outlets/{outlet}/attendances', [OperationsController::class, 'storeAttendance']);
        Route::get('/purchases', [OperationsController::class, 'purchases']);
        Route::get('/purchases/{purchase}', [OperationsController::class, 'showPurchase']);
        Route::post('/purchases', [OperationsController::class, 'storePurchase']);
        Route::post('/purchases/{purchase}/receive', [OperationsController::class, 'receivePurchase']);
        Route::get('/reports', [OperationsController::class, 'reports']);

    });

});