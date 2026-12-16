/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// the browser of the e2e tests: chrome for testing without a window, never the chrome of the machine and never the
// browser playwright brings. every test leaves a picture under test-results/.
import { mkdirSync } from 'node:fs';
import { homedir } from 'node:os';
import { chromium } from 'playwright-core';

export const shop = process.env.SHOP_URL ?? 'http://foundation-test.localhost:8980';

const executable = process.env.CHROME_FOR_TESTING
    ?? homedir() + '/ddev/claude/chrome-for-testing/159.0.8154.59/chrome-mac-arm64/Google Chrome for Testing.app/Contents/MacOS/Google Chrome for Testing';

export async function openBrowser() {
    return chromium.launch({ headless: true, executablePath: executable });
}

export async function newPage(browser) {
    const context = await browser.newContext({ viewport: { width: 1440, height: 1000 }, locale: 'de-DE' });

    return context.newPage();
}

export async function picture(page, name) {
    mkdirSync(new URL('./test-results/', import.meta.url), { recursive: true });
    await page.screenshot({ path: new URL('./test-results/' + name + '.png', import.meta.url).pathname, fullPage: false });
}

// signs in as the test customer with the prefilled login of the storefront
export async function signInAsTestCustomer(page) {
    await page.goto(shop + '/account/login');
    await page.locator('.login-form button[type=submit], .login-submit button').first().click();
    await page.waitForURL(/\/account$/);
}
