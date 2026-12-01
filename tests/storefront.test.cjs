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
    await page.evaluate(async () => {
        await document.fonts.ready;
        const inViewport = [...document.images].filter((image) => {
            const rect = image.getBoundingClientRect();
            return rect.width && rect.bottom > 0 && rect.top < innerHeight;
        });
        await Promise.all(inViewport.map((image) => image.decode().catch(() => {})));
    });
    await page.screenshot({ path: path.join(results, `${name}.png`), animations: 'disabled' });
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

for (const width of [1440, 360, 390]) {
    test(`${width}px storefront, wishlist, cart, verified account, voucher and COD order`, { timeout: 90000 }, () => shoppingFlow(width));
}

async function shoppingFlow(width) {
    const browser = await chromium.launch();
    const mobile = width < 820;
    const screen = mobile ? `mobile-${width}` : 'desktop';
    const page = await browser.newPage({ viewport: { width, height: mobile ? 844 : 1000 }, isMobile: mobile, hasTouch: mobile });
    page.setDefaultTimeout(9000);
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    try {
        await visit(page, '/');
        await page.getByRole('heading', { name: 'Rajut untuk jeda dan perjalanan.' }).waitFor();
        await page.locator('.sela-hero img').evaluate((image) => image.decode());
        const dock = page.getByRole('navigation', { name: 'Navigasi belanja' });
        assert.equal(await dock.isVisible(), mobile);
        await capture(page, `${screen}-home`);
        await (mobile ? dock.getByRole('link', { name: 'Koleksi', exact: true }) : page.getByRole('link', { name: 'Jelajahi koleksi' })).click();
        assert.equal(await page.locator('.commerce-card').count(), 3);
        await capture(page, `${screen}-catalog`);

        await page.locator('#commerce-shop-q').fill('Lajur');
        await page.getByRole('button', { name: 'Cari', exact: true }).click();
        assert.deepEqual(await page.locator('.commerce-card__title').allTextContents(), ['Polo Lajur']);
        await visit(page, '/products?on_sale=1&sort=price');
        assert.deepEqual(await page.locator('.commerce-card__title').allTextContents(), ['Polo Lajur']);
        await visit(page, '/products/category/sweater');
        assert.deepEqual(await page.locator('.commerce-card__title').allTextContents(), ['Sweater Teduh']);
        if (mobile) assert.equal(await dock.getByRole('link', { name: 'Koleksi' }).getAttribute('aria-current'), 'location');
        await page.getByRole('link', { name: /Sweater Teduh/ }).click();
        await page.getByRole('heading', { name: 'Sweater Teduh' }).waitFor();
        assert.equal(await dock.count(), 0);
        if (mobile) {
            const stickyBuy = page.locator('.commerce-buy-bar');
            await stickyBuy.waitFor();
            assert.equal(await stickyBuy.evaluate((bar) => document.elementFromPoint(innerWidth / 2, innerHeight - 16)?.closest('.commerce-buy-bar') === bar), true);
        }
        await capture(page, `${screen}-product`);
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
        if (mobile) {
            await visit(page, '/products');
            const cartLink = dock.getByRole('link', { name: /Keranjang/ });
            assert.equal(await cartLink.locator('[data-commerce-cart-count]').textContent(), '1');
            await cartLink.tap();
            await page.waitForURL('**/cart');
            assert.equal(await cartLink.getAttribute('aria-current'), 'page');
        } else {
            await visit(page, '/cart');
        }
        await page.locator('main').getByText('Sweater Teduh', { exact: true }).first().waitFor();
        await capture(page, `${screen}-cart`);
        await page.locator('main a[href$="/checkout"]').first().click();
        await page.waitForURL('**/account/login');
        assert.equal(new URL(page.url()).pathname, '/account/login');
        assert.equal(await dock.count(), 0);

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
        if (mobile) assert.equal(await dock.getByRole('link', { name: 'Akun' }).getAttribute('aria-current'), 'location');

        await visit(page, '/checkout');
        assert.equal(await dock.count(), 0);
        const orderPath = await placeOrder(page, screen);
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
}

for (const width of [360, 390]) {
    test(`${width}px mobile safe area, touch targets, focus, filter overlay and editorial links`, { timeout: 45000 }, () => mobileNavigation(width));
}

async function mobileNavigation(width) {
    const browser = await chromium.launch();
    const page = await browser.newPage({ viewport: { width, height: 844 }, isMobile: true, hasTouch: true });
    page.setDefaultTimeout(9000);
    try {
        await visit(page, '/');
        const dock = page.getByRole('navigation', { name: 'Navigasi belanja' });
        const home = dock.getByRole('link', { name: 'Beranda' });
        assert.equal(await home.getAttribute('aria-current'), 'page');
        await page.addStyleTag({ content: 'html.sela-site { --sela-safe-left: 16px; --sela-safe-right: 12px; --sela-safe-bottom: 24px; }' });
        await home.focus();
        assert(await home.evaluate((link) => link.matches(':focus-visible') && getComputedStyle(link).outlineStyle === 'solid'));
        await page.keyboard.press('Tab');
        assert(await dock.getByRole('link', { name: 'Koleksi' }).evaluate((link) => document.activeElement === link));
        for (const link of await dock.getByRole('link').all()) {
            const bounds = await link.boundingBox();
            assert(bounds.width >= 44 && bounds.height >= 44);
            assert(bounds.x >= 16 && bounds.x + bounds.width <= width - 12);
            assert(bounds.y + bounds.height <= 820);
        }
        const footerLink = page.locator('footer nav a').last();
        await footerLink.evaluate((link) => {
            window.scrollBy(0, link.getBoundingClientRect().top - (innerHeight - 45));
        });
        await footerLink.focus();
        assert(await footerLink.evaluate((link) => {
            const rect = link.getBoundingClientRect();
            const top = document.querySelector('.sela-dock').getBoundingClientRect().top;
            return rect.top >= 0 && rect.bottom <= top && document.elementFromPoint(rect.left + 4, rect.top + 4) === link;
        }), 'Keyboard focus on the final footer link clears the 24px inset and dock');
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
        const filters = page.locator('[data-commerce-filters-open]');
        await filters.tap();
        const panel = page.locator('[data-commerce-filter-panel]');
        await panel.getByRole('checkbox', { name: 'Sedang promo' }).check();
        const apply = panel.locator('[data-commerce-filters-apply]');
        await apply.click({ trial: true });
        assert(await apply.evaluate((button) => {
            const rect = button.getBoundingClientRect();
            return button.contains(document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2));
        }), 'The native filter apply control sits above the shopping navigation');
        await page.keyboard.press('Escape');
        assert(await filters.evaluate((button) => document.activeElement === button));
        await dock.getByRole('link', { name: 'Akun' }).tap();
        await page.waitForURL('**/account/login');
    } finally {
        await browser.close();
    }
}

async function placeOrder(page, screen) {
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
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Horizontal overflow on checkout');
    const submit = page.getByRole('button', { name: 'Buat pesanan', exact: true });
    await submit.scrollIntoViewIfNeeded();
    await capture(page, `${screen}-checkout`);
    await submit.click();
    await page.waitForURL(/\/order\/[^/]+$/);
    await page.locator('main').getByText(/Sweater Teduh/).first().waitFor();
    return new URL(page.url()).pathname;
}
