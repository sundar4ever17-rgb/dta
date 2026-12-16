<?php

namespace Tests\Feature;

use Fleetbase\Models\Company;
use Fleetbase\Models\CompanyUser;
use Fleetbase\Models\Setting;
use Fleetbase\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VroomUpgradeIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    public function test_routing_api_keeps_custom_servers_and_uses_hosted_credentials_only_for_hosted_routing(): void
    {
        $company = Company::withoutEvents(fn () => Company::create([
            'uuid' => (string) Str::uuid(), 'public_id' => 'company_' . Str::random(16),
            'name' => 'Routing upgrade test ' . Str::random(10),
        ]));
        $user = new User();
        $user->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'user_' . Str::random(16),
            'company_uuid' => $company->uuid, 'name' => 'Routing upgrade operator',
            'email' => Str::random(16) . '@example.test', 'password' => Str::random(40),
            'type' => 'user', 'status' => 'active', 'email_verified_at' => now(),
        ])->saveQuietly();
        $membership = CompanyUser::create(['company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'status' => 'active']);
        $membership->assignPolicy('AdministratorAccess');
        $user->setRelation('companyUser', $membership);
        Sanctum::actingAs($user, ['*']);
        $this->withSession(['company' => $company->uuid, 'user' => $user->uuid]);
        $this->assertIsString(config('services.google_maps.api_key'));
        config(['services.google_maps.api_key' => '']);
        $this->getJson('/int/v1/fleet-ops/settings/map')->assertOk()
            ->assertJsonPath('googleMapsApiKey', '')->assertJsonPath('mapProvider', 'leaflet');
        config(['services.google_maps.api_key' => 'fake-map-upgrade-key']);
        $this->getJson('/int/v1/fleet-ops/settings/map')->assertOk()
            ->assertJsonPath('googleMapsApiKey', 'fake-map-upgrade-key');
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['code' => 0, 'routes' => []])]);
        Setting::configure('valhalla', ['api_key' => 'fake-install-routing-upgrade']);
        Setting::configure('vroom', [
            'api_host' => 'https://custom-routing.example.test', 'api_key' => 'fake-custom-vroom-upgrade', 'endpoint_mode' => 'saas',
        ]);
        $payload = ['vehicles' => [['id' => 1, 'start' => [80.27, 13.08]]], 'jobs' => [['id' => 1, 'location' => [80.29, 13.10]]]];
        $this->postJson('/vroom/int/v1/solve', $payload)->assertOk()->assertJsonPath('code', 0);
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://custom-routing.example.test/solve?')
            && str_contains($request->url(), 'api_key=fake-custom-vroom-upgrade')
            && !$request->hasHeader('X-Api-Key') && $request['vehicles'][0]['id'] === 1);

        Setting::configure('vroom', ['api_host' => 'https://vroom.routing.fleetbase.io', 'api_key' => null, 'endpoint_mode' => null]);
        $this->postJson('/vroom/int/v1/solve', $payload)->assertOk()->assertJsonPath('code', 0);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://vroom.routing.fleetbase.io'
            && $request->hasHeader('X-Api-Key', 'fake-install-routing-upgrade'));
        Http::assertSentCount(2);
        $this->getJson('/vroom/int/v1/settings')->assertOk()->assertDontSee('fake-install-routing-upgrade');
        $this->getJson('/vroom/int/v1/admin-settings')->assertUnauthorized();
    }
}
