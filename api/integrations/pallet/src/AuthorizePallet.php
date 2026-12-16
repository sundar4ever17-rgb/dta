<?php

namespace Fleetbase\PalletIntegration;

use Closure;
use Fleetbase\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuthorizePallet
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        [$resource, $action] = $this->permissionFor($request);
        $permissions = Permission::findByNames([
            "pallet $action $resource", "pallet * $resource", 'pallet *',
        ]);

        // Missing permission records must not silently authorize a request.
        if ($permissions->isEmpty() || $user->doesntHavePermissions($permissions)) {
            return response()->json(['error' => 'You do not have permission to perform this Pallet action.'], 403);
        }

        return $next($request);
    }

    public function permissionFor(Request $request): array
    {
        $prefix = trim(config('pallet.api.routing.prefix', 'pallet'), '/') . '/'
            . trim(config('pallet.api.routing.internal_prefix', 'int'), '/') . '/v1/';
        $path = substr($request->path(), strlen($prefix));
        $segments = explode('/', $path);
        $resource = Str::singular($segments[0]);
        $action = match ($request->method()) {
            'GET', 'HEAD', 'OPTIONS' => count($segments) > 1 ? 'view' : 'list',
            'POST' => 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            default => 'update',
        };

        if ($segments[0] === 'metrics' || $segments[0] === 'search') {
            return [$segments[0], 'list'];
        }

        if ($segments[0] === 'storefront') {
            $resource = 'storefront-inventory';
            $action = $request->isMethodSafe() || end($segments) === 'availability-batch'
                ? 'list' : end($segments);
        } elseif (isset($segments[2]) && $segments[2] === 'variants') {
            $resource = 'product-variant';
        } elseif (isset($segments[2]) && $segments[2] === 'items') {
            $resource .= '-item';
        } elseif ($request->isMethod('POST') && count($segments) > 2) {
            $action = end($segments);
        }

        return [$resource, $action];
    }
}
