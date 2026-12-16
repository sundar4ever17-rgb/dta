<?php

namespace App\Console\Commands;

use Fleetbase\Models\Permission;
use Fleetbase\Models\Policy;
use Fleetbase\Support\Utils;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/** Adds upgraded schema permissions without resetting directives or assignments. */
class UpgradePermissions extends Command
{
    protected $signature = 'fleetbase:upgrade-permissions {--service=* : Limit synchronization to named services}';
    protected $description = 'Add missing upgrade permissions while preserving existing policies, grants and directives';

    public function handle(): int
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $created = DB::transaction(function (): int {
            $created = 0;
            foreach (Utils::getAuthSchemas() as $schema) {
                $service = data_get($schema, 'name');
                if (!$service || ($this->option('service') && !in_array($service, $this->option('service'), true))) {
                    continue;
                }
                $guard = 'sanctum';
                $policyName = Str::studly(data_get($schema, 'policyName', $service));
                $policy = fn (string $name) => Policy::firstOrCreate(
                    ['name' => $name, 'guard_name' => $guard], ['service' => $service]
                );
                $admin = $policy('AdministratorAccess');
                $full = $policy($policyName . 'FullAccess');
                $read = $policy($policyName . 'ReadOnly');
                $permission = function (string $name, array $policies) use ($service, $guard, &$created): void {
                    $record = Permission::firstOrCreate(
                        ['name' => $name, 'guard_name' => $guard], ['service' => $service]
                    );
                    $created += (int) $record->wasRecentlyCreated;
                    foreach ($policies as $target) {
                        // An existing default policy may have been customized:
                        // never restore an old grant the operator removed.
                        if ($record->wasRecentlyCreated || $target->wasRecentlyCreated) {
                            $target->givePermissionTo($record);
                        }
                    }
                };
                $permission($service . ' see extension', [$admin, $full, $read]);
                $permission($service . ' *', [$admin]);
                foreach (data_get($schema, 'permissions', []) as $action) {
                    $permission($service . ' ' . $action, [$admin]);
                }
                foreach (data_get($schema, 'resources', []) as $resource) {
                    $name = data_get($resource, 'name');
                    $permission($service . ' * ' . $name, [$full]);
                    $actions = array_diff(array_unique(array_merge(
                        ['create', 'update', 'delete', 'view', 'list', 'see'], data_get($resource, 'actions', [])
                    )), data_get($resource, 'remove_actions', []));
                    foreach ($actions as $action) {
                        $targets = in_array($action, ['view', 'list'], true) ? [$admin, $read] : [$admin];
                        $permission($service . ' ' . $action . ' ' . $name, $targets);
                    }
                }
            }

            return $created;
        });
        $registrar->forgetCachedPermissions();
        $this->info("Added {$created} permissions; existing grants, role assignments and directives preserved.");

        return self::SUCCESS;
    }
}
