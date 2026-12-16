# Pallet in this Fleetbase installation

Implemented on branch `feat/integrate-official-pallet` in the existing application.

## Installed versions and compatibility

| Component | Version |
| --- | --- |
| Fleetbase Console | 0.8.3 |
| Core API | 2.0.5 |
| FleetOps API / engine | 0.7.3 |
| Storefront API / engine | 0.5.0 |
| Official Pallet API / engine | 0.1.0 |
| PHP / Ember | 8.2.35 / 5.4.1 |

The official source is [fleetbase/pallet](https://github.com/fleetbase/pallet), release `v0.1.0`, commit `d1b07c89564fca3616e258a9166c5d008cf1a851`. Pallet is described as beta in the [official documentation](https://fleetbase.io/docs/pallet).

The API package was unavailable through this application's Composer registries. A restricted Composer VCS repository installs it directly from the official repository; `composer.lock` pins the release commit. The published npm engine is pinned to `0.1.0` in `pnpm-lock.yaml`. No existing backend dependency was upgraded or removed. Existing pnpm overrides keep Pallet on the host's shared Ember Core, UI and FleetOps Data versions rather than installing its older declared versions.

The existing `packages/pallet` submodule was initialized for inspection at the same release; runtime installation uses the locked Composer/npm packages. No upstream Pallet source was edited.

## Open and use Pallet

1. Open **http://localhost:4200/pallet**, sign in to Fleetbase, and select your organization. **Pallet** also appears in the top module navigation.
2. Under **Facilities → Warehouses**, create a warehouse and choose its address/place. Add warehouse zones and bin locations under **Facilities → Zones / Locations**.
3. Under **Catalog**, create suppliers and products. Set SKUs, units, costs, prices, variants and relevant lot, serial or expiry tracking.
4. Create a **Purchase Order**, add product lines and a receiving warehouse, then use **Receive Goods** on its details screen. Receiving increases inventory and records stock movements. Initial stock can also be entered through **Inventory → New**.
5. Create a **Sales Order**, add its lines and warehouse, and use **Fulfill Order**. Fulfillment deducts stock and records movement history.
6. Use **Operations** for warehouse transfers, cycle counts, pick lists, picking waves and reservations. Use **Inventory** for adjustments, batches, low stock and expired stock.
7. Use the dashboard and **Analytics → Reports / Audits** for stock health, valuation, movement and audit history.

Pallet starts empty; existing Storefront products, FleetOps places and orders are not automatically imported as warehouse stock. Test fixtures are rolled back, so the integration tests leave no sample inventory behind.

## Available features

- Warehouse and location management, including the official warehouse hierarchy and zones/bins.
- Product catalog, SKUs, variants, supplier records, lot/serial tracking and expiry fields.
- On-hand, available and reserved quantities; batch inventory; adjustments and a stock movement ledger.
- Purchase-order receiving and sales-order fulfillment, including partial quantities.
- Stock transfers, cycle-count workflows, pick lists, waves and reservation workflows.
- Dashboard KPIs, stock-health and workload widgets, low-stock/expiry views and an immutable audit trail.
- Shared report builder integration. Six official starter reports were seeded for each of the two existing organizations, without overwriting existing reports.
- Authenticated console APIs and the official organization bearer-token API.
- Automatic release of expired reservations every five minutes through the existing scheduler.

These are capabilities shipped by the official release. Installation tests cover the workflows listed under Validation below; they do not certify every operational edge case or external hardware integration.

## Permissions

The official release has no IAM schema. The small application package in `api/integrations/pallet` supplies one and uses Fleetbase's existing permission/policy tables and organization memberships. It also enforces authorization on **all** Pallet console routes, including metrics, search and Storefront integration endpoints, which the generic controller guard cannot fully resolve.

Under **IAM**, assign either policy to the user's organization membership or role:

| Policy | Access |
| --- | --- |
| `PalletFullAccess` | All Pallet console operations |
| `PalletReadOnly` | Listings, details, metrics and search; writes and stock transitions denied |

The existing `AdministratorAccess` policy receives Pallet access. Platform admins retain their standard access. Other existing roles are not granted Pallet automatically. Fine-grained permissions use names such as `pallet list product`, `pallet receive purchase-order` and `pallet fulfill sales-order`.

Run `php artisan pallet:setup-permissions` after installation to add these policies. It is repeatable and preserves existing policies, role assignments, permission grants and directives. Do **not** use `fleetbase:create-permissions --reset` to install Pallet. The new schema is also discoverable by Fleetbase's normal IAM services.

The header/sidebar and action controls are the official engine's UI. API permission checks are authoritative; some controls may remain visible to read-only users and return a permission error when used.

## APIs

API host: **http://localhost:8000**.

| API | Authentication / use |
| --- | --- |
| `/pallet/int/v1/...` | Fleetbase Console session token; organization membership and Pallet IAM permissions |
| `/pallet/v1/...` | Organization API credential as `Authorization: Bearer <key>`; official company scoping |
| `/pallet/int/v1/storefront/inventory/...` | Protected integration endpoints for linking, availability, reservations and commit/release operations |

Obtain an organization API credential through **Developers**. A simple external request is:

```bash
curl http://localhost:8000/pallet/v1/products \
  -H "Authorization: Bearer $FLEETBASE_API_KEY"
```

The public API exposes products/variants, warehouses/zones/bins, suppliers, purchase orders, sales orders, stock transfers, adjustments, inventory, batches and audits. Records use public IDs, not internal UUIDs. The console API additionally exposes operational workflows and dashboard metrics. Use `php artisan route:list --path=pallet` for the installed routes.

## Integration with existing modules

| Module | Available now | Still requires development |
| --- | --- | --- |
| FleetOps | Warehouse addresses use FleetOps Places; suppliers share Vendors, with Pallet supplier filtering; sales customers can reference FleetOps Contacts | Automatically create/dispatch delivery orders when Pallet fulfillment completes, including delivery status and cancellation synchronization |
| Storefront | Explicit product/variant link fields; availability and reservation/commit/release endpoints | Connect this Storefront version's checkout/order lifecycle to those endpoints, map its catalog to Pallet, and define the stock source of truth |
| IAM | Existing organization memberships, permissions, roles and policies, with new Pallet policies and API enforcement | Optional refinements to hide each unavailable frontend action for granular roles |
| Core dashboards / reporting | Native widgets, report schema, report builder, files/categories/users and audit attribution | Business-specific dashboards, alerts and report templates |
| Developers | Official organization-credential API | Business-specific SDK wrappers and third-party integrations |
| Ledger | Runs alongside Pallet; existing records remain unchanged | Automatic invoices, purchase accounting, stock-valuation postings and reconciliation |
| Customer Portal / AI / routing engines | Existing modules remain installed | No automatic Pallet-specific bridge is provided by this integration |

This installation does not replace Storefront's existing inventory subsystem. Avoid treating the same units in both subsystems as automatically synchronized. Pallet's upstream package declares `sandbox-migrations: false`; sandbox/test-key operation was not enabled or validated by this installation.

## Build, migrate and restart

The tracked manifests and lockfiles support the standard Fleetbase source build. `docker/Dockerfile` now copies the small local IAM package before Composer installation.

For this existing Docker installation, `docker/Dockerfile.pallet` layers the locked packages onto the exact API image that was already running. Application, queue and scheduler use the same resulting image. `docker-compose.pallet.yml` is a portable override to append **after** existing compose files:

```powershell
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml build application console
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml run --rm --no-deps application php artisan migrate --force
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml run --rm --no-deps application php artisan pallet:setup-permissions
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml run --rm --no-deps application php artisan pallet:seed-starter-reports
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml up -d --no-deps application queue scheduler console
docker compose restart httpd
```

The existing ignored `docker-compose.override.yml` on this machine was also updated to the Pallet image names/build configuration. Normal `docker compose up -d` therefore preserves the integration. Its credentials, ports, volumes and environment remain in place. No database volume was recreated.

The reservation expiry task is registered by the official Pallet provider; `php artisan schedule:list` shows `pallet:release-expired-reservations` every five minutes. Keep the existing scheduler and queue services running. Use `php artisan pallet:seed-starter-reports --company=<uuid>` when adding an organization later; seeding is idempotent by title within the organization.

## Validation and local artifacts

- API and console Docker builds passed, with all eleven frontend extensions discovered.
- All 27 official Pallet migrations ran successfully as migration batch 2; the migration runner reports no pending migrations.
- Full host PHPUnit suite: **53 tests, 2,270 assertions passed**, including nine Pallet tests for route protection, public API bearer credentials/public IDs, product writes, receiving, fulfillment, company isolation, read-only access and additive/idempotent permission setup.
- Tests run inside database transactions; existing business-record counts and hashes matched after installation and API tests: 2 companies, 1 fleet, 5 drivers, 4 vehicles, 9 orders, 1 Storefront product, 1 Storefront store and 10 transactions. A later check detected only `updated_at` changes on two existing orders, at the time of FleetOps' existing ten-minute estimation task. A field-by-field comparison against the pre-install SQL backup confirmed that their business fields were unchanged. The strict snapshot checker intentionally reports timestamp changes too.
- Browser smoke checks passed across **31 routes**: 20 Pallet screens, five creation forms and the existing FleetOps, Storefront, Ledger, IAM, Developers and Customer Portal entries. No JavaScript errors or API failures beyond the original-image baseline were found. Customer Portal correctly opens its separate customer login.

The host test suite needs `APP_DEBUG=false` when run with this local Docker environment. With debug enabled, Laravel's query-renderer listener breaks six existing mocked database-connection tests; the non-debug test run passes.

The existing runtime has these API errors in both the original pinned API image and the Pallet-enabled image: socket-token requests return 404, FleetOps map settings return 500, Customer Portal account lookup returns 404 for the console operator, and its customer lookup returns 500. They are recorded as baseline issues; no new Pallet API failures were found. These existing issues were not changed as part of installing Pallet.

Reproducible checks are in `api/tests/Feature/PalletIntegrationTest.php` and `tests/pallet/`. On this machine, the test dependency volume was prepared by running Composer install with dev dependencies in an isolated container, leaving the application image without dev packages:

```powershell
docker compose run --rm --no-deps -e APP_DEBUG=false -v fleetbase-pallet-test-vendor:/fleetbase/api/vendor -v D:/Fleetbase/fleetbase/api/tests:/fleetbase/api/tests:ro -v D:/Fleetbase/fleetbase/api/phpunit.xml:/fleetbase/api/phpunit.xml:ro application php vendor/bin/phpunit --no-coverage
```

Local artifacts outside Git:

- `D:\Fleetbase\.fleetbase-local\artifacts\fleetbase-before-pallet.sql`: pre-migration database backup.
- `D:\Fleetbase\.fleetbase-local\artifacts\pallet-existing-records.json`: existing record hashes/counts.
- `D:\Fleetbase\.fleetbase-local\artifacts\pallet-phpunit.xml`: test report.
- `D:\Fleetbase\.fleetbase-local\pallet-browser-baseline.json`: original API image's browser baseline.
- `D:\Fleetbase\.fleetbase-local\pallet-browser-smoke.json`: Pallet-enabled browser results.
- `D:\Fleetbase\.fleetbase-local\pallet-dashboard.png`: running dashboard screenshot.

For an application rollback, restore the old API image in the local override and the previous console image, then recreate the application/queue/scheduler/console and restart httpd. Leave the additive Pallet tables in place to retain warehouse data. Database rollback/restoration is a separate operation: do not use `migrate:fresh`, delete volumes, or restore the pre-install backup over newer business data.
