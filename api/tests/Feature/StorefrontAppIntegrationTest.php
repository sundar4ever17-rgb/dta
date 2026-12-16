<?php

namespace Tests\Feature;

use App\Http\Middleware\StorefrontAppSession;
use Fleetbase\FleetOps\Models\Order;
use Fleetbase\FleetOps\Models\Place;
use Fleetbase\Storefront\Models\Cart;
use Fleetbase\Storefront\Models\Checkout;
use Fleetbase\Support\ApiModelCache;
use Illuminate\Http\Request;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesStorefrontAppFixtures;
use Tests\TestCase;

class StorefrontAppIntegrationTest extends TestCase
{
    use DatabaseTransactions { beginDatabaseTransaction as beginIsolatedTransactions; }
    use CreatesStorefrontAppFixtures;

    protected $connectionsToTransact = ['mysql', 'storefront'];

    public function beginDatabaseTransaction(): void
    {
        // The databases use different PDOs, with storefront FKs pointing into
        // core. Those FKs cannot see another connection's uncommitted fixtures.
        // Disable their checks only on this disposable test connection; both
        // databases still roll back, and the tests assert the actual links.
        DB::connection('storefront')->statement('SET FOREIGN_KEY_CHECKS=0');
        $this->beginIsolatedTransactions();
        $this->beforeApplicationDestroyed(fn () => DB::connection('storefront')->statement('SET FOREIGN_KEY_CHECKS=1'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        Bus::fake();
        Queue::fake();
        config(['broadcasting.default' => 'null']);
    }

    private function customerHeaders(array $shop, array $customer): void
    {
        $this->withToken($shop['store']->key)->withHeader('Customer-Token', $customer['token']);
    }

    private function filledCart(array $shop): string
    {
        $cart = $this->getJson('/storefront/v1/carts/' . Str::uuid())->assertSuccessful()->json('id');
        $this->postJson('/storefront/v1/carts/' . $cart . '/' . $shop['product']->public_id, [
            'quantity' => 2, 'price' => 1, 'store_location' => $shop['location']->public_id,
        ])->assertSuccessful()->assertJsonPath('subtotal', 39800);
        return $cart;
    }

    public function test_catalog_and_cart_use_existing_store_key_and_server_prices(): void
    {
        $shop = $this->shopFixture();
        $foreign = $this->shopFixture();
        $this->withToken($shop['store']->key)->getJson('/storefront/v1/about')->assertOk()->assertSee($shop['store']->public_id);
        $this->getJson('/storefront/v1/products')->assertOk()->assertSee($shop['product']->public_id)->assertDontSee($foreign['product']->public_id);
        $cart = $this->filledCart($shop);
        $this->getJson('/storefront/v1/carts/' . $cart)->assertOk()->assertJsonPath('total_items', 2);
        $this->getJson('/v1/drivers')->assertUnauthorized();
    }

    public function test_existing_password_login_creates_customer_session_and_rejects_bad_credentials(): void
    {
        $shop = $this->shopFixture();
        $customer = $this->shopCustomer($shop['company']);
        $login = $this->withToken($shop['store']->key)->postJson('/storefront/v1/customers/login', [
            'identity' => $customer['user']->email, 'password' => $customer['password'],
        ])->assertOk();
        $this->assertNotEmpty($login->json('token'));
        $this->withHeader('Customer-Token', $login->json('token'))->getJson('/storefront/v1/customers/places')->assertOk();
        $this->withHeader('Customer-Token', '')->postJson('/storefront/v1/customers/login', [
            'identity' => $customer['user']->email, 'password' => 'wrong',
        ])->assertUnauthorized();
    }

    public function test_shared_store_key_cannot_share_customer_query_cache_entries(): void
    {
        $shop = $this->shopFixture();
        $customer = $this->shopCustomer($shop['company']);
        $other = $this->shopCustomer($shop['company']);
        $request = Request::create('/storefront-app/v1/orders');
        $request->setLaravelSession(app('session')->driver());
        session(['company' => $shop['company']->uuid, 'api_credential' => $shop['store']->key, 'storefront_store' => $shop['store']->uuid]);
        session(['customer' => $customer['customer']->uuid]);
        $first = ApiModelCache::generateQueryCacheKey(new Order(), $request);
        session(['customer' => $other['customer']->uuid]);
        $second = ApiModelCache::generateQueryCacheKey(new Order(), $request);
        session()->forget('customer');
        $guest = ApiModelCache::generateQueryCacheKey(new Order(), $request);
        $this->assertNotSame($first, $second);
        $this->assertNotSame($first, $guest);
        $this->assertNotSame($second, $guest);
    }

    public function test_pickup_checkout_creates_the_existing_fleetops_order_and_is_idempotent(): void
    {
        $shop = $this->shopFixture();
        $customer = $this->shopCustomer($shop['company']);
        $this->customerHeaders($shop, $customer);
        $cart = $this->filledCart($shop);
        $customerId = str_replace('contact_', 'customer_', $customer['customer']->public_id);
        $checkout = $this->getJson('/storefront/v1/checkouts/before?' . http_build_query([
            'gateway' => 'cash', 'customer' => $customerId, 'cart' => $cart, 'pickup' => 1, 'cash' => 1,
        ]))->assertSuccessful()->json();
        $orderResponse = $this->postJson('/storefront/v1/checkouts/capture', ['token' => $checkout['token'], 'notes' => 'Integration pickup order'])
            ->assertSuccessful();
        $order = Order::where('public_id', $orderResponse->json('id'))->firstOrFail();
        $this->assertSame($shop['company']->uuid, $order->company_uuid);
        $this->assertSame($customer['customer']->uuid, $order->customer_uuid);
        $this->assertSame($shop['store']->public_id, data_get($order->meta, 'storefront_id'));
        $this->assertSame('cash', data_get($order->meta, 'gateway'));
        $this->assertSame(39800, (int) data_get($order->meta, 'subtotal'));
        $this->assertTrue((bool) data_get($order->meta, 'is_pickup'));
        $this->assertSame($shop['place']->uuid, $order->payload->pickup_uuid);
        $this->postJson('/storefront/v1/checkouts/capture', ['token' => $checkout['token']])->assertSuccessful()->assertJsonPath('id', $order->public_id);
        $this->assertSame(1, Order::where('company_uuid', $shop['company']->uuid)->count());
        $this->getJson('/storefront-app/v1/orders/' . $order->public_id)->assertOk();
        $this->getJson('/storefront/v1/customers/orders')->assertOk()->assertSee($order->public_id);
        $other = $this->shopCustomer($shop['company']);
        $this->customerHeaders($shop, $other);
        $this->getJson('/storefront-app/v1/orders/' . $order->public_id)->assertNotFound();
        $this->postJson('/storefront/v1/checkouts/capture', ['token' => $checkout['token']])->assertNotFound();
    }

    public function test_customer_tokens_carts_and_addresses_are_isolated_and_expiry_is_checked(): void
    {
        $shop = $this->shopFixture();
        $customer = $this->shopCustomer($shop['company']);
        $other = $this->shopCustomer($shop['company']);
        $foreign = $this->shopFixture();
        $this->customerHeaders($shop, $customer);
        $cart = $this->filledCart($shop);
        $place = $this->postJson('/storefront-app/v1/places', [
            'name' => 'My home', 'street1' => '10 Test Street', 'city' => 'Bengaluru', 'country' => 'IN',
            'latitude' => 12.98, 'longitude' => 77.6, 'owner' => $other['customer']->public_id,
            'company_uuid' => $foreign['company']->uuid,
        ])->assertSuccessful()->json('id');
        $record = Place::where('public_id', $place)->firstOrFail();
        $this->assertSame($customer['customer']->uuid, $record->owner_uuid);
        $this->assertSame($shop['company']->uuid, $record->company_uuid);
        $this->customerHeaders($shop, $other);
        $this->getJson('/storefront/v1/carts/' . $cart)->assertNotFound();
        $this->getJson('/storefront-app/v1/places/' . $place)->assertNotFound();
        $this->withToken($foreign['store']->key)->withHeader('Customer-Token', $customer['token'])
            ->getJson('/storefront/v1/customers/places')->assertUnauthorized();
        $expired = $customer['user']->createToken($customer['customer']->uuid, ['*'], now()->subMinute())->plainTextToken;
        $this->withToken($shop['store']->key)->withHeader('Customer-Token', $expired)->getJson('/storefront/v1/customers/places')->assertUnauthorized();
        $this->withHeader('Customer-Token', '')->getJson('/storefront-app/v1/places')->assertUnauthorized();
    }

    public function test_bridge_exposes_no_dispatch_or_catalog_management_and_does_not_leak_context(): void
    {
        $shop = $this->shopFixture();
        $customer = $this->shopCustomer($shop['company']);
        $this->customerHeaders($shop, $customer);
        $this->getJson('/storefront-app/v1/places')->assertOk();
        $this->postJson('/storefront-app/v1/orders', [])->assertMethodNotAllowed();
        $this->getJson('/storefront-app/v1/drivers')->assertNotFound();
        $this->assertNull(request()->attributes->get('storefront-app.place-customer'));
        $this->assertNull(request()->attributes->get('storefront-app.customer'));
        $routes = collect($this->app['router']->getRoutes()->getRoutes());
        foreach ($routes->filter(fn ($route) => str_starts_with($route->uri(), 'int/v1/')) as $route) {
            $this->assertNotContains(StorefrontAppSession::class, $route->gatherMiddleware());
        }
    }
}
