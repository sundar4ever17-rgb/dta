const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('/qa/node_modules/playwright-core');
const { guardOriginalServices } = require('../upgrade/isolated-browser.cjs');

(async () => {
    const browser = await chromium.launch({
        executablePath: '/usr/bin/chromium', headless: true,
        args: ['--no-sandbox', '--host-resolver-rules=MAP localhost host.docker.internal'],
    });
    const errors = [];
    const apiFailures = [];
    let authenticatedOrderChecked = false;
    let locationUploadChecked = false;
    let page;
    try {
        const context = await browser.newContext({ viewport: { width: 430, height: 932 },
            permissions: ['geolocation'], geolocation: { latitude: 13.111, longitude: 80.311 } });
        await guardOriginalServices(context);
        page = await context.newPage();
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', response => {
            if (response.url().includes('/api/') && response.status() >= 400) {
                apiFailures.push({ path: new URL(response.url()).pathname, status: response.status() });
            }
        });
        const response = await page.goto(process.env.NAVIGATOR_APP_URL || 'http://localhost:8080', { waitUntil: 'networkidle', timeout: 90000 });
        assert.equal(response.status(), 200);
        await page.screenshot({ path: '/artifacts/navigator-welcome.png', fullPage: true });
        await page.getByText('I already drive with Navigator', { exact: true }).click();
        await page.getByText('Use email and password instead', { exact: true }).click();
        await page.getByTestId('sign-in-email').waitFor();
        const fixturePath = '/artifacts/navigator-browser-fixture.json';
        if (fs.existsSync(fixturePath)) {
            const fixture = JSON.parse(fs.readFileSync(fixturePath, 'utf8'));
            await page.getByTestId('sign-in-email').locator('input').fill(fixture.email);
            await page.getByTestId('sign-in-password').locator('input').fill(fixture.password);
            await page.screenshot({ path: '/artifacts/navigator-filled.png', fullPage: true });
            const signedIn = page.waitForResponse(response => response.url().endsWith('/v1/drivers/login')).catch(error => ({ status: () => 0 }));
            await page.getByText('Sign in', { exact: true }).click();
            assert.equal((await signedIn).status(), 200, 'Driver password login must use the existing API');
            await page.waitForTimeout(2000);
            for (let i = 0; i < 5; i++) {
                const skip = page.locator('[data-testid^="onboarding-"][data-testid$="-skip"]');
                if (await skip.count()) {
                    await skip.first().click();
                    await page.waitForTimeout(400);
                }
            }
            if (process.env.NAVIGATOR_VERIFY_LOCATION === '1') {
                const tracked = page.waitForResponse(response => response.url().includes('/drivers/' + fixture.driver_id + '/track')
                    && response.request().method() === 'POST', { timeout: 45000 });
                await page.getByTestId('home-go-on-duty').click();
                const locationResponse = await tracked;
                assert.equal(locationResponse.status(), 200, 'Online driver location must upload to Fleet-Ops');
                const coordinates = locationResponse.request().postDataJSON();
                assert.equal(coordinates.latitude, 13.111);
                assert.equal(coordinates.longitude, 80.311);
                locationUploadChecked = true;
            }
            await page.screenshot({ path: '/artifacts/navigator-authenticated.png', fullPage: true });
            await page.getByText('Open order', { exact: true }).click();
            await page.getByText('Navigator pickup depot', { exact: true }).first().waitFor();
            await page.getByText('Navigator delivery customer', { exact: true }).first().waitFor();
            await page.waitForTimeout(1000);
            await page.screenshot({ path: '/artifacts/navigator-order.png', fullPage: true });
            authenticatedOrderChecked = true;
        }
        console.log((await page.locator('body').innerText()).slice(0, 1800));
        await page.screenshot({ path: '/artifacts/navigator-sign-in.png', fullPage: true });
        assert.equal(errors.length, 0, errors.join('\n'));
        assert.equal(apiFailures.filter(failure => /\/api\/v1\/orders(?:\/|$|\?)/.test(failure.path)).length, 0, 'Requested order APIs must succeed');
        const report = authenticatedOrderChecked ? 'navigator-browser-smoke.json' : 'navigator-public-smoke.json';
        fs.writeFileSync('/artifacts/' + report, JSON.stringify({ authenticatedOrderChecked, locationUploadChecked, errors, apiFailures }, null, 2));
    } catch (error) {
        console.log('Browser state:', (await page.locator('body').innerText()).slice(0, 1400), errors, apiFailures);
        await page.screenshot({ path: '/artifacts/navigator-browser-failure.png', fullPage: true });
        throw error;
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
