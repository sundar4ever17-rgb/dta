const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('/qa/node_modules/playwright-core');
const { guardOriginalServices } = require('../upgrade/isolated-browser.cjs');

(async () => {
    const browser = await chromium.launch({ executablePath: '/usr/bin/chromium', headless: true,
        args: ['--no-sandbox', '--host-resolver-rules=MAP localhost host.docker.internal'] });
    let page;
    const errors = [];
    const failedApi = [];
    const fixture = JSON.parse(fs.readFileSync('/artifacts/storefront-browser-fixture.json', 'utf8'));
    try {
        const context = await browser.newContext({ viewport: { width: 430, height: 932 }, locale: 'en-IN', timezoneId: 'Asia/Kolkata',
            permissions: ['geolocation'], geolocation: { latitude: 12.9716, longitude: 77.5946 } });
        await guardOriginalServices(context);
        page = await context.newPage();
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', response => {
            if (response.url().includes('/api/') && response.status() >= 400) failedApi.push({ status: response.status(), path: new URL(response.url()).pathname });
        });
        await page.goto(process.env.STOREFRONT_APP_URL || 'http://localhost:8085', { waitUntil: 'networkidle', timeout: 90000 });
        await page.waitForFunction(() => window.__STOREFRONT_CONFIG__?.STOREFRONT_KEY);
        await page.waitForTimeout(1200);
        const locate = page.getByRole('button', { name: 'Use my current location', exact: true });
        if (await locate.count()) await locate.click();
        await page.getByText('Integration Pantry Box', { exact: true }).first().click();
        await page.waitForTimeout(800);
        await page.getByRole('button', { name: /Add to cart/ }).click();
        await page.getByRole('tab', { name: 'Cart', exact: true }).click();
        await page.waitForTimeout(800);
        await page.getByRole('button', { name: /Go to checkout/ }).click();
        await page.waitForTimeout(800);
        await page.getByRole('button', { name: 'Sign in to continue', exact: true }).click();
        await page.getByLabel('Customer email', { exact: true }).fill(fixture.email);
        await page.getByLabel('Customer password', { exact: true }).fill(fixture.password);
        await page.getByRole('button', { name: 'Sign in', exact: true }).click();
        await page.waitForTimeout(1800);
        const [captured] = await Promise.all([
            page.waitForResponse(response => response.url().includes('/checkouts/capture') && response.request().method() === 'POST', { timeout: 60000 }),
            page.getByRole('button', { name: /Place order/ }).click(),
        ]);
        assert(captured.ok(), `Capture returned ${captured.status()}`);
        const order = await captured.json();
        assert(order.id?.startsWith('order_'), 'Checkout did not return a Fleet-Ops order');
        fs.writeFileSync('/artifacts/storefront-browser-order.json', JSON.stringify({ id: order.id, fixtureCompany: fixture.company_uuid }, null, 2));
        await page.waitForTimeout(1800);
        await page.getByText('Order placed', { exact: true }).first().waitFor();
        await page.screenshot({ path: '/artifacts/storefront-order-placed.png', fullPage: true });
        await page.getByRole('tab', { name: 'Profile', exact: true }).click();
        await page.getByRole('button', { name: 'Orders', exact: true }).click();
        await page.getByText('Integration Pantry Box', { exact: false }).last().waitFor();
        await page.screenshot({ path: '/artifacts/storefront-order-history.png', fullPage: true });
        fs.writeFileSync('/artifacts/storefront-browser-smoke.json', JSON.stringify({ orderCreated: order.id, orderHistory: true, errors, failedApi }, null, 2));
        assert.equal(errors.length, 0, errors.join('\n'));
        assert.equal(failedApi.length, 0, JSON.stringify(failedApi));
        console.log('Catalog, cart, password login, cash pickup checkout, receipt and order history verified.');
    } catch (error) {
        if (page) {
            console.log('Browser failure:', (await page.locator('body').innerText()).slice(0, 1500), errors, failedApi);
            await page.screenshot({ path: '/artifacts/storefront-browser-failure.png', fullPage: true });
        }
        throw error;
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
