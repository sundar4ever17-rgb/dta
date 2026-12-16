<?php

// Run inside the existing API container. This is an explicit local setup command,
// never a migration, startup hook or production seed.
require '/fleetbase/api/vendor/autoload.php';
$app = require '/fleetbase/api/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Fleetbase\FleetOps\Models\Place;
use Fleetbase\Models\Category;
use Fleetbase\Storefront\Models\Store;
use Fleetbase\Storefront\Models\StoreLocation;

if (count($argv) !== 3 || !app()->environment('local')) {
    fwrite(STDERR, "Usage (APP_ENV=local): php configure-local-store.php store_public_id pickup_place_public_id\n");
    exit(1);
}
$store = Store::where('public_id', $argv[1])->firstOrFail();
$place = Place::where('company_uuid', $store->company_uuid)->where('public_id', $argv[2])->firstOrFail();
$backupPath = '/tmp/storefront-app-' . $store->public_id . '-before.json';
if (!file_exists($backupPath)) {
    file_put_contents($backupPath, json_encode([
        'store_id' => $store->public_id, 'online' => $store->online, 'options' => $store->options,
        'locations' => $store->locations()->get(['uuid', 'public_id', 'place_uuid'])->map->getAttributes()->all(),
        'products' => $store->products()->get(['uuid', 'public_id', 'category_uuid'])->map->getAttributes()->all(),
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    chmod($backupPath, 0600);
}

$location = StoreLocation::firstOrCreate(['store_uuid' => $store->uuid, 'place_uuid' => $place->uuid], ['name' => $place->name]);
$uncategorized = $store->products()->where('status', 'published')->whereNull('category_uuid')->get();
if ($uncategorized->isNotEmpty()) {
    $category = Category::firstOrCreate([
        'company_uuid' => $store->company_uuid, 'owner_uuid' => $store->uuid, 'for' => 'storefront_product', 'slug' => 'shop-products',
    ], ['name' => 'Shop products', 'owner_type' => Store::class]);
    foreach ($uncategorized as $product) {
        $product->category_uuid = $category->uuid;
        // The vendor Product saved observer also synchronizes variants/addons
        // from HTTP form fields. This CLI only assigns a category.
        $product->saveQuietly();
    }
}
$store->setOption('pickup_enabled', true)->setOption('cod_enabled', true);
$store->online = true;
$store->save();
// This contains only the existing public store key, never an organization key.
file_put_contents('/tmp/storefront-app.public.env', "STOREFRONT_APP_KEY={$store->key}\nSTOREFRONT_APP_CHECKOUT=cash\nSTOREFRONT_APP_PICKUP=true\n");
chmod('/tmp/storefront-app.public.env', 0600);
echo json_encode([
    'store' => $store->name, 'store_id' => $store->public_id, 'online' => $store->online,
    'pickup_location' => $location->public_id, 'pickup_place' => $place->name,
    'checkout' => 'Cash on pickup', 'categorized_products' => $uncategorized->count(), 'backup' => $backupPath,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
