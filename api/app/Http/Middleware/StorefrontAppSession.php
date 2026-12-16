<?php

namespace App\Http\Middleware;

use Fleetbase\FleetOps\Models\Contact;
use Fleetbase\Models\User;
use Fleetbase\Storefront\Http\Middleware\SetStorefrontSession;
use Fleetbase\Storefront\Models\Checkout;
use Fleetbase\Storefront\Models\Cart;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/** Reuse Storefront credentials while binding every customer token to its tenant. */
class StorefrontAppSession extends SetStorefrontSession
{
    public function setupCustomerSession(Request $request)
    {
        $request->session()->forget(['customer', 'customer_id', 'contact_id', 'user', 'is_customer', 'is_driver', 'is_admin']);
        $request->attributes->remove('storefront-app.customer');
        $token = $request->header('Customer-Token');
        if (!$token) {
            return;
        }
        $access = PersonalAccessToken::findToken($token);
        $user = $access?->tokenable;
        if (!$access || !$user instanceof User || $user->status === 'inactive' || ($access->expires_at && $access->expires_at->isPast())) {
            $this->deny('Your customer session has expired.', 401);
        }
        $customer = Contact::where('company_uuid', session('company'))->where('user_uuid', $user->uuid)
            ->when(Str::isUuid($access->name), fn ($query) => $query->where('uuid', $access->name))->first();
        if (!$customer) {
            $this->deny('This customer session does not belong to this storefront.', 401);
        }
        $request->attributes->set('storefront-app.customer', $customer);
        session([
            'customer' => $customer->uuid, 'contact_id' => $customer->public_id,
            'customer_id' => Str::replaceFirst('contact', 'customer', $customer->public_id),
            'user' => $user->uuid, 'is_customer' => true, 'is_driver' => false, 'is_admin' => false,
        ]);
        $request->setUserResolver(fn () => $user);
    }

    public function handle(Request $request, \Closure $next)
    {
        return parent::handle($request, function (Request $request) use ($next) {
            $customer = $request->attributes->get('storefront-app.customer');
            try {
                $cartId = $request->input('cart');
                if (preg_match('#^storefront/v1/carts/([^/]+)#', $request->path(), $match)) {
                    $cartId = $match[1];
                }
                if (is_string($cartId)) {
                    $cart = Cart::where('company_uuid', session('company'))
                        ->where(fn ($query) => $query->where('public_id', $cartId)->orWhere('unique_identifier', $cartId))->first();
                    if ($cart?->customer_id && (!$customer || str_replace('customer_', 'contact_', $cart->customer_id) !== $customer->public_id)) {
                        $this->deny('Cart not found.', 404);
                    }
                    if ($cart && session('storefront_store_public_id')) {
                        foreach ($cart->items ?? [] as $item) {
                            if (($item->store_id ?? null) !== session('storefront_store_public_id')) {
                                $this->deny('Cart not found for this store.', 404);
                            }
                        }
                    }
                }
                if ($request->is('storefront/v1/checkouts/*')) {
                    if (!$customer) {
                        $this->deny('Sign in to place or view an order.', 401);
                    }
                    if ($token = $request->input('token')) {
                        $checkout = Checkout::where('token', $token)->where('company_uuid', $customer->company_uuid)
                            ->where('owner_uuid', $customer->uuid)
                            ->when(session('storefront_network'), fn ($query) => $query->where('network_uuid', session('storefront_network')),
                                fn ($query) => $query->where('store_uuid', session('storefront_store')))->first();
                        if (!$checkout) {
                            $this->deny('Checkout not found.', 404);
                        }
                    }
                }
                return $next($request);
            } finally {
                $request->attributes->remove('storefront-app.customer');
            }
        });
    }

    private function deny(string $message, int $status): never
    {
        throw new HttpResponseException(response()->json(['error' => $message], $status));
    }
}
