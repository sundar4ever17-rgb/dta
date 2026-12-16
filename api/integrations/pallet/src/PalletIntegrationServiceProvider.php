<?php

namespace Fleetbase\PalletIntegration;

use Fleetbase\Http\Middleware\AuthorizationGuard;
use Illuminate\Support\ServiceProvider;

class PalletIntegrationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SetupPermissions::class]);
        }

        // Apply only to Pallet's console API. Public organization API credentials
        // retain the official extension's authentication and company scoping.
        $this->app->booted(function () {
            $prefix = trim(config('pallet.api.routing.prefix', 'pallet'), '/') . '/'
                . trim(config('pallet.api.routing.internal_prefix', 'int'), '/') . '/v1/';

            foreach ($this->app['router']->getRoutes() as $route) {
                if (str_starts_with($route->uri(), $prefix)) {
                    // Core cannot resolve permissions for Pallet's search, metrics
                    // and Storefront controllers. Use one guard for every route.
                    $route->withoutMiddleware([AuthorizationGuard::class]);
                    $route->middleware(AuthorizePallet::class);
                }
            }
        });
    }
}
