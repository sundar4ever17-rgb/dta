const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || '/qa/node_modules/playwright-core');
const { guardOriginalServices } = require('../upgrade/isolated-browser.cjs');
const consoleUrl = process.env.FLEETBASE_CONSOLE_URL || 'http://localhost:4200';
const apiUrl = process.env.FLEETBASE_API_URL || 'http://localhost:8000';

(async () => {
    const browser = await chromium.launch({
        executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium',
        headless: true,
        args: ['--no-sandbox', '--host-resolver-rules=MAP localhost host.docker.internal'],
    });
    try {
        const context = await browser.newContext({
            storageState: process.env.FLEETBASE_STORAGE_STATE || '/artifacts/logistics-auth.json',
            viewport: { width: 1440, height: 1000 },
        });
        const page = await context.newPage();
        await guardOriginalServices(context);
        if (process.env.FLEETBASE_API_UPSTREAM) {
            await page.route('http://localhost:8000/**', async route => {
                const original = new URL(route.request().url());
                const response = await route.fetch({
                    url: process.env.FLEETBASE_API_UPSTREAM + original.pathname + original.search,
                });
                await route.fulfill({ response });
            });
        }
        const errors = [];
        const failedApi = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', response => {
            if (response.url().startsWith(apiUrl + '/') && response.status() >= 400) {
                failedApi.push({ status: response.status(), url: response.url() });
            }
        });
        const routes = process.env.PALLET_BASELINE ? [
            '/fleet-ops', '/storefront', '/ledger', '/iam', '/developers', '/customer-portal',
        ] : [
            '/pallet', '/pallet/catalog/products', '/pallet/catalog/suppliers',
            '/pallet/facilities/warehouses', '/pallet/facilities/locations', '/pallet/facilities/zones',
            '/pallet/inventory', '/pallet/inventory/batches', '/pallet/inventory/adjustments',
            '/pallet/inventory/low-stock', '/pallet/inventory/expired-stock',
            '/pallet/orders/purchase-orders', '/pallet/orders/sales-orders',
            '/pallet/operations/transfers', '/pallet/operations/cycle-counts',
            '/pallet/operations/pick-lists', '/pallet/operations/waves', '/pallet/operations/reservations',
            '/pallet/analytics/audits', '/pallet/analytics/reports',
            '/pallet/catalog/products/new', '/pallet/facilities/warehouses/new',
            '/pallet/inventory/new', '/pallet/orders/purchase-orders/new', '/pallet/orders/sales-orders/new',
            '/fleet-ops', '/storefront', '/ledger', '/iam', '/developers', '/customer-portal',
        ];
        const results = [];
        for (const route of routes) {
            const response = await page.goto(consoleUrl + route, { waitUntil: 'networkidle', timeout: 60000 });
            if (route === '/customer-portal') {
                await page.waitForURL('**/customer-portal/auth/login', { timeout: 30000 });
            }
            await page.waitForTimeout(600);
            const text = await page.locator('body').innerText();
            assert.equal(response.status(), 200, route);
            assert.ok(text.trim().length > 0, 'The page must render content for ' + route);
            if (route !== '/customer-portal') {
                assert.ok(!page.url().includes('/auth'), 'Authenticated storage state is required for ' + route);
            } else {
                assert.ok(page.url().endsWith('/customer-portal/auth/login'), 'Customer Portal has its own customer login');
            }
            assert.ok(!text.includes('Page not found'), route);
            results.push({ route, title: await page.title(), text: text.slice(0, 250) });
            console.log('Checked ' + route + ' -> ' + page.url());
            if (route === '/pallet') {
                await page.screenshot({ path: '/artifacts/pallet-dashboard.png', fullPage: true });
            }
        }
        const report = { results, errors, failedApi };
        const reportPath = process.env.PALLET_BASELINE ? '/artifacts/pallet-browser-baseline.json' : '/artifacts/pallet-browser-smoke.json';
        fs.writeFileSync(reportPath, JSON.stringify(report, null, 2));
        const fingerprint = failure => failure.status + ' ' + new URL(failure.url).pathname;
        const knownFailures = process.env.FLEETBASE_BASELINE_REPORT
            ? new Set(JSON.parse(fs.readFileSync(process.env.FLEETBASE_BASELINE_REPORT)).failedApi.map(fingerprint))
            : new Set();
        const newFailures = failedApi.filter(failure => !knownFailures.has(fingerprint(failure)));
        console.log(JSON.stringify({
            routesChecked: results.length, errors,
            apiFailures: [...new Set(failedApi.map(fingerprint))],
            newApiFailures: [...new Set(newFailures.map(fingerprint))], reportPath,
        }, null, 2));
        assert.deepEqual(errors, [], 'Browser JavaScript errors');
        if (!process.env.PALLET_BASELINE) {
            assert.deepEqual(newFailures, [], 'New local API failures compared with baseline');
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
