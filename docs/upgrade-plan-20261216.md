# Fleetbase component upgrade plan — 16 December 2026

## Scope and deployment boundary

Upgrade a separate source checkout and isolated local Compose project. Preserve the original dirty checkout and running `fleetbase` project. Do not change the existing database, storage, image tags, published ports, credentials or configuration. A deployment to the existing application/production remains subject to explicit approval after review of the tested result.

Targets: platform 0.9.8; Core API 2.0.10; approved Fleet-Ops 0.7.8; Storefront API 0.5.1; Ledger 0.1.3; Registry Bridge 0.5.1; VROOM 0.1.1; Navigator 3.0.10. Keep Pallet 0.1.0 and Storefront App 0.1.6 pinned. Use the compatible official platform Ember dependency set.

Approved target amendment: the user selected Fleet-Ops 0.7.8 after its release on 16 December 2026. It requires Core API 2.0.10, adds tenant assignment checks and no additional migrations compared with 0.7.7. Final API and console engine targets are therefore 0.7.8.

## Safety and checkpoints

1. Save Git status, staged/unstaged binary patches, original index, hashes of existing source files, all untracked integration files, runtime configuration and image/container identities outside Git.
2. Create a checkpoint commit through a temporary index, leaving the original working tree and staged index unchanged. Create a separate upgrade branch and independent clone containing that checkpoint. Keep a Git bundle and pinned companion sources.
3. Dump every Fleetbase-owned MySQL schema consistently, including routines/triggers/events, and archive uploaded storage. Check dump completion/hash and verify by restoring it into an isolated database.
4. Keep immutable stage image tags and record each version/test gate. Never use reset/clean, migrate:fresh, production rollback, volume removal or pruning.

## Breaking changes to handle

- PHP 8.4 is needed for the fixed APNs 6 / JWT 4 dependency chain. Laravel stays on the supported Laravel 12 line. Core API and Storefront API both constrain APNs, so their compatibility-only Composer changes must be resolved together; Core and Storefront functional suites retain independent acceptance gates.
- Composer also blocks retaining Fleet-Ops 0.7.3 during dependency resolution because of advisory GHSA-mjqr-96pf-rrqc (affected <=0.7.5). Include the requested patched Fleet-Ops 0.7.7 in the security foundation resolution, without disabling advisory blocking. Core, Storefront and Fleet-Ops retain separate functional test gates before further components advance. Fleet-Ops 0.7.8 was published during this work; the user has been asked whether to adopt that additional patch.
- Core 2.0.10 adds personal-token restrictions, verification/reset security, credential redaction and stronger IAM/tenant enforcement. Retain custom Navigator assignment/POD/idempotency guards and Storefront ownership/cache scoping unless equivalent upstream coverage is demonstrated by tests. Integrate with official platform-token middleware rather than bypassing new security gates.
- Fleet-Ops' official driver-token gate refuses whole-driver listings and raw payload endpoints (403), including previously self-filtered listings. Navigator 3.0.10 uses its own driver record and nested payloads on assigned orders, which remain available. Regression expectations follow this intended restriction; no driver-token gate is bypassed to recreate the old response.
- Platform 0.9.x changes extension loading/installation and shares an extensions volume across API/queue/scheduler. Preserve local Pallet IAM package discovery and safe startup ordering. Keep queued jobs on a Redis database separate from cache.
- Registry Bridge adds server-side install/update/uninstall/purchase permission checks. Preserve existing grants; validate restricted and administrator roles. Disable external registration/telemetry/mail delivery in the isolated stack.
- Do not run upstream `fleetbase:create-permissions` for this upgrade: its handler always truncates directives, even without `--reset`. Use the host's additive `fleetbase:upgrade-permissions` command instead. It only inserts missing permission definitions and appends their default-policy grants, never restores previously removed old grants, and leaves custom directives, roles and assignments intact. Validate repeatability and preservation before running it on the copied database.
- New Fleet-Ops/Storefront/Ledger versions may add migrations since the installed versions even where the final patch release says no migrations. Derive the real pending list from the cloned database and installed packages, review it before running it, then record each applied migration.
- Source comparison identifies ten added Fleet-Ops migrations: duty periods, driver online/assignment times, cash handovers, breaks, manifest waypoint stops/events, delivery attempts and driver pay plans. The manifest migration invokes a backfill of open manifests; verify its result explicitly because upstream catches backfill errors. The existing business snapshot has no manifests.
- Ledger adds nine migrations, including a company-scoped journal-number unique index and accounting connector tables. Check duplicate journal numbers before applying the index. Ledger 0.1.3 requires Fleet-Ops >=0.7.5, so its gate follows Fleet-Ops 0.7.7. Registry Bridge adds two service-install/auto-update migrations. Storefront 0.5.1 adds no migrations compared with 0.5.0.
- Navigator 3.0.10 declares minimum Fleetbase 0.9.0, uses React Native 0.86.3 and background geolocation 5.1.1. Preserve web runtime config/proxies, review web geolocation compatibility, and validate driver operations. Native builds and background device behavior require toolchains/devices and are reported separately from browser/API evidence.
- Pallet's host Ember UI/Fleet-Ops Data overrides are intentional. Keep one compatible host copy and verify permissions, receiving and fulfillment against the upgraded Core.
- The intermediate Composer audit still flags the intentionally not-yet-upgraded Registry Bridge and Predis, plus locked Laminas Diactoros and Octane. The platform dependency gate must address these: use Predis >=3.8.1, a patched Diactoros and an Octane release compatible with FrankenPHP 1.13.2. Upstream Octane 2.27.0 retains that minimum and fixes its Swoole advisories; this application's FrankenPHP server is not affected by those Swoole handlers. Keep advisory blocking enabled and record the final audit rather than treating this intermediate lock as final.
- Keep existing user-facing URLs for the eventual deployment. The isolated preview gets separate ports and its own database, Redis, storage, SocketCluster, Mailpit, queue and scheduler.
- Platform 0.9.8 disables runtime configuration by default in production frontend builds. Supply API/socket addresses explicitly through Docker build arguments, including for standalone extension frontends, while preserving the existing localhost defaults. The preview build uses API 18000/socket 13800; the original application keeps API 8000/socket 38000.

## Execution and acceptance gates

1. Restore the backup to the isolated stack and run the existing baseline tests before upgrades.
2. Establish the PHP 8.4/Core API security foundation, with Storefront's APNs compatibility requirement updated in the same dependency resolution. Test Core authentication/IAM/tenant behavior and separately test existing Storefront checkout/ownership.
3. Upgrade Fleet-Ops to 0.7.7; test order creation, dispatch, assigned reads, delivery transitions, POD and driver location persistence.
4. Upgrade Ledger to 0.1.3; test its installed contracts plus existing order/transaction associations and payment-due behavior without live charges.
5. Upgrade Registry Bridge to 0.5.1; test discovery and permission enforcement without installing external extensions or making purchases.
6. Upgrade VROOM to 0.1.1; verify configuration, controller/provider contracts and existing routing settings. Do not register a new hosted account or consume paid optimization quotas.
7. Merge platform 0.9.8 into the checkpointed source, reviewing every conflict and retaining custom integration files. Update compatible Ember packages, build the console and run existing-module browser regression checks.
8. Upgrade Navigator to 3.0.10; rebuild its web image and test sign-in, assignments, location API, status transitions, POD and tenant isolation. Preserve Storefront App/Pallet pins; rebuild/retest them as affected by shared infrastructure.
9. Run the complete host regression suite and browser workflows on the isolated stack. Check API/queue/scheduler/frontend health, uniform API images, pending migrations, fixture cleanup and original-stack preservation.
10. Report exact versions, source changes, migrations, test results, preserved behavior, limits, preview URLs and a concrete deployment procedure. Request approval only for applying the reviewed result to the existing application/production.

## Warehouse automation boundary

Verify Pallet availability/reservation/commit hooks and whether Storefront checkout calls them; verify whether sales fulfillment creates Fleet-Ops orders. Do not implement an unrequested inventory/order automation workflow as an incidental upgrade, and do not describe an unimplemented bridge as supported. Record its actual state and integration work required.
