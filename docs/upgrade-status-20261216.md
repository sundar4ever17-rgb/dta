# Component upgrade execution record

Source checkout: `D:/Fleetbase/fleetbase-upgrade-20261216`, branch `upgrade/official-components-20261216`.

Original checkout: `D:/Fleetbase/fleetbase`, branch `feat/integrate-official-pallet`, preserved with its staged/unstaged/untracked work. Checkpoint commit: `f51800cf9e8d71f078c22176529beabac6d1def3`.

Backups: `D:/Fleetbase/.fleetbase-local/upgrade-20261216`. Private environment/container files and SQL dumps are not tracked in Git.

## Completed safety gates

- Captured 1,043 source-file hashes, original staged index, staged/unstaged binary patches, all existing integration work and a Git bundle.
- Preserved Pallet/Navigator/Storefront source archives and rollback image tags.
- Database backup SHA-256: `38538858980f2feea93f0b6658898125a16aa2d96e49cd406769b3635a08bd20`.
- Uploaded-storage backup SHA-256: `06f087510abfc353f0b718afc200ba71ee3d865d80c239bd7230043157c9d274`.
- Restored the backup to a new isolated database: fleetbase 183 tables, sandbox 141 tables, Storefront 33 tables.
- Baseline before component upgrades: **68 tests / 3,421 assertions, no failures/errors**. Report: private `artifacts/baseline-tests.xml`.

## Infrastructure recovery

Pulling the PHP 8.4 official runtime exhausted the system drive containing Docker's data disk. Docker Desktop stopped. The initial free-space check covered the D: workspace but omitted Docker's C: backing disk; this was a preflight mistake.

The user delegated the choice of recovery after being informed that moving Docker storage affects all Docker projects. The selected recovery relocates the existing cold data disk to `D:/DockerData/DockerDesktopWSL/disk/docker_data.vhdx`, verifies its SHA-256, preserves Desktop settings and retains all existing images/containers/volumes. Existing business database backups remain separately preserved. Recovery health checks must finish before more image pulls/builds.

Relocation completed. The cold disk's SHA-256 matched `54ca21f085f60a502db0ad5fa08d5983e9e3fad046d0192970912abfebb719f3`. Docker Desktop WSL uses `CustomWslDistroDir`; `DataFolder` alone was insufficient and initially created a new empty disk at the old C: location. Docker was stopped again, the WSL setting corrected, and the original containers reappeared from the verified D: disk. That empty C: disk is retained, with no original data overwritten. Docker now writes to the D: disk, and C: has approximately 74 GB free. All 1,043 original source hashes and the staged index were rechecked unchanged.

Recovery checks passed: all nine captured original containers retain their IDs, image IDs and mounts; all configured health checks pass. The original API, console `/storefront`, Navigator and Storefront App return HTTP 200. The other running Docker projects also resumed. The isolated preview frontends were recreated with their configured preview network, restoring port 18000 without changing original services. Official runtime `fleetbase/fleetbase-api:v0.9.8` is downloaded at digest `sha256:6299793b7f4a7cf53d8c69b4b73a7e6bbe6202b49ff716c219c10cfcf726f10d`, verified PHP 8.4.27.

## Current component gate

Security foundation passed: PHP 8.4.27, Core API 2.0.10 (`acb70503`), Storefront API 0.5.1 (`1b6c0b07`) and user-approved Fleet-Ops 0.7.8 (`7778a950`). Composer resolved these together because the old APNs constraints and Fleet-Ops advisory prohibit retaining the old versions during a safe resolution. Other requested component pins remain unchanged until their own gates.

- Runtime image: `fleetbase-api:upgrade-core-20261216`; QA image: `fleetbase-api:upgrade-core-test-20261216` (includes matching dev dependencies).
- Core authentication gate: 2 tests / 4 assertions passed; restricted personal-token access and deleted organization-key refusal covered through the custom Navigator binding.
- Pallet compatibility gate: 9 tests / 2,291 assertions passed, including permissions, stock receiving, fulfillment and tenant separation.
- Core migration: `2026_11_27_000000_add_device_details_to_user_devices_table` applied only to the cloned core database.
- Fleet-Ops migrations: all ten source-diff additions applied only to the cloned core database. Manifest backfill explicitly verified: 0 manifests, 0 added stops, 0 past manifests changed.
- Full foundation regression: **72 tests / 3,644 assertions passed**. Private reports: `artifacts/foundation-tests.xml` and `foundation-tests.log`.
- Two initial test failures were resolved: a new vehicle fixture omitted required `online`; the old driver-list/raw-payload assertions conflicted with upstream's intended driver-token restrictions. Own driver, nested order locations and all requested delivery operations still pass. The new dispatch regression verifies foreign driver/vehicle refusal and permits assignment to another driver within the same company.
- Intermediate audit still reports Registry Bridge/Predis awaiting their planned upgrades and third-party Diactoros/Octane pins to address in the platform dependency gate. No advisory blocking has been disabled.

Ledger gate passed: 0.1.0 -> 0.1.3 (`c1c79e1a`). The cloned database held three journals and zero duplicate company/number groups. All nine Ledger migrations applied successfully. A real MySQL/HTTP test verifies shared numbers across companies, same-company uniqueness and tenant-scoped console reads. Full regression: **73 tests / 3,678 assertions passed** (`artifacts/ledger-regression-tests.xml`). Runtime/QA images: `fleetbase-api:upgrade-ledger-20261216` and `fleetbase-api:upgrade-ledger-test-20261216`.

Registry Bridge gate passed: 0.2.1 -> 0.5.1 (`d50bff2`). Both service-install migrations applied to the cloned database; the runtime engine manifest returns 200. Restricted-member requests for install, update, uninstall, checkout and auto-update return 403; an authorized operator reaches validation without any installation or purchase. Full regression: **75 tests / 3,669 assertions passed** (`artifacts/registry-regression-tests.xml`). Images: `fleetbase-api:upgrade-registry-20261216` / `fleetbase-api:upgrade-registry-test-20261216`.

The additive permission command passed repeatability/preservation tests and added four missing permissions plus five policy grants to the copied database. Row-hash comparisons show zero missing/changed existing records across 1,606 permission rows, 46 policies, 31 roles, 20 directives, 1,630 direct/policy permission bindings, 45 policy assignments and 15 role assignments. The source deploy script now calls this additive command instead of upstream's directive-truncating command. Private proof: `artifacts/iam-preservation-check.json`. External registration, automatic updates and service checkout are disabled in the isolated preview.

VROOM gate passed: 0.1.0 -> 0.1.1 (`3dd29cd0`); no added migrations and no pending live-schema migrations in the cloned database. Its HTTP integration test verifies an explicitly configured SaaS host/key remains in use, hosted binary mode receives only its hosted header key, and organization operators cannot read system admin settings. Responses are mocked: no external quota, registration or charge was used. The existing database already has a hosted Valhalla key and no explicit VROOM host/key; that key/configuration remains preserved. Full regression: **76 tests / 3,679 assertions passed** (`artifacts/vroom-regression-tests.xml`). Images: `fleetbase-api:upgrade-vroom-20261216` / `fleetbase-api:upgrade-vroom-test-20261216`.

Platform 0.9.8 merge is under acceptance testing. All source conflicts are resolved with the custom integrations preserved. Ember Core 0.4.4, Ember UI 0.4.9 and Fleet-Ops Data 0.2.6 are pinned consistently in the console and workspace overrides. PHP regression: **115 tests / 3,863 assertions passed** before the additional map-settings check. Real Redis checks verified cache DB 0 and queue DB 1 remain separate, cache round trips succeed, the extension lock matches Core, and the custom Pallet middleware loads. API, queue and scheduler pass their health checks.

The compatible Composer refresh resolved Laravel 12.77.0, Predis 3.8.1, Octane 2.28.0 and Diactoros 3.10.1, with zero Composer advisories. The pinned FrankenPHP 1.13.2 runtime satisfies Octane's minimum. Both root and extensions Composer locks are preserved and tested in image builds.

The console image now accepts explicit API/socket build arguments because upstream production builds disable runtime configuration. The preview uses ports 18000/13800; the eventual existing deployment keeps defaults 8000/38000. A full compatible pnpm lock refresh, with first-party packages pinned, reduced official npm advisory matches from 127 to 36 (15 high, 15 moderate, 5 low, 1 critical). The critical finding is legacy Babel 6 `babel-traverse`; replacing it requires a separate build-chain change. Remaining advisories are documented limitations, not a clean frontend security audit. `pnpm audit --json` stalled on this graph; the recorded result instead matches every locked package version against npm's Bulk Advisory endpoint using semver.

The browser reached all 31 console/Pallet/existing-module routes without JavaScript exceptions, but found a new map-settings 500. The upstream typed Google Maps helper returns null with the previous optional-key configuration. The host config now normalizes the absent key to an empty string; a regression covers Leaflet without a key and a configured key. Rebuild/retest is in progress. Previously observed Customer Portal customer-query 500 and disabled-socket-token 404 remain baseline issues.

The real Storefront App browser checkout passed product browsing, cart, password sign-in, cash pickup checkout, receipt and order history. A separate PHP verification confirmed the resulting Fleet-Ops order belongs to the correct tenant/customer/store and has the expected pickup/subtotal. Registration and email verification passed through isolated Mailpit, with no external mail. The disposable tenant and its IAM/Ledger records were removed, and the preview shopping app was restored to the Asterline store configuration.

The Core/Fleet-Ops migration set was also applied to the cloned sandbox schema using explicit package paths. Total applied migration records: 22 in cloned core plus 11 in cloned sandbox. Storefront's separate commerce schema is unchanged. Do not run generic `migrate --database=sandbox`: packages declaring `sandbox-migrations: false` must be excluded by the official sandbox migration command or explicit paths.

Platform acceptance completed: **115 tests / 3,871 assertions passed** with the map-settings regression included. All **31 browser routes passed**, zero JavaScript errors and zero new API failures against the saved baseline. The three existing failure fingerprints remain visible in the report. Both final Composer audits returned exit 0. Core and the applicable sandbox migration paths report zero pending migrations; table counts are 198 / 147 / 33. The canonical Pallet -> Navigator API -> Storefront API Docker chain builds successfully, and the isolated API/queue/scheduler now all use `fleetbase-api:upgrade-integrated-20261216`. The final refreshed console image is running in the preview.

Navigator gate passed: official 3.0.10 at `b928bfbf44c870980f29a160226705d46b0c1fcd`, unchanged official source/lock, pinned Node 22.23.5. Immutable Yarn install and production web build passed. Upstream Jest suite: **94 suites / 1,278 tests passed, zero failed/skipped**. Real browser password login, assigned pickup/dropoff/waypoint view, going online and location upload passed. Independent database inspection confirmed the online driver, its updated coordinates and a tenant-owned position row. Final browser report has zero JavaScript errors and zero API 500s; settings/organizations succeed with driver credentials after the expected bootstrap denials. The initial issues 500 came from a test-only 16-character public-ID suffix not recognized by Fleetbase (supports 7–15; generates 10), so the fixture was corrected without API edits. The disposable driver tenant was removed and its remaining count is zero.

Final health/preservation checks passed: 11 preview containers running, all configured health checks healthy, application/queue/scheduler have an identical image ID, all ten HTTP checks return 200. All nine captured original containers retain their IDs/images/mounts and configured health, all 1,043 original source hashes and staged index are unchanged, and original status remains 45 entries. Final IAM row hashes show no missing/changed existing rows across eight tables. Both browser fixture tenant counts are zero.

Dependency audit limits remain material: in addition to the console's 36 advisory matches, official Navigator/Storefront App recursive Yarn audits contain 139 / 177 distinct advisories, including 4 / 6 critical records. Counts include development dependencies and shared/overlapping findings. Their official lockfiles were retained; no major dependency rewrites were forced. See parsed private summary JSON and the final report. A zero exit code from raw Yarn JSON audit is not interpreted as a clean result.

All component upgrade gates are complete in the isolated stack. [Final report](upgrade-report-20261216.md) and [reproduction/cutover procedure](upgrade-deployment-20261216.md) record exact versions, evidence, migrations, remaining issues and the unimplemented Pallet automation boundaries. Existing-stack cutover and production deployment are not performed.

## Warehouse workflow source verification

Pallet 0.1.0 implements product links plus availability/reserve/release/commit operations in `packages/pallet/server/src/Http/Controllers/StorefrontInventoryController.php`; these are real hooks, not placeholder methods. However, no Pallet calls exist in Storefront API 0.5.1's checkout source. `packages/storefront/server/src/Http/Controllers/v1/CheckoutController.php` creates Fleet-Ops orders through its existing checkout workflow (covered by the host checkout test). Pallet's sales fulfillment controller updates warehouse stock but does not create a Fleet-Ops delivery order. Automatic checkout-to-Pallet reservation/commit and Pallet-fulfillment-to-delivery remain unimplemented connections; preserving/upgrading these components does not add either workflow.
