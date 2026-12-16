# Business scenarios for this Fleetbase installation

Reviewed 16 December 2026. Recommendation: start with a local delivery operator and a single-store pickup shop. Expand into warehouse-backed fulfillment after connecting the warehouse and delivery lifecycles. A multi-seller marketplace or fashion returns platform needs substantially more workflow integration.

## What was actually checked

This review inspected the current repository, submodule commits, running Docker services, installed Composer metadata, live registered routes, read-only database counts, installed PHP controllers/models/providers and existing test/browser artifacts. No business records or application behavior were changed for this review. Previous test results are identified as previous results, not a new test run.

Installed server packages were copied directly from the running API container for inspection, rather than treating the top-level README or uninitialized package submodules as proof of installed behavior. The local evidence is under `D:/Fleetbase/.fleetbase-local/business-scenario-review-2026-12-16/`: `runtime.json`, `routes.json` and the installed package sources. The runtime inspection script uses read-only model queries and does not export passwords, tokens or customer addresses.

| Installed component | Verified version / source |
| --- | --- |
| Fleetbase console | 0.8.3, `console/package.json` |
| Core API | 2.0.5, `211454ddb0a863cb97be569d501164824c0d43cf` |
| Fleet-Ops API | 0.7.3, `3cd31a21883ea86668ad58c0da9c04cc417a074e` |
| Storefront API | 0.5.0, `64a1df2443727246f7750855f7e84dac2fe6a6ea` |
| Pallet API | 0.1.0, `d1b07c89564fca3616e258a9166c5d008cf1a851` |
| Ledger API | 0.1.0, `70c75c68010dfe64d4d2f91bfe3ace4a6491743e` |
| Customer Portal API | 0.1.0, `13d0e941197d003d4e894e93f41fdb41a0cd67c7` |
| Navigator source | v3.0.0, `3b5d2cde89275ed60b450450715f9437589a5428` |
| Storefront app source | v0.1.6, `e64cd4cbe3fc400e5b8ffca23e85a153cb5eac94` |

The live database has 2 companies, 5 drivers, 4 vehicles, 10 orders, 1 warehouse, 1 warehouse product, 1 inventory row, 1 warehouse sales order and 2 invoices. These counts demonstrate existing records, not completeness or throughput. There are 0 service rates, 0 service areas and 0 manifests. Asterline Essentials is online, with 1 Storefront product, 1 pickup location, cash/pickup enabled and no configured online gateway.

## Availability: three different levels

**Exercised** means an existing test or browser artifact covers the described path. **Code present** means its implementation and route were inspected, but this review did not run the full business workflow. **Additional work** means configuration, integration or development is still required. An installed module is not automatically a complete business process.

| Capability | Current evidence | Practical boundary |
| --- | --- | --- |
| Delivery dispatch and driver work | Existing Fleet-Ops order/driver APIs; Navigator tests cover login, assigned order access, status transitions and photo/signature proof | Configure the actual business activity flow and driver assignments; native/background operation still needs device testing and push configuration |
| Customer shopping | Existing browser artifacts cover product detail, cart, password login, email registration, cash pickup checkout, receipt and order history | The deployed app targets one store. Delivery quotes and live online payments are not configured/validated |
| Storefront orders reach Fleet-Ops | `CheckoutController::captureOrder` creates normal `Order` records; the integration test checks company, customer, store, pickup and idempotent capture | Pickup orders need no driver. Delivery requires its own service/rate setup and dispatch process |
| Warehouse operations | Pallet receiving/fulfillment implementation and integration tests; stock, product, warehouse, pick-list, wave, transfer and reservation code/routes | No automatic Storefront-to-Pallet stock lifecycle or Pallet-to-Fleet-Ops delivery bridge was found |
| Billing and refunds | Ledger invoice creation, recording payments, refund services, wallets/payout routes and event listeners exist; 2 invoice records exist | Do not describe merchant commissions, bank reconciliation or return-triggered refunds as fully operational without a configured, tested flow |
| Customer self-service | Portal code has order creation/listing, support, documents, addresses and invoice routes | Existing browser baseline records account/customer API errors. Validate real customer accounts and repair those issues before offering it as a complete merchant portal |
| Multi-store commerce | Storefront has Network models/routes and multiple-store checkout code | The deployed app accepts a `store_` key and its customer order bridge scopes to a store. A network rollout needs configuration/code adjustments and isolation tests; merchant onboarding and settlement are separate work |
| Routing | Manifest APIs and routing-provider settings exist | `ManifestController::optimize` is explicitly a nearest-neighbour, straight-line resequencing heuristic. Fleet-wide routing and provider-backed results need separate configuration and acceptance tests |

Existing reports show 68 host API tests / 3,421 assertions passed and 28 selected frontend tests passed during the earlier integrations. Navigator tests cover driver ownership/POD; Pallet tests cover receiving, fulfillment, tenant separation and permissions; Storefront tests cover checkout/order links, ownership and cache separation. These results do not certify every installed route or national-scale operations.

## Practical scenarios

The company names below describe familiar business patterns. They do not imply that these companies use Fleetbase or that this installation is connected to them.

### 1. Local courier and last-mile delivery — strongest operational fit

**Example:** A Bengaluru clothing shop gives Asterline 20 parcels for delivery. An operator enters/imports the delivery jobs, assigns drivers, and drivers update pickup/delivery status and attach POD through Navigator. Staff see the same order records.

This resembles the parcel-delivery part of [Delhivery's service offering](https://help.delhivery.com/home/docs/services-2), at a local operating scale.

**Already available:** driver/vehicle records, pickup/drop-off places, delivery orders, assignments, configurable activities, driver status updates, photo/signature POD and tracking-related APIs.

**Configure next:** service areas/rates where quotations are needed, driver coverage, delivery-failure reasons, retry rules, customer notifications and the real POD policy. **Develop/test as needed:** merchant order import, promised-delivery reporting, cash collection reconciliation and a deliberate return-to-origin process. The existing order APIs are integration building blocks, not ready-made connections to every retailer.

### 2. One local shop with collection, then local delivery — quickest customer-facing pilot

**Example:** A customer orders a pantry box from Asterline Essentials, collects it at ASTERLINE HUB and pays cash. Staff manage the order in Fleetbase. Later, offer delivery within a defined Bengaluru service area.

This uses the browse → cart → order pattern familiar from Amazon or Flipkart, with one business selling its own products.

**Already exercised:** the shop at `http://localhost:8085`, customer registration/login, cart, cash pickup, order receipt/history and Fleet-Ops order creation.

**Configure next:** real products/prices/stock, business hours and customer communications. Local email currently goes to Mailpit. Delivery needs service areas/rates and a valid quote; online payment needs an actual configured gateway. **Develop next if stock comes from Pallet:** reserve/commit/release stock through the existing warehouse endpoints and synchronize cancellations. Do not count Storefront stock and Pallet stock as automatically synchronized.

### 3. Small warehouse and fulfillment service — good second phase

**Example:** A local brand stores 100 T-shirts in your warehouse. Receive them against a purchase order, track stock by warehouse/location, fulfill a sales order for 3 shirts, then arrange delivery.

The business pattern resembles [Amazon FBA's storage, packing and delivery service](https://sell.amazon.in/shipping-and-fulfillment/fulfillment-by-amazon). This installation supports parts of that process; it does not provide FBA-equivalent service guarantees.

**Already available:** Pallet warehouses, products/variants, inventory, receiving, sales fulfillment, stock movements and operational workflow code. Receiving and fulfillment were exercised in existing tests.

**Develop next:** import orders from the brand/shop, map SKUs/variants, select the stock source of truth, reserve stock, create exactly one Fleet-Ops shipment at the correct warehouse handoff, and synchronize partial fulfillment/cancellation/status. Add packing/label verification and the brand's storage/handling charges where required. External marketplace orders require approved connectors. Avoid marking one stock unit sold in two independent inventory systems.

### 4. Fashion delivery and return pickup — delivery fits; full returns require development

**Example:** A customer orders size M shoes and later requests size L. A driver collects the original pair, warehouse staff inspect it, then approve restocking/refund or dispatch the replacement.

[Myntra's published customer flow includes returns, exchanges and refund-status checks](https://www.myntra.com/faqs). These are business workflows beyond moving a parcel.

**Available building blocks:** product variants, generic pickup/delivery orders, configurable status activities, driver proof, warehouse stock operations and Ledger refund services. A manually created return pickup can reuse generic delivery capabilities.

**Develop next:** return requests tied to original order lines, eligibility rules, reason codes, partial quantities, pickup attempts, quality inspection, restock/reject disposition, replacement stock reservation, linked replacement shipment and refund approval/handoff. A `requires_quality_check` product field exists, but it does not by itself implement a returns inspection workflow. No complete first-class returns/exchange lifecycle was verified in the reviewed routes/controllers.

### 5. Multi-seller marketplace — longer-term project

**Example:** Three local clothing shops each list products; a customer buys from two shops in one checkout and follows the resulting deliveries.

[Flipkart's documented workflow distinguishes orders, order items and shipments, including seller-location allocation](https://seller.flipkart.com/api-docs/order-api-docs/OMAPIOverview.html). Those distinctions matter for a real marketplace.

**Available building blocks:** Storefront store/network structures and multiple-store checkout/order creation code, Fleet-Ops deliveries, tenancy/IAM, and Ledger financial primitives.

**Develop/validate next:** network-compatible deployed app configuration and order-access scopes, seller onboarding and permissions, per-seller stock/fulfillment, seller commissions and settlement, disputes/returns, shipment splitting and payout reconciliation. Existing wallets/payout APIs are useful foundations, not proof of a completed seller settlement business process. No working Amazon, Flipkart, Myntra or Delhivery connector was found in the inspected application/integration/controllers; connecting to those services needs the relevant API access and implementation.

## Recommended order of work

1. **Pilot Asterline as a local delivery operator.** Use the existing drivers, vehicles, orders and Navigator. Start with operator-created jobs and clear pickup/delivery/POD rules.
2. **Keep the single-store pickup shop as the customer-facing pilot.** The path is already exercised. Configure delivery pricing/coverage before expanding checkout to home delivery.
3. **Connect one warehouse to one shop or merchant.** Build and test the stock/order/dispatch bridge before adding more merchants. Existing Pallet data is small enough for a controlled mapping exercise.
4. **Add returns once forward deliveries and stock reconciliation are reliable.** Reuse generic pickups and Ledger services while implementing the missing approval/inspection/exchange lifecycle.
5. **Consider a marketplace after the earlier flows work for real operators and customers.** Do not treat installed Network or Ledger models as sufficient evidence that seller operations are complete.

Before a public rollout, validate the intended workflow on actual driver devices, configure outbound communications/payments/routing as needed, address the recorded Portal/socket/map baseline issues, and check monitoring/backups under representative load. No national-scale throughput or availability was measured in this review.

## Code evidence map

Installed package paths below refer to the copied source from the running API at `D:/Fleetbase/.fleetbase-local/business-scenario-review-2026-12-16/`, not a newer default branch.

| Finding | Source inspected |
| --- | --- |
| Version/record/configuration facts | Local `runtime.json`; live `routes.json`; `console/package.json`; submodule commits |
| Driver login, assignment, POD and completion | `api/tests/Feature/NavigatorIntegrationTest.php`; `api/app/Http/Middleware/AuthenticateNavigatorRequests.php`; installed Fleet-Ops `server/src/routes.php` and `Http/Controllers/Api/v1/OrderController.php` |
| Real shopping → Fleet-Ops order | `api/tests/Feature/StorefrontAppIntegrationTest.php`; `integrations/storefront/brand/CashCheckoutScreen.tsx`; installed Storefront `server/src/Http/Controllers/v1/CheckoutController.php`, especially `captureOrder`, `Order::create` and `captureMultipleOrders` |
| Current single-store/customer scope | `integrations/storefront/40-storefront-config.sh`; `api/app/Providers/StorefrontAppServiceProvider.php`; `api/app/Http/Middleware/StorefrontAppSession.php` |
| Warehouse workflows | `packages/pallet/server/src/Http/Controllers/PurchaseOrderController.php`, `SalesOrderController.php`; `api/tests/Feature/PalletIntegrationTest.php`; corresponding installed Pallet sources |
| Existing integration hooks, missing lifecycle callers | Pallet `StorefrontInventoryController.php` methods `link`, `availability`, `reserveBatch`, `commitBatch`, `releaseBatch`; search of installed Storefront/application code found no Pallet checkout lifecycle caller; Pallet sales fulfillment deducts stock but contains no Fleet-Ops shipment creation |
| Billing/refund code present | Installed Ledger `Http/Controllers/Internal/v1/InvoiceController.php`, `Services/InvoiceService.php`, `Services/PaymentService.php`, `Providers/LedgerServiceProvider.php` and routes |
| Portal capabilities and readiness limits | Installed Customer Portal `server/src/routes.php`; previous console browser baseline artifacts |
| Driver route resequencing limitation | Installed Fleet-Ops `server/src/Http/Controllers/Api/v1/ManifestController.php`, `optimize` documentation/implementation |
| Actual exercised paths | `D:/Fleetbase/.fleetbase-local/artifacts/storefront-all-tests.xml`, `storefront-browser-smoke.json`, `storefront-registration-smoke.json`, Navigator/Pallet test and browser reports |

Related setup and earlier verification: [Pallet](../PALLET.md), [Navigator](navigator-integration.md), [Storefront app](storefront-app-integration.md).
