// clicks through one demo shop like a visitor and like the shop owner, with chrome for testing without a window.
// storefront: start pages, imprint from the footer, up to three links of the start page, a product into the cart as a
// guest, the registration page of the checkout, login of the test customer, the checkout with the demo notice and an
// order. administration:
// prefilled login, dashboard, extensions, settings, the pages of the plugin (or its configuration and the tab in a
// product), the first order. a picture per step, the errors of each step in result.json.
// usage: node klicken.mjs <shop url> <output folder>
import { mkdirSync, writeFileSync } from 'node:fs';
import { homedir } from 'node:os';
import { chromium } from '../../../tests/E2E/node_modules/playwright-core/index.mjs';

const [base, out] = process.argv.slice(2);
mkdirSync(out, { recursive: true });
const executable = process.env.CHROME_FOR_TESTING
    ?? homedir() + '/ddev/claude/chrome-for-testing/159.0.8154.59/chrome-mac-arm64/Google Chrome for Testing.app/Contents/MacOS/Google Chrome for Testing';
const BAD = /Ein Fehler ist aufgetreten|Oops|Whoops|An error occurred|Fatal error|Uncaught|Seite nicht gefunden|Page not found/i;
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const browser = await chromium.launch({ headless: true, executablePath: executable });
const context = await browser.newContext({ viewport: { width: 1440, height: 1000 }, locale: 'de-DE' });
const page = await context.newPage();
const origin = new URL(base).origin;
const result = { shop: base, steps: [], foreignHosts: [] };
const errors = [];
const foreign = new Set();

page.on('pageerror', (e) => errors.push('JS: ' + String(e.message).slice(0, 200)));
page.on('console', (m) => {
    if (m.type() === 'error' && !/favicon|Failed to load resource/.test(m.text())) {
        errors.push('Konsole: ' + m.text().slice(0, 200));
    }
});
page.on('response', (r) => {
    const url = r.url();
    if (url.startsWith(origin) && (r.status() >= 500 || (r.status() >= 400 && /\/(store-)?api\//.test(url)))) {
        errors.push(r.status() + ' ' + url.slice(origin.length, origin.length + 140));
    }
});
page.on('request', (r) => {
    const host = new URL(r.url()).host;
    if (r.url().startsWith('http') && !r.url().startsWith(origin)) {
        foreign.add(host);
    }
});
page.on('requestfailed', (r) => {
    const url = r.url();
    if (url.startsWith(origin) && !/favicon/.test(url) && !/ERR_ABORTED/.test(r.failure()?.errorText ?? '')) {
        errors.push('abgebrochen ' + url.slice(origin.length, origin.length + 140) + ' ' + r.failure()?.errorText);
    }
});

async function step(area, name, fn) {
    const before = errors.length;
    let status = null;
    let note = '';
    try {
        status = await fn();
    } catch (e) {
        note = 'FEHLER ' + String(e.message).split('\n')[0].slice(0, 200);
    }
    await sleep(1200);
    const file = String(result.steps.length + 1).padStart(2, '0') + '.jpg';
    await page.screenshot({ path: out + '/' + file, type: 'jpeg', quality: 70 }).catch(() => null);
    const text = await page.evaluate(() => document.body?.innerText?.slice(0, 6000) ?? '').catch(() => '');
    const notices = await page.evaluate(() => [...document.querySelectorAll('.sw-alert--error, .mt-banner--critical, .sw-notifications__notification--error, .mt-notification--critical')]
        .map((e) => e.innerText.trim().slice(0, 200))).catch(() => []);
    result.steps.push({ area, name, url: page.url().replace(origin, ''), status, note, bad: BAD.exec(text)?.[0] ?? null, notices, errors: errors.slice(before), file });
}

// a window over the page (a choice of a plugin, such as country and currency) is answered like a visitor would: with its
// main button, else closed
async function answerWindow() {
    for (let round = 0; round < 2; round++) {
        await sleep(800);
        const open = page.locator('.modal.show').first();
        if (!await open.isVisible().catch(() => false)) {
            return;
        }
        result.windows = (result.windows ?? 0) + 1;
        const main = open.locator('.btn-primary').first();
        await Promise.all([
            page.waitForLoadState('networkidle', { timeout: 30000 }).catch(() => null),
            (await main.count() ? main : open.locator('.btn-close, [data-bs-dismiss="modal"]').first()).click({ timeout: 5000 }).catch(() => null),
        ]);
    }
}

async function go(path) {
    const status = (await page.goto(origin + path, { waitUntil: 'networkidle', timeout: 90000 }))?.status() ?? null;
    await answerWindow();

    return status;
}

async function clickAndWait(locator) {
    await locator.scrollIntoViewIfNeeded();
    const [response] = await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle', timeout: 60000 }).catch(() => null),
        locator.click(),
    ]);

    return response?.status() ?? null;
}

// storefront
await step('Storefront', 'Startseite', () => go('/'));
await page.locator('.js-cookie-permission-button button, .js-cookie-permission-button').first().click({ timeout: 2000 }).catch(() => null);
await step('Storefront', 'Startseite englisch', () => go('/en'));
await step('Storefront', 'Impressum über die Fußzeile', async () => {
    await go('/');

    return clickAndWait(page.locator('footer a[href$="/impressum"]').first());
});
const links = await (async () => {
    await go('/');

    return page.evaluate((origin) => {
        const seen = new Set();

        return [...document.querySelectorAll('main a[href], .cms-page a[href]')]
            .map((a) => ({ href: a.href, text: (a.innerText || a.title || '').trim().replace(/\s+/g, ' ').slice(0, 60) }))
            .filter((l) => l.href.startsWith(origin) && !/\/admin|logout|#$|mailto:/.test(l.href) && !seen.has(l.href) && seen.add(l.href));
    }, origin);
})();
const buyPages = [];
for (const link of links.slice(0, 3)) {
    await step('Storefront', link.text || link.href.replace(origin, ''), async () => {
        await go('/');

        return clickAndWait(page.locator(`main a[href="${link.href.replace(origin, '')}"], main a[href="${link.href}"], .cms-page a[href="${link.href}"]`).first());
    });
    if (await page.locator('.buy-widget .btn-buy:not([disabled])').count()) {
        buyPages.push(page.url().replace(origin, ''));
    }
}
// a product page of the start page first; one that needs a choice before it goes into the cart (a configurator, a
// variant to pick) is passed over for the plain demo product (the search for its exact number leads straight to it),
// then for the first product of a category of the main navigation that goes into the cart as it is
await go('/');
const fallbacks = ['/search?search=SWDEMO10001', ...await page.evaluate((origin) => [...document.querySelectorAll('.main-navigation-link[href]')]
    .map((a) => a.href).filter((href) => href.startsWith(origin) && href !== origin + '/').slice(0, 4)
    .map((href) => href.replace(origin, '')), origin).catch(() => [])];
const cartFilled = () => page.request.get(origin + '/checkout/cart').then((r) => r.text())
    .then((html) => /line-item-product|line-item-label/.test(html)).catch(() => false);

async function putIntoCart(candidates, name) {
    for (const candidate of candidates) {
        await step('Storefront', name, async () => {
            await go(candidate);
            await page.locator('.buy-widget .btn-buy:not([disabled])').first().click({ timeout: 10000 });
            await page.locator('.offcanvas.show, .alert-danger, .invalid-feedback').first().waitFor({ timeout: 20000 }).catch(() => null);

            return null;
        });
        if (await cartFilled()) {
            return candidate;
        }
    }

    return null;
}

let buyPage = await putIntoCart([...buyPages, ...fallbacks], 'In den Warenkorb');
result.buyPage = buyPage;
if (buyPage) {
    await step('Storefront', 'Registrierung in der Kasse', async () => {
        const status = await go('/checkout/register');
        result.loginOpenOnRegister = await page.locator('#loginCollapse.show, .login-collapse.show').first()
            .waitFor({ timeout: 10000 }).then(() => true, () => false);

        return status;
    });
}
await step('Storefront', 'Anmeldung als Testkunde', async () => {
    await go('/account/login');
    result.customerPrefilled = await page.evaluate(() => !!document.querySelector('#loginMail')?.value && !!document.querySelector('#loginPassword')?.value);

    return clickAndWait(page.locator('.login-form button[type=submit], .login-submit button').first());
});
// a product for guests only leaves the cart when the customer signs in
if (buyPage && !await cartFilled()) {
    buyPage = await putIntoCart(fallbacks, 'In den Warenkorb nach der Anmeldung');
    result.buyPageAfterLogin = buyPage;
}
if (buyPage) {
    await step('Storefront', 'Kasse mit Demo-Hinweis', async () => {
        const status = await go('/checkout/confirm');
        result.demoNotice = await page.locator('.alert-danger').filter({ hasText: /Demo/i }).count() > 0;

        return status;
    });
    await step('Storefront', 'Bestellen', async () => {
        await page.locator('#tos').check({ timeout: 5000 }).catch(() => null);
        const status = await clickAndWait(page.locator('#confirmFormSubmit').first());
        result.ordered = page.url().includes('/checkout/finish');

        return status;
    });
}

// administration
await step('Verwaltung', 'Anmeldung', async () => {
    await go('/admin');
    await page.locator('.sw-login__login-action, button[type=submit]').first().waitFor({ timeout: 60000 });
    await sleep(1500);
    result.adminPrefilled = await page.evaluate(() => [...document.querySelectorAll('input')].some((i) => i.value === 'admin'));
    await page.locator('.sw-login__login-action, button[type=submit]').first().click();
    for (let t = 0; t < 60 && !page.url().includes('/sw/dashboard'); t++) {
        await sleep(1000);
    }
    await sleep(2500);

    return page.url().includes('/sw/dashboard') ? 200 : null;
});
const hash = async (path, wait = 4000) => {
    await page.evaluate((p) => { location.hash = '#' + p; }, path);
    await sleep(wait);

    return null;
};
await step('Verwaltung', 'Erweiterungen', () => hash('/sw/extension/my-extensions/listing/', 6000));
await step('Verwaltung', 'Einstellungen', () => hash('/sw/settings/index/shop'));
const modules = await page.evaluate(() => {
    const found = [];
    for (const [key, mod] of Shopware.Module.getModuleRegistry().entries()) {
        if (!/dvsn/i.test(key) || /demoshop/i.test(key)) {
            continue;
        }
        const routes = [...mod.routes.values()].filter((r) => !String(r.path).includes(':'));
        const main = routes.find((r) => /(index|list|overview)$/.test(r.name)) ?? routes[0];
        if (main) {
            found.push({ key, path: main.path });
        }
    }

    return found;
}).catch((e) => [{ key: 'FEHLER ' + String(e.message).slice(0, 100), path: '' }]);
result.modules = modules;
for (const module of modules.slice(0, 3)) {
    if (!module.path) {
        continue;
    }
    await step('Verwaltung', module.key, () => hash(module.path));
    const row = page.locator('.sw-data-grid__body .sw-data-grid__row a, .sw-data-grid__body .sw-data-grid__cell a, .sw-card a.sw-internal-link').first();
    if (await row.count() && !result.steps.some((s) => s.name.startsWith('erster Eintrag'))) {
        await step('Verwaltung', 'erster Eintrag in ' + module.key, async () => { await row.click(); await sleep(4000); return null; });
    }
}
if (modules.length === 0) {
    const names = await page.evaluate(async () => {
        const criteria = new Shopware.Data.Criteria();
        criteria.addFilter(Shopware.Data.Criteria.prefix('name', 'Dvsn'));

        return (await Shopware.Service('repositoryFactory').create('plugin').search(criteria, Shopware.Context.api)).map((x) => x.name);
    }).catch(() => []);
    const name = names.filter((n) => !/Demoshop/i.test(n))[0];
    result.plugin = name ?? null;
    if (name) {
        await step('Verwaltung', 'Einstellungen ' + name, () => hash('/sw/extension/config/' + name, 5000));
    }
}
await step('Verwaltung', 'Bestellungen', () => hash('/sw/order/index'));
const order = page.locator('.sw-data-grid__body .sw-data-grid__row a').first();
if (await order.count()) {
    await step('Verwaltung', 'erste Bestellung', async () => { await order.click(); await sleep(5000); return null; });
}

result.foreignHosts = [...foreign].sort();
writeFileSync(out + '/result.json', JSON.stringify(result, null, 1));
await browser.close();
const flagged = result.steps.filter((s) => s.note || s.bad || s.errors.length || s.notices.length);
console.log(`${result.steps.length} steps, ${flagged.length} with findings`);
