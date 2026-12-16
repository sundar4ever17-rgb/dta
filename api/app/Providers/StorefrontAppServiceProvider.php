<?php

namespace App\Providers;

use App\Http\Middleware\StorefrontAppSession;
use App\Http\Middleware\AuthorizeStorefrontCustomerResource;
use Fleetbase\FleetOps\Http\Controllers\Api\v1\OrderController;
use Fleetbase\FleetOps\Http\Controllers\Api\v1\PlaceController;
use Fleetbase\FleetOps\Http\Controllers\Api\v1\TrackingStatusController;
use Fleetbase\FleetOps\Models\Order;
use Fleetbase\FleetOps\Models\Place;
use Fleetbase\FleetOps\Models\TrackingStatus;
use Fleetbase\Storefront\Http\Middleware\SetStorefrontSession;
use Fleetbase\Support\ApiModelCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class StorefrontAppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('storefront-app.php'), 'storefront-app');
        if (config('storefront-app.enabled')) {
            $this->app->bind(SetStorefrontSession::class, StorefrontAppSession::class);
        }
    }

    public function boot(): void
    {
        if (!config('storefront-app.enabled')) {
            return;
        }
        // Storefront clients share the public store key. Core's default cache
        // scope includes that key/company, but not the customer's identity.
        // Keep cached customer lists distinct without changing vendor code.
        config(['api.cache.scope.session' => array_values(array_unique([
            ...(config('api.cache.scope.session') ?? ApiModelCache::SESSION_SCOPE), 'customer',
        ]))]);
        // These scopes are active only inside the customer bridge. Resolve the
        // identity from each request so Octane cannot retain another customer.
        Order::addGlobalScope('storefront-app-customer', function (Builder $query) {
            if ($customer = request()->attributes->get('storefront-app.order-customer')) {
                $query->where('orders.company_uuid', $customer->company_uuid)
                    ->where('orders.customer_uuid', $customer->uuid)
                    ->where('orders.meta->storefront_id', session('storefront_store_public_id'));
            }
        });
        Place::addGlobalScope('storefront-app-customer', function (Builder $query) {
            if ($customer = request()->attributes->get('storefront-app.place-customer')) {
                $query->where('places.company_uuid', $customer->company_uuid)->where('places.owner_uuid', $customer->uuid);
            }
        });
        TrackingStatus::addGlobalScope('storefront-app-customer', function (Builder $query) {
            if (request()->attributes->get('storefront-app.order-customer')) {
                $query->whereIn('tracking_statuses.tracking_number_uuid', Order::select('tracking_number_uuid'));
            }
        });

        Route::prefix('storefront-app/v1')->middleware(['storefront.api', AuthorizeStorefrontCustomerResource::class])->group(function () {
            Route::get('orders', [OrderController::class, 'query']);
            Route::get('orders/{id}', [OrderController::class, 'find']);
            Route::get('orders/{id}/tracker', [OrderController::class, 'trackerData']);
            Route::get('orders/{id}/eta', [OrderController::class, 'etaData']);
            Route::get('orders/{id}/distance-and-time', [OrderController::class, 'getDistanceMatrix']);
            Route::get('tracking-statuses', [TrackingStatusController::class, 'query']);
            Route::get('places', [PlaceController::class, 'query']);
            Route::get('places/{id}', [PlaceController::class, 'find']);
            Route::post('places', [PlaceController::class, 'create']);
            Route::put('places/{id}', [PlaceController::class, 'update']);
            Route::delete('places/{id}', [PlaceController::class, 'delete']);
        });

        $this->app->booted(function () {
            foreach ($this->app['router']->getRoutes() as $route) {
                if ($route->uri() === 'storefront/v1/customers/login') {
                    $route->middleware('throttle:10,1,storefront-app-login');
                }
            }
        });
    }
}
