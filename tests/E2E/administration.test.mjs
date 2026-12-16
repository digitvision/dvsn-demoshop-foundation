/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// the administration of a demo shop: prefilled login and the pages that are closed for the public
import assert from 'node:assert/strict';
import { after, before, test } from 'node:test';
import { newPage, openBrowser, picture, shop } from './browser.mjs';

let browser;
let page;

const CLOSED_TILES = [
    'sw-settings-usage-data',
    'sw-first-run-wizard',
    'sw-integration',
    'sw-settings-mailer',
    'sw-settings-store',
    'sw-settings-services',
    'sw-settings-shopware-updates',
];

const CLOSED_PAGES = [
    ['#/sw/settings/mailer/index', '.sw-settings-mailer'],
    ['#/sw/settings/store/index', '.sw-settings-store'],
    ['#/sw/integration/index', '.sw-integration-list'],
    ['#/sw/settings/usage/data/index', '.sw-settings-usage-data'],
    ['#/sw/settings/shopware/updates/wizard', '.sw-settings-shopware-updates-wizard'],
];

before(async () => {
    browser = await openBrowser();
    page = await newPage(browser);
});

after(async () => {
    await browser.close();
});

async function open(hash) {
    await page.goto(shop + '/admin' + hash);
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1500);
}

test('8 the prefilled login leads to a german dashboard without banners', async () => {
    await page.goto(shop + '/admin');

    assert.equal(await page.locator('#sw-field--username').inputValue(), 'admin');
    assert.equal(await page.locator('#sw-field--password').inputValue(), 'shopware');
    await picture(page, '08-admin-login');
    await page.locator('.sw-login__login-action').click();
    await page.waitForURL(/#\/sw\/dashboard/, { timeout: 60000 });
    await page.waitForLoadState('networkidle');
    await page.locator('.sw-admin-menu__collapse-button').click();

    assert.ok((await page.locator('.sw-admin-menu').innerText()).includes('Bestellungen'));
    assert.equal(await page.locator('.sw-usage-data-consent-banner:visible, .sw-settings-services-dashboard-banner__content:visible').count(), 0);
    await picture(page, '08-dashboard');
});

test('8a the login page is the one of shopware, with its loading screen and its start values', async () => {
    const html = await (await fetch(shop + '/admin')).text();

    assert.ok(html.includes('<div id="page-loading-screen">'), 'loading screen');
    for (const value of ['refreshTokenTtl', 'serviceRegistryUrl', 'productStreamIndexingEnabled', 'hideUpdateModule', 'analyticsGatewayUrl']) {
        assert.ok(html.includes(value + ':'), value);
    }
});

test('9 the tiles of the closed settings are greyed out and lead nowhere', async () => {
    await open('#/sw/settings/index/system');
    for (const tile of CLOSED_TILES) {
        assert.match(await page.locator('#' + tile).getAttribute('class'), /is--disabled/, tile);
    }
    assert.doesNotMatch(await page.locator('#sw-settings-cache').getAttribute('class'), /is--disabled/);
    await page.locator('#sw-settings-mailer').click({ force: true });
    await page.waitForTimeout(1000);

    assert.match(page.url(), /#\/sw\/settings\/index\/system$/);
    await picture(page, '09-settings');
});

test('10 extensions can be neither uploaded nor removed', async () => {
    await open('#/sw/extension/my-extensions/listing/app');

    assert.deepEqual(await page.locator('.sw-tabs-item, [role=tab]').allInnerTexts(), ['Apps']);
    assert.equal(await page.locator('.sw-extension-my-extensions-index__upload-button, .sw-page__smart-bar-actions button').count(), 0);
    assert.equal(await page.locator('.sw-extension-card-base', { hasText: 'Demoshop Foundation' }).count(), 1);

    // a card offers a menu only when there is something left to do; none of them may offer to switch off or remove
    const cards = page.locator('.sw-extension-card-base');
    for (let index = 0; index < await cards.count(); index++) {
        const button = cards.nth(index).locator('.sw-context-button, .sw-extension-card-base__context-menu button');
        if (await button.count() === 0) {
            continue;
        }
        await button.first().click();
        const menu = await page.locator('.sw-context-menu').last().innerText();
        for (const forbidden of ['Deaktivieren', 'Deinstallieren', 'Entfernen', 'Aktualisieren']) {
            assert.ok(!menu.includes(forbidden), forbidden);
        }
        await page.keyboard.press('Escape');
    }
    await picture(page, '10-extensions');
});

test('11 the closed pages stay empty when called by their address', async () => {
    for (const [hash, selector] of CLOSED_PAGES) {
        await open(hash);
        assert.equal(await page.locator(selector).count(), 0, hash);
    }
    await picture(page, '11-mailer-empty');
});
