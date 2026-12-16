# Navigator integration

## Repository analysis (16 December 2026)

The existing application is the Fleetbase 0.8.3 Ember console and Laravel 12 API. Composer locks Fleet-Ops 0.7.3 and core-api 2.0.5. Docker runs the application, queue, scheduler, MySQL, Redis, SocketCluster, HTTP proxy and console. The working tree already includes a Pallet integration; preserve its dependencies, images and data volumes.

Navigator is an independent React Native client, not an Ember extension. The official source is absent from the original checkout. Fleet-Ops already implements driver password/OTP login, Sanctum tokens, organization switching, assigned orders with payload places, route lookup, configurable activity transitions and photo/signature/scan proof capture. Existing console driver management provisions these accounts, and console dispatch assigns the same orders the app reads. No duplicate orders, driver database, tenant tables or dispatch workflow are needed.

The installed core includes PlatformApi token storage/validation, but its public API authentication middleware does not accept that token for Navigator sign-in. Shipping an organization API key in a browser bundle would expose general API access. The integration must enable only the existing driver sign-in/password recovery endpoints for the existing platform token, retaining driver authentication for subsequent requests.

The public API sets the user's company session but does not universally enforce assignment when a driver requests an order by ID. The integration must bind a driver token to its actual driver/company and restrict order reads, transitions and POD to that assignment. Organization API credentials and console operators must retain their current behavior.

## Required changes and implementation plan

1. Pin the official Navigator app as a companion source dependency. Keep React Native dependencies separate from the Ember workspace; do not upgrade Fleet-Ops or core-api.
2. Add application-owned compatibility middleware using existing PlatformApi, driver login controllers, Sanctum identities and company configuration. Do not change installed vendor files. Add server-side driver/assignment isolation.
3. Provide a separate Docker build and web service for the official Navigator UI, with a same-origin API/socket proxy. Share the existing application and SocketCluster services. Expose no organization API key to the client. Provide native configuration using the same API and sign-in credential.
4. Provide repeatable configuration and startup instructions. Provision a platform token only if none exists, never silently rotate an existing token. Existing drivers sign in using the credentials configured in Fleet-Ops.
5. Exercise real backend authentication, assignment, cross-driver/company denial, transitions and proof persistence using disposable fixtures rolled back after tests. Build the browser client and verify its sign-in and existing console availability. Record any remaining native-device or external-service checks separately.

The upstream v3.0.10 release requires a newer server. The initial integration pins v3.0.0 and verifies the requested delivery flow against the installed API instead of upgrading the operational stack. Features outside that flow can require newer backend endpoints; their presence in the upstream UI is not a compatibility guarantee.

## Implemented architecture

`apps/navigator` is the unmodified official app at tag `v3.0.0`, commit `3b5d2cde89275ed60b450450715f9437589a5428`, registered as a Git submodule. The parent repository owns the integration, Docker definitions and tests. Its webpack wrapper loads a small runtime connection configuration before the official bundle, so no app rebuild is necessary when the public host or platform token changes.

The browser runs at **http://localhost:8080**. The existing console remains at **http://localhost:4200** and the API at **http://localhost:8000**. Navigator proxies `/api/` to the existing API HTTP service and `/socketcluster/` to the existing socket server. Browser cookies are removed from proxied API requests so a console session cannot override the driver's bearer identity. The native apps connect directly to the same API/socket services.

`NavigatorServiceProvider` binds a subclass of the existing public API authenticator. Organization API keys continue through the original authentication path. For driver tokens, the integration verifies the driver record, account, current company and token expiry, then applies request-local scopes to orders, payloads, entities, drivers, manifests and manifest stops. Scope callbacks read the current request rather than capturing an identity in an Octane worker. Console session routes are unchanged.

The public platform token allows only POST requests to the existing `drivers/login`, `drivers/login-with-sms`, `drivers/verify-code`, `drivers/forgot-password` and `drivers/reset-password` routes. These continue to use Fleet-Ops password/code validation and token issuance. Sign-in routes are rate limited. The platform token cannot read orders, create drivers, or authenticate other API requests.

Drivers can work on assigned orders, select an existing stop, capture proof and advance configured activities. Creating, deleting, reassigning and dispatching orders remain dispatcher actions. The server resolves an activity's actual definition from the order configuration, preventing a handset from changing completion/POD flags. Supplied proof must belong to the same order and tenant. Photo/signature storage uses the instance's existing filesystem configuration, with a compatibility fix for the older photo handler's local-disk bucket argument.

Successful JSON order mutations with an `Idempotency-Key` are retained for seven days in the existing application cache, under the driver, tenant, method and URL. An atomic lock prevents concurrent duplicates; reusing a key with another body returns 409. This supports the official app's retry queue without duplicating POD records after a lost response. A shared cache with atomic locks, such as the existing Redis service, is required when running multiple API workers.

| Driver action | Reused Fleet-Ops endpoint |
| --- | --- |
| Receive/list assignments | `GET /v1/orders` (server enforces the driver assignment) |
| Read stops and items | `GET /v1/orders/{id}` with existing payload/places |
| Route and arrival information | `GET /v1/orders/{id}/tracker`, `/eta`, `/distance-and-time` |
| Daily assigned routes | `GET /v1/drivers/{id}/manifests`, `GET /v1/manifests/{id}` |
| Start/advance delivery | `POST /v1/orders/{id}/start`, `POST /v1/orders/{id}/update-activity` |
| Determine next workflow step | `GET /v1/orders/{id}/next-activity` |
| Capture POD | `POST /v1/orders/{id}/capture-photo`, `/capture-signature`, `/capture-qr` |
| Retrieve evidence | `GET /v1/orders/{id}/proofs` |
| Report position/availability | `/v1/drivers/{id}/track`, `/toggle-online` |

Navigation uses the official app's map-app handoff and the existing Fleet-Ops routing configuration. No new routing provider, order lifecycle, tenant database or authentication store is introduced.

## Start or reproduce this local installation

Initialize the pinned companion app when cloning this repository:

```powershell
git submodule update --init apps/navigator
```

Keep the existing compose configuration, secrets and data volumes. The API integration image layers onto `fleetbase-api:pallet`, the current locally customized API image. For another installation, set `NAVIGATOR_API_BASE_IMAGE` to that installation's existing API image before building.

Copy `.navigator.env.example` to `.navigator.env` and supply the instance's existing platform token. It is a public sign-in credential, not an organization API key. If no platform token exists yet, this helper creates the first one using Fleetbase's own token storage. Capture stdout into the ignored environment file rather than a log:

```powershell
docker cp scripts/navigator/bootstrap-token.php fleetbase-application-1:/tmp/navigator-bootstrap-token.php
$navigatorConfig = docker compose exec -T application php /tmp/navigator-bootstrap-token.php
if ($LASTEXITCODE -ne 0) { throw 'Token setup failed' }
[System.IO.File]::WriteAllText((Join-Path (Get-Location) '.navigator.env'), ($navigatorConfig.Trim() + "`n"), [System.Text.UTF8Encoding]::new($false))
```

The helper refuses to rotate an existing token. Use its original value if one is already configured. An initial token was provisioned for this local integration; `.navigator.env` is already present and ignored by Git.

Build and start the integration with the Navigator overlay **last**:

```powershell
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml -f docker-compose.navigator.yml build application navigator
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml -f docker-compose.navigator.yml up -d --no-deps application queue scheduler navigator
docker compose exec -T httpd nginx -s reload
```

The HTTP proxy reload refreshes its upstream address after the application container is replaced. Omit the Pallet overlay on installations that do not have it. `scripts/navigator/start.ps1 -Build` wraps these steps when PowerShell script execution is permitted; the direct commands also work with this host's restricted script policy. No console rebuild or database migration is required.

Use the same overlay for later API updates, or Compose may select the original API image again. This local checkout's ignored root `.env` now sets `COMPOSE_FILE` to the four files above, so ordinary `docker compose` commands retain the integration. When an API container is replaced, reload `httpd` after it starts. When `httpd` or `socket` itself is replaced, restart Navigator so its Nginx upstream addresses are refreshed too.

## Driver setup and daily use

1. In the existing console, create/edit a driver in the correct organization and enable their login. Configure an email/password or a phone number. Reuse an existing driver account where available; a dispatcher login alone is not a driver profile.
2. Assign the driver and pickup/delivery places to an order and dispatch it through Fleet-Ops. Keep using the existing order configuration and activity flow. Enable POD on the relevant workflow step or order when it is required.
3. Open Navigator, select **I already drive with Navigator**, then **Use email and password instead**, and sign in with the driver's credentials. Phone sign-in requires the instance's existing SMS/email delivery configuration.
4. Go online, open the assigned order, inspect its pickup/drop-off details and choose **Navigate**. Advance the server-configured steps. Capture the requested photo, signature or scan before completing the POD-required step.
5. Review the status history, driver position and delivery proofs on the same order in the console. Evidence uses the same tenant and storage as existing Fleet-Ops proofs.

The browser shows live assignments while it is open through the existing SocketCluster connection and normal API refresh. Background push while the app is closed requires a native build and the existing APNs/FCM configuration; no push credentials were supplied or changed here.

## Native Android/iOS configuration

The official native source is included. Copy `integrations/navigator/native.env.example` into `apps/navigator/.env`, set both `FLEETBASE_PLATFORM_TOKEN` and `FLEETBASE_KEY` to the same public platform token, and retain `NAVIGATOR_V3=true`. The legacy authentication bridge in the official v3 app also reads `FLEETBASE_KEY`; an organization API key is unnecessary. A local ignored native debug configuration has already been generated for the Android emulator.

Use `http://10.0.2.2:8000` and socket host `10.0.2.2:38000` for an Android emulator. An iOS simulator on the server host can use `localhost`. A physical device needs reachable API/socket hostnames: this Windows installation currently binds them to loopback, so those URLs are not reachable from a phone. Use your existing HTTPS deployment or configure suitable LAN bindings and socket origin rules before a device test. Set the Google Maps key for Android as required by the official app.

Within `apps/navigator`, install Node compatible with its manifest, enable Corepack, select `yarn@3.6.4`, run `yarn install --immutable`, then `yarn android` using the Android SDK. iOS builds require macOS/Xcode and the upstream CocoaPods setup. Follow the official app's release signing instructions; keep signing secrets out of React Native environment files. Native binaries, store publishing and background push/location behavior were not tested in this Windows/browser integration.

## Verification and limits

The dedicated integration tests use real MySQL records and HTTP middleware/controllers. Database changes roll back and POD files use a test filesystem. They cover password login through the platform credential, denied platform access to tenant APIs, organization switching and replacement tokens, forced assignment filtering, cross-driver/company denial, direct payload/manifest access, dispatcher-only mutations, photo/signature persistence, actual start/status/completion behavior, required POD despite a spoofed activity, expiry, foreign proof rejection, idempotent retries and request-scope cleanup. Existing host API and Pallet tests also run.

The final host API run passed **62 tests and 2,350 assertions**, including nine Navigator integration tests. Run the dedicated feature test with development dependencies installed and the normal test database configuration: `APP_DEBUG=false php vendor/bin/phpunit tests/Feature/NavigatorIntegrationTest.php`. Disabling debug avoids an existing Laravel debug-renderer listener interfering with the host transaction-diagnostics mocks in the broader suite.

The official app's adapter, offline queue, proof capture, route geometry, sign-in and realtime tests were run in the same dependency environment used for the successful production web build: **9 selected suites, 120 tests passed**.

Browser checks used a disposable tenant and driver to sign in through the actual API, display an assigned order, open both locations, show road distance/travel time and the navigation action, and render without JavaScript errors. Test records were removed afterward. Existing authenticated console entry routes for Fleet-Ops, Storefront, Ledger, IAM, Developers and Customer Portal were also checked.

The pinned backend lacks optional newer Navigator endpoints for app-version metadata, Navigator settings, day summaries, cash, notifications and public socket-token issuance. The official client falls back for these; these additional features are not part of the verified integration. A transient organization lookup by the upstream legacy authentication bridge can also send the pre-login credential before its driver adapter updates; the v3 driver session subsequently uses its own token. No broad organization key was exposed to mask that behavior. Upgrading these optional features should be a separate, reviewed backend upgrade.

The existing console browser check still reports its prior socket-token 404, customer-portal account 404 and customer-list 500. This integration does not change those modules. Mobile camera permissions, external navigation applications, background tracking, offline recovery across device restarts, SMS delivery and remote push require device/service acceptance tests.

## Roll back

Stop/remove only the `navigator` service using the complete compose file list. Remove the Navigator overlay from `COMPOSE_FILE` in the ignored root `.env`. Recreate `application`, `queue` and `scheduler` using the original compose files (without the Navigator overlay), then reload `httpd`. Leave the existing volumes intact. No data migration needs reversal. The optional `NAVIGATOR_ENABLED=false` API environment setting also disables the compatibility layer when followed by configuration-cache refresh and API/worker restart.
