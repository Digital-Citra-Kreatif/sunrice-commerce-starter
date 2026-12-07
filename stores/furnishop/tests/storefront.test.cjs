const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const path = require('node:path');
const { test } = require('node:test');
const { chromium } = require('playwright');

// The Furnishop demo (bin/demo-install --store=furnishop, or commerce:starter furnishop and
// migrate --seed), served at FURNISHOP_URL. It adds to the cart and signs in as the demo
// customer, so run it against a disposable app.
const origin = process.env.FURNISHOP_URL ?? 'http://127.0.0.1:8767';
const results = process.env.FURNISHOP_SCREENSHOTS ?? path.join(__dirname, '..', '..', '..', 'test-results', 'furnishop');
const product = '/products/kala-lounge-chair';

async function visit(page, route, status = 200) {
    const response = await page.goto(`${origin}${route}`, { waitUntil: 'domcontentloaded' });
    assert.equal(response.status(), status, route);
}

async function capture(page, name) {
    await mkdir(results, { recursive: true });
    await page.evaluate(() => document.fonts.ready);
    await page.screenshot({ path: path.join(results, `${name}.png`), animations: 'disabled' });
}

async function open(width) {
    const browser = await chromium.launch();
    const mobile = width < 820;
    const page = await browser.newPage({ viewport: { width, height: mobile ? 844 : 1000 }, isMobile: mobile, hasTouch: mobile });
    page.setDefaultTimeout(9000);
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    return { browser, page, mobile, errors };
}

const noOverflow = (page) => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1);

// Cart and checkout share the site's page container: the minimal header's back link starts where the
// page title starts, and on checkout "Secure checkout" ends where the form/summary columns end.
const alignedWithHeader = (page, content) => page.evaluate((selector) => {
    const box = (s) => document.querySelector(s)?.getBoundingClientRect();
    const back = box('.fs-header__back'), title = box('.commerce-main h1'), body = box(selector), secure = box('.fs-header__secure');
    const near = (a, b) => Math.abs(a - b) <= 1;
    return Boolean(back && title && body) && near(back.left, title.left) && near(title.left, body.left)
        && (! secure || secure.width === 0 || near(secure.right, body.right));
}, content);

for (const width of [1440, 390]) {
    test(`${width}px Furnishop shell: home, search, catalog, content, policies and 404`, { timeout: 90000 }, () => shell(width));
    test(`${width}px Furnishop shopping: product, cart drawer, sign-in, wishlist and checkout`, { timeout: 120000 }, () => shopping(width));
}

async function shell(width) {
    const { browser, page, mobile, errors } = await open(width);
    const screen = mobile ? `mobile-${width}` : 'desktop';
    try {
        await visit(page, '/');
        await page.locator('#fs-home-title').waitFor();
        assert.match(await page.locator('#fs-home-title').innerText(), /Solid teak furniture/);
        assert.equal(await page.locator('link[href*="/vendor/furnishop/furnishop.css"]').count(), 1);
        assert.equal(await page.locator('script[src*="/vendor/furnishop/furnishop.js"]').count(), 1);
        assert.equal(await page.locator('body.fs-is-home').count(), 1);
        assert.equal(await page.locator('.fs-mobile-bar').isVisible(), mobile);
        assert(await noOverflow(page), 'Horizontal overflow on the home page');
        await capture(page, `${screen}-home`);

        await page.locator('[data-fs-search-toggle]').click();
        await page.locator('.fs-search-drawer__form').waitFor();
        await capture(page, `${screen}-search`);

        for (const [route, name] of [
            ['/products', 'catalog'],
            ['/products/category/living-room', 'category'],
            ['/showroom', 'showroom'],
            ['/care-warranty', 'care-warranty'],
            ['/privacy-policy', 'privacy-policy'],
        ]) {
            await visit(page, route);
            assert(await noOverflow(page), `Horizontal overflow on ${route}`);
            assert.doesNotMatch(await page.locator('main').innerText(), /Starter text/, route);
            await capture(page, `${screen}-${name}`);
        }

        for (const [from, to] of [['/contact', '/showroom'], ['/faq', '/care-warranty']]) {
            await visit(page, from);
            assert.equal(new URL(page.url()).pathname, to);
        }

        await visit(page, '/no-such-page', 404);
        await capture(page, `${screen}-404`);
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
}

async function shopping(width) {
    const { browser, page, mobile, errors } = await open(width);
    const screen = mobile ? `mobile-${width}` : 'desktop';
    try {
        await visit(page, product);
        assert(await noOverflow(page), 'Horizontal overflow on the product page');
        await capture(page, `${screen}-product`);

        // Adding updates the bag count. On a desktop the header bag opens Commerce's cart drawer;
        // on a phone the bottom bar's bag is a link to the cart page.
        await page.locator('form[data-commerce-add] [type=submit]').first().click();
        await page.locator('[data-commerce-cart-count]').filter({ hasText: '1' }).first().waitFor({ state: 'attached' });
        if (! mobile) {
            await page.locator('.fs-header__bag a.commerce-mini-cart').click();
            await page.locator('dialog.commerce-drawer[open]').waitFor();
            await page.waitForTimeout(600);
            await capture(page, `${screen}-drawer`);
        }

        await visit(page, '/cart');
        await page.getByText('Kala Lounge Chair').first().waitFor();
        assert(await alignedWithHeader(page, '.commerce-cart__layout'), 'Cart content is not aligned with the header');
        await capture(page, `${screen}-cart`);

        await visit(page, '/account/login');
        await page.locator('input[name=email]:visible').fill('customer@furnishop.test');
        await page.locator('input[name=password]:visible').fill('password');
        await page.getByRole('button', { name: 'Sign in', exact: true }).click();
        await page.waitForURL((url) => ! url.pathname.endsWith('/login'));

        await visit(page, '/products/senja-sofa');
        const wish = page.locator('[data-commerce-wishlist] button').first();
        if (await wish.getAttribute('aria-pressed') !== 'true') await wish.click();
        await page.waitForTimeout(600);
        await visit(page, '/wishlist');
        await page.getByText('Senja Sofa').first().waitFor();
        await capture(page, `${screen}-wishlist`);

        await visit(page, '/checkout');
        await page.getByText('Kala Lounge Chair').first().waitFor();
        assert(await noOverflow(page), 'Horizontal overflow on checkout');
        assert(await alignedWithHeader(page, 'form.commerce-checkout'), 'Checkout content is not aligned with the header');
        await capture(page, `${screen}-checkout`);
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
}
