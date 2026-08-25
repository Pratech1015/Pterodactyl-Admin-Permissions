<?php

namespace Pterodactyl\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pterodactyl\Models\Server;
use Pterodactyl\Policies\ExtendedServerPolicy;
use Pterodactyl\Services\Servers\GetUserPermissionsService;
use Pterodactyl\Services\Servers\ExtendedGetUserPermissionsService;
use Pterodactyl\Http\Middleware\AdminPermissionMiddleware;
use Pterodactyl\Http\Middleware\InjectSidebarMiddleware;
use Pterodactyl\Http\Controllers\Api\Client\ClientController;
use Pterodactyl\Http\Controllers\Api\Client\ExtendedClientController;
use Pterodactyl\Http\Middleware\Api\Client\Server\AuthenticateServerAccess;
use Pterodactyl\Http\Middleware\Api\Client\Server\ExtendedAuthenticateServerAccess;

class AdminPermissionsServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/permissions.php', 'permissions');

        // Rebind core client-side classes with role-aware extensions so users
        // holding delegated admin permissions can access servers from the main
        // panel (list via ?type=admin, open any server, pass per-action policy
        // checks and receive root-admin-equivalent effective permissions).
        $this->app->bind(ClientController::class, ExtendedClientController::class);
        $this->app->bind(AuthenticateServerAccess::class, ExtendedAuthenticateServerAccess::class);
        $this->app->bind(GetUserPermissionsService::class, ExtendedGetUserPermissionsService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register middleware
        $this->app['router']->aliasMiddleware('admin.permission', AdminPermissionMiddleware::class);

        // Dynamically push sidebar injection middleware to the web middleware group
        $this->app['router']->pushMiddlewareToGroup('web', InjectSidebarMiddleware::class);

        // Override the Server policy with the role-aware version. This must run in
        // a booted() callback because Laravel registers core policies late (via
        // AuthServiceProvider's booting hook), which would otherwise overwrite ours.
        $this->app->booted(function () {
            Gate::policy(Server::class, ExtendedServerPolicy::class);
        });

        // Register routes
        $this->registerRoutes();

        // Register views
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'admin-permissions');

        // Publish config
        $this->publishes([
            __DIR__ . '/../../config/permissions.php' => config_path('permissions.php'),
        ], 'admin-permissions-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/../../database/migrations/' => database_path('migrations'),
        ], 'admin-permissions-migrations');

        // Publish views
        $this->publishes([
            __DIR__ . '/../../resources/views/' => resource_path('views/vendor/admin-permissions'),
        ], 'admin-permissions-views');
    }

    /**
     * Register the admin permission routes.
     */
    protected function registerRoutes(): void
    {
        Route::middleware(['web', 'auth.session', 'admin.permission:admin.roles.view'])
            ->prefix('/admin')
            ->group(__DIR__ . '/../../routes/admin-roles.php');

        Route::middleware(['web', 'auth.session'])
            ->prefix('/admin')
            ->group(__DIR__ . '/../../routes/admin-activity.php');

        Route::middleware(['web', 'auth.session'])
            ->prefix('/admin')
            ->group(__DIR__ . '/../../routes/admin-addon.php');
    }
}
