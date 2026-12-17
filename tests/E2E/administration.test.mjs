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
    'sw-settings-webhook',
];

const CLOSED_PAGES = [
    ['#/sw/settings/mailer/index', '.sw-settings-mailer'],
    ['#/sw/settings/store/index', '.sw-settings-store'],
    ['#/sw/integration/index', '.sw-integration-list'],
    ['#/sw/settings/usage/data/index', '.sw-settings-usage-data'],
    ['#/sw/settings/shopware/updates/wizard', '.sw-settings-shopware-updates-wizard'],
    ['#/sw/settings/webhook/index', '.sw-settings-webhook-list'],
    ['#/sw/settings/security/index', '.sw-settings-security'],
    ['#/sw/extension/config/SwagPlatformSecurity', '.sw-extension-config'],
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
        const button = cards.nth(index).locator('.sw-context-button:visible, .sw-extension-card-base__context-menu button:visible');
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

// waits for the answer of the admin API to an action on the page and gives its status
async function answerOf(action, method, path) {
    const [response] = await Promise.all([
        page.waitForResponse((answer) => answer.request().method() === method && new URL(answer.url()).pathname.endsWith(path), { timeout: 30000 }),
        action(),
    ]);

    return response.status();
}

test('12 the extension page shows the extensions without an error', async () => {
    await open('#/sw/extension/my-extensions/listing/app');

    assert.equal(await page.locator('.sw-alert--error:visible, .mt-banner--critical:visible, .sw-notification-center__notification--error:visible').count(), 0);
    assert.equal(await page.locator('.sw-extension-card-base', { hasText: 'Demoshop Foundation' }).count(), 1);
    assert.equal(await page.locator('.sw-extension-card-base__open-extension:visible').count(), 0, 'no card offers to install');

    // the security plugin of shopware stays as it is: no configuration, no menu
    const security = page.locator('.sw-extension-card-base', { hasText: 'Sicherheits-Plugin' });
    assert.equal(await security.count(), 1);
    assert.equal(await security.locator('.sw-extension-card-base__main-action a:visible, .sw-extension-card-base__context-menu:visible').count(), 0);
    await picture(page, '12-extensions-without-error');
});

test('12a the tile of the security plugin is greyed out', async () => {
    await open('#/sw/settings/index/plugins');

    assert.match(await page.locator('#sw-settings-security').getAttribute('class'), /is--disabled/);
    await picture(page, '12a-security-tile');
});

test('13 a setting of the shop is saved', async () => {
    await open('#/sw/settings/basic/information/index');
    await page.locator('.sw-system-config--field-core-basic-information-shop-name input').first().fill('Demoshop ' + Date.now());

    assert.equal(await answerOf(() => page.locator('.sw-settings-basic-information__save-action').click(), 'POST', '/_action/system-config/batch'), 204);
    await picture(page, '13-setting-saved');
});

// confirms a save with the password of the login, as the administration asks for it
async function confirmWithPassword() {
    await page.locator('#sw-field--confirm-password:visible').fill('shopware');

    return page.locator('.sw-modal:visible button', { hasText: /Bestätigen/ }).click();
}

test('14 the email address of the login stays, the administration reports the refused save', async () => {
    await open('#/sw/profile/index/general');
    await page.locator('#sw-field--user-email').fill('neu@example.invalid');
    await page.locator('.sw-profile__save-action').click();

    assert.equal(await answerOf(confirmWithPassword, 'PATCH', '/user/' + (await adminId())), 403);
    await page.waitForTimeout(1000);
    await picture(page, '14-profile-refused');
});

test('15 the name of the login stays editable under users and permissions', async () => {
    await open('#/sw/users/permissions/index');
    await page.getByRole('link', { name: 'admin', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1500);
    await page.locator('#sw-field--user-lastName').fill('Probe ' + Date.now());
    await page.locator('.sw-settings-user-detail__save-action').click();

    assert.equal(await answerOf(confirmWithPassword, 'PATCH', '/user/' + (await adminId())), 204);
    await picture(page, '15-user-saved');
});

// the ID of the login, as the admin API names it
async function adminId() {
    const response = await fetch(shop + '/api/oauth/token', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ grant_type: 'password', client_id: 'administration', scope: 'write', username: 'admin', password: 'shopware' }),
    });
    const { access_token: token } = await response.json();
    const me = await (await fetch(shop + '/api/_info/me', { headers: { Authorization: 'Bearer ' + token } })).json();

    return me.data.id;
}
