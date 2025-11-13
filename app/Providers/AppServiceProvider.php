<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url')."/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });

        // Soft API Resource macro
        Route::macro('softApiResource', function ($name, $controller) {
            Route::prefix($name)->group(function () use ($controller, $name) {
                Route::get('trashed', [$controller, 'trashed'])->name("{$name}.trashed");
                Route::post('{id}/restore', [$controller, 'restore'])->name("{$name}.restore");
                Route::delete('{id}/force', [$controller, 'forceDelete'])->name("{$name}.forceDelete");
            });
            Route::apiResource($name, $controller);
        });

    }
}
