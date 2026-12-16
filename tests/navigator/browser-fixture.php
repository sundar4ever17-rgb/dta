<?php

// Disposable tenant for browser verification. Does not dispatch notifications.
require '/fleetbase/api/vendor/autoload.php';
$app = require '/fleetbase/api/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Fleetbase\FleetOps\Models\Driver;
use Fleetbase\FleetOps\Models\Order;
use Fleetbase\FleetOps\Models\Payload;
use Fleetbase\FleetOps\Models\Place;
use Fleetbase\FleetOps\Models\TrackingNumber;
use Fleetbase\FleetOps\Models\TrackingStatus;
use Fleetbase\LaravelMysqlSpatial\Types\Point;
use Fleetbase\Models\Company;
use Fleetbase\Models\CompanyUser;
use Fleetbase\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

$fixturePath = '/tmp/navigator-browser-fixture.json';
if (($argv[1] ?? '') === 'status') {
    echo json_encode(['remaining_test_tenants' => Company::where('name', 'like', 'Navigator browser verification %')->count()]) . PHP_EOL;
    exit;
}
if (($argv[1] ?? '') === 'verify-location') {
    $fixture = json_decode(file_get_contents($fixturePath), true, flags: JSON_THROW_ON_ERROR);
    $company = Company::where('uuid', $fixture['company_uuid'])->firstOrFail();
    if ($company->name !== 'Navigator browser verification ' . $fixture['marker']) {
        throw new RuntimeException('Fixture identity does not match.');
    }
    $driver = Driver::where('public_id', $fixture['driver_id'])->where('company_uuid', $company->uuid)->firstOrFail();
    $position = $driver->positions()->latest('created_at')->firstOrFail();
    if (!$driver->online || abs($driver->location->getLat() - 13.111) > 0.00001
        || abs($driver->location->getLng() - 80.311) > 0.00001
        || $position->company_uuid !== $company->uuid
        || abs($position->coordinates->getLat() - 13.111) > 0.00001
        || abs($position->coordinates->getLng() - 80.311) > 0.00001) {
        throw new RuntimeException('Browser location was not persisted for the correct driver/tenant.');
    }
    echo "Browser location persisted for the assigned driver and tenant.\n";
    exit;
}
if (($argv[1] ?? '') === 'cleanup') {
    $fixture = json_decode(file_get_contents($fixturePath), true, flags: JSON_THROW_ON_ERROR);
    $company = Company::where('uuid', $fixture['company_uuid'])->firstOrFail();
    if ($company->name !== 'Navigator browser verification ' . $fixture['marker']) {
        throw new RuntimeException('Fixture identity does not match.');
    }
    DB::transaction(function () use ($fixture) {
        DB::table('personal_access_tokens')->where('tokenable_id', $fixture['user_uuid'])->delete();
        $memberships = DB::table('company_users')->where('company_uuid', $fixture['company_uuid'])->pluck('uuid');
        $subjects = $memberships->push($fixture['user_uuid']);
        foreach (['model_has_permissions', 'model_has_policies', 'model_has_roles'] as $table) {
            DB::table($table)->whereIn('model_uuid', $subjects)->delete();
        }
        foreach (['positions', 'driver_duty_periods', 'driver_breaks', 'ledger_journals', 'ledger_accounts'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'company_uuid')) {
                DB::table($table)->where('company_uuid', $fixture['company_uuid'])->delete();
            }
        }
        foreach (['proofs', 'tracking_statuses', 'orders', 'drivers', 'payloads', 'places', 'tracking_numbers', 'custom_fields', 'order_configs', 'categories', 'company_users', 'users'] as $table) {
            DB::table($table)->where('company_uuid', $fixture['company_uuid'])->delete();
        }
        DB::table('companies')->where('uuid', $fixture['company_uuid'])->delete();
    });
    unlink($fixturePath);
    echo "Disposable browser tenant removed.\n";
    exit;
}
if (file_exists($fixturePath)) {
    throw new RuntimeException('Clean up the previous browser fixture first.');
}
$marker = Str::random(12);
$password = Str::random(32);
$fixture = DB::transaction(function () use ($marker, $password) {
    $company = Company::create(['name' => 'Navigator browser verification ' . $marker]);
    $save = function ($class, string $prefix, array $attributes) {
        $model = new $class();
        $model->forceFill(['uuid' => (string) Str::uuid(), 'public_id' => $prefix . '_' . Str::lower(Str::random(10)), ...$attributes])->saveQuietly();
        return $model;
    };
    $user = $save(User::class, 'user', [
        'company_uuid' => $company->uuid, 'name' => 'Navigator verification driver',
        'email' => 'navigator-' . $marker . '@example.test', 'password' => $password,
        'type' => 'driver', 'status' => 'active', 'email_verified_at' => now(),
    ]);
    CompanyUser::create(['company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'status' => 'active']);
    $driver = $save(Driver::class, 'driver', [
        'company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'status' => 'active',
        'online' => false, 'location' => new Point(13.0827, 80.2707),
    ]);
    $pickup = $save(Place::class, 'place', ['company_uuid' => $company->uuid, 'name' => 'Navigator pickup depot', 'street1' => 'Pickup Street', 'city' => 'Chennai', 'country' => 'IN', 'location' => new Point(13.0827, 80.2707)]);
    $dropoff = $save(Place::class, 'place', ['company_uuid' => $company->uuid, 'name' => 'Navigator delivery customer', 'street1' => 'Delivery Street', 'city' => 'Chennai', 'country' => 'IN', 'location' => new Point(13.09, 80.28)]);
    $payload = $save(Payload::class, 'payload', ['company_uuid' => $company->uuid, 'pickup_uuid' => $pickup->uuid, 'dropoff_uuid' => $dropoff->uuid]);
    $order = $save(Order::class, 'order', [
        'company_uuid' => $company->uuid, 'driver_assigned_uuid' => $driver->uuid, 'payload_uuid' => $payload->uuid,
        'type' => 'transport', 'status' => 'dispatched', 'dispatched' => true, 'dispatched_at' => now(), 'scheduled_at' => now(),
        'internal_id' => 'NAVIGATOR-VERIFY-' . $marker,
    ]);
    $tracking = TrackingNumber::create(['company_uuid' => $company->uuid, 'owner_uuid' => $order->uuid, 'owner_type' => Order::class]);
    $status = $save(TrackingStatus::class, 'status', [
        'company_uuid' => $company->uuid, 'tracking_number_uuid' => $tracking->uuid,
        'code' => 'DISPATCHED', 'status' => 'Dispatched', 'details' => 'Assigned for browser verification',
        'location' => new Point(13.0827, 80.2707),
    ]);
    $tracking->forceFill(['status_uuid' => $status->uuid])->saveQuietly();
    $configuration = $order->config();
    $order->refresh()->forceFill(['tracking_number_uuid' => $tracking->uuid, 'order_config_uuid' => $configuration->uuid, 'status' => 'dispatched'])->saveQuietly();
    return [
        'marker' => $marker, 'company_uuid' => $company->uuid, 'user_uuid' => $user->uuid,
        'email' => $user->email, 'password' => $password, 'driver_id' => $driver->public_id,
        'order_id' => $order->public_id, 'reference' => $order->internal_id,
    ];
});
file_put_contents($fixturePath, json_encode($fixture, JSON_THROW_ON_ERROR));
echo "Disposable browser tenant created. Credentials are in the private fixture file.\n";
