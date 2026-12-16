const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('/qa/node_modules/playwright-core');

(async () => {
    const browser = await chromium.launch({ executablePath: '/usr/bin/chromium', args: ['--no-sandbox', '--host-resolver-rules=MAP localhost host.docker.internal'] });
    try {
        const context = await browser.newContext({ viewport: { width: 430, height: 932 }, permissions: ['geolocation'], geolocation: { latitude: 12.9716, longitude: 77.5946 } });
        const page = await context.newPage();
        const errors = [];
        const failures = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', response => {
            if (response.url().includes('/api/') && response.status() >= 400) failures.push({ path: new URL(response.url()).pathname, status: response.status() });
        });
        const home = await page.goto('http://localhost:8085', { waitUntil: 'networkidle', timeout: 90000 });
        assert.equal(home.status(), 200);
        await page.getByText('Asterline Essentials', { exact: true }).first().waitFor();
        await page.getByText('Asterline Pantry Box', { exact: true }).first().waitFor();
        await page.screenshot({ path: '/artifacts/storefront-asterline.png', fullPage: true });
        const config = await page.evaluate(() => ({ gateway: window.__STOREFRONT_CONFIG__.PAYMENT_GATEWAY, pickup: window.__STOREFRONT_CONFIG__.PRIORITIZE_PICKUP }));
        assert.deepEqual(config, { gateway: 'cash', pickup: 'true' });
        const response = await page.goto('http://localhost:8080', { waitUntil: 'networkidle', timeout: 90000 });
        assert.equal(response.status(), 200);
        await page.getByText('I already drive with Navigator', { exact: true }).waitFor();
        assert.deepEqual(errors, []);
        assert.deepEqual(failures, []);
        fs.writeFileSync('/artifacts/storefront-deployment-smoke.json', JSON.stringify({ store: 'Asterline Essentials', productVisible: true, checkout: config, navigatorWelcome: true, errors, failures }, null, 2));
        console.log('Asterline catalog, cash pickup configuration and existing Navigator verified.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
