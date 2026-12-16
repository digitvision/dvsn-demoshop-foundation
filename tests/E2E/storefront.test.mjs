/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// the storefront of a demo shop with the start page of tests/E2E/seed.php, clicked like a visitor
import assert from 'node:assert/strict';
import { after, before, test } from 'node:test';
import { newPage, openBrowser, picture, shop, signInAsTestCustomer } from './browser.mjs';

let browser;

before(async () => {
    browser = await openBrowser();
});

after(async () => {
    await browser.close();
});

test('1 the german start page shows its elements in their order', async () => {
    const page = await newPage(browser);
    await page.goto(shop + '/');
    const main = page.locator('main');
    const text = await main.innerText();

    assert.ok(text.indexOf('Willkommen im Prüfshop') < text.indexOf('Dieser Demoshop dient der Präsentation'));
    assert.ok(text.indexOf('Dieser Demoshop dient der Präsentation') < text.indexOf('Eine Grenze der Demo'));
    assert.ok(text.indexOf('Eine Grenze der Demo') < text.indexOf('Prüfprodukt A'));
    assert.equal(await main.locator('.alert-success').count(), 1);
    assert.equal(await main.locator('.alert-info').count(), 1);
    assert.equal(await main.locator('.alert-warning').count(), 1);
    assert.equal(await main.locator('.product-box').count(), 3);
    assert.equal(await main.locator('.sorting, .pagination').count(), 0);
    assert.match(await main.locator('img.dvsn-test-counter').getAttribute('src'), /^\/counter\?k=\d{10,}$/);
    await picture(page, '01-start-de');
});

test('2 the english start page shows the english texts', async () => {
    const page = await newPage(browser);
    await page.goto(shop + '/en');
    const text = await page.locator('main').innerText();

    assert.ok(text.includes('Welcome to the test shop of the demoshop foundation.'));
    assert.ok(text.includes('This demo shop presents our extension'));
    assert.ok(text.includes('Test product A'));
    await picture(page, '02-start-en');
});

test('3 the footer leads to the legal pages, each under the red notice', async () => {
    const page = await newPage(browser);
    for (const [start, link, heading, path] of [
        ['/', 'Impressum', 'Impressum', '/impressum'],
        ['/', 'Datenschutz', 'Datenschutz', '/datenschutz'],
        ['/en', 'Imprint', 'Imprint', '/en/imprint'],
        ['/en', 'Privacy policy', 'Privacy', '/en/privacy-policy'],
    ]) {
        await page.goto(shop + start);
        await page.locator('footer').getByRole('link', { name: link, exact: true }).click();
        await page.waitForURL(shop + path);
        assert.ok((await page.locator('main h1').first().innerText()).includes(heading), path);
        assert.equal(await page.locator('main .alert-danger').count(), 1, path);
    }
    await picture(page, '03-privacy-policy-en');
});

test('4 the login is prefilled with the test customer and one click signs in', async () => {
    const page = await newPage(browser);
    await page.goto(shop + '/account/login');

    assert.equal(await page.locator('#loginMail').inputValue(), 'max@mustermann.de');
    assert.equal(await page.locator('#loginPassword').inputValue(), 'max@mustermann.de');
    assert.ok((await page.locator('.login-form, .login-card').first().innerText()).includes('Anmelden'));
    await picture(page, '04-login');
    await page.locator('.login-form button[type=submit], .login-submit button').first().click();
    await page.waitForURL(/\/account$/);
});

test('5 a purchase of the test customer shows the notice on confirm and finish page', async () => {
    const page = await newPage(browser);
    await signInAsTestCustomer(page);
    await page.goto(shop + '/');
    await page.locator('.product-box', { hasText: 'Prüfprodukt A' }).locator('.btn-buy').click();
    await page.locator('.offcanvas.show').waitFor();
    await page.goto(shop + '/checkout/confirm');

    assert.ok((await page.locator('.alert-danger').first().innerText()).includes('Demo-Shop'));
    await picture(page, '05-confirm');
    await page.locator('label[for="tos"]').click();
    await page.locator('#confirmFormSubmit').click();
    await page.waitForURL(/\/checkout\/finish/);

    assert.ok((await page.locator('.alert-danger').first().innerText()).includes('Demo-Shop'));
    assert.ok((await page.locator('main').innerText()).includes('Prüfprodukt A'));
    await picture(page, '05-finish');
});

test('6 the register page of the checkout opens the login on its own', async () => {
    const page = await newPage(browser);
    await page.goto(shop + '/');
    await page.locator('.product-box', { hasText: 'Prüfprodukt B' }).locator('.btn-buy').click();
    await page.locator('.offcanvas.show').waitFor();
    await page.goto(shop + '/checkout/register');
    await page.locator('#loginCollapse.show, .login-collapse.show').first().waitFor({ timeout: 10000 });

    assert.ok(await page.locator('#loginMail').isVisible());
    await picture(page, '06-register');
});

test('7 a product of the seed and the t-shirt with its new colours', async () => {
    const page = await newPage(browser);
    await page.goto(shop + '/');
    await page.locator('.product-box', { hasText: 'Prüfprodukt C' }).locator('.product-name').click();
    await page.locator('.product-detail-name').waitFor();

    assert.equal((await page.locator('.product-detail-name').innerText()).trim(), 'Prüfprodukt C');
    assert.ok((await page.locator('.product-detail-price').innerText()).includes('99,00'));
    assert.ok((await page.locator('.product-detail-description').innerText()).includes('Lorem ipsum'));
    assert.equal(await page.locator('.gallery-slider-image, .product-detail-media img').first().isVisible(), true);

    // a search for an exact product number leads straight to the product page
    await page.goto(shop + '/search?search=SWDEMO10005.1');
    await page.locator('.product-detail-configurator-option-label[title="Gelb"]').waitFor();
    await page.locator('.product-detail-configurator-option-label[title="Gelb"]').click();
    await page.waitForFunction(() => document.querySelector('.product-detail-ordernumber')?.textContent?.includes('SWDEMO10005.'));
    await page.waitForLoadState('networkidle');
    const src = await page.locator('.gallery-slider-image, .product-detail-media img').first().getAttribute('src');

    assert.match(src ?? '', /t-shirt-yellow/);
    await picture(page, '07-tshirt-yellow');
});
