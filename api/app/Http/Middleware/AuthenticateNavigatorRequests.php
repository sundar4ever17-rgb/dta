<?php

namespace App\Http\Middleware;

use Fleetbase\FleetOps\Models\Driver;
use Fleetbase\FleetOps\Models\Order;
use Fleetbase\FleetOps\Models\Proof;
use Fleetbase\Http\Middleware\AuthenticateOnceWithBasicAuth;
use Fleetbase\Support\PlatformApi;
use Fleetbase\Support\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;

/** Application delivery ownership/POD guards layered over Core authentication. */
class AuthenticateNavigatorRequests extends AuthenticateOnceWithBasicAuth
{
    public const BOOTSTRAP_PATHS = [
        'v1/drivers/login',
        'v1/drivers/login-with-sms',
        'v1/drivers/verify-code',
        'v1/drivers/forgot-password',
        'v1/drivers/reset-password',
    ];

    public function authenticatedWithBasic(Request $request, $connection = null)
    {
        // The platform token opens sign-in only; it never becomes a tenant's
        // API credential, and cannot read orders or create drivers.
        if (str_starts_with((string) $request->bearerToken(), 'flb_platform_')) {
            if (!$request->isMethod('POST')
                || !in_array($request->path(), self::BOOTSTRAP_PATHS, true)
                || !PlatformApi::validateToken($request->bearerToken())) {
                return response()->json(['error' => 'Invalid Navigator sign-in credential.'], 401);
            }
            $request->session()->forget(['company', 'user', 'driver', 'is_driver', 'is_admin', 'api_credential']);
            // Core 2.0.10's personal-token gate must see the credential actually
            // presented on this request, even when a session/worker is reused.
            Auth::markPersonalAccessToken($request, null);
            PlatformApi::markAuthenticated($request);
            PlatformApi::markUsed();

            return true;
        }

        return parent::authenticatedWithBasic($request, $connection);
    }

    public function handle($request, \Closure $next)
    {
        return parent::handle($request, function (Request $request) use ($next) {
            $token = $request->bearerToken();
            // API credentials and console requests retain the existing behavior.
            $access = $token ? PersonalAccessToken::findToken($token) : null;
            if (!$access || (!$request->user()?->isType('driver') && !Driver::where('uuid', $access->name)->exists())) {
                return $next($request);
            }

            $driver = Driver::where('uuid', $access->name)
                ->where('user_uuid', $access->tokenable_id)
                ->where('company_uuid', $request->user()?->company_uuid)->first();
            if (!$driver || ($access->expires_at && $access->expires_at->isPast())) {
                return response()->json(['error' => 'This driver session is no longer active.'], 401);
            }

            $request->attributes->set('navigator.driver', $driver);
            $request->session()->put('driver', $driver->uuid);
            try {
                $refusal = $this->authorizeDeliveryRequest($request, $driver);

                return $refusal ?? $this->respondIdempotently($request, $driver, $next);
            } finally {
                // Required for long-lived workers and sequential kernel tests.
                $request->attributes->remove('navigator.driver');
                $request->session()->forget('driver');
            }
        });
    }

    private function respondIdempotently(Request $request, Driver $driver, \Closure $next)
    {
        $id = $request->header('Idempotency-Key');
        if (!$id || !$request->is('v1/orders/*') || !$request->isJson() || !in_array($request->method(), ['POST', 'PATCH', 'PUT', 'DELETE'], true)) {
            return $next($request);
        }
        if (strlen($id) > 128) {
            return response()->json(['error' => 'Invalid idempotency key.'], 422);
        }
        $key = 'navigator:mutation:' . hash('sha256', $driver->company_uuid . ':' . $driver->uuid . ':' . $request->method() . ':' . $request->getRequestUri() . ':' . $id);
        $fingerprint = hash('sha256', $request->getContent());
        $lock = Cache::lock($key . ':lock', 180);
        if (!$lock->get()) {
            return response()->json(['error' => 'This action is still being processed. Retry shortly.'], 409);
        }
        try {
            if ($saved = Cache::get($key)) {
                if ($saved['fingerprint'] !== $fingerprint) {
                    return response()->json(['error' => 'This idempotency key was already used for different data.'], 409);
                }

                return response($saved['body'], $saved['status'])->header('Content-Type', $saved['content_type']);
            }
            $response = $next($request);
            if ($response->isSuccessful()) {
                Cache::put($key, [
                    'fingerprint' => $fingerprint, 'body' => $response->getContent(),
                    'status' => $response->getStatusCode(), 'content_type' => $response->headers->get('Content-Type', 'application/json'),
                ], config('navigator.idempotency_ttl', 604800));
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    private function authorizeDeliveryRequest(Request $request, Driver $driver)
    {
        $path = $request->path();
        if (preg_match('#^v1/drivers/([^/]+)#', $path, $match)) {
            if (!in_array($match[1], [$driver->uuid, $driver->public_id, 'register-device'], true)) {
                return response()->json(['error' => 'Driver not found.'], 404);
            }
        }

        if ($path === 'v1/orders') {
            if (!$request->isMethod('GET')) {
                return response()->json(['error' => 'Use Fleet-Ops to create and assign orders.'], 403);
            }
            $request->merge(['driver_assigned' => $driver->public_id]);
        }

        if (!preg_match('#^v1/orders/([^/]+)(?:/(.*))?$#', $path, $match)) {
            return null;
        }
        $id = $match[1];
        $order = Order::where(fn ($query) => $query->where('public_id', $id)->orWhere('uuid', $id))->first();
        if (!$order) {
            return response()->json(['error' => 'Order not found.'], 404);
        }
        $action = explode('/', $match[2] ?? '')[0];
        if (!$request->isMethod('GET') && !in_array($action, ['start', 'update-activity', 'capture-photo', 'capture-signature', 'capture-qr', 'set-destination'], true)) {
            return response()->json(['error' => 'This action requires a dispatcher.'], 403);
        }
        if (in_array($action, ['capture-photo', 'capture-signature'], true)) {
            // Fleet-Ops 0.7.3's photo storage helper requires a string bucket
            // even on a local disk. Resolve storage on the server, not from
            // driver input, and preserve the instance's configured disk.
            $disk = config('filesystems.default');
            $bucket = config('filesystems.disks.' . $disk . '.bucket') ?? '';
            $request->merge(['disk' => $disk, 'bucket' => $bucket, 'filesystems' => ['disks' => [$disk => ['bucket' => $bucket]]]]);
        }
        if ($action === 'update-activity') {
            // A handset selects a configured step; it cannot redefine the step's
            // completion/POD flags or inject activity events. Preserve the
            // organization's existing transition policy in the controller.
            $input = $request->input('activity');
            $code = is_string($input) ? $input : data_get($input, 'code');
            $activity = is_string($code) ? $order->config()?->getActivityByCode($code) : null;
            if (!$activity) {
                return response()->json(['error' => 'Choose an activity from this order configuration.'], 422);
            }
            $request->merge(['activity' => $activity->serialize()]);
        }
        if ($proofId = $request->input('proof')) {
            if (!is_string($proofId) || !Proof::where('company_uuid', $driver->company_uuid)
                ->where('order_uuid', $order->uuid)
                ->where(fn ($query) => $query->where('public_id', $proofId)->orWhere('uuid', $proofId))->exists()) {
                return response()->json(['error' => 'Proof does not belong to this order.'], 422);
            }
        }

        return null;
    }
}
