<?php

namespace App\Providers;

use App\Http\Middleware\AuthenticateNavigatorRequests;
use Fleetbase\FleetOps\Models\Order;
use Fleetbase\FleetOps\Models\Driver;
use Fleetbase\FleetOps\Models\Payload;
use Fleetbase\FleetOps\Models\Entity;
use Fleetbase\FleetOps\Models\Manifest;
use Fleetbase\FleetOps\Models\ManifestStop;
use Fleetbase\Http\Middleware\AuthenticateOnceWithBasicAuth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\ServiceProvider;

class NavigatorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('navigator.php'), 'navigator');
        if (config('navigator.enabled')) {
            $this->app->bind(AuthenticateOnceWithBasicAuth::class, AuthenticateNavigatorRequests::class);
        }
    }

    public function boot(): void
    {
        if (!config('navigator.enabled')) {
            return;
        }

        // Read request-local context at query time. Never capture a driver in a
        // static scope: Octane reuses the model between drivers and operators.
        Order::addGlobalScope('navigator-assignment', function (Builder $query) {
            $driver = request()->attributes->get('navigator.driver');
            if ($driver) {
                $query->where('orders.company_uuid', $driver->company_uuid)
                    ->where('orders.driver_assigned_uuid', $driver->uuid);
            }
        });
        Driver::addGlobalScope('navigator-identity', function (Builder $query) {
            if ($driver = request()->attributes->get('navigator.driver')) {
                $query->where('drivers.user_uuid', $driver->user_uuid);
            }
        });
        Payload::addGlobalScope('navigator-assignment', function (Builder $query) {
            if (request()->attributes->get('navigator.driver')) {
                $query->whereIn('payloads.uuid', Order::select('payload_uuid'));
            }
        });
        Entity::addGlobalScope('navigator-assignment', function (Builder $query) {
            if (request()->attributes->get('navigator.driver')) {
                $query->whereIn('entities.payload_uuid', Order::select('payload_uuid'));
            }
        });
        Manifest::addGlobalScope('navigator-assignment', function (Builder $query) {
            if ($driver = request()->attributes->get('navigator.driver')) {
                $query->where('manifests.company_uuid', $driver->company_uuid)->where('manifests.driver_uuid', $driver->uuid);
            }
        });
        ManifestStop::addGlobalScope('navigator-assignment', function (Builder $query) {
            if (request()->attributes->get('navigator.driver')) {
                $query->whereIn('manifest_stops.manifest_uuid', Manifest::select('uuid'));
            }
        });

        $this->app->booted(function () {
            foreach ($this->app['router']->getRoutes() as $route) {
                if (in_array($route->uri(), AuthenticateNavigatorRequests::BOOTSTRAP_PATHS, true)) {
                    $route->middleware('throttle:10,1,navigator-auth');
                }
            }
        });
    }
}
