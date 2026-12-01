const assert = require('node:assert/strict');
const { readFile, mkdir } = require('node:fs/promises');
const { setTimeout: delay } = require('node:timers/promises');
const path = require('node:path');
const { test } = require('node:test');
const { chromium } = require('playwright');

const origin = process.env.SELA_URL ?? 'http://127.0.0.1:8765';
const app = process.env.SELA_APP ?? path.join(__dirname, '..', '.demo');
const results = process.env.SELA_SCREENSHOTS ?? path.join(__dirname, '..', 'test-results');

async function visit(page, route) {
    const response = await page.goto(`${origin}${route}`, { waitUntil: 'domcontentloaded' });
    assert.equal(response.status(), 200, route);
}

async function capture(page, name) {
    await mkdir(results, { recursive: true });
    await page.evaluate(() => document.fonts.ready);
    await page.screenshot({ path: path.join(results, `${name}.png`) });
}

async function verificationLink(email) {
    const log = await readFile(path.join(app, 'storage', 'logs', 'laravel.log'), 'utf8');
    const recipient = log.lastIndexOf(`To: ${email}`);
    assert(recipient >= 0, 'The log mailer should address the verification message to the new account');
    const afterRecipient = log.slice(recipient);
    const decoded = afterRecipient.replace(/=\r?\n/g, '').replaceAll('=3D', '=').replaceAll('&amp;', '&');
    const link = decoded.match(/https?:\/\/[^"'\s<>]+\/account\/verify\/[^"'\s<>]+/);
    assert(link, 'The local log mailer should record the account verification link');
    return link[0];
}

test('desktop storefront, wishlist, cart, verified account, voucher and COD order', { timeout: 90000 }, async () => {
    const browser = await chromium.launch();
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    page.setDefaultTimeout(9000);
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    try {
        await visit(page, '/');
        await page.getByRole('heading', { name: 'Rajut untuk jeda dan perjalanan.' }).waitFor();
        await page.locator('.sela-hero img').evaluate((image) => image.decode());
        await capture(page, 'desktop-home');
        await page.getByRole('link', { name: 'Jelajahi koleksi' }).click();
        assert.equal(await page.locator('.commerce-card').count(), 3);
        await capture(page, 'desktop-catalog');

        await page.locator('#commerce-shop-q').fill('Lajur');
        await page.getByRole('button', { name: 'Cari', exact: true }).click();
        assert.deepEqual(await page.locator('.commerce-card__title').allTextContents(), ['Polo Lajur']);
        await visit(page, '/products?on_sale=1&sort=price');
        assert.deepEqual(await page.locator('.commerce-card__title').allTextContents(), ['Polo Lajur']);
        await visit(page, '/products/category/sweater');
        assert.deepEqual(await page.locator('.commerce-card__title').allTextContents(), ['Sweater Teduh']);
        await page.getByRole('link', { name: /Sweater Teduh/ }).click();
        await page.getByRole('heading', { name: 'Sweater Teduh' }).waitFor();
        await capture(page, 'desktop-product');
        await page.getByRole('button', { name: 'Berikutnya' }).first().click();
        await page.locator('.commerce-gallery__thumbs [data-commerce-thumb="1"][aria-current="true"]').waitFor();
        await page.getByText('Panduan ukuran', { exact: true }).filter({ visible: true }).first().click();
        await page.getByRole('columnheader', { name: 'Lebar dada' }).waitFor();
        await page.locator('label[for="opt-1-color-kopi"]').click();
        const buy = page.locator('.commerce-buy').getByRole('button', { name: 'Tambah ke keranjang' });
        assert(await buy.isDisabled(), 'Kopi / S should be unavailable');
        await page.locator('label[for="opt-1-size-m"]').click();
        assert.equal(await buy.isDisabled(), false, 'Kopi / M should be available');
        const saved = page.waitForResponse((response) => response.request().method() === 'POST' && new URL(response.url()).pathname === '/wishlist/items');
        await page.getByRole('button', { name: 'Simpan ke wishlist' }).first().click();
        assert.equal((await saved).status(), 200);
        await visit(page, '/wishlist');
        await page.locator('main').getByText('Sweater Teduh', { exact: true }).waitFor();

        await visit(page, '/products/sweater-teduh');
        await page.locator('label[for="opt-1-color-kopi"]').click();
        await page.locator('label[for="opt-1-size-m"]').click();
        const added = page.waitForResponse((response) => response.request().method() === 'POST' && /\/cart\/items$/.test(new URL(response.url()).pathname));
        await buy.click();
        assert((await added).status() < 400);
        await visit(page, '/cart');
        await page.locator('main').getByText('Sweater Teduh', { exact: true }).first().waitFor();
        await capture(page, 'desktop-cart');
        await visit(page, '/checkout');
        assert.equal(new URL(page.url()).pathname, '/account/login');

        const email = `sela-${Date.now()}@example.test`;
        const password = `Demo-${Date.now()}-Rajut!`;
        await page.getByRole('link', { name: 'Buat akun' }).click();
        await page.locator('input[name="name"]').fill('Pembeli Sela');
        await page.locator('input[name="email"]').fill(email);
        await page.locator('input[name="password"]').fill(password);
        await page.locator('input[name="password_confirmation"]').fill(password);
        // The native Account form has a one-second honeypot threshold.
        await delay(1100);
        await page.getByRole('button', { name: 'Buat akun' }).click();
        await page.getByRole('heading', { name: 'Masuk' }).waitFor();
        const link = new URL(await verificationLink(email));
        const response = await page.goto(`${origin}${link.pathname}${link.search}`);
        assert.equal(response.status(), 200);
        await visit(page, '/account/profile');
        await page.locator('main').getByText('Profil', { exact: true }).first().waitFor();
        assert.equal(await page.locator('input[name="name"]').inputValue(), 'Pembeli Sela');

        await visit(page, '/checkout');
        const orderPath = await placeOrder(page);
        await visit(page, '/account/orders');
        await page.locator('main a[href*="/account/orders/"]').first().click();
        await page.waitForURL(/\/account\/orders\/\d+$/);
        await page.locator(`main a[href$="${orderPath}"]`).first().waitFor();
        await page.getByRole('button', { name: 'Keluar', exact: true }).click();
        const gated = await page.goto(`${origin}${orderPath}`);
        assert.equal(gated.status(), 200);
        assert.equal(new URL(page.url()).pathname, '/account/login');
        await page.locator('input[name="email"]').fill(email);
        await page.locator('input[name="password"]').fill(password);
        await page.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(`**${orderPath}`);
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
});

test('mobile editorial navigation, collection and product fit the viewport', { timeout: 45000 }, async () => {
    const browser = await chromium.launch();
    const page = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
    page.setDefaultTimeout(9000);
    try {
        await visit(page, '/');
        await capture(page, 'mobile-home');
        await page.getByLabel('Menu', { exact: true }).click();
        await page.locator('.sela-menu').getByRole('link', { name: 'Jurnal' }).click();
        await page.getByRole('heading', { name: 'Jurnal Sela' }).waitFor();
        await page.getByRole('link', { name: 'Merawat rajut setelah dipakai' }).click();
        await page.getByRole('heading', { name: 'Merawat rajut setelah dipakai' }).waitFor();
        for (const route of ['/kisah', '/toko', '/panduan', '/bantuan', '/products', '/products/polo-lajur', '/cart', '/account/login']) {
            await visit(page, route);
            assert(await page.locator('main h1').isVisible(), route);
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `Horizontal overflow on ${route}`);
        }
        await visit(page, '/products');
        await capture(page, 'mobile-catalog');
        await visit(page, '/products/polo-lajur');
        await capture(page, 'mobile-product');
    } finally {
        await browser.close();
    }
});

async function placeOrder(page) {
    await page.getByRole('button', { name: 'Tambah alamat' }).click();
    const address = page.getByRole('dialog');
    await address.locator('input[name="shipping_address[phone]"]').fill('081200000000');
    await address.locator('select[name="shipping_address[province_code]"]').selectOption('32');
    await address.locator('select[name="shipping_address[city_code]"]').selectOption('32.73');
    await address.locator('select[name="shipping_address[district_code]"]').selectOption('32.73.01');
    await address.locator('input[name="shipping_address[line1]"]').fill('Jalan Contoh 10');
    await address.locator('input[name="shipping_address[postal_code]"]').fill('40212');
    await address.getByRole('button', { name: 'Gunakan alamat ini' }).click();
    const shipping = page.getByRole('radio', { name: /Pengiriman reguler/ });
    await shipping.check();
    await page.locator('#checkout-voucher-code').fill('SELA10');
    await page.getByRole('button', { name: 'Pakai', exact: true }).click();
    await page.locator('.commerce-voucher-chip').getByText('SELA10', { exact: true }).waitFor();
    await page.getByText('Rp370.100', { exact: true }).first().waitFor();
    await page.getByRole('radio', { name: /Bayar di tempat/ }).check();
    await capture(page, 'desktop-checkout');
    await page.setViewportSize({ width: 390, height: 844 });
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Horizontal overflow on mobile checkout');
    await capture(page, 'mobile-checkout');
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.getByRole('button', { name: 'Buat pesanan', exact: true }).click();
    await page.waitForURL(/\/order\/[^/]+$/);
    await page.locator('main').getByText(/Sweater Teduh/).first().waitFor();
    return new URL(page.url()).pathname;
}
