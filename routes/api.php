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

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\TenantController;
use App\Http\Resources\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\PreventAccessFromTenantDomains;

// Central API routes - ONLY work on central domains (localhost, 127.0.0.1, etc.)
// These routes are blocked on tenant domains via middleware
Route::middleware([PreventAccessFromTenantDomains::class])->group(function () {
    // Central API root route
    Route::get('/', function () {
        return response()->json([
            'message' => 'I think you missed something. Kindly contact us if you have any query.',
        ]);
    })->name('api.central');

    // ============================================
    // CENTRAL AUTHENTICATION ROUTES
    // ============================================
    // These routes are for CENTRAL/Super Admin users only
    // They authenticate against the CENTRAL database
    require __DIR__ . '/auth.php';

    // Current authenticated user
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        $user = $request->user();
        $user->load('roles', 'permissions', 'tenants');
        return response()->json([
            'status' => true,
            'user' => new UserResource($user),
        ]);
    });

    // ============================================
    // SUPER ADMIN ROUTES
    // ============================================

    // User management (super admins)
    Route::middleware(['auth:sanctum', 'role_or_permission:super-admin|manage-tenants'])
        ->prefix('admin/users')
        ->name('admin.users.')
        ->group(function () {
            Route::get('/', [AdminUserController::class, 'index'])->name('index');
            Route::post('/', [AdminUserController::class, 'store'])->name('store');
            Route::get('/{id}', [AdminUserController::class, 'show'])->name('show');
            Route::put('/{id}', [AdminUserController::class, 'update'])->name('update');
            Route::delete('/{id}', [AdminUserController::class, 'destroy'])->name('destroy');
        });

    // Tenant management (super admins)
    Route::middleware(['auth:sanctum', 'role_or_permission:super-admin|manage-tenants'])
        ->prefix('admin/tenants')
        ->name('admin.tenants.')
        ->group(function () {
            Route::get('/', [TenantController::class, 'index'])->name('index');
            Route::post('/', [TenantController::class, 'store'])->name('store');
            Route::get('/{tenant}', [TenantController::class, 'show'])->name('show');
            Route::put('/{tenant}', [TenantController::class, 'update'])->name('update');
            Route::delete('/{tenant}', [TenantController::class, 'destroy'])->name('destroy');

            // Domain management
            Route::post('/{tenant}/domains', [TenantController::class, 'addDomain'])->name('domains.add');
            Route::delete('/{tenant}/domains/{domain}', [TenantController::class, 'removeDomain'])->name('domains.remove');

            // Migration management
            Route::post('/{tenant}/migrate', [TenantController::class, 'migrate'])->name('migrate');
        });

    // ============================================
    // COMPANY ADMIN ROUTES
    // ============================================
    // These routes are for company admins who manage their own tenant(s)
    Route::middleware(['auth:sanctum', 'role_or_permission:company-admin|manage-tenants'])
        ->prefix('company')
        ->name('company.')
        ->group(function () {
            Route::get('/my-tenants', [CompanyController::class, 'myTenants'])->name('my-tenants');
            Route::post('/request-tenant', [CompanyController::class, 'requestTenant'])->name('request-tenant');
        });
});
