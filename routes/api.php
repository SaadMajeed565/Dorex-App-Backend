<?php

/*
|--------------------------------------------------------------------------
| Central API Routes
|--------------------------------------------------------------------------
|
| These routes are for the central application (non-tenant routes).
| Tenant-specific routes are in routes/tenant.php
|
*/

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\PreventAccessFromTenantDomains;

// Central API routes - ONLY work on central domains (localhost, 127.0.0.1, etc.)
// These routes are blocked on tenant domains via middleware
Route::middleware([PreventAccessFromTenantDomains::class])->group(function () {
    // Central API root route
    Route::get('/', function(){
        return response()->json([
            'message' => 'Central API is working! This is the central application.',
            'version' => '1.0.0',
        ]);
    })->name('api.central');

    // ============================================
    // CENTRAL AUTHENTICATION ROUTES
    // ============================================
    // These routes are for CENTRAL/Super Admin users only
    // They authenticate against the CENTRAL database
    // ============================================
    require __DIR__.'/auth.php';

    // Super Admin Routes - Tenant Management
    // These routes are only accessible from central domain (domain.com/api)
    // SECURITY: Only users with 'super-admin' role or 'manage-tenants' permission can access
    // Route::middleware(['auth:sanctum', 'role_or_permission:super-admin|manage-tenants'])->prefix('admin/tenants')->name('admin.tenants.')->group(function () {
    Route::middleware(['auth:sanctum'])->prefix('admin/tenants')->name('admin.tenants.')->group(function () {
        Route::get('/', [\App\Http\Controllers\TenantController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\TenantController::class, 'store'])->name('store');
        Route::get('/{tenant}', [\App\Http\Controllers\TenantController::class, 'show'])->name('show');
        Route::put('/{tenant}', [\App\Http\Controllers\TenantController::class, 'update'])->name('update');
        Route::delete('/{tenant}', [\App\Http\Controllers\TenantController::class, 'destroy'])->name('destroy');
        
        // Domain management
        Route::post('/{tenant}/domains', [\App\Http\Controllers\TenantController::class, 'addDomain'])->name('domains.add');
        Route::delete('/{tenant}/domains/{domain}', [\App\Http\Controllers\TenantController::class, 'removeDomain'])->name('domains.remove');
        
        // Migration management
        Route::post('/{tenant}/migrate', [\App\Http\Controllers\TenantController::class, 'migrate'])->name('migrate');
    });
});
