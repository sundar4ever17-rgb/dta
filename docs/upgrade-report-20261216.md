# Fleetbase component upgrade report — 16 December 2026

## Delivery boundary

All requested component targets are implemented and functionally tested in `D:/Fleetbase/fleetbase-upgrade-20261216`, branch `upgrade/official-components-20261216`, with a separate `fleetbase-upgrade` Docker project. The existing application at `http://localhost:4200/storefront` and its original database have not received this upgrade. Production deployment requires the user's approval, as specified in the upgrade request; the existing localhost stack was also kept separate for review. Frontend security findings remain, so this is not a production security clearance.

The original checkout remains `D:/Fleetbase/fleetbase`, branch `feat/integrate-official-pallet`, original HEAD `16efab7a55b02b9755adaa0e106b7da6be03c5eb`. Existing staged, unstaged and untracked work was checkpointed without changing its index/worktree. The initial checkpoint is `f51800cf9e8d71f078c22176529beabac6d1def3`. Private backups and evidence are under `D:/Fleetbase/.fleetbase-local/upgrade-20261216`; no credentials or SQL dumps are committed.

## Component comparison

Paths below are relative to the upgrade checkout. PHP package versions are verified from Composer's installed metadata, not just manifest constraints. Companion sources are clean at the recorded official commits; most use detached HEAD, while Fleet-Ops Data retains its local `main` branch at the recorded commit. The host keeps its upgrade branch. Exact local paths, branches and commits are recorded in [the source manifest](upgrade-component-sources-20261216.json).

| Component | Previous | Updated target | Local source / official commit | Upgrade status | Main changed files | New migration records |
|---|---|---|---|---|---|---|
| Fleetbase Platform | 0.8.3 | 0.9.8 | Host merge of official `356bb8351c0cb94f29b8f10aaa30ee4e99231f16` | Passed API/console gate | Platform source, `console/`, extension loader, Docker/startup, manifests/locks | 0 |
| Core API | 2.0.5 | 2.0.10 | `packages/core-api`, `acb70503cc994c985e963a624b376c74548544ee` | Passed | Gitlink, `api/composer.*`, Navigator auth adapter | 1 core + 1 sandbox |
| Fleet-Ops API/console | 0.7.3 | **0.7.8** | `packages/fleetops`, `7778a95013888b4ae4a3f20c5c38b7b30ee27b41` | Passed; user approved security patch over 0.7.7 | Gitlink, Composer/console pins, tenant/dispatch tests, map-key config | 10 core + 10 sandbox |
| Storefront API/console | 0.5.0 | 0.5.1 | `packages/storefront`, `1b6c0b07a850e8253ec6609632b9af8165a0c3f5` | Passed API and real browser checkout | Gitlink, Composer/console pins; existing adapters retained | 0 |
| Ledger API/console | 0.1.0 | 0.1.3 | `packages/ledger`, `c1c79e1ae4bd7d4a8cd2eaf3abfa144e70e8c31a` | Passed | Gitlink, Composer/console pins, journal tenant test | 9 core |
| Registry Bridge | 0.2.1 | 0.5.1 | `packages/registry-bridge`, `d50bff26088cd3b9ff229b8d13588a27c11c15c5` | Passed | Gitlink, Composer/console pins, permission tests, additive IAM command | 2 core |
| VROOM API | 0.1.0 | 0.1.1 | Installed at `/fleetbase/api/vendor/fleetbase/vroom-api` in the API container; locked Composer source `3dd29cd0b9c0dd22aef83fdfe1a62248c09fb2bb` | Passed with external HTTP mocked | `api/composer.*`, console pin, routing compatibility test | 0 |
| Navigator App | 3.0.0 | 3.0.10 | `apps/navigator`, `b928bfbf44c870980f29a160226705d46b0c1fcd` | Passed immutable build, unit suite and browser gate | Gitlink, pinned Node Docker build, browser/location checks | 0 |
| Pallet | 0.1.0 | 0.1.0 retained | `packages/pallet`, `d1b07c89564fca3616e258a9166c5d008cf1a851` | API/warehouse and console checks passed | Official source unchanged; host Composer/Ember integration preserved | 0 |
| Storefront App | 0.1.6 | 0.1.6 retained | `apps/storefront`, `e64cd4cbe3fc400e5b8ffca23e85a153cb5eac94` | Browser checkout and registration passed | Official source unchanged; runtime proxy/session integration preserved | 0 |
| Ember Core | 0.3.27 | 0.4.4 | `packages/ember-core`, `b2ff3341ea81e57a1bb11f617c6f1226ce3649d7` | Console build/browser passed | Gitlink, console manifest/workspace override/lock | 0 |
| Ember UI | 0.4.7 | 0.4.9 | `packages/ember-ui`, `ca4895e2f92e7ee8db9e84b55e2240c679c2279d` | Console build/browser passed | Same | 0 |
| Fleet-Ops Data | 0.2.4 | 0.2.6 | `packages/fleetops-data`, `30ac97c7ed6e1f7c535e0dfff894fbe7b46aba55` | Console build/browser passed | Same | 0 |

Official release sources: [Fleetbase 0.9.8](https://github.com/fleetbase/fleetbase/releases/tag/v0.9.8), [Core API 2.0.10](https://github.com/fleetbase/core-api/releases/tag/v2.0.10), [Fleet-Ops 0.7.8](https://github.com/fleetbase/fleetops/releases/tag/v0.7.8), [Navigator 3.0.10](https://github.com/fleetbase/navigator-app/releases/tag/v3.0.10), [Storefront](https://github.com/fleetbase/storefront), [Ledger](https://github.com/fleetbase/ledger), [Registry Bridge](https://github.com/fleetbase/registry-bridge), [VROOM](https://github.com/fleetbase/vroom), [Pallet](https://github.com/fleetbase/pallet), [Storefront App](https://github.com/fleetbase/storefront-app). These are the verified official targets at the time of the upgrade, not a promise that future releases will not appear.

## Compatibility and custom behavior

- PHP **8.4.27**, Laravel **12.77.0**, Octane **2.28.0**, FrankenPHP **1.13.2**, Predis **3.8.1**, Diactoros **3.10.1**. The official API base is pinned by digest `sha256:6299793b7f4a7cf53d8c69b4b73a7e6bbe6202b49ff716c219c10cfcf726f10d`. The build asserts FrankenPHP meets Octane's minimum. APNs 6/JWT 4 compatibility is why the PHP runtime also changed.
- Console and Navigator builds use pinned Node **22.23.5**. Console uses **pnpm 11.0.9** with a frozen lock; Navigator uses **Yarn 3.6.4** with an immutable lock. Navigator's official target uses React **19.2.7**, React Native **0.86.3**, and background geolocation **5.1.1**, and requires Fleetbase >=0.9.0.
- Preserved Pallet's host authorization provider, tenant ownership checks, custom policies and warehouse workflows. Pallet remains an official unmodified 0.1.0 source checkout.
- Preserved Navigator's runtime config, proxies, driver-token binding, assigned-order restrictions, status/POD protections and idempotency behavior. Its binding now marks official platform API authentication correctly; it does not bypass Core's new token checks.
- Upstream now deliberately returns 403 for whole-driver listings and raw payload APIs using driver tokens. Own-driver reads and nested pickup/dropoff data on assigned orders remain available. The integration tests follow these restrictions.
- Preserved Storefront's customer session/authentication, tenant/resource ownership checks, proxy, brand/runtime config and Fleet-Ops order links. The original Asterline store configuration is restored in the preview after disposable checkout tests.
- Added host `fleetbase:upgrade-permissions`; `api/deploy.sh` uses it instead of upstream's directive-truncating permission refresh. It adds only missing permissions and their new default grants, preserves custom roles/directives/assignments, and does not restore previously revoked old grants. Row hashes prove zero existing IAM row changes/deletions in the audited sets.
- Fixed an upstream map-settings TypeError by normalizing an absent Google Maps key to a string in host `api/config/services.php`. No official Fleet-Ops source was edited; Leaflet works without a Google key.
- Platform production builds disable runtime frontend config by default. Console Dockerfiles now accept API/socket build arguments. The isolated console embeds API 18000/socket 13800; existing-address builds retain defaults API 8000/socket 38000.
- Cache Redis DB 0 and queue DB 1 remain separate. API, queue and scheduler share a persistent extensions volume and start in a tested order. Extension locks and the generated core metapackage match.

## Database changes

All migrations ran only against the restored isolated databases. No migration, reset or seed was run against the original database.

| Database/package | Applied changes |
|---|---|
| Core, mysql and sandbox | User-device details, one migration per schema |
| Fleet-Ops, mysql and sandbox | Ten per schema: driver online time, duty periods, duty soft deletion, order assignment time, cash handovers, breaks, manifest stops/events, delivery attempts, driver pay plans, pay-per-job support |
| Ledger, mysql | Nine: company-scoped journal number uniqueness and eight accounting connector tables |
| Registry, mysql | Two: service installs and automatic-update support |
| Storefront commerce | No added migrations; separate commerce schema retained |

Total: **22 core + 11 sandbox = 33 applied migration records**. No pending migrations remain in core or the applicable Core/Fleet-Ops sandbox paths. Resulting table counts: **198 core, 147 sandbox, 33 commerce**.

Before Ledger's unique index, the restored data had three journals and no duplicate company/number groups. Manifest backfill was checked explicitly: the original snapshot contained zero manifests and the migration added zero stops/changed zero historical manifests. Do not use generic `migrate --database=sandbox`, which includes packages that disable sandbox migrations; use `sandbox:migrate` or the verified explicit package paths.

## Validation evidence

All evidence filenames below are relative to the private backup directory's `artifacts/` folder.

| Test gate | Result | Evidence / practical limit |
|---|---|---|
| Restored pre-upgrade baseline | 68 tests / 3,421 assertions passed | `baseline-tests.xml` |
| Core authentication | 2 tests / 4 assertions passed | Restricted personal token 403; deleted company credential 401 |
| Pallet warehouse/API | 9 tests / 2,291 assertions passed | Permissions, receiving, stock/fulfillment, tenant isolation |
| Core + Storefront + Fleet-Ops security foundation | 72 tests / 3,644 assertions passed | Foreign driver/vehicle assignment refused; same-company dispatch permitted |
| Ledger gate | 73 tests / 3,678 assertions passed | Same journal number across companies allowed; same-company duplicate refused |
| Registry gate | 75 tests / 3,669 assertions passed | Restricted install/update/uninstall/checkout/auto-update refused; no real purchase/install |
| VROOM gate | 76 tests / 3,679 assertions passed | Custom host/key preserved; hosted credentials scoped; HTTP mocked, no quota used |
| Final platform/API | **115 tests / 3,871 assertions passed; zero failed/errors/skipped** | `platform-final-api-tests.xml`; covers auth, tenant isolation, Navigator assignment/status/POD/location and Storefront checkout |
| Console browser | **31 routes passed; zero JavaScript errors and zero new API failures** | `platform-final-browser-tests.log`, `pallet-browser-smoke.json`; existing baseline failures remain listed below |
| Storefront browser | Product, cart, login, cash pickup checkout, receipt/history passed | `storefront-browser-smoke.json`; real created Fleet-Ops order independently verified for tenant/customer/store/subtotal/pickup |
| Storefront registration | Email registration/verification passed | `storefront-registration-smoke.json`; isolated Mailpit only, no external mail |
| Redis/extensions runtime | Passed | Separate cache/queue DB round trips, current extension lock, custom Pallet class loaded |
| PHP dependencies | Root and extensions audits exit 0, no advisories | `final-composer-audit.json`, `final-extensions-composer-audit.json` |
| Navigator 3.0.10 frontend | **94 suites / 1,278 tests passed; zero failed/skipped**, immutable build passed | `navigator-unit-tests.json`, `navigator-unit-tests.log` |
| Navigator real browser | Login, assigned pickup/dropoff/waypoint view, going online and location upload passed; no JavaScript errors or API 500s | `navigator-browser-smoke.json`; independent database verification confirmed online state, driver coordinates and tenant-owned position row |
| Container and HTTP health | **11 preview containers running; all configured health checks healthy; 10 HTTP checks passed** | `final-stage-container-check.json`, `final-http-health.json`; API/queue/scheduler use one identical image ID |
| Original preservation | **1,043 source hashes and staged index unchanged; 9 original captured containers retain IDs/images/mounts and pass health** | `final-original-preservation-check.json`, `final-original-container-check.json` |
| IAM preservation / fixture cleanup | No existing IAM row changed/deleted across eight tables; both disposable browser tenant counts zero | `final-iam-preservation-check.json`, `final-runtime-audit.json` |

## Remaining issues and boundaries

1. **The legacy console dependency graph is not security-clean.** The compatible lock refresh reduced npm advisory matches from 127 to **36**: 1 critical, 15 high, 15 moderate, 5 low. The remaining critical is Babel 6 `babel-traverse`; replacing that build chain is a separate compatibility task. Findings include build tools and browser libraries; they were not all classified as runtime-exploitable. No advisory blocking was disabled. `pnpm audit --json` stalled traversing this graph; the recorded fallback checks every locked package version against npm's official Bulk Advisory endpoint with semver, rather than claiming a completed pnpm audit/metavulnerability analysis. See `platform-frontend-bulk-audit.json`.
   The unchanged official companion lockfiles also contain inherited advisories. Yarn's recursive audit reports **139 distinct Navigator advisories** (4 critical, 84 high, 44 moderate, 7 low), and **177 distinct Storefront App advisories** (6 critical, 97 high, 58 moderate, 16 low). Counts include development dependencies and overlapping advisories across components; do not add them together as unique product vulnerabilities. Critical package matches include `proxy-addr`, `shell-quote`, `cross-spawn`, `websocket-driver`, and Storefront's `tar`. These official lockfiles were not silently rewritten or subjected to forced major upgrades. Prioritize compatible dependency patches and revalidation before production, followed by the console's legacy build-chain work. See `navigator-yarn-audit-summary.json` and `storefront-yarn-audit-summary.json`; the audit JSON command can return 0 even when its raw payload contains findings, so the report is based on parsed advisory records, not exit code alone. Relevant advisories: [proxy-addr](https://github.com/advisories/GHSA-jqcg-44mw-7w3h), [cross-spawn](https://github.com/advisories/GHSA-ghv9-86vm-4v8m), [websocket-driver](https://github.com/advisories/GHSA-v36f-rjg3-3v46).
2. Existing baseline failures still occur: `500 /int/v1/customers` when the Customer Portal probes a platform operator as a customer, `404 /customer-portal/int/v1/account`, and `404 /int/v1/socket/token` with socket authentication disabled. They predate this upgrade. The separate Customer Portal login renders. This upgrade does not claim those existing failures are fixed.
3. Android/iOS package builds, physical-device background tracking, push delivery and real navigation handoff are not verified by the Windows/browser test environment. Navigator's browser only tracks while the tab is active; native background behavior needs device validation. Live payment gateways and paid routing were not exercised.
4. **Pallet checkout synchronization is not automatic.** Pallet implements product links, availability, reserve, release and commit endpoints in `StorefrontInventoryController.php`, but Storefront 0.5.1 checkout does not call them. Pallet sales fulfillment updates warehouse stock but does not create a Fleet-Ops delivery. These two bridges remain additional implementation work. Existing Storefront checkout itself does create a Fleet-Ops order, as tested.
5. Asterline Essentials' cloned configuration has one product, one pickup location, pickup/COD enabled and zero electronic payment gateways. Cash pickup checkout is the tested path. No paid gateway or real Asterline customer order was created during upgrade tests.
6. Docker infrastructure images outside the requested application components were preserved/reused where possible. This is not a claim that every MySQL/Redis/Nginx/SocketCluster/Mailpit base image has received an independent vulnerability assessment.
7. Navigator initially probes settings/organizations using its bootstrap credential and receives 401 under the existing sign-in-only platform-token rule. Both endpoints then return 200 using the signed-in driver's credential, which the real browser report confirms. The disabled socket-token endpoint returns the known 404. No authentication gate was widened to suppress these expected denials. An initial issues-list 500 was traced to the disposable fixture's invalid 16-character public-ID suffix; the fixture now uses Fleetbase's generated 10-character format, and the final run has no 500s. No API code change was needed for that fixture defect.

## Backups and Docker recovery

The SQL dump covers Fleetbase, sandbox and commerce schemas, including database objects. SHA-256: `38538858980f2feea93f0b6658898125a16aa2d96e49cd406769b3635a08bd20`. Uploaded-storage archive SHA-256: `06f087510abfc353f0b718afc200ba71ee3d865d80c239bd7230043157c9d274`. A restore was used for every integration gate. Git bundle, source archives, original index/patches, private environments/container identities and rollback images are retained.

Pulling the new runtime initially exhausted Docker's C: backing drive. The user delegated the storage decision. Docker's cold 81 GB data disk was moved to `D:/DockerData/DockerDesktopWSL/disk/docker_data.vhdx`; source/destination SHA-256 matched `54ca21f085f60a502db0ad5fa08d5983e9e3fad046d0192970912abfebb719f3`. Docker Desktop's `CustomWslDistroDir` and `DataFolder` were corrected, all nine captured original containers retained their identities/images/mounts, and configured health checks passed. No original volume or image was pruned. Other Docker projects resumed. The preflight mistake and recovery evidence are recorded in [the execution record](upgrade-status-20261216.md).

## Review URLs

| Preview service | URL |
|---|---|
| Console / original module route | `http://localhost:14200/storefront` |
| Warehouse | `http://localhost:14200/pallet` |
| API | `http://localhost:18000` |
| Navigator | `http://localhost:18080` |
| Shopping app | `http://localhost:18085` |
| Isolated email inbox | `http://localhost:18025` |

The preview contains a backup snapshot; it is not continuously synchronized with the original application. The existing URL remains `http://localhost:4200/storefront`. Use a fresh backup and the reviewed deployment procedure before an approved cutover, so new business data is not replaced by the older preview snapshot.

Running preview image tags: API/queue/scheduler `fleetbase-api:upgrade-integrated-20261216`, console `fleetbase-console:upgrade-platform-20261216`, Navigator `fleetbase-navigator:upgrade-3.0.10-20261216`, retained shopping frontend `fleetbase-storefront-app:0.1.6`. The private container evidence records actual image IDs rather than relying on tag names. The full changed-path inventory is [here](upgrade-changed-files-20261216.txt).

Reproduction and cutover steps: [deployment procedure](upgrade-deployment-20261216.md). Original plan and per-component execution history: [plan](upgrade-plan-20261216.md), [execution record](upgrade-status-20261216.md). No upstream push, original-stack cutover, production deployment or destructive cleanup was performed.
