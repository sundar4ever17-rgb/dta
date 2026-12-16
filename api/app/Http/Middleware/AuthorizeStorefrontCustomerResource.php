<?php

namespace App\Http\Middleware;

use Fleetbase\FleetOps\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class AuthorizeStorefrontCustomerResource
{
    public function handle(Request $request, \Closure $next)
    {
        $customer = $request->attributes->get('storefront-app.customer');
        if (!$customer) {
            return response()->json(['error' => 'Sign in to access your account.'], 401);
        }
        $places = $request->is('storefront-app/v1/places', 'storefront-app/v1/places/*');
        $attribute = $places ? 'storefront-app.place-customer' : 'storefront-app.order-customer';
        $request->attributes->set($attribute, $customer);
        try {
            if ($places && in_array($request->method(), ['POST', 'PUT'], true)) {
                $request->replace(Arr::except($request->all(), ['uuid', 'public_id', 'company_uuid', 'owner_uuid', 'owner_type']));
                $request->merge(['owner' => $customer->public_id]);
            }
            if (preg_match('#^storefront-app/v1/orders/([^/]+)#', $request->path(), $match)) {
                if (!Order::where(fn ($query) => $query->where('public_id', $match[1])->orWhere('uuid', $match[1]))->exists()) {
                    return response()->json(['error' => 'Order not found.'], 404);
                }
            }
            return $next($request);
        } finally {
            $request->attributes->remove($attribute);
        }
    }
}
