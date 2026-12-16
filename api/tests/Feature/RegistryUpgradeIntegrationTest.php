<?php

namespace Tests\Feature;

use Fleetbase\Models\Company;
use Fleetbase\Models\CompanyUser;
use Fleetbase\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RegistryUpgradeIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    public function test_registry_write_permissions_are_enforced_without_installing_or_purchasing(): void
    {
        config(['registry-bridge.auto_register.enabled' => false, 'registry-bridge.auto_update.enabled' => false]);
        $company = Company::withoutEvents(fn () => Company::create([
            'uuid' => (string) Str::uuid(), 'public_id' => 'company_' . Str::random(16),
            'name' => 'Registry permission test ' . Str::random(10),
        ]));
        $user = new User();
        $user->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'user_' . Str::random(16),
            'company_uuid' => $company->uuid, 'name' => 'Restricted registry test member',
            'email' => Str::random(16) . '@example.test', 'password' => Str::random(40),
            'type' => 'user', 'status' => 'active', 'email_verified_at' => now(),
        ])->saveQuietly();
        $membership = CompanyUser::create(['company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'status' => 'active']);
        $user->setRelation('companyUser', $membership);
        Sanctum::actingAs($user, ['*']);
        $this->withSession(['company' => $company->uuid, 'user' => $user->uuid]);
        $prefix = '/' . trim(config('registry-bridge.api.routing.prefix', '~registry'), '/') . '/v1/';
        foreach (['installer/install', 'installer/update', 'installer/uninstall', 'purchases/checkout', 'registry-extensions/missing/auto-update'] as $route) {
            $this->postJson($prefix . $route, [])->assertForbidden();
        }

        // A permitted operator reaches validation. Deliberately omit the
        // extension: no installer job, external request or purchase can run.
        $membership->assignPolicy('AdministratorAccess');
        $user->unsetRelation('companyUser');
        $this->postJson($prefix . 'installer/install', [])->assertUnprocessable()->assertJsonStructure(['errors'])->assertSee('extension');
    }
}
