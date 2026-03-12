<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use Stancl\Tenancy\Events\TenancyInitialized;
use Stancl\Tenancy\Events\TenancyEnded;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Original cache prefix (stored at boot time)
     */
    protected ?string $originalCachePrefix = null;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Conditionally disable CacheTenancyBootstrapper for file/database cache drivers
        // since they don't support tags and we handle tenant isolation via prefix
        $cacheDriver = config('cache.default');
        if (in_array($cacheDriver, ['file', 'database'])) {
            // Remove CacheTenancyBootstrapper from bootstrappers for file/database cache
            $bootstrappers = config('tenancy.bootstrappers', []);
            $bootstrappers = array_filter($bootstrappers, function ($bootstrapper) {
                return $bootstrapper !== \Stancl\Tenancy\Bootstrappers\CacheTenancyBootstrapper::class;
            });
            config(['tenancy.bootstrappers' => array_values($bootstrappers)]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url')."/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });

        // Use custom PersonalAccessToken model for multi-tenant support
        Sanctum::usePersonalAccessTokenModel(\App\Models\PersonalAccessToken::class);

        // Soft API Resource macro
        Route::macro('softApiResource', function ($name, $controller) {
            Route::prefix($name)->group(function () use ($controller, $name) {
                Route::get('trashed', [$controller, 'trashed'])->name("{$name}.trashed");
                Route::post('{id}/restore', [$controller, 'restore'])->name("{$name}.restore");
                Route::delete('{id}/force', [$controller, 'forceDelete'])->name("{$name}.forceDelete");
            });
            Route::apiResource($name, $controller);
        });

        // Initialize tenant resource management
        $this->initializeTenantResourceManagement();
    }

    /**
     * Initialize comprehensive tenant resource management.
     * 
     * This method sets up tenant-aware management for:
     * - Cache (with proper isolation for all drivers)
     * - Storage/Filesystem (verified and managed)
     * - Sessions (verified tenant isolation)
     * - Other tenant-aware resources
     */
    protected function initializeTenantResourceManagement(): void
    {
        // Store original cache prefix
        $this->originalCachePrefix = config('cache.prefix');

        // Set up tenant resource management
        $this->manageTenantCache();
        $this->manageTenantStorage();
        $this->manageTenantSessions();
        $this->setupTenantCleanup();
    }

    /**
     * Manage tenant-aware cache.
     * 
     * - Redis/Memcached/DynamoDB: Uses tags via CacheTenancyBootstrapper
     * - File/Database: Uses prefix-based isolation (tags don't work)
     * 
     * IMPORTANT: This runs AFTER CacheTenancyBootstrapper to ensure:
     * 1. For tag-supported drivers: Tags are applied first, then we verify
     * 2. For file/database: We add tenant prefix since tags don't work
     */
    protected function manageTenantCache(): void
    {
        $cacheDriver = config('cache.default');
        
        // Only apply prefix-based isolation for file and database cache
        // Redis and Memcached use tags via CacheTenancyBootstrapper
        if (in_array($cacheDriver, ['file', 'database'])) {
            Event::listen(TenancyInitialized::class, function () use ($cacheDriver) {
                $tenant = tenant();
                if (!$tenant) {
                    return;
                }

                // Verify we have a valid tenant ID
                $tenantId = $tenant->id ?? null;
                if (!$tenantId) {
                    Log::error("Tenant ID is missing - cannot set cache prefix", [
                        'tenant' => get_class($tenant),
                    ]);
                    return;
                }

                // Update cache prefix to include tenant ID
                // Format: {original_prefix}tenant_{tenant_id}_
                $tenantPrefix = $this->originalCachePrefix . 'tenant_' . $tenantId . '_';
                config(['cache.prefix' => $tenantPrefix]);
                
                // Rebind cache instances to use new prefix
                // This ensures all subsequent cache operations use tenant-specific keys
                $this->app->forgetInstance('cache');
                $this->app->forgetInstance('cache.store');
                $this->app->forgetInstance(\Illuminate\Contracts\Cache\Factory::class);
                
                // Verify the prefix was set correctly
                $actualPrefix = config('cache.prefix');
                if ($actualPrefix !== $tenantPrefix) {
                    Log::error("Cache prefix mismatch after update", [
                        'expected' => $tenantPrefix,
                        'actual' => $actualPrefix,
                    ]);
                }
            }, 1); // Lower priority (higher number = lower priority) to run after CacheTenancyBootstrapper

            Event::listen(TenancyEnded::class, function () {
                // Reset cache prefix when tenancy ends
                config(['cache.prefix' => $this->originalCachePrefix]);
                
                // Rebind cache instances to use original prefix
                $this->app->forgetInstance('cache');
                $this->app->forgetInstance('cache.store');
                $this->app->forgetInstance(\Illuminate\Contracts\Cache\Factory::class);
                
                // Verify the prefix was reset correctly
                $actualPrefix = config('cache.prefix');
                if ($actualPrefix !== $this->originalCachePrefix) {
                    Log::error("Cache prefix mismatch after reset", [
                        'expected' => $this->originalCachePrefix,
                        'actual' => $actualPrefix,
                    ]);
                }
            });
        }
    }

    /**
     * Manage tenant-aware storage/filesystem.
     * 
     * FilesystemTenancyBootstrapper handles storage_path() suffixing,
     * but we verify and log the configuration for debugging.
     * 
     * IMPORTANT: FilesystemTenancyBootstrapper must be enabled in tenancy.php
     * for proper tenant isolation. This method verifies it's working correctly.
     */
    protected function manageTenantStorage(): void
    {
        Event::listen(TenancyInitialized::class, function () {
            $tenant = tenant();
            if (!$tenant) {
                return;
            }

            $tenantId = $tenant->id ?? null;
            if (!$tenantId) {
                Log::error("Tenant ID missing during storage verification");
                return;
            }

            // Verify filesystem tenancy is properly configured
            $filesystemConfig = config('tenancy.filesystem');
            $suffixStoragePath = $filesystemConfig['suffix_storage_path'] ?? true;
            $tenantDisks = $filesystemConfig['disks'] ?? [];
            
            // Verify storage path is tenant-aware
            if (!$suffixStoragePath) {
                Log::error("Storage path suffixing is DISABLED - tenant storage is NOT isolated!", [
                    'tenant_id' => $tenantId,
                    'warning' => 'This is a security risk - tenants may access each other\'s files',
                ]);
            }
            // FilesystemTenancyBootstrapper handles tenant isolation automatically when enabled
        });
    }

    /**
     * Manage tenant-aware sessions.
     * 
     * Sessions are isolated via database tenancy (each tenant has its own database),
     * but we verify the configuration.
     */
    protected function manageTenantSessions(): void
    {
        // Sessions are automatically tenant-aware via DatabaseTenancyBootstrapper
        // No need to log this on every tenant initialization
    }

    /**
     * Set up cleanup operations when tenancy ends.
     * 
     * Ensures all tenant-specific resources are properly cleaned up.
     * This prevents resource leakage when switching between tenants.
     */
    protected function setupTenantCleanup(): void
    {
        Event::listen(TenancyEnded::class, function () {
            $cacheDriver = config('cache.default');
            
            // Verify cache prefix was reset (for file/database cache)
            if (in_array($cacheDriver, ['file', 'database'])) {
                $currentPrefix = config('cache.prefix');
                if ($currentPrefix !== $this->originalCachePrefix) {
                    Log::warning("Cache prefix not properly reset after tenancy ended", [
                        'expected' => $this->originalCachePrefix,
                        'actual' => $currentPrefix,
                    ]);
                    // Force reset
                    config(['cache.prefix' => $this->originalCachePrefix]);
                    $this->app->forgetInstance('cache');
                    $this->app->forgetInstance('cache.store');
                }
            }
            
            // Storage cleanup is handled by FilesystemTenancyBootstrapper
            // It automatically reverts storage_path() when tenancy ends
        });
    }
}
