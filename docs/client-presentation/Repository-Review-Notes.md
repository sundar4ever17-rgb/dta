# Repository Review Notes

Review date: 15 December 2026. These notes support the companion client document; they are intended for the project team, rather than as presentation material.

## Scenario-led edition

`Fleetbase-Real-Life-Business-Guide.md` and its PDF, Word and HTML editions present the same verified business behavior in a shorter, 13-page daily-operations narrative. It uses eight fictional scenarios rather than the detailed reference document's feature-by-feature structure. Planned features are excluded from the business scenarios.

For this edition, the repository manifests, Pallet integration limits, warehouse receiving/fulfillment, reservation and wave behavior, stock transfers/counts, delivery execution, inspection follow-up, store checkout, billing observers, portal navigation, and AI pilot scope were rechecked. SHA-256 comparisons confirmed that the inspected stock-transfer model, Storefront checkout controller, and delivery-rate invoice observer match the corresponding files in the running application container. No source or business records were changed.

The previous read-only browser results remain evidence of page entry and known service issues; they are not represented as a newly performed full business acceptance test. Both new document editions rendered to 13 pages, with no blank pages or out-of-page text. The browser layout check found no content overlapping footers. Technical source references below apply to both business documents.

## Scope and method

- Repository: `D:\Fleetbase\fleetbase`.
- Branch: `feat/integrate-official-pallet`; base HEAD: `16efab7a55b02b9755adaa0e106b7da6be03c5eb`.
- The working tree already contained modifications to dependency files, Docker files, README, and the Pallet integration. The review includes that working state. Those changes were preserved.
- Inspected host API/console structure, manifests and lockfiles, routes, navigation, controllers, domain models/actions, service registration, integration observers/listeners, permissions, reporting, scheduler registration, test definitions, existing reports, and deployment/support directories.
- Most `packages/*` module directories are empty submodule placeholders. `packages/pallet` contains source. To avoid treating documentation as proof, installed package source was copied read-only from the existing `fleetbase-application-1` container into `D:\Fleetbase\.fleetbase-local\repository-review-2026-12-15`. The copied packages also contain frontend addon source for most modules.
- Inspected the current runtime route catalogue through `php artisan route:list --json`; output is at `D:\Fleetbase\.fleetbase-local\repository-review-2026-12-15-routes.json`.
- No deployments, package upgrades, permission changes, business-data creation, stock transitions, payments, or messages were performed for this review. A read-only browser pass used an existing local session. New deliverables are under `docs/client-presentation`.
- “Implemented” in the client document is a source-based assessment. A screen, dependency declaration, model field, README claim, or passing host test alone was not treated as proof of an entire integrated business journey.

## Installed baseline represented

The console manifest identifies version 0.8.3. The current dependency baseline includes Core API 2.0.5, Fleet-Ops 0.7.3, Storefront 0.5.0, and Pallet 0.1.0, with Ledger, Customer Portal, AI, registry bridge, IAM/Developers engines, and Valhalla/VROOM integration packages. Manifests and lockfiles are the reproducible installation sources. This is a review of that baseline, not a claim about the latest upstream release.

## Source map for major business claims

In the following table, `installed/` means `D:\Fleetbase\.fleetbase-local\repository-review-2026-12-15\`. Paths below it identify the installed package source actually inspected.

| Area | Main evidence | Interpretation |
| --- | --- | --- |
| Platform/module composition | `api/composer.json`, `api/composer.lock`, `console/package.json`, `console/pnpm-lock.yaml`, `.gitmodules`, `console/app/router.js` and `console/router.map.js` | Both dependency installation and host navigation exist. Empty submodules are not mistaken for absent installed modules. |
| Organization, login, access and collaboration | `console/app/controllers/auth/`, `console/app/controllers/onboard/`, `console/app/components/two-fa-settings.*`, `installed/core-api/src/routes.php`, `installed/core-api/src/Http/Controllers/Internal/v1/{Group,Role,Policy,ApiCredential,ChatChannel,ChatMessage,Report}Controller.php` | Users, organization context, IAM operations, collaboration, credentials, and reporting have supporting implementation. |
| Dashboards and platform administration | `console/app/templates/console/home.hbs`, `console/app/components/admin/`, `console/app/components/configure/`, `console/app/routes/console/admin/` | Configurable dashboard and administrative service/backup controls exist. Operating backup/recovery effectiveness was not tested. |
| Delivery execution | `installed/fleetops-api/addon/routes.js`, `installed/fleetops-api/server/src/routes.php`, `installed/fleetops-api/server/src/Http/Controllers/Internal/v1/OrderController.php` | Creation/import, assignment, dispatch, bulk actions, activities, proofs, scheduling and cancellation were traced beyond navigation labels. |
| Planning | `installed/fleetops-api/server/src/Http/Controllers/Internal/v1/OrchestrationController.php`, `installed/fleetops-api/server/src/Orchestration/`, frontend orchestrator/scheduler routes | Run/preview/commit stages and assignment/routing engines are implemented. No lowest-cost or best-route guarantee is made. |
| Order-specific automation | `installed/fleetops-api/server/src/Support/OrderConfig/OrderConfigTriggers.php`, `.../Actions/`, `.../Policies/`, `.../Templates/` | Existing order lifecycle triggers and actions are distinct from the broader planned Dynamic Rules product. |
| Tracking and geofences | `installed/fleetops-api/server/src/Http/Controllers/Public/TrackingController.php`, geofence events/listeners, tracking frontend components, `socket/` | Tracking and boundary monitoring exist; source presence does not resolve runtime live-service errors. |
| Fleet and maintenance | Fleet-Ops management/maintenance routes, `InspectionSubmissionController.php`, `WorkOrderController.php`, maintenance models/commands, telematics providers under `server/src/Support/Telematics/Providers/` | Resource records, inspection follow-up, repair work, maintenance intervals, fuel/device integrations exist. Automatic replacement-vehicle assignment and universal dispatch blocking are not claimed. |
| Pallet basic operations | `packages/pallet/server/src/routes.php`; installed Pallet controllers/models including `Inventory`, `PurchaseOrder`, `SalesOrder`, `StockTransfer` and related items | Receiving adds actual quantities; fulfillment deducts actual supplied quantities; transfer shipment and receipt are separate steps. |
| Pallet picking and counts | Installed Pallet `Models/{PickList,PickListItem,Wave,CycleCount,InventoryReservation}.php`; `addon/components/pick-list/pick-screen.*`; `addon/components/cycle-count/count-sheet.*` | Wave release allocates stock and creates reservations; picking completion does not itself deduct sales-order stock. Blind counts/reveal and approved discrepancy adjustments exist. |
| Pallet reporting and scheduled tasks | Pallet `server/src/Providers/{PalletServiceProvider,ReportSchemaServiceProvider}.php`, report schema, metrics controllers, widget components | Report integration and five-minute expired-reservation release are registered. Inventory value is an operational view, not an automatic Ledger posting. |
| Pallet IAM | `api/integrations/pallet/src/{PalletIntegrationServiceProvider,AuthorizePallet,SetupPermissions}.php`, associated IAM schema, `api/tests/Feature/PalletIntegrationTest.php` | Additive full/read-only policies and route enforcement exist. The API is authoritative even where controls remain visible. |
| Pallet/Storefront bridge | Pallet `StorefrontInventoryController.php`, product link fields, `PALLET.md`; Storefront checkout and own inventory implementation | Stock tools exist on the Pallet side. No automatic Storefront checkout lifecycle call into them was found. Treat as a partial bridge. |
| Storefront commercial functions | `installed/storefront-api/addon/routes.js`, product/catalog/customer/network/promotion/campaign controllers, `server/src/Promotions/`, analytics controllers | Product management, variants/add-ons, store networks, campaigns, segmentation, promotions, and analytics have implementation. Actual campaign delivery needs configured channels. |
| Storefront ordering | `installed/storefront-api/server/src/Http/Controllers/ConsoleOrderController.php`, `.../v1/CheckoutController.php`, `.../Support/Inventory.php`, order controllers and event provider | Console order entry uses the cash checkout/capture path; checkout creates Fleet-Ops records and commits Storefront inventory. Auto dispatch is conditional. |
| Ledger and Fleet-Ops connection | `installed/ledger-api/server/src/Observers/PurchaseRateObserver.php`, `Services/InvoiceService.php`, `Providers/LedgerServiceProvider.php` | Qualifying Fleet-Ops purchase-rate creation resolves the order and generates a draft invoice. “Every delivery creates an invoice” would be incorrect. Errors are caught/logged rather than aborting operational creation. |
| Ledger and Storefront connection | `installed/ledger-api/server/src/Observers/OrderAccountingObserver.php`, `Services/RevenueLifecycleService.php` | A positive-total Storefront order can create a sales journal on creation; lifecycle handling covers cancellation/restoration. A journal is not proof of collected funds or bank reconciliation. |
| Financial functions | Ledger `addon/routes.js`, `server/src/routes.php`, `Services/{LedgerService,PaymentService,WalletService,InvoiceService}.php` | Invoices, payment recording, supported refunds, wallets, accounts/journals, public invoice payments and financial reports are implemented. No broad statutory/tax/payroll certification is implied. |
| Customer Portal | `installed/customer-portal-api/addon/routes.js`, `server/src/routes.php`, `Services/PortalBillingService.php`, portal order/account/support controllers | Customer order creation, billing views, documents, address book, support and account actions have implementation. Account linkage and an actual portal login are required. |
| AI | `installed/ai/README.md`, server routes/controllers, provider and capability registrations, sessions/tasks implementation | Active-development pilot with providers, tools, history, preview/apply and confirmation steps; uploaded references do not prove general document parsing. |
| External integrations and extensions | Core credential/webhook/log routes and controllers; registry bridge routes/controllers; `ExtensionInstallerController.php` | Integration and extension facilities exist. No particular third-party connector or successful paid installation is assumed. |
| Routing support | Installed `valhalla-api` and `vroom-api` routes/controllers | These are configured service connections; working routing infrastructure was not assumed from their installation. |
| Roadmap and separate apps | Root `README.md`, especially Apps and Roadmap; `.gitmodules`; `PALLET.md` | Navigator v3 and Registry v2 are documented as in development; Dynamic Rules as planned. Driver/shop/passenger app projects are absent from the checkout. The README's Pallet roadmap row is stale relative to the installed Pallet release. |
| Deployment/support directories | `docker/`, compose files, `infra/`, `.github/workflows/`, `scripts/`, `workflows/`, `tests/k6/`, socket docs | These support building, hosting, deployment, integration checks and performance testing. They are not additional client business modules and do not establish measured service levels. |

## Validation evidence and limits

### Existing evidence inspected

- `api/tests/Feature/PalletIntegrationTest.php` contains nine transaction-based tests covering route protection, read-only access, ungranted users, product writes/company isolation, receiving, fulfillment, additive permissions, bearer API/public IDs, and permission mapping.
- `D:\Fleetbase\.fleetbase-local\artifacts\pallet-phpunit.xml` records **53 tests, 2,270 assertions, zero errors and zero failures**. This is a pre-existing saved run; it was inspected, not rerun for this documentation task. It is the host suite and does not certify every installed module feature.
- `D:\Fleetbase\.fleetbase-local\pallet-browser-smoke.json` contains 31 route/form entry checks and reported baseline failures. `PALLET.md` describes the installation checks and their limits.
- Upstream Pallet source includes additional warehouse tests. Their presence was not represented as an executed passing suite in this review.

### Current read-only browser check

The review script and results are at `D:\Fleetbase\.fleetbase-local\review-browser.cjs` and `review-browser-results.json`. The script visits 15 representative module/dashboard/list/report URLs, records headings and final paths, and records JavaScript errors and API failure paths without including credentials or customer data in the report.

This verifies page entry and visible headings, not creation, dispatch, financial posting, payment, or full acceptance. The customer portal redirects to its separate login; this is expected and is not a completed customer test. One initial trial used an incorrect Orchestrator path and was corrected to `/fleet-ops/orchestrator` before the final pass.

The final corrected pass visited 15 paths with no navigation timeouts and no JavaScript errors. The Orchestrator remained at its intended path; the Customer Portal redirected to its separate login. Four API failure paths were observed: `/int/v1/socket/token` (404), `/int/v1/fleet-ops/settings/map` (500), `/customer-portal/int/v1/account` (404), and `/int/v1/customers` (500). These match the pre-existing baseline evidence. An order-summary lookup error appeared only in the initial incorrect-path trial and was absent from the corrected pass; it was not generalized into a delivery feature failure.

### What was not exercised

- Business-record writes or a complete warehouse-to-delivery-to-payment scenario.
- Real driver/mobile apps, tracking hardware, telematics/fuel provider accounts, or offline sync.
- Real payment charges, refunds, payouts, gateway settlement, email/SMS/push delivery, or campaign sends.
- Marketplace purchases, extension installations, backup restoration, load/performance, or production resilience.
- A properly linked customer portal user's complete journey.

## Important interpretation decisions

1. Distinguish an implemented feature needing service setup from a partially implemented feature. A missing payment credential does not make the payment code a planned feature.
2. Distinguish source implementation from production readiness. Runtime problems are called out without treating every affected feature as nonexistent.
3. Do not claim a fully integrated warehouse ERP. Pallet's Storefront, Fleet-Ops delivery and Ledger accounting handoffs remain incomplete.
4. Do not conflate the stock movement ledger with Ledger finance, a warehouse sales order with a delivery job, or a financial entry with collected money.
5. Treat the fictional company and numerical examples as illustrations, not seeded records, operational results, ROI evidence or customer commitments.
6. No external product research was needed: this assessment is deliberately grounded in the supplied working repository and installed package implementation. Upstream roadmap text is described as repository documentation, not independently verified release status.
