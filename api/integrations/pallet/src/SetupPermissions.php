<?php

namespace Fleetbase\PalletIntegration;

use Fleetbase\Models\Permission;
use Fleetbase\Models\Policy;
use Fleetbase\PalletIntegration\Auth\Schemas\Pallet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class SetupPermissions extends Command
{
    protected $signature = 'pallet:setup-permissions';
    protected $description = 'Add Pallet IAM permissions and policies without resetting existing grants or directives';

    public function handle(): int
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {
            $permission = fn (string $name) => Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'sanctum'], ['service' => 'pallet']
            );
            $visibility = $permission('pallet see extension');
            $wildcard = $permission('pallet *');
            $full = Policy::firstOrCreate(
                ['name' => 'PalletFullAccess', 'guard_name' => 'sanctum'],
                ['service' => 'pallet', 'description' => 'Manage Pallet warehouses, inventory and operations.']
            );
            $read = Policy::firstOrCreate(
                ['name' => 'PalletReadOnly', 'guard_name' => 'sanctum'],
                ['service' => 'pallet', 'description' => 'View Pallet warehouses, inventory and operations.']
            );
            $full->givePermissionTo($visibility, $wildcard);
            $read->givePermissionTo($visibility);

            foreach ((new Pallet())->resources as $resource) {
                $full->givePermissionTo($permission('pallet * ' . $resource['name']));
                foreach (array_merge(['create', 'update', 'delete', 'view', 'list', 'see'], $resource['actions']) as $action) {
                    $record = $permission('pallet ' . $action . ' ' . $resource['name']);
                    if (in_array($action, ['view', 'list', 'see'], true)) {
                        $read->givePermissionTo($record);
                    }
                }
            }

            // Extend the existing administrator policy without changing role assignments.
            $admin = Policy::where('name', 'AdministratorAccess')->where('guard_name', 'sanctum')->first();
            $admin?->givePermissionTo($visibility, $wildcard);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->info('Pallet permissions ready. Assign PalletFullAccess or PalletReadOnly through IAM.');

        return self::SUCCESS;
    }
}
