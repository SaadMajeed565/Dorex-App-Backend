<?php

use App\Http\Controllers\{AreaController, ComplaintController, CommunicationController, CommunicationTemplateController, CustomerController, DashboardController, EmployeeController, EquipmentController, GeneralSettingController, PackageController, PaymentController, RoleController, SubscriptionController, TaskController};
use Illuminate\Http\Request;
use App\Http\Resources\User\UserResource;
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
    return 'api is working! dont worry, just relax';
});


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    $user = $request->user()->load(['roles', 'permissions']);
    $user->setRelation('all_permissions', $user->getAllPermissions());

    return new UserResource($user);
});

Route::middleware(['auth:sanctum'])->group(function () {
    // Route::post('customers/{id}/suspend', CustomerController::class);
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
    Route::apiResource('packages', PackageController::class);
    attach_permission_middleware('packages', [
        'index' => 'permission:view-package',
        'show' => 'permission:view-package',
        'store' => 'permission:create-package',
        'update' => 'permission:update-package',
        'destroy' => 'permission:delete-package',
    ]);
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
    Route::apiResource('complaints', ComplaintController::class);
    attach_permission_middleware('complaints', [
        'index' => 'permission:view-complaint',
        'show' => 'permission:view-complaint',
        'store' => 'permission:create-complaint',
        'update' => 'permission:update-complaint',
        'destroy' => 'permission:delete-complaint',
    ]);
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
        Route::get('revenue', [App\Http\Controllers\ReportController::class, 'revenue'])->middleware('permission:reports-dashboard');
        Route::get('subscriptions', [App\Http\Controllers\ReportController::class, 'subscriptions'])->middleware('permission:reports-dashboard');
        Route::get('customers', [App\Http\Controllers\ReportController::class, 'customers'])->middleware('permission:reports-dashboard');
        Route::get('tasks', [App\Http\Controllers\ReportController::class, 'tasks'])->middleware('permission:reports-dashboard');
        Route::get('complaints', [App\Http\Controllers\ReportController::class, 'complaints'])->middleware('permission:reports-dashboard');
        Route::get('dashboard', [App\Http\Controllers\ReportController::class, 'dashboard'])->middleware('permission:view-dashboard');
    });
    
    // Contacts
    Route::get('contacts', [App\Http\Controllers\ContactController::class, 'index'])->middleware('permission:view-customer');
    Route::get('contacts/{id}', [App\Http\Controllers\ContactController::class, 'show'])->middleware('permission:view-customer');
    
    // Communication Settings
    Route::prefix('communication-settings')->group(function () {
        Route::get('/', [App\Http\Controllers\CommunicationSettingController::class, 'index'])->middleware('permission:view-setting');
        Route::get('/{channel}', [App\Http\Controllers\CommunicationSettingController::class, 'show'])->middleware('permission:view-setting');
        Route::put('/{channel}', [App\Http\Controllers\CommunicationSettingController::class, 'update'])->middleware('permission:update-setting');
    });

    // General Settings
    Route::get('general-settings', [GeneralSettingController::class, 'show'])->middleware('permission:view-setting');
    Route::put('general-settings', [GeneralSettingController::class, 'update'])->middleware('permission:update-setting');

    // Dashboard Overview
    Route::get('dashboard/overview', [DashboardController::class, 'overview'])->middleware('permission:view-dashboard');
});

// WhatsApp Webhooks (public routes, but should be secured with tokens)
Route::post('/webhooks/whatsapp', [App\Http\Controllers\WhatsAppWebhookController::class, 'handleWebhook']);
Route::get('/webhooks/whatsapp/verify', [App\Http\Controllers\WhatsAppWebhookController::class, 'verifyWebhook']);


require __DIR__.'/auth.php';
