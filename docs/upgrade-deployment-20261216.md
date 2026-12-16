# Reviewed upgrade deployment procedure

This procedure accompanies [the results and remaining issues](upgrade-report-20261216.md). The isolated preview is already running; these are reproducible build steps and a future cutover checklist. Do not run the cutover against production without approval. Never restore the older preview database over current business data.

## Reproduce the images

Run from `D:/Fleetbase/fleetbase-upgrade-20261216` on the committed upgrade branch with the release submodules present. Preserve private environments outside Git. GitHub SSH submodule URLs may need an existing credential or a local HTTPS URL override; do not change release refs to a moving branch. The Fleet-Ops Data repository contains upstream tracked nested `console/node_modules` paths that exceed Windows path limits; its local sparse checkout excludes that nested console folder while retaining the official commit and package source.

Build in this order, checking every exit code before continuing:

```powershell
docker build -f docker/Dockerfile.pallet -t fleetbase-api:upgrade-pallet-20261216 .
docker build -f docker/Dockerfile.navigator-api --build-arg FLEETBASE_API_BASE=fleetbase-api:upgrade-pallet-20261216 -t fleetbase-api:upgrade-navigator-api-20261216 .
docker build -f docker/Dockerfile.storefront-api --build-arg FLEETBASE_API_BASE=fleetbase-api:upgrade-navigator-api-20261216 -t fleetbase-api:upgrade-integrated-20261216 .
docker build -f docker/Dockerfile.upgrade-api --target test -t fleetbase-api:upgrade-platform-test-20261216 .
docker build -f docker/Dockerfile.navigator -t fleetbase-navigator:upgrade-3.0.10-20261216 .
```

The Pallet recipe overlays the complete customized host API, locks and extension project onto the pinned official PHP 8.4 runtime. Navigator/Storefront API wrappers retain their integration files and accept the tested parent image explicitly. Do not accidentally layer them onto an old `fleetbase-api:pallet` or `fleetbase-api:navigator` tag.

For the isolated console:

```powershell
docker build -f console/Dockerfile --build-arg API_HOST=http://localhost:18000 --build-arg SOCKETCLUSTER_HOST=localhost --build-arg SOCKETCLUSTER_PORT=13800 -t fleetbase-console:upgrade-platform-20261216 console
```

For a later existing localhost deployment, build a **separate** console image using `API_HOST=http://localhost:8000`, `SOCKETCLUSTER_HOST=localhost`, `SOCKETCLUSTER_PORT=38000`; keep frontend port 4200. Never promote the preview console image to the existing deployment because its API/socket addresses are embedded. HTTPS/domain deployments must supply their real public addresses and matching `API_SECURE`/`SOCKETCLUSTER_SECURE` values. Mounting `fleetbase.config.json` alone does not override upstream production defaults with runtime config disabled.

Storefront App remains its verified official 0.1.6 image and source. Its existing `docker/Dockerfile.storefront-app` remains available for a clean rebuild and includes its selected checkout/session/cart unit tests. Public app keys are runtime configuration, not replacement platform credentials; preserve the existing keys, tenant/store linkage and proxies. Native Navigator is not published or installed by the web image build.

## Operate only the isolated preview

Always provide both the explicit project name and explicit Compose file. Omitting them can target the original application or pick up an unrelated override.

```powershell
$stageArgs = @('--project-name','fleetbase-upgrade','--env-file','D:/Fleetbase/.fleetbase-local/upgrade-20261216/stage.env','-f','docker-compose.upgrade.yml')
docker compose @stageArgs ps
docker compose @stageArgs up -d
docker compose @stageArgs run --rm qa /qa/phpunit.phar --bootstrap /qa/bootstrap.php --no-progress --do-not-cache-result --log-junit /artifacts/recheck-api-tests.xml
```

Preview runtime configuration is intentionally private. API/queue/scheduler must use the same `UPGRADE_API_IMAGE`. The API starts before queue and scheduler, sharing the extensions volume. The backend network is internal; paid/external routing, outgoing registration, checkout and external mail are disabled. Mail goes to local Mailpit. Frontends are loopback-bound and proxy API calls to this project. Do not copy the preview's database password, testing environment or isolation flags into production.

For browser verification, use the tracked scripts under `tests/pallet`, `tests/navigator`, and `tests/storefront-app`, the existing private storage state/fixtures, and `FLEETBASE_UPGRADE_ISOLATED=1`. This guard blocks original service ports. Run only the stage fixture scripts against `fleetbase-upgrade-application-1`. They create a uniquely identified disposable tenant, verify its identity before cleanup, and remove only their own data. Do not reuse a completed fixture's old private JSON without creating a new matching fixture. Storefront's fixture key is temporary: restore the original stage shopping environment and recreate only the stage shopping container after testing.

## Before an approved existing-stack cutover

1. Review the remaining frontend advisories, baseline Customer Portal errors, and native-device validation limits in the report. A successful web/API gate does not establish production security readiness.
2. Capture current Git status/index/untracked files again. Keep the original checkout as-is; deploy the tested independent checkout/images. Confirm all custom middleware, providers, Pallet integration, tenant keys, storage and permissions are present. Do not copy tracked upstream files over the dirty original checkout.
3. Take a **fresh** consistent dump of all three live schemas and archive uploaded storage, environment/container settings and current image identities. Confirm restore ability. Check Docker's actual backing drive free space before builds; it is now D:, not C:. Do not prune original images/volumes to make room.
4. Inventory any extensions installed since the original snapshot. Preserve their manifest, lock, vendor data and runtime assets. New platform extension volume state must resolve against the new Core; do not replace an existing installed-extension project with the preview's volume.
5. Build the existing-address console image separately. Prepare an explicit private Compose override that uses the same integrated API image for application/queue/scheduler, the upgraded Navigator image, unchanged Storefront source version, original app URLs/keys and original business storage/DB mounts. Keep API/cache/queue/scheduler configuration consistent; maintain separate Redis cache DB 0 and queue DB 1. Inspect the effective configuration privately, redacting secrets in any report.
6. Pause new business writes and drain/pause workers for the migration window. Do not leave old queue/scheduler code running alongside upgraded schema/code. Create/synchronize the persistent extensions project with the reviewed runtime and retained installed extensions; check its lock/Core match before workers start. A new empty extension volume can be seeded from the tested image. For an existing volume, run `extensions:sync` with controlled network access and validate the result; do not silently accept a Composer failure.
7. Run only the reviewed forward migrations from the new API runtime. First check for duplicate Ledger journal numbers grouped by company. Record new migration names and the manifest backfill result. The tested commands are:

```text
php artisan migrate --force
php artisan sandbox:migrate --force
php artisan fleetbase:upgrade-permissions
```

Do **not** use `migrate:fresh`, `migrate:refresh`, `sandbox:migrate --refresh`, `sandbox:sync --truncate`, or upstream `fleetbase:create-permissions`. The last command truncates IAM directives even without its reset option. Do not run broad seed/reset commands as an upgrade shortcut. The host's additive permission command is the tested safe replacement.

8. Clear/rebuild only appropriate application configuration/route caches, and check cache/queue Redis isolation before any cache flush. Restart application, then queue, then scheduler on the same image. Restart the existing HTTP reverse proxy after API recreation so its upstream DNS reflects the new container. Start the separately built existing-address console and upgraded Navigator, retaining existing public ports.
9. Validate API version, all configured health checks, package/runtime versions, extension lock, applicable migration status and IAM preservation. Repeat Pallet inventory, Storefront cart/checkout-to-Fleet-Ops, driver assignment/status/POD/location and tenant-denial checks with disposable fixtures. Remove only the fixtures and verify existing URLs, users, tenant data and uploaded files remain accessible.
10. Resume business writes after acceptance. Preserve backups and old images. If acceptance fails, stop writes/workers first and use the fresh database/storage backup with the captured old image/config set during the controlled window; do not blindly run reverse migrations or mix old application code with the upgraded schema. Restoring after new writes requires reconciliation, not an automatic snapshot overwrite.

The existing stack has not been switched by this procedure. No production deployment or upstream push is part of the delivered upgrade.
