<?php

namespace Tests\Feature;

use Fleetbase\Models\Company;
use Fleetbase\Models\ApiCredential;
use Fleetbase\Models\CompanyUser;
use Fleetbase\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class CoreUpgradeCompatibilityTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    private function member(): array
    {
        Mail::fake();
        Notification::fake();
        Queue::fake();
        Bus::fake();
        $company = Company::create(['name' => 'Core upgrade test ' . Str::random(10)]);
        $user = new User();
        $user->forceFill([
            'uuid' => (string) Str::uuid(), 'public_id' => 'user_' . Str::random(16),
            'company_uuid' => $company->uuid, 'name' => 'Limited upgrade test member',
            'email' => Str::random(16) . '@example.test', 'password' => Str::random(40),
            'type' => 'user', 'status' => 'active', 'email_verified_at' => now(),
        ])->saveQuietly();
        CompanyUser::create(['company_uuid' => $company->uuid, 'user_uuid' => $user->uuid, 'status' => 'active']);

        return [$company, $user];
    }

    public function test_limited_member_personal_token_cannot_inherit_organization_api_access(): void
    {
        [, $user] = $this->member();
        $token = $user->createToken('upgrade-limited-member')->plainTextToken;

        // A valid console identity without Administrator rights must not gain
        // organization-key privileges through either of these public modules.
        $this->withToken($token)->getJson('/v1/orders')->assertForbidden();
        $this->getJson('/pallet/v1/products')->assertForbidden();
    }

    public function test_navigator_authentication_binding_honors_deleted_api_credentials(): void
    {
        [$company, $user] = $this->member();
        $company->update(['owner_uuid' => $user->uuid]);
        $credential = ApiCredential::create([
            'company_uuid' => $company->uuid, 'user_uuid' => $user->uuid,
            'name' => 'Disposable upgrade credential',
        ])->fresh();
        $this->withToken($credential->key)->getJson('/v1/orders')->assertOk();
        $credential->delete();
        $this->getJson('/v1/orders')->assertUnauthorized();
    }
}
