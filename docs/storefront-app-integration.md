# Storefront customer app integration

## Repository analysis — 16 December 2026

The existing system consists of the Fleetbase 0.8.3 Ember management console, Laravel API, MySQL, Redis, queue/scheduler, SocketCluster, Pallet integration and Navigator companion. The installed commerce backend is `fleetbase/storefront-api` 0.5.0; Fleet-Ops is 0.7.3 and core-api is 2.0.5. Preserve these locked dependencies, service ports and data volumes.

The existing Storefront management module at `http://localhost:4200/storefront` is not a customer shopping application. The official `fleetbase/storefront-app` is a separate React Native app with a web build. The selected source release is v0.1.6, commit `e64cd4cbe3fc400e5b8ffca23e85a153cb5eac94`, to be verified against this installation.

The installed Storefront API already provides store/network keys, public catalog queries, server-priced carts, customer password/code login, checkout initialization/capture, promotions/inventory handling and creation of normal Fleet-Ops orders. Reuse those controllers and models. Do not create an unrelated shop database or a second order/authentication system.

At analysis time, only one store existed: **Asterline Essentials**, owned by **Asterline Couriers**, with one published but uncategorized product and an existing Storefront key. It was offline with no StoreLocation or online gateway. After the user delegated the checkout choice, cash on pickup was selected for this local installation.

## Required integration changes

1. Add the official shopping app as a pinned companion submodule, separate from the Ember and Navigator dependencies. Run its web build on a new local port, leaving existing URLs intact.
2. Configure it with the existing store key and instance API/socket services. A store key is a public storefront credential; an organization API key must not be shipped in the browser or native bundle. Add a narrow customer-facing bridge only for the core resources the shopping SDK needs, with customer ownership and tenant validation.
3. Reuse Storefront's customer token and authentication controllers. Expose the existing email/password sign-in through an official screen override, retaining the default phone-code flow for installations with SMS configured.
4. Reuse official catalog/product/cart screens. Adapt checkout only as required by the selected payment method through the app's screen-extension mechanism and existing checkout APIs; preserve online payment screens for configured providers.
5. Connect checkout to the existing Fleet-Ops order lifecycle and Storefront management views. Preserve product prices, stock and tenant data, and verify that retries cannot create duplicate orders.
6. Validate catalog/cart/checkout/ownership through real API tests and a browser shopping flow using disposable test data. Recheck the existing console and Navigator. Document native build/service prerequisites and any compatibility limits.

## Implemented architecture

The pinned official app lives in `apps/storefront` as a submodule. Its source and lockfile are unchanged. Docker builds the official web application separately; it does not rebuild the Ember console or Navigator. Build-owned customizations are under `integrations/storefront/brand` and use the official screen extension mechanism:

- `auth.login` exposes the existing email/password endpoint and converts its response to the official Customer SDK object. Phone verification remains available.
- `auth.createAccount` exposes existing email-code registration, retaining the API's validation, expiration, attempt counting and token issuance. Name, email and a phone with country code are collected. The standard phone registration remains available.
- `cart` retains the official cart and its availability/minimum-order checks, routing cash checkout to the `checkout` extension. Upstream v0.1.6 otherwise sends every non-QPay/PayPal method directly to Stripe.
- `checkout` uses the official checkout layout and SDK initialize/capture calls for cash orders. It retains a pending checkout token for confirmation retries and uses the backend's existing atomic capture lock and idempotent order lookup. Stripe/QPay use their standard screens when selected and configured.

The server continues to price carts, validate products/inventory, calculate promotions and create normal Fleet-Ops orders. The order carries the existing customer, company, store metadata, pickup place, transaction and items. Cash is recorded as due, not as a successful online charge. Dispatchers continue to manage and assign orders through the existing console.

`StorefrontAppServiceProvider` registers a narrow bridge using the installed controllers. `StorefrontAppSession` extends the installed Storefront middleware and validates `Customer-Token` against the token's real user, contact, company and expiry. It also checks ownership of customer carts and checkouts. The API query-cache scope includes the validated customer identity, since customers of one store share its public key. Request-local attributes activate ownership scopes only for bridge requests and are removed afterward; console/operator routes retain their current scopes.

| Browser/native API path | Existing backend capability |
| --- | --- |
| `/api/storefront/v1/about`, `/categories`, `/products`, `/locations` | Public Storefront catalog using the existing store key |
| `/api/storefront/v1/carts/*` | Existing server-priced cart |
| `/api/storefront/v1/customers/*` | Existing customer login, verification, profile and order history |
| `/api/storefront/v1/checkouts/before`, `/capture` | Existing checkout and Fleet-Ops order creation |
| `/api/v1/orders`, `/orders/{id}` and tracker/ETA/distance | Customer bridge to existing Fleet-Ops read controllers, scoped to this customer's store orders |
| `/api/v1/places` | Customer bridge to existing address CRUD, forcing the contact owner and tenant |
| `/api/v1/tracking-statuses` | Tracking for the customer's own orders |

Nginx maps `/api/v1` to the separate backend prefix `/storefront-app/v1`. It never proxies the general organization API through that path. Arbitrary order creation/update and driver management are not bridge routes. Only the existing public `store_...` key is included in client configuration; no organization API key is exposed. Customer authentication uses the existing token header, with browser cookies excluded from the proxy. Socket traffic uses the same existing SocketCluster service.

## Local installation and URLs

| Application | URL |
| --- | --- |
| Customer shopping app | http://localhost:8085 |
| Storefront management console | http://localhost:4200/storefront |
| Driver Navigator | http://localhost:8080 |
| API | http://localhost:8000 |
| Local verification email inbox | http://localhost:8025 |

Port 8085 was selected because another existing local application uses 8082. The shopping container listens on 8082 internally. The published address is localhost only by default.

Asterline Essentials (`store_vvdbbtlt0g`) is online locally, with cash/pickup enabled and ASTERLINE HUB (`place_2o19csti5b`) attached as StoreLocation `store_location_ycby9uxjiw`. Its published product is assigned to the new **Shop products** category so the official catalog can display it. Existing prices, stock, published status, orders and credentials were preserved. No new gateway credentials or automatic driver dispatch settings were added.

The explicit, idempotent local setup helper is `scripts/storefront-app/configure-local-store.php`. It refuses to run outside `APP_ENV=local`, resolves the pickup place within the store's company, saves previous settings before changing them, and is never run automatically by container startup or migrations:

```powershell
docker cp scripts/storefront-app/configure-local-store.php fleetbase-application-1:/tmp/configure-local-store.php
docker compose exec -T application php /tmp/configure-local-store.php store_vvdbbtlt0g place_2o19csti5b
docker cp fleetbase-application-1:/tmp/storefront-app.public.env .storefront-app.env
```

The original settings were copied out of the container to `D:/Fleetbase/.fleetbase-local/artifacts/storefront-asterline-before.json`. The file records the previous online flag/options and the original product/category and location references. Reversing the local store setup means restoring those recorded values, removing only the added StoreLocation/category after checking references, and putting the store offline again if desired. Do not remove the existing hub or product.

The ignored `.storefront-app.env` is already configured with the existing store key. `.storefront-app.env.example` documents its public configuration. Changing the key or checkout settings requires recreating the frontend container, not recompiling the JavaScript bundle. Clear that origin's site data when switching to a different store to avoid retaining another store's cart/session.

The API image layers onto the existing `fleetbase-api:navigator` image, preserving its Pallet and Navigator integrations and locked Composer dependencies. Set `STOREFRONT_API_BASE_IMAGE` to another installation's current customized API image if needed. Build that base image first; see the existing Navigator setup guide. No database migration, Composer update or console rebuild is required for this integration.

```powershell
git submodule update --init apps/storefront
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml -f docker-compose.navigator.yml -f docker-compose.storefront-app.yml build application storefront-app
docker compose -f docker-compose.yml -f docker-compose.override.yml -f docker-compose.pallet.yml -f docker-compose.navigator.yml -f docker-compose.storefront-app.yml up -d --no-deps application queue scheduler storefront-app
docker compose exec -T httpd nginx -s reload
```

This checkout's ignored root `.env` now includes the shopping overlay last in `COMPOSE_FILE`, so ordinary `docker compose` commands retain it. Keep that ordering when combining overlays. After replacing the API container, reload `httpd` to refresh its upstream address. If `httpd` or `socket` itself is replaced, restart both frontend companions so their Nginx upstreams refresh too.

To use the shop: browse a product, add it to the cart, select checkout, sign in or create a customer account, choose pickup and place the order. For a new account on this local installation, read the email verification code in Mailpit. Existing customer credentials also work. Driver/dispatcher accounts are not substituted for customer tokens by the integration. The resulting order and payment-due state appear in the existing Storefront/Fleet-Ops views under Asterline Couriers. Pickup orders do not need a driver assignment.

## Other checkout methods and native builds

Cash pickup is the verified local path. Delivery additionally needs a saved customer address, a valid store origin and the instance's configured Fleet-Ops delivery service/rate/quote capability. The UI waits for an actual service quote; it does not invent a delivery fee or bypass unavailable quotes. To use online payment, configure a real supported gateway in Storefront and set `STOREFRONT_APP_CHECKOUT=stripe` or `qpay` before recreating the frontend. No live online charge or delivery-provider setup was tested here.

Email is currently intercepted by Mailpit. A deployed installation needs working outbound mail for email verification, or working SMS for the retained phone flows. Native background notifications need the installation's APNs/FCM configuration. Public hosting needs an accessible API/socket origin and TLS; the current localhost URLs are for development.

The official Android/iOS projects remain available in the submodule. For a native client build, copy the files from `integrations/storefront/brand` into `apps/storefront/brand`, then run the official `yarn brand:link` and install/build instructions in that app. These are build-owned files; do not edit the upstream screen/navigation source. Set `FLEETBASE_HOST` in its ignored `.env` to the shopping proxy's reachable `/api` origin and set both `FLEETBASE_KEY` and `STOREFRONT_KEY` to the existing public store key. For Android's standard emulator that origin is typically `http://10.0.2.2:8085/api`; a physical device needs a reachable host and deliberate bind/firewall configuration. Never replace the store key with a privileged organization API key. Set `PAYMENT_GATEWAY=cash`, `PRIORITIZE_PICKUP=true` and the socket hostname/port/secure/path for the same proxy. Native builds require the official SDK/toolchain and signing credentials and were not compiled or published in this Windows integration.

## Verification and existing limitations

- Host API regression suite: **68 tests, 3,421 assertions passed**, including the existing Pallet and Navigator tests. Shopping tests cover store-key catalog isolation, customer-specific query cache keys, server prices, existing password login, cash pickup order links, repeated capture returning the same order, foreign/expired tokens, cart/checkout/address ownership, forged owners, restricted bridge routes and request-scope cleanup.
- Official app build checks: **5 selected Jest suites, 28 tests passed**; production web bundle built successfully. These exercise checkout retries, checkout requirements, sessions, auth redirects and cart display. The pinned upstream build emits React Native Web/React 19 legacy-export warnings and bundle-size warnings; they did not cause errors in the exercised flows.
- Real Chromium shopping test: product detail, add to cart, existing password sign-in, cash checkout, order-placed screen/receipt and order history passed with no JavaScript or shopping API errors. A separate browser test verified email registration and its customer session using Mailpit. Database checks confirmed the browser orders' actual Fleet-Ops tenant/customer/store/pickup links with normal foreign keys enabled.
- Asterline catalog and Navigator welcome page passed the deployed browser check. Six existing console modules still load at their original routes with no browser JavaScript errors. Their API error fingerprints match the pre-integration baseline: `/int/v1/socket/token` 404, `/customer-portal/int/v1/account` 404 and `/int/v1/customers` 500. Those pre-existing issues are outside this shopping integration.
- All shopping fixtures, test orders, test customers/tokens and test tenant records are removed after verification. No real Asterline order was placed by the tests.

The API test fixtures transact both the core and commerce databases, which use separate PDO connections. Their cross-schema foreign keys cannot see the other connection's uncommitted fixtures. The test disables FK checks only on that test's commerce connection and restores them afterward; both connections roll back. The committed browser fixture verifies actual cross-schema writes with normal FK enforcement. Production database settings are unchanged.

Tests live in `api/tests/Feature/StorefrontAppIntegrationTest.php` and `tests/storefront-app`. Run the feature suite with the repository's PHP development dependencies/bootstrap. Browser scripts expect Playwright/Chromium and a private fixture JSON generated by `browser-fixture.php`; never commit that file because it contains disposable credentials. `STOREFRONT_APP_URL` selects a separate test frontend for the shopping and registration scripts. Cleanup requires the exact generated fixture and checks its company identity before deleting only that tenant's data. Artifacts from this verification are under `D:/Fleetbase/.fleetbase-local/artifacts/storefront-*`.
