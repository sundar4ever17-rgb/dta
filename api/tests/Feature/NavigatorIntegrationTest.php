<?php

namespace Tests\Feature;

use Fleetbase\FleetOps\Models\Driver;
use Fleetbase\FleetOps\Models\Order;
use Fleetbase\FleetOps\Models\Payload;
use Fleetbase\FleetOps\Models\Place;
use Fleetbase\FleetOps\Models\Proof;
use Fleetbase\FleetOps\Models\TrackingNumber;
use Fleetbase\FleetOps\Models\Manifest;
use Fleetbase\FleetOps\Models\Vehicle;
use Fleetbase\LaravelMysqlSpatial\Types\Point;
use Fleetbase\Models\ApiCredential;
use Fleetbase\Models\Company;
use Fleetbase\Models\CompanyUser;
use Fleetbase\Models\User;
use Fleetbase\Support\PlatformApi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NavigatorIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];
    private const PASSWORD = 'Navigator-test-password-234!';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        Bus::fake();
        Queue::fake();
        config(['broadcasting.default' => 'null', 'filesystems.default' => 'public']);
        Storage::fake('public');
    }

    private function driver(?Company $company = null): array
    {
        $company ??= Company::create(['name' => 'Navigator test ' . Str::random(10)]);
        $user = new User();
        $user->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'user_' . Str::random(16),
            'company_uuid' => $company->uuid, 'name' => 'Navigator test driver',
            'email' => Str::random(16) . '@example.test', 'password' => self::PASSWORD,
            'type' => 'driver', 'status' => 'active', 'email_verified_at' => now(),
        ])->saveQuietly();
        CompanyUser::create(['company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'status' => 'active']);
        $driver = new Driver();
        $driver->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'driver_' . Str::random(16),
            'user_uuid' => $user->uuid, 'company_uuid' => $company->uuid, 'status' => 'active',
            'online' => true, 'location' => new Point(13.08, 80.27),
        ])->saveQuietly();

        return [$company, $user, $driver, $user->createToken($driver->uuid)->plainTextToken];
    }

    private function order(Company $company, Driver $driver): Order
    {
        $places = [];
        foreach (['Pickup depot', 'Delivery customer'] as $name) {
            $place = new Place();
            $place->forceFill([
                'uuid' => (string) Str::uuid(), 'public_id' => 'place_' . Str::random(16),
                'company_uuid' => $company->uuid, 'name' => $name, 'street1' => $name,
                'city' => 'Chennai', 'country' => 'IN', 'location' => new Point(13.08, 80.27),
            ])->saveQuietly();
            $places[] = $place;
        }
        $payload = new Payload();
        $payload->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'payload_' . Str::random(16),
            'company_uuid' => $company->uuid, 'pickup_uuid' => $places[0]->uuid, 'dropoff_uuid' => $places[1]->uuid,
        ])->saveQuietly();
        $order = new Order();
        $order->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'order_' . Str::random(16),
            'company_uuid' => $company->uuid, 'driver_assigned_uuid' => $driver->uuid,
            'payload_uuid' => $payload->uuid, 'type' => 'transport', 'status' => 'dispatched',
            'dispatched' => true, 'dispatched_at' => now(), 'scheduled_at' => now(),
        ])->saveQuietly();

        return $order;
    }

    public function test_platform_token_only_opens_existing_sign_in_routes(): void
    {
        [, $user, $driver] = $this->driver();
        $platform = PlatformApi::rotateToken(); // rolled back with the test transaction
        $login = $this->withToken($platform)->postJson('/v1/drivers/login', [
            'identity' => $user->email, 'password' => self::PASSWORD,
        ]);
        $this->assertSame(200, $login->status(), json_encode($login->json('error')));
        $login->assertJsonPath('id', $driver->public_id);
        $this->assertNotEmpty($login->json('token'));
        $this->withToken($platform)->getJson('/v1/orders')->assertUnauthorized();
        $this->withToken($platform)->postJson('/v1/drivers', [])->assertUnauthorized();
        $this->withToken($platform)->postJson('/v1/drivers/login', [
            'identity' => $user->email, 'password' => 'wrong',
        ])->assertUnauthorized();
        $this->withToken('flb_platform_invalid')->postJson('/v1/drivers/login', [])->assertUnauthorized();
    }

    public function test_assignment_is_enforced_for_list_detail_status_and_proof(): void
    {
        [$company, , $driver, $token] = $this->driver();
        [, , $other] = $this->driver($company);
        [$foreignCompany, , $foreignDriver] = $this->driver();
        $mine = $this->order($company, $driver);
        $theirs = $this->order($company, $other);
        $foreign = $this->order($foreignCompany, $foreignDriver);

        $this->withToken($token)->getJson('/v1/orders?limit=-1&driver_assigned=' . $other->public_id)
            ->assertOk()->assertSee($mine->public_id)->assertDontSee($theirs->public_id)->assertDontSee($foreign->public_id);
        $this->getJson('/v1/orders/' . $mine->public_id)->assertOk()
            ->assertSee('Pickup depot')->assertSee('Delivery customer');
        foreach ([$theirs, $foreign] as $denied) {
            $this->getJson('/v1/orders/' . $denied->public_id)->assertNotFound();
            $this->postJson('/v1/orders/' . $denied->public_id . '/update-activity', ['activity' => ['code' => 'completed']])->assertNotFound();
            $this->postJson('/v1/orders/' . $denied->public_id . '/capture-photo', ['photos' => ['bad']])->assertNotFound();
        }
        $this->getJson('/v1/drivers/' . $other->public_id)->assertNotFound();
        $this->getJson('/v1/drivers/' . $driver->public_id)->assertOk();
        // Upstream now reserves whole driver lists and raw payload endpoints
        // for organization credentials. Navigator reads its own driver and the
        // assigned order's nested payload, both asserted above.
        $this->getJson('/v1/drivers')->assertForbidden();
        $this->getJson('/v1/payloads/' . $theirs->payload->public_id)->assertForbidden();
        $this->putJson('/v1/orders/' . $mine->public_id, ['driver' => $other->public_id])->assertForbidden();
        $this->deleteJson('/v1/orders/' . $mine->public_id)->assertForbidden();
        $this->assertSame('dispatched', $theirs->fresh()->status);
    }

    public function test_driver_can_upload_and_retrieve_photo_and_signature_proof(): void
    {
        [$company, , $driver, $token] = $this->driver();
        $order = $this->order($company, $driver);
        $png = base64_encode(file_get_contents(__DIR__ . '/../Fixtures/navigator-pod.png'));
        $photo = $this->withToken($token)->postJson('/v1/orders/' . $order->public_id . '/capture-photo', ['photos' => [$png]])
            ->assertSuccessful();
        $signature = $this->postJson('/v1/orders/' . $order->public_id . '/capture-signature', ['signature' => $png])
            ->assertSuccessful();
        foreach ([$photo, $signature] as $response) {
            $proof = Proof::where('public_id', $response->json('id'))->firstOrFail();
            $this->assertSame($company->uuid, $proof->company_uuid);
            $this->assertSame($order->uuid, $proof->order_uuid);
            $this->assertNotNull($proof->file_uuid);
            Storage::disk('public')->assertExists($proof->file->path);
        }
        $this->getJson('/v1/orders/' . $order->public_id . '/proofs')->assertOk()
            ->assertSee($photo->json('id'))->assertSee($signature->json('id'));
    }

    public function test_driver_location_is_persisted_without_allowing_updates_to_another_driver(): void
    {
        [$company, , $driver, $token] = $this->driver();
        [, , $other] = $this->driver($company);
        [, , $foreign] = $this->driver();
        // A known address avoids a third-party reverse geocoding request.
        $driver->forceFill(['city' => 'Chennai', 'country' => 'IN'])->saveQuietly();
        $before = $driver->positions()->count();
        $coordinates = ['latitude' => 13.101, 'longitude' => 80.291, 'heading' => 95, 'speed' => 12];

        $this->withToken($token)->postJson('/v1/drivers/' . $driver->public_id . '/track', $coordinates)->assertOk();
        $driver = $driver->fresh();
        $this->assertEqualsWithDelta(13.101, $driver->location->getLat(), 0.00001);
        $this->assertEqualsWithDelta(80.291, $driver->location->getLng(), 0.00001);
        $this->assertSame($before + 1, $driver->positions()->count());
        $position = $driver->positions()->latest('created_at')->firstOrFail();
        $this->assertSame($company->uuid, $position->company_uuid);
        $this->assertEqualsWithDelta(13.101, $position->coordinates->getLat(), 0.00001);

        foreach ([$other, $foreign] as $denied) {
            $this->postJson('/v1/drivers/' . $denied->public_id . '/track', $coordinates)->assertNotFound();
            $this->assertEqualsWithDelta(13.08, $denied->fresh()->location->getLat(), 0.00001);
            $this->assertSame(0, $denied->positions()->count());
        }
    }

    public function test_console_dispatcher_cannot_assign_another_companys_driver_or_vehicle(): void
    {
        [$company, $user, $driver] = $this->driver();
        [, , $ownDriver] = $this->driver($company);
        [$foreignCompany, , $foreignDriver] = $this->driver();
        $order = $this->order($company, $driver);
        $vehicle = new Vehicle();
        $vehicle->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'vehicle_' . Str::random(16),
            'company_uuid' => $foreignCompany->uuid, 'name' => 'Foreign test vehicle',
            'location' => new Point(13.08, 80.27), 'online' => false,
        ])->saveQuietly();
        $user->forceFill(['type' => 'user'])->saveQuietly();
        $membership = CompanyUser::where('company_uuid', $company->uuid)->where('user_uuid', $user->uuid)->firstOrFail();
        $membership->assignPolicy('AdministratorAccess');
        $user->setRelation('companyUser', $membership);
        Sanctum::actingAs($user, ['*']);
        $this->withSession(['company' => $company->uuid, 'user' => $user->uuid]);

        $path = '/int/v1/orders/' . $order->uuid;
        foreach (['driver_assigned_uuid' => $foreignDriver->uuid, 'vehicle_assigned_uuid' => $vehicle->uuid] as $key => $value) {
            $this->putJson($path, ['order' => [$key => $value]])->assertStatus(400)->assertJsonStructure(['errors' => [$key]]);
        }
        $this->assertSame($driver->uuid, $order->fresh()->driver_assigned_uuid);
        $this->assertNull($order->fresh()->vehicle_assigned_uuid);
        $this->putJson($path, ['order' => ['driver_assigned_uuid' => $ownDriver->uuid]])->assertSuccessful();
        $this->assertSame($ownDriver->uuid, $order->fresh()->driver_assigned_uuid);
    }

    public function test_assignment_scope_does_not_leak_between_requests_or_limit_api_operators(): void
    {
        [$company, $user, $driver, $token] = $this->driver();
        [, , $other, $otherToken] = $this->driver($company);
        $mine = $this->order($company, $driver);
        $theirs = $this->order($company, $other);
        $this->withToken($token)->getJson('/v1/orders')->assertOk()->assertDontSee($theirs->public_id);
        $this->withToken($otherToken)->getJson('/v1/orders')->assertOk()->assertSee($theirs->public_id)->assertDontSee($mine->public_id);
        $company->update(['owner_uuid' => $user->uuid]);
        $credential = ApiCredential::create(['company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'name' => 'Navigator regression test'])->fresh();
        $this->withToken($credential->key)->getJson('/v1/orders')->assertOk()->assertSee($mine->public_id)->assertSee($theirs->public_id);
        $this->assertNull(request()->attributes->get('navigator.driver'));
    }

    public function test_expired_driver_tokens_and_foreign_proof_are_rejected(): void
    {
        [$company, $user, $driver, $token] = $this->driver();
        $order = $this->order($company, $driver);
        $this->withToken($token)->postJson('/v1/orders/' . $order->public_id . '/update-activity', [
            'activity' => ['code' => 'completed'], 'proof' => 'proof_foreign',
        ])->assertUnprocessable();
        $expired = $user->createToken($driver->uuid, ['*'], now()->subMinute())->plainTextToken;
        $this->withToken($expired)->getJson('/v1/orders')->assertUnauthorized();
    }

    public function test_driver_executes_existing_activity_flow_and_completes_with_pod(): void
    {
        [$company, , $driver, $token] = $this->driver();
        $order = $this->order($company, $driver);
        $tracking = TrackingNumber::create([
            'company_uuid' => $company->uuid, 'owner_uuid' => $order->uuid, 'owner_type' => Order::class,
        ]);
        $configuration = $order->config();
        $order->forceFill(['tracking_number_uuid' => $tracking->uuid, 'order_config_uuid' => $configuration->uuid, 'pod_required' => true])->saveQuietly();
        $this->withToken($token)->getJson('/v1/orders/' . $order->public_id . '/next-activity')->assertOk();
        $this->postJson('/v1/orders/' . $order->public_id . '/start')->assertSuccessful();
        $this->assertTrue($order->fresh()->started);
        $png = base64_encode(file_get_contents(__DIR__ . '/../Fixtures/navigator-pod.png'));
        $proof = $this->postJson('/v1/orders/' . $order->public_id . '/capture-photo', ['photos' => [$png]])->assertSuccessful()->json('id');
        foreach (['enroute', 'completed'] as $code) {
            $activity = $configuration->getActivityByCode($code);
            $this->assertNotNull($activity, 'Existing default order configuration needs ' . $code);
            if ($code === 'completed') {
                $this->postJson('/v1/orders/' . $order->public_id . '/update-activity', [
                    'activity' => ['code' => 'completed', 'complete' => false, 'require_pod' => false],
                ])->assertUnprocessable();
            }
            $this->postJson('/v1/orders/' . $order->public_id . '/update-activity', [
                'activity' => $code === 'completed' ? $code : $activity->serialize(), 'proof' => $proof,
            ])->assertSuccessful();
        }
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertDatabaseHas('proofs', ['order_uuid' => $order->uuid, 'public_id' => $proof]);
        $this->assertDatabaseHas('tracking_statuses', ['tracking_number_uuid' => $tracking->uuid, 'code' => 'COMPLETED']);
    }

    public function test_retried_proof_upload_returns_original_result_without_duplicate_records(): void
    {
        [$company, , $driver, $token] = $this->driver();
        $order = $this->order($company, $driver);
        $png = base64_encode(file_get_contents(__DIR__ . '/../Fixtures/navigator-pod.png'));
        $path = '/v1/orders/' . $order->public_id . '/capture-photo';
        $first = $this->withToken($token)->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson($path, ['photos' => [$png]])->assertSuccessful();
        $this->postJson($path, ['photos' => [$png]])->assertStatus($first->status())->assertJsonPath('id', $first->json('id'));
        $this->assertSame(1, Proof::where('order_uuid', $order->uuid)->count());
        $this->postJson($path, ['photos' => [$png], 'remarks' => 'Changed'])->assertConflict();
    }

    public function test_route_manifests_are_limited_to_the_assigned_driver(): void
    {
        [$company, , $driver, $token] = $this->driver();
        [, , $other] = $this->driver($company);
        $manifests = [];
        foreach ([$driver, $other] as $assigned) {
            $manifest = new Manifest();
            $manifest->forceFill([
                'uuid' => (string) Str::uuid(), 'public_id' => 'manifest_' . Str::random(10),
                'company_uuid' => $company->uuid, 'driver_uuid' => $assigned->uuid,
                'status' => 'planned', 'scheduled_date' => today(),
            ])->saveQuietly();
            $manifests[] = $manifest;
        }
        $this->withToken($token)->getJson('/v1/manifests/' . $manifests[0]->public_id)->assertOk();
        $this->getJson('/v1/manifests/' . $manifests[1]->public_id)->assertNotFound();
    }

    public function test_existing_organization_switch_issues_a_token_for_the_new_driver_profile(): void
    {
        [$company, $user, $driver, $token] = $this->driver();
        $nextCompany = Company::create(['name' => 'Navigator second membership ' . Str::random(10)]);
        CompanyUser::create(['company_uuid' => $nextCompany->uuid, 'user_uuid' => $user->uuid, 'status' => 'active']);
        $nextDriver = new Driver();
        $nextDriver->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'driver_' . Str::random(16),
            'company_uuid' => $nextCompany->uuid, 'user_uuid' => $user->uuid,
            'status' => 'active', 'location' => new Point(13.08, 80.27),
        ])->saveQuietly();
        $this->withToken($token)->getJson('/v1/drivers/' . $driver->public_id . '/organizations')
            ->assertOk()->assertSee($company->public_id)->assertSee($nextCompany->public_id);
        $switched = $this->postJson('/v1/drivers/' . $driver->public_id . '/switch-organization', ['next' => $nextCompany->public_id])
            ->assertOk()->assertJsonPath('driver.id', $nextDriver->public_id);
        $this->assertNotEmpty($switched->json('driver.token'));
        $this->withToken($switched->json('driver.token'))->getJson('/v1/drivers/' . $nextDriver->public_id)->assertOk();
        $this->withToken($token)->getJson('/v1/orders')->assertUnauthorized();
    }
}
