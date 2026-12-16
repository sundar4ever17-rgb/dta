# Fleetbase

## Business Overview & Operational Workflows

**A practical guide to the application, its current capabilities, and its business value**

Prepared for client presentation  
Repository review date: **15 December 2026**

**From customer request to delivery, stock control, and billing**

Fleetbase brings logistics operations into a shared workspace. Teams can manage delivery jobs, drivers, vehicles, online store activity, warehouse stock, customer service, and financial records through connected modules.

This document describes the implementation reviewed in this installation. It identifies where the application already connects work automatically, where setup is required, and where further development is needed.

**Reading guide**

1. Business purpose and current feature status
2. Modules, practical uses, and business value
3. Step-by-step operating workflows
4. Module connections, benefits, and current boundaries

<!-- page -->

## 1. Project Overview

### What is the application?

Fleetbase is a business operations platform for organizations that move goods and manage delivery resources. Its main workspace is a browser-based console. Different modules support delivery operations, online selling, warehousing, customer access, finance, and team administration.

It can support a delivery company, distributor, retailer with its own delivery fleet, or a business operating several stores and warehouses. The exact working process depends on the modules enabled and the settings chosen for the organization.

### What business problem does it solve?

Without a shared system, an order may be recorded in a spreadsheet, assigned through a phone call, followed up in a messaging app, and billed separately. Warehouse staff may keep a different stock balance from the online store. Managers then spend time reconciling records and asking for updates.

Fleetbase provides structured records for this work: who requested a job, what must move, where it must go, who is responsible, which stage it has reached, and which related stock or financial records exist.

### What should a client understand first?

- **Delivery operations are a central capability.** Orders, drivers, vehicles, routes, activity stages, and delivery evidence are implemented.
- **Warehouse and online store functions are both present.** They have separate stock systems in this installation; they do not automatically keep each other's quantities up to date.
- **Some connections are automatic, and others require a staff handoff.** The workflows in this document make those boundaries explicit.
- **External services need setup.** Maps, live updates, payment collection, email, text messages, and mobile access depend on their supporting services and configuration.

### Fictional company used throughout

**Northstar Distribution** supplies grocery products to shops and offices. It has warehouses in Bengaluru and Mysuru, eight delivery vans, ten drivers, and a small online shop. Its customers include **FreshMart Stores** and **Sunrise Offices**. These names, quantities, and scenarios are illustrative; they are not records or performance results from the application.

<!-- page -->

## 2. Current Capability Status

**Implemented** means the reviewed source contains the relevant screens and supporting business actions. It does not mean every possible operating scenario has been tested. **Setup needed** means an implemented feature depends on configured services, accounts, devices, or business settings. **Partial** means a specific part exists but the complete process is missing.

| Area | Current status | Business meaning |
| --- | --- | --- |
| Delivery orders and dispatch | Implemented | Create jobs, assign resources, dispatch, and follow progress. |
| Drivers, fleets, vehicles, and business contacts | Implemented | Keep delivery resources and customer details in one place. |
| Planning, schedules, service areas, and delivery charges | Implemented; setup needed for route services | Plan work and calculate charges using configured rules. |
| Live tracking, customer tracking, and notifications | Implemented; setup needed; local issues recorded | Location feeds and live updates need validation before a live demonstration. |
| Vehicle maintenance, inspections, fuel, and connected devices | Implemented; setup needed for providers/devices | Record upkeep and operating activity; import data from supported connections. |
| Pallet warehouse operations | Implemented in the installed release | Manage warehouses, stock, receiving, fulfillment, counts, transfers, and picking. |
| Storefront commerce | Implemented; payment/customer channels need setup | Manage a shop or store network, products, promotions, and orders. |
| Ledger finance | Implemented; payment services need setup | Manage invoices, payments, balances, and financial reports. |
| Customer Portal | Implemented; customer setup and validation needed | Give linked customers access to their orders, documents, support, and billing. |
| Users, roles, and access rights | Implemented | Control who can view information or make changes. |
| External-system connections and extension management | Implemented; setup needed | Connect other business software and add compatible modules. |
| AI assistance | Implemented pilot; setup needed | Ask operational questions and review supported proposed actions. |
| Pallet automatic links to store checkout, delivery, and finance | Partial | Linking tools or shared records exist; the complete automatic handoffs are absent. |

**Planned in repository documentation:** a broader Dynamic Rules builder. The repository also lists a redesigned driver app and a new extension registry as in development. Those listings do not establish that these products have been delivered in this installation. Pallet itself is already installed here, despite the general README still listing it as in development.

<!-- page -->

## 3. Shared Workspace & Team Administration

**Status: Implemented. Delivery of messages and some login methods require service setup.**

The shared workspace supports the people and information used by the operating modules. User and role administration appears under **IAM**, short for Identity and Access Management.

| Feature | Simple explanation | Northstar's practical use |
| --- | --- | --- |
| Organizations and memberships | Users work within an organization and can belong to more than one. | A manager selects the correct business organization before working. |
| Login and account management | Users can sign in, recover access, and manage account details. Additional sign-in verification is supported. | Staff use individual accounts instead of sharing one password. |
| Users, groups, roles, and policies | Administrators assign responsibilities and the actions each person may perform. | Dispatchers manage deliveries; warehouse operators manage stock; finance staff manage invoices. |
| Dashboards and widgets | Users can view configurable summaries of the information available to them. | A manager opens the day with order activity and warehouse stock indicators. |
| Comments, chat, files, and notifications | Teams can keep discussions, attachments, and updates alongside their work. | Dispatch records a delivery instruction and attaches a supporting document. |
| Search, lists, filters, and exports | Supported screens help staff find records and download information for review. | An operator finds jobs for a customer or exports a stock list. |
| Organization and platform settings | Authorized administrators configure business preferences and shared services. | The administrator sets company details, messaging services, and branding. |

### Business use case: clear responsibilities

Northstar assigns warehouse staff access to Pallet and finance staff access to Ledger. A supervisor receives broader access. Pallet includes full-access and read-only policies, so a person reviewing stock can be prevented from changing quantities.

### Business benefit

Individual accounts and controlled access reduce uncertainty about responsibility. Shared discussions and attachments reduce the need to search unrelated messages for operational context.

**Current detail:** some Pallet action buttons may remain visible to a read-only user. The application rejects unauthorized changes when the person tries to perform them. Visibility of a button does not itself grant access.

<!-- page -->

## 4. Fleet-Ops: Orders & Delivery Execution

**Status: Implemented. Mobile and live communication services require setup.**

Fleet-Ops is the main delivery operations module. A delivery order is a job to move goods or perform a transport activity; it is different from a warehouse sales order or an invoice.

| Feature | What users can do | Real-world use |
| --- | --- | --- |
| Order creation and import | Enter jobs individually or import supported order data from files. | Bring a day's delivery requests into the system. |
| Customer and address selection | Link a job to a customer, saved places, pickup, delivery, and intermediate stops. | Collect at the warehouse and deliver to several branches. |
| Items and instructions | Record what is being moved, reference information, documents, and special instructions. | Identify the shipment and note the receiving entrance. |
| Custom order types and stages | Configure the information and activity steps required for different kinds of jobs. | Use different steps for a local delivery and an intercity shipment. |
| Driver and vehicle assignment | Assign responsibility for a job and change assignments when needed. | Replace an unavailable driver before dispatch. |
| Dispatch and bulk actions | Release jobs to drivers and perform supported actions across several orders. | Assign and dispatch the morning delivery group together. |
| Order views and progress history | Review jobs through lists, a stage board, and map-based operational views. | Find unassigned jobs or inspect a delayed order's activity. |
| Delivery evidence | Capture and review supported proof such as photos, signatures, or scans through the relevant flow. | Keep evidence that the goods reached FreshMart. |
| Cancellation, scheduling, and updates | Cancel a job, schedule work, and record allowed activity changes. | Move a delivery to a later date when the customer is closed. |

### Practical example

FreshMart requests a delivery of twelve rice packs. Dispatch creates a delivery job, selects Northstar's warehouse and FreshMart's receiving address, assigns a driver and van, and dispatches it. The job follows the configured stages until completion, with delivery evidence where required.

### Business value

The job becomes a shared record of the request, assignment, progress, and completion evidence. Staff can answer customer queries from the same information rather than reconstructing events through phone calls.

<!-- page -->

## 5. Fleet-Ops: Planning, Pricing & Visibility

**Status: Implemented. Routing, location feeds, and messaging need suitable setup.**

| Feature | What it means for the business | Northstar example |
| --- | --- | --- |
| Routes and multiple stops | Group and sequence visits instead of handling every stop as a separate planning exercise. | Plan a van's visits to several FreshMart branches. |
| Planning workbench, called Orchestrator | Review batches of orders, propose driver/vehicle allocations and stop sequences, then commit the chosen plan. | Compare the day's assignments before releasing them. |
| Resource schedules and availability | Record when resources are expected to work and review scheduled activity. | See which drivers can cover tomorrow's shift. |
| Service areas, zones, and geofences | Define operating areas and monitored boundaries on a map. A geofence is a virtual boundary around a place or area. | Define local delivery coverage and monitor warehouse arrivals. |
| Service rates and quotes | Set supported pricing rules for delivery services and use them to produce quotes. | Quote a local delivery using Northstar's configured charge rules. |
| Driver and vehicle positions | Receive position updates and review location history where a connected source provides them. | Locate the assigned van when a customer asks about arrival. |
| Public customer tracking | Provide tracking-number lookup and more detailed access after customer verification. | Let FreshMart check delivery progress without using the staff console. |
| Configured actions on order events | Supported order events and stages can trigger actions such as notifying a customer or driver. | Send a configured update when a driver approaches pickup. |

### How planning helps

Northstar can prepare a proposed delivery plan, inspect assignments and routes, and commit it after review. The application supports planning choices; it should not be presented as a guarantee of the fastest route or lowest transport cost.

### What live visibility depends on

The system needs a working location source, suitable map/routing services, and working live communication. A driver record alone does not create live tracking. Similarly, defining a zone does not cause goods or vehicles to move automatically.

**Current installation boundary:** the read-only application check recorded failures affecting live update authorization and map settings. The tracking features exist in source, but a reliable live demonstration needs those issues resolved and the complete journey checked. Do not promise continuously updating maps based only on the presence of the screens.

<!-- page -->

## 6. Fleet-Ops: Assets, Maintenance & Operating Costs

**Status: Implemented. Connected fuel and vehicle data require supported providers and configuration.**

| Feature group | Functionality in simple language | Business scenario |
| --- | --- | --- |
| Fleets, drivers, and vehicles | Maintain delivery teams, driver profiles, vehicles, assignments, and related operational records. | Organize vans and drivers into a Bengaluru delivery fleet. |
| Trailers and equipment | Maintain additional transport assets and their connections to operating resources. | Keep a trailer and attached equipment associated with the relevant vehicle. |
| Places, customers, contacts, and vendors | Store frequently used locations, customer information, and service partners. | Reuse FreshMart's address and Northstar's maintenance vendor. |
| Fuel reports and fuel transactions | Record fuel activity and review imported transactions from configured fuel connections. | Investigate unusual fuel usage for a particular van. |
| Issues | Record an operational problem and follow its handling. | Report a damaged vehicle or a delivery problem. |
| Inspection forms and submissions | Create checklists, record inspection answers and evidence, and review failed items. | Ask drivers to record a pre-shift vehicle check. |
| Maintenance schedules | Set supported calendar, distance, or engine-hour maintenance intervals and reminders. | Schedule servicing based on the van's recorded distance. |
| Work orders and maintenance history | Assign repair work and record completed maintenance, parts, and costs. | Turn an inspection failure into a repair work order and retain the repair history. |
| Connected vehicle devices and sensors | Register devices, connect supported vehicle-data providers, and review readings or events. | Use an approved location provider to supply vehicle positions. |
| Reports | Review operational and maintenance information through the available reporting tools. | Review repair activity alongside fleet availability. |

### Example: a van fails its morning inspection

A driver records a failed inspection item. A supervisor reviews the submission, creates an issue or work order through the available actions, assigns the repair, and records its completion. Dispatch reviews resource availability and changes delivery assignments as necessary.

The inspection-to-repair actions are implemented. The example does not imply that every failed inspection automatically blocks dispatch or finds a replacement van; staff still make those operating decisions.

<!-- page -->

## 7. Pallet: Warehouses, Products & Stock Visibility

**Status: Implemented in the installed Pallet release. Pallet starts with its own warehouse records.**

Pallet manages physical warehouse stock. Its stock movement history records changes in units; it is separate from Ledger's financial accounts.

| Feature | What users manage | Northstar example |
| --- | --- | --- |
| Warehouses and addresses | Warehouse sites and their associated locations. | Create Bengaluru and Mysuru warehouses. |
| Warehouse structure | Zones, locations, and supported warehouse hierarchy such as aisles, racks, and bins. | Identify where a rice product is stored. |
| Products and variants | Product names, stock codes, units, variants, costs, prices, and tracking settings. A stock code identifies a product or variant. | Distinguish a one-kilogram rice pack from a five-kilogram pack. |
| Suppliers | Supplier records and their related products and purchasing activity. | Record the supplier of Northstar's rice packs. |
| Inventory records | Quantities by product and warehouse, with location and tracking information where used. | Check how many packs are in Bengaluru. |
| On-hand, reserved, and available stock | Separate physical stock from stock held for work and stock still available for allocation. | Show 100 packs on hand, 12 reserved, and 88 available. |
| Batches, serial numbers, and expiry dates | Record the relevant lot, unit identifier, or expiry information. | Separate two supplier batches that expire on different dates. |
| Low-stock and expired-stock views | Identify products needing attention using recorded stock and expiry information. | Review stock shortages and expired batches. |
| Stock adjustments and movement history | Record explained quantity corrections and inspect how stock changed. | Correct one damaged pack and retain the reason for the change. |

### Business benefit

Warehouse staff can answer three different questions accurately: what is physically present, what has already been set aside, and what remains available for new work.

**Boundary:** existing Storefront products are not automatically imported as Pallet stock. Matching names or stock codes do not establish automatic synchronization between the two modules. Northstar must decide which stock system controls each sales channel and how any necessary updates will be performed.

<!-- page -->

## 8. Pallet: Purchasing & Customer Fulfillment

**Status: Implemented. Warehouse fulfillment does not automatically create a delivery job or financial posting.**

| Feature | Simple explanation | Business use case |
| --- | --- | --- |
| Purchase orders | Record the supplier, warehouse, expected goods, quantities, and purchasing references. | Northstar orders 100 rice packs from a supplier. |
| Full or partial receiving | Record the quantity actually received against each purchase order line. | Receive 60 packs today and the remaining 40 later. |
| Receiving details | Record supported location, batch, serial, expiry, and receipt information. | Put the received batch into the chosen storage bin. |
| Stock increase on receipt | Receiving updates warehouse stock and records the movement. | The first receipt increases stock by 60, not by the full ordered quantity of 100. |
| Warehouse sales orders | Record the customer, supplying warehouse, requested products, and quantities to fulfill. | Create a request to supply twelve packs to FreshMart. |
| Full or partial fulfillment | Confirm the quantities supplied from selected stock. | Supply eight packs now and retain the remainder as outstanding work. |
| Stock reduction on fulfillment | Fulfillment deducts the confirmed quantities and records the movement. | A confirmed supply of twelve packs reduces stock by twelve. |
| Reservations | Hold stock for work, then release it or complete the supported fulfillment process. | Set aside stock for a priority customer before general allocation. |

### Important business distinction

A **purchase order** records goods expected from a supplier. A **Pallet sales order** records warehouse goods to supply to a customer. A **Fleet-Ops order** records a delivery or transport job. An **invoice** records the amount requested from a customer.

These records have different purposes. Staff must not assume that creating one automatically creates all the others.

### Northstar's current handoff

The warehouse confirms the packs supplied in Pallet. Dispatch separately creates the Fleet-Ops delivery job. Finance separately handles any warehouse goods invoice or required accounting entries. These handoffs can use agreed references, but the automatic Pallet connections are further development work.

<!-- page -->

## 9. Pallet: Picking, Transfers, Counts & Reporting

**Status: Implemented. Physical warehouse work remains the responsibility of the operating team.**

| Feature | What happens in the application | Practical example |
| --- | --- | --- |
| Pick lists | Assign a list of items to a picker and record picking progress. | Give a warehouse operator the items for a FreshMart order. |
| Focused picking screen | Work through one line at a time; use supported bin, product, or lot scans; record shortages. | Confirm the correct supplier lot and record that fewer units were found. |
| Picking waves | Group picking work and release stock allocation for linked sales orders. | Prepare a group of morning wholesale orders together. |
| Stock allocation by expiry | Wave allocation selects suitable recorded stock with earlier expiry first where applicable. | Prioritize the earlier-expiring rice batch. |
| Warehouse transfers | Approve, ship, receive, or cancel a stock transfer through the allowed stages. | Move twenty packs from Bengaluru to Mysuru. |
| Cycle counts | Start a stock count, record physical quantities, complete the count, and review approval. | Count a selected section without counting the whole warehouse. |
| Blind counts and controlled review | Counters normally enter what they find without seeing the expected quantity; a supervisor reveal is recorded. | Reduce the temptation to copy the system balance. |
| Count-based corrections | Approved differences update stock through recorded adjustments. | Correct the balance when a count finds one missing pack. |
| Dashboards, reports, and audits | Review stock value, stock health, reservations, work in progress, movements, and recorded operational changes. | Review open purchasing and fulfillment work at the end of the day. |
| Expired reservation release | A scheduled task releases reservations whose expiry has passed. | Return an expired stock hold to availability when the task runs. |

### Two limits that matter operationally

Completing a pick list records picking completion; it does not by itself perform the sales-order stock deduction or create a delivery. The warehouse must complete the relevant fulfillment step.

Stock value and stock movement reports are useful operational views. They do not automatically create inventory accounting entries in Ledger. Expiry views and allocation rules also do not replace a physical quality check.

<!-- page -->

## 10. Storefront: Selling Products & Managing Stores

**Status: Implemented. Customer-facing apps, online payments, and campaign delivery need their own setup.**

Storefront supports the commercial side of a shop or store network. Staff can manage the store from Fleetbase, while a connected customer-facing channel handles customer browsing and checkout.

| Feature | Simple explanation | Northstar example |
| --- | --- | --- |
| Store setup and locations | Maintain store details, operating preferences, locations, and relevant ordering settings. | Create Northstar's online shop and its pickup location. |
| Products, categories, and catalogs | Organize products, prices, images, variants, and supported add-ons. | Sell rice in different pack sizes and group grocery products into categories. |
| Storefront inventory | Maintain the store's own product availability and stock tracking. | Prevent allocation of unavailable tracked shop stock through the Storefront inventory process. |
| Customer records and saved addresses | Maintain customers and their associated ordering information. | Reuse Sunrise Offices' delivery address for repeat purchases. |
| Store networks | Organize multiple participating stores, invitations, categories, and network activity. | Bring several partner shops into a common marketplace arrangement. |
| Food-truck records | Support a mobile-store style operation connected to locations and store activity. | A business with a mobile sales vehicle can represent it in the store network. |
| Promotions and codes | Configure supported discounts, promotional codes, restrictions, and redemption tracking. | Run a defined discount for an eligible customer purchase. |
| Customer groups and campaigns | Define customer segments and send supported campaigns through configured channels. | Announce a promotion to a selected group of existing customers. |
| Store analytics | Review sales trends, order status, products, customer activity, and attention items. | See which products sell frequently and which orders need attention. |

### Business benefit

Store staff can maintain products and commercial activity in the same wider platform used for delivery, reducing the need to re-enter a valid Storefront order as a separate delivery request.

**Boundary:** the separately advertised Storefront mobile app is not included as an app project in this checkout. The installed console and ordering services do not by themselves mean a branded customer app has been built or published.

<!-- page -->

## 11. Storefront: Order Handling & Delivery Connection

**Status: Implemented. Dispatch behavior depends on store settings, service coverage, and available delivery resources.**

| Feature | What users can do | Practical use |
| --- | --- | --- |
| Cart and checkout | Price products, evaluate supported promotions, and prepare an order. | Sunrise buys office pantry supplies. |
| Console order entry | Staff can place an order using the store's products, pricing, and supported cash-order process. | Record a telephone order without inventing a separate pricing process. |
| Pickup or delivery | Use a customer pickup flow or quote a delivery to the selected address. | Let a customer collect at Northstar or request a van delivery. |
| Order acceptance and preparation | Accept or reject orders and record preparation and ready stages. | Confirm that the shop can supply the requested products. |
| Delivery job creation | A successfully captured Storefront order creates the associated Fleet-Ops order records. | Dispatch sees the store order in the delivery operation. |
| Configurable dispatch | Store settings support dispatch behavior, including automatic dispatch where configured. | Offer ready work to delivery resources under the selected rules. |
| Order conversations and updates | Maintain supported customer/driver conversations and operational activity. | Clarify a delivery instruction within the order context. |
| Order edits and payment differences | Supported edit and balance-payment actions manage permitted order changes. | Review a changed product quantity and any remaining amount due. |

### Connection to warehouse and finance

Storefront commits its **own** stock process during order capture. It does not call Pallet's warehouse stock process automatically in this installation.

Ledger contains an automatic sales-recording connection for qualifying Storefront orders with a positive recorded total. This is a financial record based on the order information; it is not, by itself, confirmation that money has reached a bank account. Finance must review payment status and any exceptions.

### Current operating example

Northstar can take a telephone order in Storefront, prepare it, and coordinate the resulting Fleet-Ops job. If the goods are also managed in Pallet, the warehouse update remains an explicit separate task until a complete stock connection is developed.

<!-- page -->

## 12. Ledger: Billing, Payments & Financial Visibility

**Status: Implemented. Online payment collection requires a configured payment service.**

Ledger supports customer billing, payment records, internal balances, and financial reporting. It is not evidence that every statutory accounting, tax, payroll, or banking requirement is covered.

| Feature | Simple explanation | Northstar example |
| --- | --- | --- |
| Invoices and templates | Create, edit, send, and review customer invoices using supported templates. | Bill FreshMart for a delivery service. |
| Delivery-rate invoice connection | A qualifying Fleet-Ops delivery purchase-rate record can create a draft invoice automatically. | A priced delivery generates a draft for finance to review. |
| Payment recording | Record a payment and update the invoice's remaining amount. | Record a customer's bank payment after it is confirmed. |
| Public invoice payment | Give a customer a supported invoice payment path through configured gateways. | Let a customer pay a sent invoice online. |
| Transactions and refunds | Review payment transactions and use supported refund actions. | Review and process an eligible customer refund. |
| Wallets | Maintain internal balances and supported deposits, withdrawals, transfers, top-ups, and earnings records. | Review an internal business or participant balance. |
| Financial accounts and journal entries | Record and review categorized financial movements. | Record a business expense or review sales entries. |
| Financial reports | View income, balances, account checks, cash movement, unpaid invoice aging, and wallet summaries. | Find invoices that have remained unpaid beyond their due date. |
| Finance dashboard | Review revenue, invoices, receivables, balances, and recent activity. | Prioritize finance follow-up at the end of the week. |

### What is automatic, and what needs review?

The implementation connects some Fleet-Ops pricing and Storefront order activity to Ledger. Invoice generation depends on the relevant pricing record existing; an unpriced delivery is not guaranteed to create an invoice. Sending and payment collection depend on settings and configured services.

Pallet receiving and fulfillment do **not** automatically produce supplier accounting, inventory valuation postings, goods invoices, or financial reconciliation. Finance must handle those requirements separately or commission the missing connection.

Internal wallet records should also be distinguished from money actually paid out through an external provider. The provider and business procedure determine the real movement of funds.

<!-- page -->

## 13. Customer Portal & AI Assistance

### Customer Portal

**Status: Implemented. Customer account linking and a complete customer login test are needed for this installation.**

The Customer Portal gives a business customer a separate workspace. It is distinct from the staff console and from the Storefront shopping experience.

| Customer activity | Business use |
| --- | --- |
| Place and review delivery orders | FreshMart requests a collection without asking a dispatcher to retype the request. |
| Request quotes and use supported payment choices | The customer reviews a delivery charge and follows the configured payment process. |
| View progress and make allowed cancellation or rescheduling requests | The customer handles a changed receiving date under the permitted rules. |
| View invoices and billing summaries | FreshMart's accounts team checks the invoices linked to its customer account. |
| Access documents and saved addresses | Customers reuse delivery information and find relevant files. |
| Open support issues and comment | A customer raises a missing-item query with the associated discussion. |
| Manage supported account, member, and notification preferences | An account contact manages the permitted customer-side settings. |

The source implements these customer processes. The read-only check recorded customer lookup failures for a console operator and reached the separate portal login. It did not establish a successful, fully configured customer journey. Demonstrate with a correctly linked customer account.

### AI assistance

**Status: Implemented pilot; provider setup needed.**

The console includes an AI prompt, conversation history, recorded tasks, and supported information lookups. It can answer operational questions using permitted records and documentation, offer relevant screens, and preview supported Fleet-Ops order creation actions.

**Example:** a dispatcher asks for help preparing a delivery request. Where supported, the assistant presents an order draft for review before the user applies it.

The pilot has a defined set of supported actions. It should not be described as running the whole business autonomously, reading every uploaded document, or automatically coordinating Pallet stock and finance. The local preview provider is a demonstration mode rather than a live external intelligence service.

<!-- page -->

## 14. Business-System Connections & Supporting Modules

### Developers: connections to other software

**Status: Implemented; each business connection needs configuration or development.**

The Developers area manages access credentials, event notifications, and request/event logs for integrations. An external system can use a permitted connection to create or retrieve supported records. The platform can notify a connected system when supported events occur.

**Example:** Northstar's existing ordering software could send delivery requests to Fleetbase. This requires an actual connection to be configured or built; an installed Developers module is not evidence of a ready-made connection to every accounting or sales product.

The platform supports separate test and live contexts in its broader integration facilities. Pallet's sandbox/test-key operation has not been enabled or validated by the reviewed integration, so it must not be assumed to behave identically in both contexts.

### Extensions and marketplace

**Status: Implemented management and installation facilities; external access and compatibility needed.**

The extension area supports browsing compatible additions, reviewing installed or purchased modules, and the supported publication and installation process. It provides a way to extend the platform as business needs grow. Marketplace purchases and installations were not exercised in this review.

### Route calculation and route planning support

**Status: Implemented connections; service setup needed.**

The installed Valhalla and VROOM modules support route calculation and planning within the wider delivery operation. They help calculate routes or solve supported planning requests when the required services are available. They are supporting tools for Fleet-Ops, not additional warehouse or finance systems.

### Hosting and platform administration

The repository includes facilities to run Fleetbase on the business's own infrastructure, along with platform configuration, service monitoring, backup administration, and background processing. This provides deployment control, but a dependable service still needs appropriate operating procedures and validated configuration.

**Separate mobile applications:** driver, shopping, and passenger apps are referenced by the project documentation. Their application projects are not present in this checkout. Their build, publication, offline behavior, and device-specific operation are outside what this repository review confirms.

<!-- page -->

## 15. Workflow: Set Up the Business

**Purpose:** prepare a shared foundation before staff begin daily operations.

| Step | Responsible person | Action and result |
| --- | --- | --- |
| 1 | Administrator | Complete the available installation/onboarding process, create or select the organization, and set company information. |
| 2 | Administrator | Invite staff and assign roles and module access according to their responsibilities. |
| 3 | Operations supervisor | Create customer/contact records, vendors, and frequently used pickup and delivery places. |
| 4 | Fleet supervisor | Register fleets, drivers, vehicles, and assignments. Add schedules where used. |
| 5 | Dispatch manager | Configure order types, activity stages, service coverage, delivery rates, and required completion evidence. |
| 6 | Warehouse manager | Create Pallet warehouses, storage locations, suppliers, products, and opening stock or purchase receipts. |
| 7 | Store manager | Configure Storefront locations, products, stock settings, ordering choices, and relevant promotions. |
| 8 | Finance manager | Review Ledger invoice preferences, financial accounts, and the required payment methods. |
| 9 | Administrator | Configure and check the external services needed for maps, routing, live updates, messaging, and payments. Set up customer and driver channels where required. |
| 10 | Supervisors | Walk through one sample request, one stock receipt, one fulfillment, and one billing case before wider operational use. |

### Northstar example

Northstar sets up its Bengaluru fleet and two warehouse sites. Dispatch receives permission to manage delivery jobs. Warehouse staff receive Pallet access, while a manager who only reviews stock receives read-only access. Finance configures delivery billing and reviews a sample invoice.

### Decisions the business must make

Agree on order types, completion evidence, the shop's stock source, and who completes the manual Pallet handoffs. Choose the messages, payment methods, and customer channels to enable before expecting a single automatic process across all modules.

<!-- page -->

## 16. Workflow: Customer Request to Completed Delivery

**Primary module:** Fleet-Ops. **Supporting areas:** customer records, configured driver channel, notifications, and Ledger where pricing is present.

1. **Receive the request.** Dispatch receives FreshMart's request or a configured customer channel submits it.
2. **Create the job.** Select the customer, order type, pickup, delivery, any additional stops, items, references, and requested date.
3. **Review requirements.** Check instructions, required completion evidence, coverage, and the applicable delivery charge or quote.
4. **Plan the work.** Assign a driver and vehicle directly, or review a batch plan in the planning workbench.
5. **Commit and dispatch.** Save the selected plan and dispatch the order. Delivery to a driver's device depends on the configured driver channel and communication services.
6. **Perform the pickup.** The driver or authorized operator records the applicable pickup and progress stages.
7. **Monitor progress.** Dispatch reviews job activity and receives position information if the location source and live services are working.
8. **Complete the delivery.** Record the final stage and the proof required by the configured workflow.
9. **Review the result.** Staff can inspect progress history, evidence, and exceptions. Customers can use configured tracking or portal access.
10. **Handle billing.** Where the relevant delivery pricing record exists, review the automatically created Ledger draft invoice and complete the required sending/payment process.

### Example outcome

FreshMart's twelve-pack shipment has a clear delivery record, responsible driver, planned stops, progress history, and completion evidence. The dispatcher and customer service team can refer to the same job.

### Exception handling

If the customer is unavailable, the authorized user follows the allowed activity, cancellation, or rescheduling process. If the driver changes, dispatch updates the assignment. Billing changes should be reviewed against the linked financial records.

**Manual warehouse handoff:** if the goods are held in Pallet, warehouse staff must separately reserve or fulfill them. Creating or completing this Fleet-Ops delivery does not automatically deduct Pallet stock.

<!-- page -->

## 17. Workflow: Supplier Receipt to Warehouse Fulfillment

**Primary module:** Pallet. **Supporting records:** suppliers, warehouse addresses, customers, and stock history.

### A. Receive goods from a supplier

1. Create the supplier and product records if they do not already exist.
2. Create a purchase order with the receiving warehouse and requested product quantities.
3. When the goods arrive, open the purchase order and select **Receive Goods**.
4. Enter the quantity actually received for each line. Record applicable bin, lot, serial, or expiry details.
5. Confirm the receipt. Pallet increases stock and records the movement.
6. Receive any remaining quantities later through the permitted partial receiving process.

**Example:** Northstar orders 100 rice packs. Sixty arrive on Monday, increasing stock to 60. Forty arrive later, bringing total received stock to 100. The application distinguishes ordered quantities from received quantities.

### B. Supply goods to a customer

1. Create a Pallet sales order for FreshMart, choosing the warehouse and requested products.
2. Review available stock and use reservations or picking work if appropriate.
3. Staff physically collect and check the goods.
4. Open **Fulfill Order** and confirm the quantity supplied from the relevant stock.
5. Pallet deducts the supplied stock and records the movement. Partial quantities can be fulfilled separately.
6. Give dispatch the delivery details and reference. Dispatch creates the Fleet-Ops job separately.
7. Give finance the required commercial information. Handle the goods invoice and accounting separately.

**Example:** fulfilling twelve packs from 100 leaves 88 on hand, assuming no other stock movements. If twelve were already reserved, the relevant reserved-stock fulfillment clears that hold without deducting the same units twice.

### Business value

The warehouse records physical receipts and confirmed supply rather than treating an order as proof that goods arrived or left. This provides a stronger basis for stock availability and investigating differences.

<!-- page -->

## 18. Workflow: Picking, Rebalancing & Stock Checks

### A. Prepare a group of orders

1. Create the warehouse sales orders that require supply.
2. Create the relevant pick lists, link the sales orders, and group them in a picking wave.
3. Release the wave. The implemented allocation process creates picking lines and reserves available stock for the linked outstanding order quantities.
4. Assign the work and start picking. Staff follow the picking screen and confirm the relevant product, location, or lot.
5. Record actual picks or shortages. Complete the picking work after the required lines have been processed.
6. Complete the sales-order fulfillment step to confirm supply and deduct stock. Picking completion and fulfillment are separate actions.

### B. Move stock between warehouses

1. Create a transfer with source, destination, products, and quantities.
2. Approve it through the allowed process.
3. Ship it. Stock is deducted from the source warehouse.
4. Physically move the goods, using a separately managed delivery if needed.
5. Receive it at the destination. The destination stock increases for the recorded receipt.
6. Review movement records and any shortage or cancellation handling.

### C. Check stock accuracy

1. Create and start a cycle count for the selected warehouse stock.
2. Counters record the physical quantities they find, normally without the expected balance being shown.
3. Complete the count and review the differences. Any supervisor reveal of expected quantities is recorded.
4. An authorized reviewer approves the count. The application applies the supported stock adjustments and retains the operational record.

### Worked stock example

| Business event | Bengaluru on hand | Mysuru on hand | Total stock |
| --- | --- | --- | --- |
| Receive 100 packs | 100 | 0 | 100 |
| Fulfill 12 packs | 88 | 0 | 88 |
| Ship 20 packs to Mysuru | 68 | 0 | 68 at warehouse locations; 20 in transfer |
| Receive those 20 packs | 68 | 20 | 88 |
| Approve a count finding 1 missing pack in Bengaluru | 67 | 20 | 87 |

Reservation changes availability, not the physical on-hand total. Figures are illustrative and assume no other movements.

<!-- page -->

## 19. Workflow: Store Order to Customer Delivery

**Primary modules:** Storefront and Fleet-Ops. **Additional connection:** Ledger's implemented sales recording for qualifying orders.

1. **Maintain the shop.** Staff configure the location, products, prices, stock settings, and delivery options.
2. **Build the order.** The customer uses a separately connected shop channel, or staff create a telephone order in the console.
3. **Choose pickup or delivery.** Delivery requires a valid address and a suitable configured delivery quote.
4. **Review the price.** The system calculates the supported totals and eligible promotions. Staff check the result before placing the order.
5. **Place and capture the order.** Follow the selected checkout/payment route. Console entry uses the supported cash-style process and can record the chosen paid/unpaid state.
6. **Update Storefront stock.** The captured order commits the Storefront inventory process for tracked stock.
7. **Create operational work.** The implemented checkout creates associated Fleet-Ops order records.
8. **Prepare and dispatch.** Store staff accept and prepare the order; dispatch follows the configured store and delivery settings. Automatic dispatch applies only when configured.
9. **Deliver or hand over.** Complete the applicable operational stages and required evidence.
10. **Review finance.** Qualifying Storefront order data can produce Ledger sales entries. Confirm payment collection separately and investigate failed or missing financial records.

### Northstar example

Sunrise Offices phones to order pantry supplies. A store operator selects the customer and products in Storefront, checks the delivery quote and totals, and places the order. The store prepares the goods, and dispatch manages the related delivery in Fleet-Ops.

### What is still manual?

If Northstar also keeps the same goods in Pallet, the operator must perform the agreed warehouse update separately. Storefront checkout does not automatically reserve or deduct Pallet quantities. A shared product link alone does not complete that connection.

### Business value

The store-to-delivery link reduces duplicate entry of delivery work. The wider stock and finance process still needs clear ownership so that an order, a stock movement, and a real payment are not confused.

<!-- page -->

## 20. Workflow: Billing & Customer Self-Service

### A. Review and collect a delivery invoice

1. Finance reviews the draft invoice created from a qualifying delivery pricing record, or creates an invoice directly in Ledger.
2. Check the customer, amounts, due date, and invoice details.
3. Send the invoice using the configured process and messaging service.
4. The customer pays through a supported configured payment method, or finance verifies an externally received payment.
5. Record or confirm the payment. The invoice's paid amount and remaining balance are updated through the supported payment process.
6. Review overdue invoices and outstanding amounts. Use supported refund actions when a payment needs to be returned.

**Example:** FreshMart receives a delivery-service invoice. Its accounts team pays, finance confirms the payment, and the invoice no longer appears as fully outstanding.

**Boundary:** this workflow does not create automatic Pallet goods accounting. A financial record also needs review if an automatic background step fails; the operational order can remain present even when an associated finance action fails.

### B. Let the customer manage a request

1. Set up a correctly linked customer account and portal access.
2. The customer signs into the separate Customer Portal.
3. They create or review delivery requests and use the permitted quoting/payment choices.
4. They follow order progress and use allowed cancellation or rescheduling options.
5. They review invoices linked to their customer account, find relevant documents, and reuse saved addresses.
6. If something needs attention, they open a support issue and discuss it through the available comments.

**Example:** a FreshMart contact reviews an upcoming delivery and raises a query about the receiving time. The service team handles the query against the appropriate customer information.

### Business value

Finance gets a clearer follow-up queue, and customers gain a place to find routine information. The benefit depends on correctly linked records, configured payment/messaging services, and customers actually using the portal.

<!-- page -->

## 21. How the Modules Work Together

The application shares users, organization context, and common business records. It also contains specific connections between modules. The table distinguishes automatic actions from shared information and unfinished handoffs.

| Connection | Existing behavior | Business boundary |
| --- | --- | --- |
| Shared workspace → operating modules | Common sign-in, organization context, permissions, files, and supporting records. | Users still need the appropriate access rights. |
| Fleet-Ops orders → drivers and vehicles | Orders link to assigned resources and operational stages. | Device communication and location depend on setup. |
| Planning → Fleet-Ops execution | Reviewed plans can be committed into delivery planning records and assignments. | Users must review and commit the plan. |
| Storefront checkout → Fleet-Ops | Captured store orders create related operational order records. | Dispatch follows settings; pickup and delivery differ. |
| Storefront checkout → store stock | Storefront uses its own inventory process. | It does not update Pallet automatically. |
| Fleet-Ops pricing → Ledger | Qualifying delivery pricing records can create draft invoices. | Every delivery is not necessarily priced or invoiced. |
| Storefront order → Ledger | Qualifying orders can create sales entries from their recorded totals. | A sales entry is not bank settlement confirmation. |
| Customer Portal → Fleet-Ops and Ledger | Linked customers access permitted order and invoice information. | Customer account linking and service setup are required. |
| Pallet → shared business records | Warehouse addresses use Places; suppliers use shared vendor foundations; customers can reference contacts. | Shared records do not create automatic operational handoffs. |
| Pallet ↔ Storefront | Product-link and stock availability/reservation tools exist. | This Storefront checkout does not automatically use them. |
| Pallet → Fleet-Ops and Ledger | Modules operate alongside one another. | Automatic delivery creation, delivery synchronization, goods invoicing, and inventory accounting are missing. |
| AI → supported Fleet-Ops actions | Information lookups and reviewable proposed actions. | No complete Pallet-to-finance automation is established. |
| External software ↔ Fleetbase | Supported integration access and event notifications. | A specific third-party connection must be configured or built. |

### Three connected business flows

**Delivery:** Customer request → Fleet-Ops job → driver/vehicle work → completion → qualifying Ledger billing.

**Store sale:** Storefront order → Storefront stock process + Fleet-Ops operational work → qualifying Ledger sales record.

**Warehouse supply:** Pallet receipt → warehouse stock → picking/fulfillment → **staff handoff** to delivery and finance.

<!-- page -->

## 22. Business Benefits & Practical Measures

The implementation can reduce repetitive work and improve visibility. The size of the benefit depends on configuration, adoption, data quality, and the remaining manual handoffs. No measured savings or guaranteed financial return is claimed here.

| Business challenge | How the application helps | A useful measure |
| --- | --- | --- |
| Repeated entry of delivery work | Shared records, file import, and Storefront-to-Fleet-Ops order creation reduce retyping. | Staff time spent entering and assigning orders. |
| Time spent asking for updates | Order stages, shared activity, configured tracking, and customer access provide a common reference. | Number of routine status calls per delivery. |
| Unclear task ownership | Driver assignments, picking assignments, work orders, and access rights make responsibility clearer. | Unassigned or overdue work at the start and end of a shift. |
| Poor stock availability information | On-hand, reserved, and available quantities separate different stock commitments. | Orders delayed by stock shortages. |
| Stock discrepancies | Receiving, fulfillment, transfers, counts, and movement history record why quantities changed. | Physical count differences and time spent investigating them. |
| Lost delivery evidence | Completion evidence remains associated with the delivery process. | Completed jobs missing required proof. |
| Reactive vehicle upkeep | Inspection records, maintenance schedules, and work orders support planned attention. | Unplanned vehicle downtime and overdue maintenance. |
| Delayed customer billing | Implemented draft invoice connections and invoice views help finance identify work to review. | Time between a priced job and a reviewed/sent invoice. |
| Weak payment follow-up | Invoice balances and unpaid invoice aging make follow-up easier. | Overdue customer balance and days to payment. |
| Scattered operational records | Dashboards, reports, files, and controlled access bring work into a shared platform. | Time needed to answer a customer or management query. |

### A day at Northstar

In the morning, the warehouse records a supplier receipt, the shop accepts orders, and dispatch reviews delivery assignments. During the day, staff record picking and fulfillment, drivers progress delivery jobs, and customer service checks the same order history. At day end, supervisors review exceptions, stock movements, and outstanding work while finance reviews invoices and payments.

The application supports these tasks today. Northstar still explicitly coordinates Pallet's handoffs to delivery, shop stock, and finance until those connections are completed.

<!-- page -->

## 23. Partial Features, Planned Work & Review Boundaries

### Partially implemented connections

| Area | What exists | What remains |
| --- | --- | --- |
| Pallet and Storefront stock | Product links and stock availability/reservation actions. | Connect actual checkout, order changes, cancellation, and stock ownership to the warehouse process. |
| Pallet and delivery | Shared address/customer foundations and separate operating modules. | Automatically create delivery jobs and synchronize fulfillment, delivery, and cancellation states. |
| Pallet and finance | Stock costs, operational valuation, references, and a separate finance module. | Automatic goods invoices, supplier accounting, inventory postings, and reconciliation. |
| Fine-grained Pallet screen access | Enforced access rights for actions and records. | Hide each unavailable action consistently for every restricted role. |
| Some connected-device progress updates | Connection and synchronization jobs are implemented. | Certain live progress broadcasts are marked unfinished in the source. |

These are identified development gaps, not promised releases.

### Planned or separately developed items

The repository roadmap labels **Dynamic Rules**, a broader event/action rule builder, as planned. Existing order-specific triggers are already implemented; the planned broader builder should not be confused with them.

The redesigned **Navigator driver app v3** and **Registry v2** are listed as in development. Their delivery and availability are not established by this review. No release dates are promised. Separate driver, shop, and passenger app projects are outside this checkout.

### Basis of this document

The review covered the repository's application structure, current dependency versions, installed module source, module routes, key business actions, permissions, scheduled processes, and existing local validation evidence. Installed package source was inspected because most module folders in the checkout are empty package references.

Existing saved evidence includes a passing host test report and browser checks for Pallet and other module entry points. A new read-only check visited fifteen representative pages without JavaScript errors and confirmed the service issues described here. This is a source-based business assessment, not acceptance testing of every screen, provider, payment method, device, or customer journey.

The live update, map setting, and customer lookup issues need attention before demonstrating those complete journeys. The companion repository review notes provide detailed evidence references without placing code-level material in this client document.
