<?php

namespace Fleetbase\PalletIntegration\Auth\Schemas;

class Pallet
{
    public string $name = 'pallet';
    public string $policyName = 'Pallet';
    public array $guards = ['sanctum'];
    public array $permissions = [];
    public array $policies = [];
    public array $roles = [];
    public array $resources = [];

    public function __construct()
    {
        foreach ([
            'product', 'product-variant', 'supplier', 'warehouse', 'warehouse-zone',
            'bin-location', 'inventory', 'batch', 'purchase-order', 'purchase-order-item',
            'sales-order', 'sales-order-item', 'stock-adjustment', 'stock-transaction',
            'stock-transfer', 'stock-transfer-item', 'cycle-count', 'cycle-count-item',
            'inventory-reservation', 'pick-list', 'pick-list-item', 'wave',
            'audit', 'metrics', 'search', 'storefront-inventory',
        ] as $resource) {
            $this->resources[] = [
                'name' => $resource,
                'actions' => [
                    'receive', 'fulfill', 'approve', 'ship', 'cancel', 'start', 'complete',
                    'release', 'assign', 'picked', 'record-count', 'reveal-expected',
                    'link', 'unlink', 'reserve', 'reserve-batch', 'release-context',
                    'commit-context', 'release-batch', 'commit-batch', 'commit',
                ],
            ];
        }
    }
}
