<?php

declare(strict_types=1);

use App\Http\Controllers\{AccountController, AreaController, ComplaintController, CommunicationController, CommunicationSettingController, CommunicationTemplateController, ContactController, CustomerController, DashboardController, EmployeeController, EquipmentController, GeneralSettingController, InventoryController, InvoiceController, PackageController, PaymentController, ProfileController, ReportController, RoleController, SubscriptionController, TaskController, WhatsAppWebhookController};
use Illuminate\Http\Request;
use App\Http\Resources\User\UserResource;
use App\Http\Resources\User\ProfileResource;
use Illuminate\Support\Facades\Route;
use Illuminate\Routing\Route as LaravelRoute;

if (!function_exists('attach_permission_middleware')) {
    /**
     * Attach permission middleware to the generated resource routes.
     *
     * @param string $resource
     * @param array<string, string|null> $permissions
     * @return void
     */
    function attach_permission_middleware(string $resource, array $permissions): void
    {
        $routes = Route::getRoutes();

        foreach ($permissions as $action => $permission) {
            if (!$permission) {
                continue;
            }

            /** @var LaravelRoute|null $route */
            $route = $routes->getByName("{$resource}.{$action}");
            if ($route) {
                $route->middleware($permission);
            }
        }
    }
}

Route::get('/', function(){
    return response()->json([
        'message' => tenant('company_name') . " is working! Kindly contact us if you have any query.",
    ]);
});

// ============================================
// TENANT AUTHENTICATION ROUTES
// ============================================
// These routes are for tenant users (employees, customers)
// They authenticate against the TENANT database
// ============================================

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\VerifyEmailController;

// Registration (tenant users only)
Route::post('/register', [AuthController::class, 'register'])
    ->name('tenant.register');

// Login (tenant users only - authenticates against tenant database)
Route::post('/login', [AuthController::class, 'tenantLogin'])
    ->name('tenant.login');

// Forgot password
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->name('tenant.password.email');

// Reset password
Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->name('tenant.password.store');

// Email verification
Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['auth:sanctum', 'signed', 'throttle:6,1'])
    ->name('tenant.verification.verify');

// Resend email verification
Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
    ->middleware(['auth:sanctum', 'throttle:6,1'])
    ->name('tenant.verification.send');

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum')
    ->name('tenant.logout');

// Get authenticated user
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    $user = $request->user();

    // Load roles with their permissions to ensure fresh data
    $user->load(['roles.permissions', 'permissions']);

    // getAllPermissions() automatically includes:
    // 1. Direct permissions assigned to the user
    // 2. Permissions from all roles the user has
    // This ensures users inherit all permissions from their roles
    $user->setRelation('all_permissions', $user->getAllPermissions());

    return new UserResource($user);
});

// Profile routes
Route::middleware('auth:sanctum')->prefix('profile')->group(function () {
    Route::get('/', [ProfileController::class, 'show']);
    Route::put('/', [ProfileController::class, 'update']);
    Route::post('/photo', [ProfileController::class, 'uploadPhoto']);
    Route::delete('/photo', [ProfileController::class, 'deletePhoto']);
    Route::get('/photo', [ProfileController::class, 'getPhoto'])->name('profile.photo');
    Route::post('/change-password', [ProfileController::class, 'changePassword']);
    Route::post('/two-factor', [ProfileController::class, 'updateTwoFactor']);
    Route::post('/resend-verification', [ProfileController::class, 'resendVerification']);
    Route::get('/export', [ProfileController::class, 'exportData']);
    Route::delete('/account', [ProfileController::class, 'deleteAccount']);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('customers/list', [CustomerController::class, 'list']); // lightweight dropdown list
    Route::softApiResource('customers', CustomerController::class);
    attach_permission_middleware('customers', [
        'index' => 'permission:view-customer',
        'show' => 'permission:view-customer',
        'store' => 'permission:create-customer',
        'update' => 'permission:update-customer',
        'destroy' => 'permission:delete-customer',
        'trashed' => 'permission:view-customer',
        'restore' => 'permission:update-customer',
        'forceDelete' => 'permission:delete-customer',
    ]);
    Route::get('customers/{customer}/balance', [CustomerController::class, 'balance'])->middleware('permission:view-customer');
    Route::get('customers/{customer}/payments', [CustomerController::class, 'paymentHistory'])->middleware('permission:view-customer');
    Route::get('customers/{customer}/subscriptions', [CustomerController::class, 'subscriptionHistory'])->middleware('permission:view-customer');
    Route::softApiResource('employees', EmployeeController::class);
    attach_permission_middleware('employees', [
        'index' => 'permission:view-employee',
        'show' => 'permission:view-employee',
        'store' => 'permission:create-employee',
        'update' => 'permission:update-employee',
        'destroy' => 'permission:delete-employee',
        'trashed' => 'permission:view-employee',
        'restore' => 'permission:update-employee',
        'forceDelete' => 'permission:delete-employee',
    ]);
    Route::get('accounts/{account}/summary', [AccountController::class, 'summary'])->middleware('permission:view-account');
    Route::get('accounts/{account}/collections', [AccountController::class, 'collections'])->middleware('permission:view-account');
    Route::get('accounts/available-employees', [AccountController::class, 'availableEmployees'])->middleware('permission:create-account');
    Route::get('accounts/active', [AccountController::class, 'activeAccounts'])->middleware('permission:view-account');
    Route::post('accounts/{account}/activate', [AccountController::class, 'activate'])->middleware('permission:update-account');
    Route::post('accounts/{account}/suspend', [AccountController::class, 'suspend'])->middleware('permission:update-account');
    Route::post('accounts/{account}/close', [AccountController::class, 'close'])->middleware('permission:update-account');
    Route::apiResource('accounts', AccountController::class);
    attach_permission_middleware('accounts', [
        'index' => 'permission:view-account',
        'show' => 'permission:view-account',
        'store' => 'permission:create-account',
        'update' => 'permission:update-account',
        'destroy' => 'permission:delete-account',
    ]);
    Route::softApiResource('subscriptions', SubscriptionController::class);
    attach_permission_middleware('subscriptions', [
        'index' => 'permission:view-subscription',
        'show' => 'permission:view-subscription',
        'store' => 'permission:create-subscription',
        'update' => 'permission:update-subscription',
        'destroy' => 'permission:delete-subscription',
        'trashed' => 'permission:view-subscription',
        'restore' => 'permission:update-subscription',
        'forceDelete' => 'permission:delete-subscription',
    ]);
    Route::post('subscriptions/{subscription}/activate', [SubscriptionController::class, 'activate'])->middleware('permission:update-subscription');
    Route::post('subscriptions/{subscription}/suspend', [SubscriptionController::class, 'suspend'])->middleware('permission:update-subscription');
    Route::post('subscriptions/{subscription}/pause', [SubscriptionController::class, 'pause'])->middleware('permission:update-subscription');
    Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->middleware('permission:update-subscription');
    Route::post('subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])->middleware('permission:update-subscription');
    Route::softApiResource('payments', PaymentController::class);
    attach_permission_middleware('payments', [
        'index' => 'permission:view-payment',
        'show' => 'permission:view-payment',
        'store' => 'permission:create-payment',
        'update' => 'permission:update-payment',
        'destroy' => 'permission:delete-payment',
        'trashed' => 'permission:view-payment',
        'restore' => 'permission:update-payment',
        'forceDelete' => 'permission:delete-payment',
    ]);

    // Invoices
    Route::apiResource('invoices', InvoiceController::class);
    attach_permission_middleware('invoices', [
        'index' => 'permission:view-invoice',
        'show' => 'permission:view-invoice',
        'store' => 'permission:create-invoice',
        'update' => 'permission:update-invoice',
        'destroy' => 'permission:delete-invoice',
    ]);
    Route::post('invoices/{invoice}/send', [InvoiceController::class, 'send'])->middleware('permission:update-invoice');
    Route::post('invoices/{invoice}/mark-paid', [InvoiceController::class, 'markAsPaid'])->middleware('permission:update-invoice');
    Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->middleware('permission:update-invoice');
    Route::post('invoices/{invoice}/duplicate', [InvoiceController::class, 'duplicate'])->middleware('permission:create-invoice');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->middleware('permission:view-invoice');
    Route::get('invoices/{invoice}/preview', [InvoiceController::class, 'previewPdf'])->middleware('permission:view-invoice');
    Route::get('invoices-statistics', [InvoiceController::class, 'statistics'])->middleware('permission:view-invoice');
    Route::post('invoices-from-subscription', [InvoiceController::class, 'generateFromSubscription'])->middleware('permission:create-invoice');
    Route::post('invoices-from-payment', [InvoiceController::class, 'generateFromPayment'])->middleware('permission:create-invoice');

    Route::apiResource('packages', PackageController::class);
    attach_permission_middleware('packages', [
        'index' => 'permission:view-package',
        'show' => 'permission:view-package',
        'store' => 'permission:create-package',
        'update' => 'permission:update-package',
        'destroy' => 'permission:delete-package',
    ]);
    Route::get('areas/{id}/delete-info', [AreaController::class, 'deleteInfo'])->middleware('permission:delete-area');
    Route::apiResource('areas', AreaController::class);
    attach_permission_middleware('areas', [
        'index' => 'permission:view-area',
        'show' => 'permission:view-area',
        'store' => 'permission:create-area',
        'update' => 'permission:update-area',
        'destroy' => 'permission:delete-area',
    ]);
    Route::apiResource('equipments', EquipmentController::class);
    attach_permission_middleware('equipments', [
        'index' => 'permission:view-equipment',
        'show' => 'permission:view-equipment',
        'store' => 'permission:create-equipment',
        'update' => 'permission:update-equipment',
        'destroy' => 'permission:delete-equipment',
    ]);
    Route::apiResource('inventory', InventoryController::class);
    attach_permission_middleware('inventory', [
        'index' => 'permission:view-inventory',
        'show' => 'permission:view-inventory',
        'store' => 'permission:create-inventory',
        'update' => 'permission:update-inventory',
        'destroy' => 'permission:delete-inventory',
    ]);
    Route::get('inventory-statistics', [InventoryController::class, 'statistics'])->middleware('permission:view-inventory');
    Route::apiResource('complaints', ComplaintController::class);
    attach_permission_middleware('complaints', [
        'index' => 'permission:view-complaint',
        'show' => 'permission:view-complaint',
        'store' => 'permission:create-complaint',
        'update' => 'permission:update-complaint',
        'destroy' => 'permission:delete-complaint',
    ]);
    Route::get('complaints/{complaint}/customer-complaints', [ComplaintController::class, 'getCustomerComplaints'])->middleware('permission:view-complaint');
    Route::get('complaints/analytics/overview', [ComplaintController::class, 'analytics'])->middleware('permission:view-complaint');
    Route::apiResource('tasks', TaskController::class);
    attach_permission_middleware('tasks', [
        'index' => 'permission:view-task',
        'show' => 'permission:view-task',
        'store' => 'permission:create-task',
        'update' => 'permission:update-task',
        'destroy' => 'permission:delete-task',
    ]);
    Route::post('tasks/{task}/start', [TaskController::class, 'start'])->middleware('permission:update-task');
    Route::post('tasks/{task}/complete', [TaskController::class, 'complete'])->middleware('permission:update-task');
    Route::get('tasks/{task}/employee-tasks', [TaskController::class, 'getEmployeeTasks'])->middleware('permission:view-task');
    Route::apiResource('communications', CommunicationController::class);
    attach_permission_middleware('communications', [
        'index' => 'permission:view-communication',
        'show' => 'permission:view-communication',
        'store' => 'permission:create-communication',
        'update' => 'permission:update-communication',
        'destroy' => 'permission:delete-communication',
    ]);
    Route::post('communications/{communication}/send', [CommunicationController::class, 'send'])->middleware('permission:update-communication');
    Route::get('communication-template-tokens', [CommunicationTemplateController::class, 'tokens'])->middleware('permission:view-communication');
    Route::apiResource('communication-templates', CommunicationTemplateController::class)->except(['show']);
    attach_permission_middleware('communication-templates', [
        'index' => 'permission:view-communication',
        'store' => 'permission:create-communication',
        'update' => 'permission:update-communication',
        'destroy' => 'permission:delete-communication',
    ]);
    Route::apiResource('roles', RoleController::class);
    attach_permission_middleware('roles', [
        'index' => 'permission:roles-settings',
        'show' => 'permission:roles-settings',
        'store' => 'permission:roles-settings',
        'update' => 'permission:roles-settings',
        'destroy' => 'permission:roles-settings',
    ]);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('revenue', [ReportController::class, 'revenue'])->middleware('permission:reports-dashboard');
        Route::get('subscriptions', [ReportController::class, 'subscriptions'])->middleware('permission:reports-dashboard');
        Route::get('customers', [ReportController::class, 'customers'])->middleware('permission:reports-dashboard');
        Route::get('tasks', [ReportController::class, 'tasks'])->middleware('permission:reports-dashboard');
        Route::get('complaints', [ReportController::class, 'complaints'])->middleware('permission:reports-dashboard');
        Route::get('dashboard', [ReportController::class, 'dashboard'])->middleware('permission:view-dashboard');
});

    // Contacts
    Route::get('contacts', [ContactController::class, 'index'])->middleware('permission:view-customer');
    Route::get('contacts/{id}', [ContactController::class, 'show'])->middleware('permission:view-customer');

    // Communication Settings
    Route::prefix('communication-settings')->group(function () {
        Route::get('/', [CommunicationSettingController::class, 'index'])->middleware('permission:view-setting');
        Route::get('/{channel}', [CommunicationSettingController::class, 'show'])->middleware('permission:view-setting');
        Route::put('/{channel}', [CommunicationSettingController::class, 'update'])->middleware('permission:update-setting');
    });

    // General Settings
    Route::get('general-settings', [GeneralSettingController::class, 'show'])->middleware('permission:view-setting');
    Route::put('general-settings', [GeneralSettingController::class, 'update'])->middleware('permission:update-setting');

    // Dashboard Overview
    Route::get('dashboard/overview', [DashboardController::class, 'overview'])->middleware('permission:view-dashboard');

    // Excel Import
    Route::prefix('import')->group(function () {
        Route::post('validate', [\App\Http\Controllers\ExcelImportController::class, 'validate'])->middleware('permission:view-customer|view-employee|view-package|view-area|view-subscription|view-payment|view-complaint|view-task');
        Route::post('excel', [\App\Http\Controllers\ExcelImportController::class, 'import'])->middleware('permission:create-customer|create-employee|create-package|create-area|create-subscription|create-payment|create-complaint|create-task');
        Route::post('excel/stream', [\App\Http\Controllers\ExcelImportController::class, 'importStream'])->middleware('permission:create-customer|create-employee|create-package|create-area|create-subscription|create-payment|create-complaint|create-task');
        Route::get('template', [\App\Http\Controllers\ExcelImportController::class, 'getTemplate'])->middleware('permission:view-customer|view-employee|view-package|view-area|view-subscription|view-payment|view-complaint|view-task');
    });
});

// WhatsApp Webhooks (public routes, but should be secured with tokens)
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handleWebhook']);
Route::get('/webhooks/whatsapp/verify', [WhatsAppWebhookController::class, 'verifyWebhook']);
