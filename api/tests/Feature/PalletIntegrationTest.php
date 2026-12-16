<?php

namespace Tests\Feature;

use Fleetbase\Models\Company;
use Fleetbase\Models\ApiCredential;
use Fleetbase\Models\CompanyUser;
use Fleetbase\Models\Permission;
use Fleetbase\Models\Policy;
use Fleetbase\Models\User;
use Fleetbase\Pallet\Models\Inventory;
use Fleetbase\Pallet\Models\Product;
use Fleetbase\Pallet\Models\PurchaseOrder;
use Fleetbase\Pallet\Models\PurchaseOrderItem;
use Fleetbase\Pallet\Models\SalesOrder;
use Fleetbase\Pallet\Models\SalesOrderItem;
use Fleetbase\Pallet\Models\Warehouse;
use Fleetbase\PalletIntegration\AuthorizePallet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PalletIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    private function operator(?string $policy = null): array
    {
        $company = Company::create(['name' => 'Pallet integration test ' . Str::random(8)]);
        $user = User::withoutEvents(function () use ($company) {
            $user = new User();
            $user->forceFill([
                'uuid' => (string) Str::uuid(), 'public_id' => 'user_' . Str::random(16),
                'name' => 'Pallet test operator', 'email' => Str::random(16) . '@example.test',
                'password' => bcrypt(Str::random(32)), 'company_uuid' => $company->uuid,
                'type' => 'user', 'status' => 'active', 'email_verified_at' => now(),
            ])->save();
            return $user;
        });
        $membership = CompanyUser::create([
            'company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'status' => 'active',
        ]);
        if ($policy) {
            $membership->assignPolicy($policy);
        }
        $user->setRelation('companyUser', $membership);
        Sanctum::actingAs($user, ['*']);
        $this->withSession(['company' => $company->uuid, 'user' => $user->uuid]);

        return [$company, $user];
    }

    public function test_every_pallet_console_route_is_guarded_and_other_modules_are_unchanged(): void
    {
        $routes = collect($this->app['router']->getRoutes()->getRoutes());
        $pallet = $routes->filter(fn ($route) => str_starts_with($route->uri(), 'pallet/int/v1/'));
        $this->assertGreaterThan(100, $pallet->count());
        foreach ($pallet as $route) {
            $this->assertContains(AuthorizePallet::class, $route->gatherMiddleware(), $route->uri());
        }
        foreach ($routes->filter(fn ($route) => !str_starts_with($route->uri(), 'pallet/int/v1/')) as $route) {
            $this->assertNotContains(AuthorizePallet::class, $route->gatherMiddleware(), $route->uri());
        }
        $this->getJson('/pallet/int/v1/products')->assertUnauthorized();
        $this->getJson('/pallet/v1/products')->assertUnauthorized();
    }

    public function test_read_only_policy_reads_but_cannot_write_or_run_stock_transitions(): void
    {
        $this->operator('PalletReadOnly');
        $this->getJson('/pallet/int/v1/products')->assertOk();
        $this->getJson('/pallet/int/v1/metrics/kpis')->assertOk();
        $this->getJson('/pallet/int/v1/search?query=test')->assertOk();
        $this->postJson('/pallet/int/v1/products', ['product' => ['name' => 'Denied']])->assertForbidden();
        $this->postJson('/pallet/int/v1/purchase-orders/missing/receive', ['items' => []])->assertForbidden();
        $this->postJson('/pallet/int/v1/storefront/inventory/reserve', [])->assertForbidden();
    }

    public function test_operator_without_pallet_grants_is_denied_including_metrics_and_search(): void
    {
        $this->operator();
        $this->getJson('/pallet/int/v1/products')->assertForbidden();
        $this->getJson('/pallet/int/v1/metrics/kpis')->assertForbidden();
        $this->getJson('/pallet/int/v1/search?query=test')->assertForbidden();
    }

    public function test_product_creation_and_company_isolation(): void
    {
        [$company] = $this->operator('PalletFullAccess');
        $otherCompany = Company::create(['name' => 'Other Pallet test organization']);
        $foreign = Product::create([
            'company_uuid' => $otherCompany->uuid, 'name' => 'Private foreign product',
            'sku' => 'OTHER-' . Str::random(12),
        ]);
        $sku = 'PALLET-' . Str::random(12);
        $this->postJson('/pallet/int/v1/products', ['product' => ['name' => 'Pallet smoke product', 'sku' => $sku]])
            ->assertSuccessful();
        $this->assertDatabaseHas('pallet_products', ['company_uuid' => $company->uuid, 'sku' => $sku]);
        $this->getJson('/pallet/int/v1/products')->assertOk()->assertDontSee($foreign->uuid);
        $this->getJson('/pallet/int/v1/products/' . $foreign->public_id)->assertNotFound();
    }

    public function test_receiving_purchase_order_moves_stock_and_writes_ledger(): void
    {
        [$company, $user] = $this->operator('PalletFullAccess');
        $warehouse = Warehouse::create(['company_uuid' => $company->uuid, 'name' => 'Receiving test warehouse']);
        $product = Product::create(['company_uuid' => $company->uuid, 'name' => 'Receiving test item', 'sku' => 'RCV-' . Str::random(12)]);
        $order = PurchaseOrder::create([
            'company_uuid' => $company->uuid, 'warehouse_uuid' => $warehouse->uuid,
            'created_by_uuid' => $user->uuid, 'status' => 'pending',
        ]);
        $item = PurchaseOrderItem::create([
            'purchase_order_uuid' => $order->uuid, 'product_uuid' => $product->uuid,
            'warehouse_uuid' => $warehouse->uuid, 'quantity' => 10, 'quantity_received' => 0,
        ]);

        $this->postJson('/pallet/int/v1/purchase-orders/' . $order->public_id . '/receive', [
            'items' => [['uuid' => $item->uuid, 'quantity_received' => 6]],
        ])->assertSuccessful();

        $inventory = Inventory::where('product_uuid', $product->uuid)->firstOrFail();
        $this->assertSame(6, $inventory->quantity);
        $this->assertSame(6, (int) $item->fresh()->quantity_received);
        $this->assertTrue(DB::table('pallet_stock_transactions')->where('product_uuid', $product->uuid)->exists());
    }

    public function test_permission_setup_is_additive_and_repeatable(): void
    {
        $before = Permission::where('service', '!=', 'pallet')->count();
        $directives = DB::table('directives')->count();
        $this->artisan('pallet:setup-permissions')->assertSuccessful();
        $count = Permission::where('service', 'pallet')->count();
        $this->artisan('pallet:setup-permissions')->assertSuccessful();
        $this->assertSame($count, Permission::where('service', 'pallet')->count());
        $this->assertSame($before, Permission::where('service', '!=', 'pallet')->count());
        $this->assertSame($directives, DB::table('directives')->count());
        $readPermissions = Policy::findByName('PalletReadOnly', 'sanctum')->permissions->pluck('name');
        $this->assertContains('pallet list product', $readPermissions);
        $this->assertNotContains('pallet create product', $readPermissions);
    }

    public function test_sales_fulfillment_deducts_inventory(): void
    {
        [$company] = $this->operator('PalletFullAccess');
        $warehouse = Warehouse::create(['company_uuid' => $company->uuid, 'name' => 'Fulfillment test warehouse']);
        $product = Product::create(['company_uuid' => $company->uuid, 'name' => 'Fulfillment test item']);
        $inventory = Inventory::create([
            'company_uuid' => $company->uuid, 'product_uuid' => $product->uuid,
            'warehouse_uuid' => $warehouse->uuid, 'quantity' => 10,
            'available_quantity' => 10, 'reserved_quantity' => 0, 'status' => 'active',
        ]);
        $order = SalesOrder::create([
            'company_uuid' => $company->uuid, 'warehouse_uuid' => $warehouse->uuid, 'status' => 'pending',
        ]);
        $item = SalesOrderItem::create([
            'sales_order_uuid' => $order->uuid, 'product_uuid' => $product->uuid,
            'warehouse_uuid' => $warehouse->uuid, 'quantity' => 3, 'quantity_fulfilled' => 0,
        ]);
        $this->postJson('/pallet/int/v1/sales-orders/' . $order->public_id . '/fulfill', [
            'items' => [['uuid' => $item->uuid, 'quantity_fulfilled' => 3, 'inventory_uuid' => $inventory->uuid]],
        ])->assertSuccessful();
        $this->assertSame(7, $inventory->fresh()->quantity);
        $this->assertSame(3, (int) $item->fresh()->quantity_fulfilled);
    }

    public function test_organization_bearer_api_creates_and_reads_public_ids(): void
    {
        [$company, $user] = $this->operator('PalletFullAccess');
        $company->update(['owner_uuid' => $user->uuid]);
        $credential = ApiCredential::create([
            'company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'name' => 'Pallet integration test',
        ])->fresh();
        $this->withToken($credential->key);
        $created = $this->postJson('/pallet/v1/products', [
            'name' => 'Public API test product', 'sku' => 'API-' . Str::random(12),
        ])->assertSuccessful();
        $id = $created->json('id');
        $this->assertStringStartsWith('product_', $id);
        $this->assertArrayNotHasKey('uuid', $created->json());
        $this->getJson('/pallet/v1/products/' . $id)->assertOk()->assertJsonPath('id', $id);
        $otherCompany = Company::create(['name' => 'Other API test company']);
        $foreign = Product::create(['company_uuid' => $otherCompany->uuid, 'name' => 'Foreign public product']);
        $this->getJson('/pallet/v1/products/' . $foreign->public_id)->assertNotFound();
    }

    public function test_permission_mapping_covers_nested_and_transition_endpoints(): void
    {
        $guard = new AuthorizePallet();
        foreach ([
            ['GET', 'products', ['product', 'list']],
            ['POST', 'products/a/variants', ['product-variant', 'create']],
            ['PATCH', 'purchase-orders/a/items/b', ['purchase-order-item', 'update']],
            ['POST', 'cycle-count-items/a/record-count', ['cycle-count-item', 'record-count']],
            ['POST', 'storefront/inventory/availability-batch', ['storefront-inventory', 'list']],
            ['POST', 'storefront/inventory/reservations/release-context', ['storefront-inventory', 'release-context']],
        ] as [$method, $path, $expected]) {
            $this->assertSame($expected, $guard->permissionFor(Request::create('/pallet/int/v1/' . $path, $method)));
        }
    }
}
