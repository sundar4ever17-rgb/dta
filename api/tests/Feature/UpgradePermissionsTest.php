<?php

namespace Tests\Feature;

use Fleetbase\Models\Directive;
use Fleetbase\Models\Permission;
use Fleetbase\Models\Policy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpgradePermissionsTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    public function test_upgrade_permission_sync_is_additive_repeatable_and_keeps_custom_revocations(): void
    {
        $read = Policy::where('name', 'PalletReadOnly')->where('guard_name', 'sanctum')->firstOrFail();
        $permission = Permission::where('name', 'pallet view product')->where('guard_name', 'sanctum')->firstOrFail();
        $read->revokePermissionTo($permission);
        Directive::create([
            'permission_uuid' => $permission->id, 'subject_type' => $read->getMorphClass(),
            'subject_uuid' => $read->getKey(), 'key' => 'upgrade-' . Str::random(16),
            'rules' => ['company_uuid' => 'preserve-custom-scope'],
        ]);
        $directives = DB::table('directives')->orderBy('uuid')->get()->toJson();
        $assignments = DB::table('model_has_policies')->orderBy('policy_id')->orderBy('model_uuid')->get()->toJson();
        $originalGrants = $read->permissions()->pluck('permissions.id')->sort()->values()->all();
        $this->artisan('fleetbase:upgrade-permissions')->assertExitCode(0);
        $counts = [Permission::query()->count(), Policy::query()->count(), Directive::query()->count()];
        $this->artisan('fleetbase:upgrade-permissions')->assertExitCode(0);
        $this->assertSame($counts, [Permission::query()->count(), Policy::query()->count(), Directive::query()->count()]);
        $this->assertSame($directives, DB::table('directives')->orderBy('uuid')->get()->toJson());
        $this->assertSame($assignments, DB::table('model_has_policies')->orderBy('policy_id')->orderBy('model_uuid')->get()->toJson());
        $this->assertSame($originalGrants, $read->fresh()->permissions()->pluck('permissions.id')->sort()->values()->all());
        $this->assertFalse($read->fresh()->permissions()->where('permissions.id', $permission->id)->exists());
    }
}
