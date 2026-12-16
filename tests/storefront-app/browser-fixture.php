<?php
require '/fleetbase/api/vendor/autoload.php';
require '/fleetbase/api/tests/Concerns/CreatesStorefrontAppFixtures.php';
$app = require '/fleetbase/api/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Fleetbase\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesStorefrontAppFixtures;

class StorefrontBrowserFixture
{
    use CreatesStorefrontAppFixtures;
    public function create(): array
    {
        $shop = $this->shopFixture();
        $customer = $this->shopCustomer($shop['company'], 'Shop!' . Str::random(20));
        return [
            'company_uuid' => $shop['company']->uuid, 'company_name' => $shop['company']->name,
            'store_uuid' => $shop['store']->uuid, 'store_id' => $shop['store']->public_id, 'store_key' => $shop['store']->key,
            'user_uuid' => $customer['user']->uuid, 'customer_uuid' => $customer['customer']->uuid,
            'email' => $customer['user']->email, 'password' => $customer['password'],
            'product_id' => $shop['product']->public_id, 'product_name' => $shop['product']->name,
        ];
    }
}

$fixturePath = '/tmp/storefront-browser-fixture.json';
try {
    if (($argv[1] ?? '') === 'verify-order') {
        $data = json_decode(file_get_contents($fixturePath), true, flags: JSON_THROW_ON_ERROR);
        $orders = Fleetbase\FleetOps\Models\Order::where('company_uuid', $data['company_uuid'])->get();
        if ($orders->isEmpty()) {
            throw new RuntimeException('No shopping order reached Fleet-Ops.');
        }
        foreach ($orders as $order) {
            if ($order->customer_uuid !== $data['customer_uuid'] || data_get($order->meta, 'storefront_id') !== $data['store_id']
                || data_get($order->meta, 'gateway') !== 'cash' || !data_get($order->meta, 'is_pickup')
                || (int) data_get($order->meta, 'subtotal') !== 19900 || !$order->payload?->pickup_uuid) {
                throw new RuntimeException('The browser order has incorrect Fleet-Ops links.');
            }
        }
        echo "Browser shopping orders are linked to the correct Fleet-Ops tenant, customer, store and pickup.\n";
        exit;
    }
    if (($argv[1] ?? '') === 'status') {
        echo json_encode(['test_tenants' => Company::where('name', 'like', 'Storefront integration test %')->count()]) . PHP_EOL;
        exit;
    }
    if (($argv[1] ?? '') === 'cleanup') {
        $data = json_decode(file_get_contents($fixturePath), true, flags: JSON_THROW_ON_ERROR);
        $company = Company::where('uuid', $data['company_uuid'])->firstOrFail();
        if ($company->name !== $data['company_name'] || !str_starts_with($company->name, 'Storefront integration test ')) {
            throw new RuntimeException('Refusing to clean up an unrecognized company.');
        }
        $commerce = DB::connection('storefront');
        $commerce->table('carts')->where('company_uuid', $company->uuid)->update(['checkout_uuid' => null]);
        $commerce->table('checkouts')->where('company_uuid', $company->uuid)->delete();
        $commerce->table('carts')->where('company_uuid', $company->uuid)->delete();
        $commerce->table('store_locations')->where('store_uuid', $data['store_uuid'])->delete();
        $commerce->table('products')->where('company_uuid', $company->uuid)->delete();
        $commerce->table('stores')->where('company_uuid', $company->uuid)->delete();
        $userIds = DB::table('users')->where('company_uuid', $company->uuid)->pluck('uuid');
        $membershipIds = DB::table('company_users')->where('company_uuid', $company->uuid)->pluck('uuid');
        $subjects = $userIds->merge($membershipIds);
        foreach (['model_has_permissions', 'model_has_policies', 'model_has_roles'] as $table) {
            DB::table($table)->whereIn('model_uuid', $subjects)->delete();
        }
        DB::table('personal_access_tokens')->whereIn('tokenable_id', $userIds)->delete();
        DB::table('notifications')->whereIn('notifiable_id', $userIds)->delete();
        DB::table('verification_codes')->whereIn('meta->identity', [$data['email'], 'signup-' . $company->uuid . '@example.test'])->delete();
        foreach (['chat_receipts', 'chat_attachments', 'chat_logs', 'chat_messages', 'chat_participants', 'chat_channels'] as $table) {
            DB::table($table)->where('company_uuid', $company->uuid)->delete();
        }
        $transactionIds = DB::table('transactions')->where('company_uuid', $company->uuid)->pluck('uuid');
        foreach (['ledger_journals', 'ledger_accounts'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'company_uuid')) {
                DB::table($table)->where('company_uuid', $company->uuid)->delete();
            }
        }
        DB::table('transaction_items')->whereIn('transaction_uuid', $transactionIds)->delete();
        foreach (['proofs', 'tracking_statuses', 'entities', 'orders', 'payloads', 'places', 'tracking_numbers', 'transactions', 'contacts', 'custom_fields', 'order_configs', 'categories', 'company_users', 'users'] as $table) {
            DB::table($table)->where('company_uuid', $company->uuid)->delete();
        }
        DB::table('companies')->where('uuid', $company->uuid)->delete();
        unlink($fixturePath);
        echo "Disposable shopping fixture removed.\n";
        exit;
    }
    if (file_exists($fixturePath)) {
        throw new RuntimeException('Clean up the previous shopping fixture first.');
    }
    $data = (new StorefrontBrowserFixture())->create();
    file_put_contents($fixturePath, json_encode($data, JSON_THROW_ON_ERROR));
    echo "Disposable shopping fixture created.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
