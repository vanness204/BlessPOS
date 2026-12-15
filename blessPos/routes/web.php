<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'tenant.active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/products', [ManagementController::class, 'products'])->name('products.index');
    Route::post('/products', [ManagementController::class, 'storeProduct'])->name('products.store');
    Route::put('/products/{product}', [ManagementController::class, 'updateProduct'])->name('products.update');
    Route::put('/products/{product}/image', [ManagementController::class, 'updateProductImage'])->name('products.image.update');
    Route::delete('/products/{product}', [ManagementController::class, 'destroyProduct'])->name('products.destroy');

    Route::get('/suppliers', [ManagementController::class, 'suppliers'])->name('suppliers.index');
    Route::post('/suppliers', [ManagementController::class, 'storeSupplier'])->name('suppliers.store');
    Route::put('/suppliers/{supplier}', [ManagementController::class, 'updateSupplier'])->name('suppliers.update');
    Route::delete('/suppliers/{supplier}', [ManagementController::class, 'destroySupplier'])->name('suppliers.destroy');

    Route::get('/employees/export/excel', [ManagementController::class, 'exportEmployeesExcel'])->name('employees.export.excel');
    Route::get('/employees/export/pdf', [ManagementController::class, 'exportEmployeesPdf'])->name('employees.export.pdf');
    Route::get('/employees', [ManagementController::class, 'employees'])->name('employees.index');
    Route::post('/employees', [ManagementController::class, 'storeEmployee'])->name('employees.store');
    Route::patch('/employees/{employee}/status', [ManagementController::class, 'updateEmployeeStatus'])->name('employees.status');
    Route::put('/employees/{employee}/mobile-pin', [ManagementController::class, 'updateEmployeeMobilePin'])->name('employees.mobile-pin');
    Route::post('/attendances', [ManagementController::class, 'storeAttendance'])->name('attendances.store');

    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
    Route::get('/transactions', [PosController::class, 'history'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [PosController::class, 'show'])->name('transactions.show');

    Route::get('/reports', [ManagementController::class, 'reports'])->name('reports.index');
    Route::get('/reports/export/excel', [ManagementController::class, 'exportReportsExcel'])->name('reports.export.excel');
    Route::get('/reports/export/pdf', [ManagementController::class, 'exportReportsPdf'])->name('reports.export.pdf');
    Route::get('/settings', [ManagementController::class, 'settings'])->name('settings.index');
    Route::get('/master', [FeatureController::class, 'master'])->name('master.index');
    Route::post('/categories', [FeatureController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{category}', [FeatureController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [FeatureController::class, 'destroyCategory'])->name('categories.destroy');
    Route::get('/inventory', [FeatureController::class, 'inventory'])->name('inventory.index');
    Route::get('/purchases', [FeatureController::class, 'purchases'])->name('purchases.index');
    Route::post('/warehouses', [FeatureController::class, 'storeWarehouse'])->name('warehouses.store');
    Route::post('/purchases', [FeatureController::class, 'storePurchase'])->name('purchases.store');
    Route::post('/purchases/{purchase}/receive', [FeatureController::class, 'receivePurchase'])->name('purchases.receive');
    Route::post('/purchases/{purchase}/pay', [FeatureController::class, 'payPurchase'])->name('purchases.pay');
    Route::get('/supplier-returns', [FeatureController::class, 'supplierReturns'])->name('supplier-returns.index');
    Route::post('/supplier-returns', [FeatureController::class, 'storeSupplierReturn'])->name('supplier-returns.store');
    Route::get('/crm', [FeatureController::class, 'crm'])->name('crm.index');
    Route::post('/crm/customers', [FeatureController::class, 'storeCustomer'])->name('crm.customers.store');
    Route::patch('/crm/customers/{customer}/status', [FeatureController::class, 'updateCustomerStatus'])->name('crm.customers.status');
    Route::get('/reservations', [FeatureController::class, 'reservations'])->name('reservations.index');
    Route::post('/reservations', [FeatureController::class, 'storeReservation'])->name('reservations.store');
    Route::patch('/reservations/{reservation}/status', [FeatureController::class, 'updateReservationStatus'])->name('reservations.status');
    Route::get('/loyalty', [FeatureController::class, 'loyalty'])->name('loyalty.index');
    Route::post('/loyalty', [FeatureController::class, 'storeLoyaltyProgram'])->name('loyalty.store');
    Route::put('/loyalty/{program}', [FeatureController::class, 'updateLoyaltyProgram'])->name('loyalty.update');
    Route::patch('/loyalty/{program}/status', [FeatureController::class, 'updateLoyaltyProgramStatus'])->name('loyalty.status');
    Route::get('/gift-cards', [FeatureController::class, 'giftCards'])->name('gift-cards.index');
    Route::post('/gift-cards', [FeatureController::class, 'storeGiftCard'])->name('gift-cards.store');
    Route::post('/gift-cards/{giftCard}/redeem', [FeatureController::class, 'redeemGiftCard'])->name('gift-cards.redeem');
    Route::get('/vouchers', [FeatureController::class, 'vouchers'])->name('vouchers.index');
    Route::post('/vouchers', [FeatureController::class, 'storeVoucher'])->name('vouchers.store');
    Route::post('/vouchers/{voucher}/claim', [FeatureController::class, 'claimVoucher'])->name('vouchers.claim');
    Route::get('/subscription', [FeatureController::class, 'subscription'])->name('subscription.index');
    Route::get('/subscription/checkout', [FeatureController::class, 'subscriptionCheckout'])->name('subscription.checkout');

    Route::middleware('role:bless-pos-super-admin,foodcourt-owner-admin')->group(function () {
        Route::get('/subscription-plans', [ManagementController::class, 'subscriptionPlans'])->name('subscription-plans.index');
        Route::post('/subscription-plans', [ManagementController::class, 'storeSubscriptionPlan'])->name('subscription-plans.store');
        Route::put('/subscription-plans/{subscriptionPlan}', [ManagementController::class, 'updateSubscriptionPlan'])->name('subscription-plans.update');
        Route::get('/foodcourts', [ManagementController::class, 'foodcourts'])->name('foodcourts.index');
        Route::post('/foodcourts', [ManagementController::class, 'storeFoodcourt'])->name('foodcourts.store');
        Route::put('/foodcourts/{foodcourt}', [ManagementController::class, 'updateFoodcourt'])->name('foodcourts.update');
        Route::get('/tenants', [ManagementController::class, 'tenants'])->name('tenants.index');
        Route::post('/tenants', [ManagementController::class, 'storeTenant'])->name('tenants.store');
        Route::post('/tenants/{tenant}/users', [ManagementController::class, 'storeTenantUser'])->name('tenants.users.store');
        Route::put('/tenants/{tenant}', [ManagementController::class, 'updateTenant'])->name('tenants.update');
        Route::patch('/tenants/{tenant}/status', [ManagementController::class, 'updateTenantStatus'])->name('tenants.status');
    });
});

require __DIR__.'/auth.php';
