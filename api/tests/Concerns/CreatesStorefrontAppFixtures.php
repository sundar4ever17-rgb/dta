<?php

namespace Tests\Concerns;

use Fleetbase\FleetOps\Models\Contact;
use Fleetbase\FleetOps\Models\Place;
use Fleetbase\LaravelMysqlSpatial\Types\Point;
use Fleetbase\Models\Company;
use Fleetbase\Models\Category;
use Fleetbase\Models\User;
use Fleetbase\Storefront\Models\Product;
use Fleetbase\Storefront\Models\Store;
use Fleetbase\Storefront\Models\StoreLocation;
use Illuminate\Support\Str;

trait CreatesStorefrontAppFixtures
{
    protected function saveShopFixture(string $class, string $prefix, array $attributes)
    {
        $record = new $class();
        $record->forceFill(['uuid' => (string) Str::uuid(), 'public_id' => $prefix . '_' . Str::random(10), ...$attributes])->saveQuietly();
        return $record;
    }

    protected function shopFixture(): array
    {
        $company = Company::create(['name' => 'Storefront integration test ' . Str::random(10)]);
        $store = $this->saveShopFixture(Store::class, 'store', [
            'company_uuid' => $company->uuid, 'name' => 'Integration Test Shop', 'key' => 'store_' . Str::random(40),
            'currency' => 'INR', 'online' => true, 'timezone' => 'Asia/Kolkata',
            'options' => ['pickup_enabled' => true, 'cod_enabled' => true, 'auto_accept_orders' => false, 'auto_dispatch' => false],
        ]);
        $place = $this->saveShopFixture(Place::class, 'place', [
            'company_uuid' => $company->uuid, 'name' => 'Integration pickup counter', 'street1' => '1 Test Street',
            'city' => 'Bengaluru', 'country' => 'IN', 'location' => new Point(12.9716, 77.5946),
        ]);
        $location = $this->saveShopFixture(StoreLocation::class, 'store_location', [
            'store_uuid' => $store->uuid, 'place_uuid' => $place->uuid,
            'name' => 'Pickup counter',
        ]);
        $category = $this->saveShopFixture(Category::class, 'category', [
            'company_uuid' => $company->uuid, 'owner_uuid' => $store->uuid, 'owner_type' => 'storefront:store',
            'for' => 'storefront_product', 'name' => 'Pantry', 'slug' => 'pantry',
        ]);
        $product = $this->saveShopFixture(Product::class, 'product', [
            'company_uuid' => $company->uuid, 'store_uuid' => $store->uuid,
            'category_uuid' => $category->uuid,
            'name' => 'Integration Pantry Box', 'description' => 'Disposable integration test product',
            'price' => 19900, 'currency' => 'INR', 'is_available' => true, 'can_pickup' => true,
            'track_inventory' => false, 'status' => 'published',
        ]);
        return compact('company', 'store', 'place', 'location', 'product');
    }

    protected function shopCustomer(Company $company, ?string $password = null): array
    {
        $password ??= 'Shop-test-password-234!';
        $user = $this->saveShopFixture(User::class, 'user', [
            'company_uuid' => $company->uuid, 'name' => 'Shop verification customer',
            'email' => Str::random(16) . '@example.test', 'phone' => '+919' . random_int(100000000, 999999999),
            'password' => $password, 'type' => 'customer', 'status' => 'active', 'email_verified_at' => now(),
        ]);
        $customer = $this->saveShopFixture(Contact::class, 'contact', [
            'company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'name' => $user->name,
            'email' => $user->email, 'phone' => $user->phone, 'type' => 'customer',
        ]);
        $token = $user->createToken($customer->uuid)->plainTextToken;
        return compact('user', 'customer', 'token', 'password');
    }
}
