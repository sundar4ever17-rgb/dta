const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('/qa/node_modules/playwright-core');
const { guardOriginalServices } = require('../upgrade/isolated-browser.cjs');
const mailpitUrl = process.env.MAILPIT_URL || 'http://host.docker.internal:8025';

(async () => {
    const fixture = JSON.parse(fs.readFileSync('/artifacts/storefront-browser-fixture.json', 'utf8'));
    const email = `signup-${fixture.company_uuid}@example.test`;
    const phone = '+919' + String(Math.floor(Math.random() * 900000000) + 100000000);
    const browser = await chromium.launch({ executablePath: '/usr/bin/chromium', args: ['--no-sandbox', '--host-resolver-rules=MAP localhost host.docker.internal'] });
    const context = await browser.newContext({ permissions: ['geolocation'], geolocation: { latitude: 12.9716, longitude: 77.5946 }, viewport: { width: 430, height: 932 } });
    await guardOriginalServices(context);
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    try {
        await page.goto((process.env.STOREFRONT_APP_URL || 'http://localhost:8085') + '/sign-up', { waitUntil: 'networkidle' });
        await page.getByLabel('Customer name', { exact: true }).fill('Shopping registration test');
        await page.getByLabel('Customer email', { exact: true }).fill(email);
        await page.getByLabel('Customer phone', { exact: true }).fill(phone);
        await page.getByRole('button', { name: 'Send email code', exact: true }).click();
        await page.getByLabel('Email verification code', { exact: true }).waitFor();
        // Local Mailpit intercepts test mail; no message goes to an external inbox.
        const search = await context.request.get(`${mailpitUrl}/api/v1/search?query=${encodeURIComponent('to:' + email)}`);
        const messages = await search.json();
        const messageId = messages.messages?.[0]?.ID;
        assert(messageId, 'Registration verification email was not received by Mailpit');
        const mail = await (await context.request.get(`${mailpitUrl}/api/v1/message/${messageId}`)).json();
        const code = (mail.Text ?? '').match(/\b\d{4,8}\b/)?.[0];
        assert(code, 'Email did not contain a verification code');
        await page.getByLabel('Email verification code', { exact: true }).fill(code);
        const [created] = await Promise.all([
            page.waitForResponse(response => new URL(response.url()).pathname === '/api/storefront/v1/customers' && response.request().method() === 'POST'),
            page.getByRole('button', { name: 'Verify and create account', exact: true }).click(),
        ]);
        assert(created.ok(), `Registration returned ${created.status()}`);
        await page.getByText('Shopping registration test', { exact: true }).waitFor();
        assert.equal(errors.length, 0, errors.join('\n'));
        await page.screenshot({ path: '/artifacts/storefront-registration.png', fullPage: true });
        fs.writeFileSync('/artifacts/storefront-registration-smoke.json', JSON.stringify({ registered: true, errors }, null, 2));
        // Remove only the verification email created by this test.
        await context.request.delete(`${mailpitUrl}/api/v1/messages`, { data: { IDs: [messageId] } });
        console.log('Email registration and customer session verified.');
    } catch (error) {
        console.log((await page.locator('body').innerText()).slice(-1200));
        throw error;
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
