# Fleetbase

## How a Business Uses Fleetbase Every Day

**A simple client guide to the application's modules, daily workflows, and business benefits**

Based on the repository and installed implementation reviewed on **15 December 2026**.

### The business story

Northstar Distribution buys grocery products, stores them in two warehouses, supplies shops and offices, and runs a small online shop. Its team uses Fleetbase to organize stock, orders, deliveries, vehicle upkeep, and customer billing.

This guide follows that fictional company through an ordinary working day. Each scenario explains the business need, what staff do, what the application records, and why it helps.

**Scope:** the scenarios use implemented features. Where a feature needs service setup or a person must move information between modules, that is stated. Northstar's names, quantities, and events are examples, not actual customer records or measured results.

<!-- page -->

## 1. What Can a Business Do with Fleetbase?

Fleetbase is a shared workspace for businesses that store goods, sell products, or arrange deliveries. It helps teams keep a record of what needs to happen, who is responsible, and what has been completed.

For example, a distributor can record a supplier receipt, prepare a customer shipment, assign a delivery driver, and review related billing. The individual modules support different parts of that work.

| Module or area | What the business can do |
| --- | --- |
| **Fleet-Ops: deliveries and fleet** | Create delivery jobs; manage customers, addresses, drivers, vehicles, routes, schedules, delivery charges, progress, and completion evidence. Record inspections, repairs, fuel, and supported vehicle-device information. |
| **Pallet: warehouse and stock** | Manage warehouses, storage locations, products, suppliers, purchasing, receipts, stock holds, picking, fulfillment, transfers, stock counts, and movement history. |
| **Storefront: stores and sales** | Manage store products, prices, variants, categories, customers, promotions, store networks, stock settings, and orders. Create associated delivery work from captured store orders. |
| **Ledger: finance** | Manage invoices, payment records, supported refunds, internal balances, financial accounts, and reports. |
| **Customer Portal** | Give linked customers a separate place to request deliveries, review orders and invoices, find documents, reuse addresses, and raise support queries. |
| **IAM: staff access** | Create users and groups, assign roles, and control who can view information or perform actions. |
| **Dashboards and shared tools** | Review summaries, search records, use reports, and keep supported discussions and attachments with the work. |
| **Developers and Extensions** | Manage permitted connections to other software and compatible application additions. Each actual business connection needs setup or development. |
| **Routing support: Valhalla and VROOM** | Support route calculation and delivery planning when the required route services are configured. |
| **AI assistance** | Ask supported operational questions and review proposed actions, including supported delivery-order drafts. This is an implemented pilot requiring setup. |

**Important distinction:** a warehouse order, a delivery job, and an invoice are different records. They do not all appear automatically when someone creates just one of them.

<!-- page -->

## 2. Meet Northstar and Its Team

Northstar Distribution has warehouses in **Bengaluru** and **Mysuru**, eight vans, ten drivers, and an online shop. Two example customers are **FreshMart Stores**, a grocery retailer, and **Sunrise Offices**, which buys pantry supplies.

| Person | Daily responsibility | Main area used |
| --- | --- | --- |
| Anika, operations manager | Review workload, exceptions, and business activity. | Dashboards and reports |
| Ravi, warehouse supervisor | Receive goods, check stock, organize picking, and confirm supply. | Pallet |
| Meera, dispatcher | Prepare delivery jobs, assign resources, and follow progress. | Fleet-Ops |
| Arun, driver | Carry out assigned deliveries and provide the required updates and evidence through the configured driver process. | Fleet-Ops delivery process |
| Priya, store operator | Maintain products, take shop orders, and organize preparation. | Storefront |
| Daniel, finance officer | Review invoices, record confirmed payments, and follow up unpaid amounts. | Ledger |

### Before daily work begins

1. The administrator creates the organization and individual staff accounts, then assigns suitable access.
2. The team adds customers, addresses, suppliers, drivers, vehicles, and warehouses.
3. Ravi sets up warehouse products and opening stock or supplier receipts. Priya sets up the store's products and stock settings separately.
4. Meera configures delivery types, required stages, service coverage, and relevant charges. Daniel reviews billing settings.
5. The administrator configures the services Northstar needs, such as maps, messaging, payments, and driver/customer access.

### A typical working day

**Morning:** receive supplier goods, review customer requests, check vehicles, and assign work.

**During the day:** pick products, confirm warehouse supply, prepare store orders, carry out deliveries, and handle queries.

**End of day:** review incomplete work, stock differences, maintenance needs, invoices, and payments.

The following scenarios show how those activities work in practice.

<!-- page -->

## 3. Scenario: Receive Goods from a Supplier

**Business need:** Northstar has ordered 100 rice packs. The supplier delivers 60 first and the remaining 40 later.

**People and module:** Ravi and the receiving team use **Pallet**.

### Step by step

1. **Find the supplier and product.** Ravi selects the supplier and the rice product, creating the records first if needed.
2. **Record the purchase order.** He enters 100 packs and selects the Bengaluru receiving warehouse.
3. **Check the physical delivery.** The team counts the packs that actually arrive.
4. **Record the first receipt.** Ravi opens the purchase order, selects **Receive Goods**, and enters 60 packs. He adds the applicable storage location, batch, or expiry details.
5. **Confirm the receipt.** Pallet increases stock by 60 and records the stock movement. Ordering 100 did not make 100 appear as received stock.
6. **Receive the balance later.** When the other 40 arrive, Ravi records a further receipt against the order.
7. **Review the position.** He checks received quantities and the updated warehouse stock.

| Event | Received in this step | Warehouse stock in this example |
| --- | --- | --- |
| Purchase order entered | 0 | 0 |
| First delivery received | 60 | 60 |
| Remaining delivery received | 40 | 100 |

The example assumes no other stock movements and uses one rice pack as one stock unit.

### What the business gains

- Staff can distinguish goods ordered from goods actually received.
- Partial deliveries can be recorded without pretending the whole order arrived.
- The team can find where goods were stored and review the recorded batch or expiry information.
- Stock movement history gives staff a starting point when investigating a quantity difference.

**Handoff to finance:** this receipt does not automatically create the supplier's accounting entries in Ledger. Finance handles that separate requirement through its agreed process.

<!-- page -->

## 4. Scenario: Supply Products to a Wholesale Customer

**Business need:** FreshMart requests twelve rice packs from the Bengaluru warehouse.

**People and module:** Ravi and the picking team use **Pallet**. Meera handles the separate delivery job.

### Step by step

1. **Create the warehouse request.** Ravi creates a Pallet sales order for FreshMart, selects Bengaluru, and adds twelve packs.
2. **Check availability.** He reviews physical stock, existing holds, and available quantity.
3. **Prepare picking work if needed.** The team can create a pick list linked to the sales order. For a group of orders, Ravi can attach lists to a picking wave and release it to allocate available stock.
4. **Collect the goods.** The picker follows the picking screen and confirms the required product, bin, or lot where applicable. A shortage can be recorded if fewer packs are found.
5. **Finish the picking record.** The picker completes the required lines and the pick list.
6. **Confirm supply.** Ravi uses **Fulfill Order**, selects the relevant stock, and confirms twelve packs supplied. Pallet deducts the confirmed quantity and records the movement.
7. **Arrange transport separately.** Ravi gives Meera the customer, delivery address, quantity, and reference. Meera creates the Fleet-Ops delivery job.

### Understanding the stock figures

| Position | On hand | Held for this order | Available |
| --- | --- | --- | --- |
| Before a hold | 100 | 0 | 100 |
| After reserving twelve packs | 100 | 12 | 88 |
| After correctly fulfilling those twelve reserved packs | 88 | 0 | 88 |

This assumes no other holds or movements. A hold changes availability; fulfillment records the stock leaving supply.

### What the business gains

Staff can see stock already promised to customers, assign picking work, record shortages, and confirm actual quantities supplied. Picking completion and fulfillment are separate actions: completing a pick list alone does not deduct the sales-order stock.

**Current handoff:** Pallet does not automatically create the delivery job or customer goods invoice. Dispatch and finance complete those separate steps.

<!-- page -->

## 5. Scenario: Deliver Goods to the Customer

**Business need:** FreshMart needs its twelve packs delivered, and Meera needs a clear record of the driver's work.

**People and module:** Meera and Arun use the **Fleet-Ops** delivery process.

### Step by step

1. **Create the delivery job.** Meera selects FreshMart, the Bengaluru pickup, the receiving address, the goods, and any special instructions.
2. **Choose timing and requirements.** She records the schedule and uses the order type with the required activity stages and completion evidence.
3. **Assign the work.** She selects Arun and an available van. For several jobs, she can review allocations and routes in the planning workbench before committing the plan.
4. **Dispatch the job.** The assignment is released through the configured process. Delivery to a driver's device needs the relevant driver channel and communication setup.
5. **Record collection and progress.** Arun, or an authorized operator, records the applicable stages as the work is carried out.
6. **Follow the delivery.** Meera reviews the order history. Location updates are available when a working location source and live services supply them.
7. **Record completion evidence.** The configured flow can require supported photos, signatures, or scans.
8. **Complete and review.** The final activity and evidence remain associated with the delivery. Staff can review what happened if FreshMart asks about it later.

### When the day changes

If Arun becomes unavailable before dispatch, Meera changes the assignment. If FreshMart cannot receive the goods, staff use the allowed rescheduling, cancellation, or activity process. The application's settings determine the permitted stages.

### What the business gains

There is one delivery record showing the request, responsible driver, progress, and completion evidence. The service team can use that record when answering a customer instead of reconstructing the job from phone calls.

**Practical limit:** driver records alone do not provide live tracking. Local checks have recorded live-update and map-setting errors; those services need attention before demonstrating a complete live-tracking journey. The mobile driver app is a separate project from this checkout.

<!-- page -->

## 6. Scenario: Take a Shop or Telephone Order

**Business need:** Sunrise Offices phones Northstar to buy pantry supplies for delivery.

**People and modules:** Priya uses **Storefront**; Meera coordinates the related **Fleet-Ops** work.

### Step by step

1. **Maintain the product list.** Priya keeps shop products, prices, categories, variants, and stock settings up to date.
2. **Select the customer and products.** She creates a console order for Sunrise and adds the requested quantities.
3. **Choose pickup or delivery.** For delivery, she selects the address and obtains an applicable configured delivery quote.
4. **Check the total.** Storefront calculates supported totals and evaluates eligible promotions. Priya reviews them before placing the order.
5. **Place the order.** Console entry uses the implemented cash-style checkout process and records the selected paid or unpaid state. Recording a paid state is not itself a bank transfer.
6. **Prepare the goods.** Staff accept the order and use the preparation and ready stages.
7. **Coordinate the delivery.** The captured Storefront order creates related Fleet-Ops order records. Dispatch follows the store's settings; automatic dispatch applies only when configured.
8. **Finish the handover.** The team completes the relevant delivery or customer-pickup stages.

### Other store features Northstar can use

Priya can maintain promotional codes, customer segments, campaigns, and redemption records. A business operating several stores can manage a store network. Campaign delivery and customer-facing shopping channels require suitable setup.

### What the business gains

Staff use the shop's product and pricing information when taking a telephone order. The Storefront-to-delivery connection reduces the need to type the delivery request again.

**Stock boundary:** Storefront has its own inventory process. It does not automatically reserve or deduct Pallet stock in this installation. Northstar must agree which system controls shop availability and carry out any required warehouse update separately.

**Customer channel:** the separately maintained shopping app is not included as an app project in this checkout. An installed Storefront module does not mean a branded customer app has already been published.

<!-- page -->

## 7. Scenario: Move Stock and Check a Difference

**Business need:** Mysuru needs twenty rice packs, and the Bengaluru team later finds a one-pack difference during a count.

**People and module:** Ravi and both warehouse teams use **Pallet**.

### A. Move stock between warehouses

1. Ravi creates a stock transfer for twenty packs from Bengaluru to Mysuru.
2. An authorized user approves the transfer through the permitted process.
3. The Bengaluru team ships it. Pallet deducts the shipped quantity from the source warehouse.
4. Staff arrange and carry out the physical transport. Any Fleet-Ops delivery is managed separately.
5. The Mysuru team receives the transfer. Pallet increases destination stock for the receipt.
6. Ravi reviews the transfer and movement history.

### B. Check the remaining stock

1. Ravi creates and starts a cycle count for the selected stock.
2. Staff count the physical packs and record what they find. The normal blind-count view hides the expected balance.
3. The team completes the count. An authorized reviewer checks the difference; any supervisor reveal of expected quantities is recorded.
4. The reviewer approves the count. The supported quantity adjustment and its operational history are recorded.

### Following the earlier warehouse example

| Event | Bengaluru | Mysuru |
| --- | --- | --- |
| After receiving 100 and fulfilling 12 | 88 | 0 |
| After shipping twenty to Mysuru | 68 | 0; twenty are still in transfer |
| After Mysuru receives twenty | 68 | 20 |
| After approving a count that finds 67 in Bengaluru | 67 | 20 |

### What the business gains

Each location has a clearer stock position. Staff can distinguish shipment from receipt, and a count correction leaves a record instead of silently replacing a spreadsheet number. The figures assume no other movements and do not include the separate shop-order example.

<!-- page -->

## 8. Scenario: Deal with a Vehicle Problem

**Business need:** a morning inspection finds a problem with one of Northstar's vans.

**People and module:** the driver, supervisor, and maintenance team use **Fleet-Ops**.

### Step by step

1. **Prepare the checklist.** The supervisor creates an inspection form for the checks Northstar requires.
2. **Record the inspection.** Staff enter the inspection answers and applicable evidence for the van.
3. **Review the failed item.** The supervisor examines the submission and uses the available action to create an issue or repair work order.
4. **Assign the repair.** The responsible person or service vendor receives the work through the supported work-order process.
5. **Adjust delivery assignments.** Meera reviews availability and assigns affected work to another resource where appropriate.
6. **Record the repair.** The team records maintenance activity, relevant parts and costs, and the completed work.
7. **Review future servicing.** The supervisor uses the supported calendar, distance, or engine-hour schedules and reminders.

### Related operating records

Northstar can maintain vehicle and trailer records, equipment associations, fuel reports, and service vendors. Supported fuel or vehicle-data connections can supply additional transactions, readings, and positions after setup.

The business can review a van's maintenance history when deciding whether to repair it again or take it out of service. The application records the information; managers make that decision.

### What the business gains

- Inspection findings become recorded work that a supervisor can follow up.
- Vehicle upkeep is easier to review across the fleet.
- Repair and operating records are less dependent on individual staff remembering past events.
- Planned maintenance can help the team organize servicing around delivery commitments.

**Operating responsibility:** a failed inspection does not imply automatic dispatch blocking or automatic replacement-vehicle assignment. Staff review the problem and make the necessary changes. Connected devices and outside service providers must also be configured before their data appears.

<!-- page -->

## 9. Scenario: Bill a Customer and Handle a Query

### A. Review an invoice and record payment

**Business need:** Northstar needs to bill FreshMart for a priced delivery service.

**Person and module:** Daniel uses **Ledger**.

1. Daniel checks for the draft invoice created by the implemented delivery-pricing connection. If the relevant pricing record is absent, he must not assume an invoice was generated. Ledger also supports direct invoice creation.
2. He reviews the customer, amount, due date, and invoice details.
3. He sends the invoice using the configured process.
4. FreshMart pays through a configured supported method, or Daniel verifies a payment received outside the application.
5. The team records or confirms the payment through the supported process, updating the remaining invoice balance.
6. Daniel reviews unpaid and overdue invoices and uses supported refund actions when needed.

**Benefit:** finance has a clearer record of what is billed, paid, or still outstanding. Storefront also has an implemented connection for recording qualifying sales in Ledger, but a sales entry alone is not proof that funds reached a bank account.

### B. Give the customer a place to find information

**Business need:** FreshMart wants to review its delivery, find an invoice, and ask a question.

**Customer area:** **Customer Portal**, using a correctly linked customer account.

1. FreshMart's contact signs into the separate customer workspace.
2. They review their permitted delivery orders and linked invoice information.
3. They use available documents and saved addresses, or submit a new delivery request through the supported process.
4. They open a support issue and add comments when something needs attention.
5. The service team reviews the query and related information.

**Benefit:** customers can handle routine lookups and requests without asking staff to re-enter everything. Customer lookup issues were recorded in local checks; a correctly configured customer login journey still needs validation.

**Warehouse boundary:** Pallet receipts and fulfillment do not automatically create goods invoices or inventory accounting in Ledger. Finance handles those separately.

<!-- page -->

## 10. Scenario: Review the Day and Control Access

**Business need:** Anika wants to know what still needs attention before the team leaves.

### Step by step

1. **Review delivery work.** She examines orders, assignments, progress, and jobs that remain incomplete.
2. **Review warehouse work.** Ravi checks receipts, outstanding fulfillment, reservations, transfers, low stock, and expiring or expired stock.
3. **Review store activity.** Priya checks store orders, sales trends, products, and attention items.
4. **Review finance.** Daniel checks invoices, remaining balances, payments, and the available financial reports.
5. **Investigate exceptions.** Staff inspect the relevant activity, stock movements, documents, or supported discussions.
6. **Decide the next action.** The team arranges follow-up deliveries, purchasing, count reviews, customer contact, or repair work. The manager makes these decisions; reviewing a dashboard does not automatically carry them out.

### Keep the right people in control

The administrator uses IAM to assign access by responsibility. For example, dispatchers manage deliveries, warehouse operators manage stock, and finance staff manage billing. A reviewer can receive Pallet read-only access.

Pallet enforces action permissions even where a restricted button remains visible. Staff accounts and permissions help the business control who is allowed to change records.

### Other implemented tools

| Tool | A practical, bounded use |
| --- | --- |
| Reports and exports | Prepare supported operational information for management review. |
| Comments, chat, files, and notifications | Keep supported discussions and evidence with the work; message delivery needs configured services. |
| AI pilot | With a provider configured, ask supported questions or review a supported delivery-order draft before applying it. It does not run every module automatically. |
| Developers area | Manage access and event connections for other software. A particular business integration must actually be configured or built. |
| Extensions area | Review and manage compatible additions, subject to external access and compatibility. |

**Business benefit:** managers can review several parts of the operation in one wider workspace and give follow-up work to the responsible team.

<!-- page -->

## 11. How the Work Connects and Why It Helps

### The connections that matter in daily work

| Activity | What already happens | What staff still handle |
| --- | --- | --- |
| Receive warehouse goods | Pallet increases stock for confirmed receipts and records movements. | Physical checks and separate supplier accounting. |
| Fulfill a warehouse sales order | Pallet deducts confirmed stock and records supply. | Separate delivery creation and goods billing. |
| Capture a Storefront order | Storefront uses its own stock process and creates related Fleet-Ops order records. | Preparation and dispatch according to settings; any separate Pallet update. |
| Price a qualifying delivery | The implemented connection can create a Ledger draft invoice. | Review, sending, payment confirmation, and exception follow-up. |
| Record a qualifying store sale | Ledger can create a sales entry using the recorded order total. | Confirm actual payment and review exceptions. |
| Give a linked customer portal access | The customer can access permitted order, billing, document, and support functions. | Account setup and a validated customer journey. |

### Business benefits in simple terms

| Daily difficulty | How Fleetbase can help |
| --- | --- |
| Retyping customer and delivery information | Reuse shared records and the implemented Storefront-to-delivery connection. |
| Asking several people for an update | Review order progress, assigned people, and available supporting records. |
| Promising stock already set aside | Separate on-hand, held, and available quantities. |
| Losing the reason for a stock difference | Review receipts, fulfillment, transfers, counts, and movement history. |
| Searching for delivery evidence | Find the proof associated with the delivery process. |
| Forgetting repairs or unpaid invoices | Review maintenance work and outstanding billing in their respective modules. |
| Unclear responsibility | Assign work and control actions through staff roles and permissions. |

These are practical benefits the implementation can support. Actual time or cost savings depend on staff adoption, accurate records, configured services, and how Northstar handles the remaining manual steps. No measured savings are claimed.

<!-- page -->

## 12. What to Explain Clearly to the Client

### A straightforward way to present the application

“Fleetbase helps our teams organize stock, store orders, deliveries, and billing in one shared platform. The warehouse records the goods we have and supply. Dispatch records the delivery work. Finance records what customers owe and what has been paid. Staff can follow the work and review exceptions using the relevant module.”

### Demonstration order

1. Introduce Northstar and the staff responsibilities.
2. Show a supplier receipt and the resulting stock balance.
3. Explain a customer warehouse order, picking, and fulfillment.
4. Show the separate delivery job, driver assignment, and progress record.
5. Explain how a Storefront order creates related delivery work.
6. Show invoice review, payment recording, and management follow-up.

Use this as a presentation sequence. It is not a claim that all six activities happen automatically from one action.

### Important boundaries of the current application

- **Pallet and Storefront stock are separate.** Product-link and stock tools exist, but the current store checkout does not automatically use Pallet stock.
- **Pallet handoffs remain manual.** Warehouse fulfillment does not automatically create delivery jobs, goods invoices, or inventory accounting entries.
- **External services need setup.** Live positions, maps, routing, message delivery, online payment collection, and driver/customer channels need suitable configuration and validation.
- **Some local service issues exist.** Earlier read-only checks recorded problems with live updates, map settings, and customer lookup. Feature implementation does not mean those full journeys are ready for a live demonstration.
- **Mobile apps are separate projects.** This checkout does not establish that a branded driver, shopping, or passenger app has been built, published, or tested on devices.
- **AI has a limited supported scope.** The implemented pilot does not establish autonomous operation across the whole business.

### Basis of this guide

The guide is grounded in the repository review, installed module source, key business actions, module connections, permissions, and available validation evidence. Important warehouse, store-checkout, and billing behavior was rechecked for this edition. No fictional business data was inserted and no business transactions were performed to create the guide.

It describes implemented capabilities and practical usage; it does not include roadmap promises. Detailed source references are available in the companion Repository Review Notes.
