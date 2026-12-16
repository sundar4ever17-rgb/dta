<?php

// Run from the API container before and after installing Pallet. No row contents
// are exported: only counts and hashes of existing module records are stored.
require '/fleetbase/api/vendor/autoload.php';
$app = require '/fleetbase/api/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$snapshot = [];
foreach (['companies', 'fleets', 'drivers', 'vehicles', 'orders', 'products', 'stores', 'transactions'] as $table) {
    $connection = in_array($table, ['products', 'stores'], true) ? 'storefront' : 'mysql';
    $rows = Illuminate\Support\Facades\DB::connection($connection)->table($table)->orderBy('uuid')->get();
    $snapshot[$table] = ['count' => $rows->count(), 'sha256' => hash('sha256', $rows->toJson())];
}

$path = $argv[2] ?? '/tmp/pallet-existing-records.json';
if (($argv[1] ?? '') === 'snapshot') {
    file_put_contents($path, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
} elseif (($argv[1] ?? '') === 'compare') {
    $before = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    if ($before !== $snapshot) {
        fwrite(STDERR, "Existing module records changed.\n");
        exit(1);
    }
} else {
    fwrite(STDERR, "Usage: php existing-records.php snapshot|compare /path/snapshot.json\n");
    exit(2);
}
echo json_encode(array_map(fn ($entry) => $entry['count'], $snapshot), JSON_PRETTY_PRINT) . "\n";
