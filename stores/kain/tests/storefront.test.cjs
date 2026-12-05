const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const path = require('node:path');
const { test } = require('node:test');
const { chromium } = require('playwright');

// The KAIN demo (bin/demo-install --store=kain), served at KAIN_URL. It places a bank-transfer
// order as the demo customer, so run it against a disposable app.
const origin = process.env.KAIN_URL ?? 'http://127.0.0.1:8766';
const results = process.env.KAIN_SCREENSHOTS ?? path.join(__dirname, '..', '..', '..', 'test-results', 'kain');
const signIn = /\/account\/(portal\/[^/]+\/)?login$/;
const product = '/products/supima-cotton-crew-neck-t-shirt';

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

for (const width of [1440, 390]) {
    test(`${width}px KAIN shell: home, menu, search, content, CMS search and 404`, { timeout: 90000 }, () => shell(width));
    test(`${width}px KAIN shopping: product, cart, demo customer sign-in and bank transfer order`, { timeout: 120000 }, () => shopping(width));
}

async function shell(width) {
    const { browser, page, mobile, errors } = await open(width);
    const screen = mobile ? `mobile-${width}` : 'desktop';
    try {
        await visit(page, '/');
        assert.equal(await page.locator('html').getAttribute('class'), 'commerce-site js');
        await page.locator('.commerce-announcement').getByText(/Gratis ongkir/).waitFor();
        await page.getByRole('heading', { name: 'Pakaian sederhana untuk setiap hari' }).waitFor();
        assert.equal(await page.locator('link[href*="/vendor/kain/kain.css"]').count(), 1);
        assert.equal(await page.locator('script[src*="/vendor/kain/kain.js"]').count(), 1);
        assert.equal(await page.getByRole('link', { name: 'Langsung ke konten' }).count(), 1);
        // Plus Jakarta Sans is self-hosted (docs/performance.md): a versioned preload, no font CDN.
        assert.equal(await page.locator('link[rel="preload"][href*="/vendor/kain/fonts/plus-jakarta-sans-latin.woff2?v="]').count(), 1);
        assert.doesNotMatch(await page.content(), /fonts\.(googleapis|gstatic)\.com/);
        assert.ok(await page.evaluate(async () => { await document.fonts.ready; return document.fonts.check('800 16px "Plus Jakarta Sans"'); }));
        // Commerce's bottom navigation is opt-in (KAIN_BOTTOM_NAV=true in the app; set it here too).
        const bottomNav = page.locator('nav.commerce-bottom-nav');
        assert.equal(await bottomNav.count(), process.env.KAIN_BOTTOM_NAV === 'true' ? 1 : 0);
        if (process.env.KAIN_BOTTOM_NAV === 'true') assert.equal(await bottomNav.isVisible(), mobile);
        assert(await noOverflow(page), 'Horizontal overflow on the home page');
        await capture(page, `${screen}-home`);

        const nav = page.locator('#commerce-nav');
        const toggle = page.getByRole('button', { name: 'Menu', exact: true });
        if (mobile) {
            assert.equal(await nav.isVisible(), false);
            await toggle.click();
            assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
            await nav.getByRole('link', { name: 'Wanita', exact: true }).waitFor();
            await page.locator('.commerce-nav__backdrop').waitFor();
            await capture(page, `${screen}-menu`);
            await nav.getByRole('button', { name: 'Tutup' }).click();
            assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
            assert.equal(await page.locator('.commerce-nav__backdrop').count(), 0);
            assert(await toggle.evaluate((button) => document.activeElement === button), 'Closing the drawer returns focus to the menu button');
        } else {
            assert.equal(await toggle.isVisible(), false);
            const women = nav.locator('.commerce-nav__item--parent').first();
            await women.locator('.commerce-nav__link').hover();
            const panel = women.locator('.commerce-nav__panel');
            await panel.waitFor();
            await capture(page, `${screen}-mega-menu`);
            await women.locator('.commerce-nav__link').focus();
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => document.querySelector('.commerce-nav__panel').classList.contains('is-closed'));
        }

        const search = page.locator('form.commerce-header__search');
        if (mobile) {
            await search.locator('input[name="q"]').fill('kaus');
            await search.locator('input[name="q"]').press('Enter');
        } else {
            await search.locator('input[name="q"]').fill('kaus');
            await search.getByRole('button', { name: 'Cari' }).click();
        }
        await page.waitForURL(/\/products\?q=kaus/);
        await page.locator('main').getByRole('link', { name: /Supima Cotton/ }).first().waitFor();

        await visit(page, '/tentang-kami');
        await page.getByRole('heading', { name: 'Tentang Kami', level: 1 }).waitFor();
        await page.locator('.commerce-page__intro').waitFor();
        await visit(page, '/bantuan');
        await page.getByRole('heading', { name: 'Pengiriman' }).waitFor();

        await visit(page, '/search?q=kaus');
        await page.locator('.commerce-search-page').waitFor();
        await capture(page, `${screen}-search`);

        await visit(page, '/halaman-yang-tidak-ada', 404);
        await page.getByRole('heading', { name: 'Halaman tidak ditemukan' }).waitFor();
        assert.equal(await page.locator('.commerce-header').count(), 1);
        await capture(page, `${screen}-404`);

        const footer = page.locator('footer');
        await footer.getByRole('link', { name: 'Tentang kami' }).waitFor();
        await footer.getByRole('list', { name: 'Pembayaran' }).getByText('Transfer bank').waitFor();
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
        await page.getByRole('heading', { name: 'Supima Cotton Crew Neck T-Shirt' }).waitFor();
        await page.locator('label[for="opt-1-color-off-white"]').click();
        await page.locator('label[for="opt-1-size-m"]').click();
        await capture(page, `${screen}-product`);
        const added = page.waitForResponse((response) => response.request().method() === 'POST' && /\/cart\/items$/.test(new URL(response.url()).pathname));
        await page.locator('.commerce-product__summary').getByRole('button', { name: 'Tambah ke keranjang' }).click();
        assert((await added).ok());

        await visit(page, '/cart');
        await page.locator('main').getByText('Supima Cotton Crew Neck T-Shirt').first().waitFor();
        await capture(page, `${screen}-cart`);
        await page.locator('main a[href$="/checkout"]').first().click();
        await page.waitForURL(signIn);
        const login = page.locator('#account-panel-login');
        await login.locator('input[name="email"]').fill('customer@example.com');
        await login.locator('input[name="password"]').fill('password');
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL('**/checkout');
        await page.locator('main').getByText('Supima Cotton Crew Neck T-Shirt').first().waitFor();

        await page.getByRole('radio', { name: /Reguler/ }).first().check();
        await page.getByRole('radio', { name: /Transfer bank/ }).check();
        const terms = page.locator('input[name="terms"]');
        if (await terms.count()) await terms.check();
        assert(await noOverflow(page), 'Horizontal overflow on checkout');
        const submit = page.getByRole('button', { name: 'Buat pesanan', exact: true });
        await submit.scrollIntoViewIfNeeded();
        await capture(page, `${screen}-checkout`);
        await submit.click();
        await page.waitForURL(/\/order\/[^/]+$/);
        await page.locator('main').getByText(/Supima Cotton Crew Neck T-Shirt/).first().waitFor();
        await page.locator('main').getByText(/5260 123 456/).first().waitFor();
        await capture(page, `${screen}-order`);

        await visit(page, '/account/orders');
        assert(await page.locator('main a[href*="/account/orders/"]').count() >= 6, 'The demo customer sees the seeded orders and the new one');
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
}
