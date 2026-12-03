const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { readFile, mkdir } = require('node:fs/promises');
const { setTimeout: delay } = require('node:timers/promises');
const path = require('node:path');
const { test } = require('node:test');
const { chromium } = require('playwright');

const origin = process.env.SELA_URL ?? 'http://127.0.0.1:8765';
const app = process.env.SELA_APP ?? path.join(__dirname, '..', '.demo');
const results = process.env.SELA_SCREENSHOTS ?? path.join(__dirname, '..', 'test-results');
const storeLogin = '/account/portal/store/login';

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

    for (const destination of ['cart', 'wishlist']) {
        test(`${width}px ${destination} success toast opens its link from the whole box`, () => toastFlow(width, destination));
    }

    test(`${width}px email-code screen keeps the native sign-in flow`, {
        skip: !process.env.SELA_TEST_EMAIL_CODE,
    }, async () => {
        const browser = await chromium.launch();
        const mobile = width < 820;
        const email = `sela-code-${width}-${Date.now()}@example.test`;
        const unknown = `unknown-${email}`;
        const setup = (action, address) => execFileSync('php', [path.join(__dirname, 'account-fixture.php'), app, action, address]);
        try {
            setup('passwordless', email);
            const page = await browser.newPage({ viewport: { width, height: 844 }, isMobile: mobile, hasTouch: mobile });
            const login = page.getByRole('heading', { name: 'Masuk', exact: true });
            const requestCode = async (address) => {
                await page.getByLabel('Email', { exact: true }).fill(address);
                await page.getByRole('button', { name: 'Masuk dengan kode email' }).click();
                await page.waitForURL(`**${storeLogin}/code`);
            };
            await visit(page, '/account/login');
            assert.equal(new URL(page.url()).pathname, storeLogin);
            await login.waitFor();
            assert.equal(await page.getByRole('link', { name: 'Buat akun', exact: true }).count(), 1);
            assert.equal(await page.locator('main button.account-button--primary').textContent(), 'Masuk');
            assert.equal(await page.locator('main .account-auth__hint').count(), 0);

            await requestCode(unknown);
            const card = page.locator('.sela-code');
            await card.getByRole('heading', { name: 'Masukkan kode', exact: true }).waitFor();
            const status = card.getByRole('status');
            assert.equal(await status.count(), 1);
            assert.equal((await status.textContent()).trim(), `Jika email terdaftar, kode dikirim ke ${unknown}.`);
            const codeInput = card.getByRole('textbox', { name: 'Kode masuk' });
            assert.equal(await codeInput.getAttribute('autocomplete'), 'one-time-code');
            assert.equal(await codeInput.getAttribute('inputmode'), 'numeric');
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width);
            const resend = card.getByRole('button', { name: 'Kirim ulang kode' });
            const back = card.getByRole('link', { name: 'Kembali ke Masuk' });
            for (const target of [resend, back, card.getByRole('button', { name: 'Masuk' })]) {
                assert((await target.boundingBox()).height >= 44);
            }
            await codeInput.fill('00000000000000000000');
            await codeInput.press('Enter');
            await card.getByRole('alert').filter({ hasText: 'Kode salah atau kedaluwarsa.' }).waitFor();
            assert.equal(await codeInput.getAttribute('aria-describedby'), 'sela-code-note account-error-code');
            await resend.click();
            await card.locator('#account-error-email').waitFor();
            setup('assert-unknown', unknown);
            await back.click();
            await page.waitForURL(`**${storeLogin}`);

            await visit(page, '/products/polo-lajur');
            const buy = page.locator(mobile ? '.commerce-buy-bar' : '.commerce-buy').getByRole('button', { name: 'Tambah ke keranjang' });
            await buy.click();
            await page.locator('.commerce-toast--cart-success').waitFor();
            await visit(page, '/cart');
            await page.locator('main a[href$="/checkout"]').first().click();
            await page.waitForURL(`**${storeLogin}`);
            await requestCode(email);
            const log = await readFile(path.join(app, 'storage', 'logs', 'laravel.log'), 'utf8');
            assert(!log.includes(`To: ${unknown}`), 'An unknown address must not receive a code');
            const recipient = log.lastIndexOf(`To: ${email}`);
            assert(recipient >= 0, 'The existing account should receive a code');
            const subject = log.slice(recipient).match(/^Subject: .*?: (\d{6})\r?$/m);
            assert(subject, 'The synthetic message should contain the login code');
            if (process.env.SELA_CAPTURE_EMAIL_CODE) await capture(page, `code-${width}`);
            await codeInput.fill(subject[1]);
            await codeInput.press('Enter');
            await page.waitForURL('**/checkout');
            await page.locator('main').getByText(/Polo Lajur/).first().waitFor();
        } finally {
            await browser.close();
        }
    });

    test(`${width}px native size guide popup and fragment fallback`, {
        timeout: 45000,
        skip: process.env.SELA_REQUIRE_SIZE_GUIDE_POPUP !== '1',
    }, () => sizeGuidePopup(width));
}

async function toastFlow(width, destination) {
    const browser = await chromium.launch();
    const mobile = width < 820;
    const wishlist = destination === 'wishlist';
    try {
        const page = await browser.newPage({ viewport: { width, height: 844 }, isMobile: mobile, hasTouch: mobile });
        await visit(page, '/products/polo-lajur');
        const buyBar = page.locator('.commerce-buy-bar');
        const trigger = wishlist
            ? page.getByRole('button', { name: 'Simpan ke wishlist' }).first()
            : page.locator(mobile ? '.commerce-buy-bar' : '.commerce-buy').getByRole('button', { name: 'Tambah ke keranjang' });
        await (width === 360 ? trigger.tap() : trigger.click());
        const toast = page.locator(wishlist
            ? '[data-commerce-collection="wishlist"] + .commerce-toast--collection-success'
            : '.commerce-toast--cart-success');
        const message = toast.getByRole('status');
        const link = toast.getByRole('link', { name: wishlist ? 'Lihat wishlist' : 'Lihat keranjang' });
        await message.waitFor();
        if (wishlist) assert.equal(await message.textContent(), 'Disimpan ke wishlist.');
        assert.equal(await toast.locator('a, button, [tabindex]').count(), 1);
        assert.equal(new URL(await link.getAttribute('href')).pathname, `/${destination}`);
        const bounds = await toast.boundingBox();
        assert(bounds.height < 120, 'The toast should fit its content');
        if (mobile) {
            const bar = await buyBar.boundingBox();
            assert(bounds.y + bounds.height <= bar.y, 'The toast must leave the buy bar clear');
        }
        const point = await message.evaluate((node) => {
            const messageBox = node.getBoundingClientRect();
            const box = node.parentElement.getBoundingClientRect();
            const x = messageBox.x + messageBox.width / 2;
            const y = messageBox.y + messageBox.height / 2;
            const link = node.parentElement.querySelector('a');
            const hitsLink = (hitX, hitY) => Boolean(document.elementFromPoint(hitX, hitY)?.closest('a') === link);
            return {
                x, y,
                hits: [
                    hitsLink(x, y),
                    hitsLink(box.left + 6, y),
                    hitsLink(box.right - 6, y),
                    hitsLink(x, box.top - 4),
                ],
            };
        });
        assert.deepEqual(point.hits, [true, true, true, false]);
        if (width === 390) {
            await page.keyboard.press('Tab');
            assert.deepEqual(await link.evaluate((anchor) => {
                const ring = getComputedStyle(anchor, '::after');
                return [anchor === document.activeElement, ring.outlineStyle, ring.outlineOffset];
            }), [true, 'solid', '-4px']);
            await page.keyboard.press('Enter');
        } else if (mobile) {
            await page.touchscreen.tap(point.x, point.y);
        } else {
            await page.mouse.click(point.x, point.y);
        }
        await page.waitForURL(`**/${destination}`);
        await page.locator('main').getByText('Polo Lajur', { exact: true }).first().waitFor();

        if (wishlist && !mobile) {
            await visit(page, '/products/polo-lajur');
            await page.locator('[data-commerce-collection="wishlist"] button[aria-pressed="true"]').first().click();
            await message.filter({ hasText: 'Dihapus dari wishlist.' }).waitFor();
            assert.equal(await link.evaluate((anchor) => getComputedStyle(anchor, '::after').content), 'none');

            const compare = page.locator('[data-commerce-collection="compare"]').first();
            await compare.getByRole('button').click();
            const compareLink = page.locator('[data-commerce-collection="compare"] + .commerce-toast--collection-success').getByRole('link');
            await compareLink.waitFor();
            assert.equal(await compareLink.evaluate((anchor) => getComputedStyle(anchor, '::after').content), 'none');
        }
    } finally {
        await browser.close();
    }
}

async function sizeGuidePopup(width) {
    const browser = await chromium.launch();
    const mobile = width < 820;
    const options = { viewport: { width, height: mobile ? 760 : 900 }, isMobile: mobile, hasTouch: mobile };
    const route = '/products/sweater-teduh';
    try {
        const page = await browser.newPage(options);
        page.setDefaultTimeout(9000);
        await visit(page, route);
        const guide = page.getByRole('link', { name: 'Lihat panduan ukuran' });
        const dialog = page.getByRole('dialog', { name: 'Panduan ukuran' });
        const close = dialog.getByRole('button', { name: 'Tutup' });
        const body = dialog.locator('[data-commerce-dialog-body]');
        const scroll = () => page.evaluate(() => scrollY);
        const waitForGuideFocus = () => page.waitForFunction(() => document.activeElement.matches('.sela-size-guide a'));
        await page.waitForFunction(() => document.querySelector('.sela-size-guide a')?.getAttribute('aria-haspopup') === 'dialog');
        if (mobile) {
            await page.addStyleTag({ content: 'html.sela-site { --sela-safe-left: 16px; --sela-safe-right: 16px; --sela-safe-top: 24px; --sela-safe-bottom: 24px; }' });
            await guide.evaluate((link) => window.scrollBy(0, link.getBoundingClientRect().bottom - innerHeight + 125));
            await page.locator('.commerce-buy-bar.is-visible').waitFor();
        }
        const restingScroll = await scroll();
        await guide.click();
        await dialog.waitFor();
        assert(await dialog.evaluate((element) => element.matches(':modal')));
        assert.equal(await scroll(), restingScroll);
        assert.equal(new URL(page.url()).hash, '');
        assert.equal(await page.locator('#size-guide table').count(), 1);
        assert(await close.evaluate((element) => document.activeElement === element));
        await dialog.getByRole('columnheader', { name: 'Lebar dada' }).waitFor();
        await capture(page, `size-guide-${width}`);
        await close.click();
        await dialog.waitFor({ state: 'hidden' });
        await waitForGuideFocus();
        assert.equal(await scroll(), restingScroll);

        await page.keyboard.press('Enter');
        await dialog.waitFor();
        await body.locator('table').evaluate((table) => {
            // Enlarge the existing table to exercise both scroll axes without changing the sample catalog.
            for (const row of table.rows) {
                for (let cell = 0; cell < 10; cell++) {
                    const measurement = row.appendChild(document.createElement(row.cells[0].tagName));
                    measurement.textContent = `Kolom ukuran ${cell + 1}`;
                    measurement.style.whiteSpace = 'nowrap';
                }
            }
            const measurements = table.tBodies[0];
            for (let row = 0; row < 45; row++) measurements.append(measurements.rows[0].cloneNode(true));
        });
        await page.keyboard.press('Tab');
        assert(await body.evaluate((element) => document.activeElement === element));
        const before = await body.evaluate((element) => ({ x: element.scrollWidth - element.clientWidth, y: element.scrollHeight - element.clientHeight }));
        assert(before.x > 0 && before.y > 0, 'The dialog body should scroll on both axes');
        await page.keyboard.press('End');
        await page.keyboard.press('ArrowRight');
        await page.waitForFunction(() => {
            const region = document.activeElement;
            return region.matches('[data-commerce-dialog-body]') && region.scrollLeft > 0 && region.scrollTop > 0;
        });
        assert.equal(await scroll(), restingScroll);
        if (mobile) {
            const panel = await dialog.boundingBox();
            const bar = await page.locator('.commerce-buy-bar.is-visible').boundingBox();
            assert(panel.y >= 24 && panel.y + panel.height <= bar.y - 7);
        }
        await capture(page, `size-guide-${width}-overflow`);
        await page.keyboard.press('Escape');
        await dialog.waitFor({ state: 'hidden' });
        await waitForGuideFocus();
        assert.equal(await scroll(), restingScroll);

        const noScript = await browser.newPage({ ...options, javaScriptEnabled: false });
        await visit(noScript, route);
        await noScript.getByRole('link', { name: 'Lihat panduan ukuran' }).click();
        assert.equal(new URL(noScript.url()).hash, '#size-guide');
        const fallback = noScript.locator('#size-guide');
        const column = fallback.getByRole('columnheader', { name: 'Lebar dada' });
        if (! await column.isVisible()) await fallback.locator('summary').click();
        await column.waitFor();
        assert.equal(await noScript.getByRole('dialog').count(), 0);
        await capture(noScript, `size-guide-${width}-no-js`);
    } finally {
        await browser.close();
    }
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
        const homeTitle = page.getByRole('heading', { name: 'Rajut sehari-hari' });
        await homeTitle.waitFor();
        assert(await homeTitle.evaluate((heading) => getComputedStyle(heading).fontFamily.startsWith('Poppins')));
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
        const floating = page.locator('.commerce-buy-bar');
        if (mobile) {
            await floating.waitFor();
            await floating.getByRole('link', { name: 'Keranjang' }).tap({ trial: true });
            await page.getByRole('status').filter({ hasText: 'Foto 1 dari 2' }).waitFor();
        }
        await capture(page, `${screen}-product-rest`);
        await page.getByRole('button', { name: 'Berikutnya' }).first().click();
        await page.locator('.commerce-gallery__thumbs [data-commerce-thumb="1"][aria-current="true"]').waitFor({ state: 'attached' });
        await page.locator('#size-guide').getByText('Panduan ukuran', { exact: true }).filter({ visible: true }).first().click();
        await page.getByRole('columnheader', { name: 'Lebar dada' }).waitFor();
        const sizeDialog = page.getByRole('dialog', { name: 'Panduan ukuran' });
        if (await sizeDialog.isVisible()) {
            await page.keyboard.press('Escape');
            await sizeDialog.waitFor({ state: 'hidden' });
        }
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
        if (mobile) {
            await page.getByRole('status').filter({ hasText: 'Foto 2 dari 2' }).waitFor();
            await page.locator('.commerce-product__summary').scrollIntoViewIfNeeded();
            await capture(page, `${screen}-product-options`);
            await page.locator('footer').scrollIntoViewIfNeeded();
            await floating.waitFor();
        }
        const added = page.waitForResponse((response) => response.request().method() === 'POST' && /\/cart\/items$/.test(new URL(response.url()).pathname));
        await (mobile ? floating.getByRole('button', { name: 'Tambah ke keranjang' }) : buy).click();
        assert((await added).status() < 400);
        if (mobile) {
            await page.locator('.commerce-toast').first().waitFor();
            await floating.getByRole('link', { name: 'Keranjang' }).tap();
            await page.waitForURL('**/cart');
            const cartLink = dock.getByRole('link', { name: /Keranjang/ });
            assert.equal(await cartLink.locator('[data-commerce-cart-count]').textContent(), '1');
            assert.equal(await cartLink.getAttribute('aria-current'), 'page');
        } else {
            await visit(page, '/cart');
        }
        await page.locator('main').getByText('Sweater Teduh', { exact: true }).first().waitFor();
        await capture(page, `${screen}-cart`);
        await page.locator('main a[href$="/checkout"]').first().click();
        await page.waitForURL(`**${storeLogin}`);
        assert.equal(new URL(page.url()).pathname, storeLogin);
        assert.equal(await dock.count(), 0);
        await page.getByRole('heading', { name: 'Masuk', exact: true }).waitFor();
        assert.equal(await page.getByRole('link', { name: 'Buat akun' }).count(), 1);
        assert.equal(await page.locator('main button.account-button--primary').textContent(), 'Masuk');
        assert.equal(await page.locator('main .account-auth__hint').count(), 0);
        await capture(page, `${screen}-login`);
        await page.getByRole('link', { name: 'Lupa kata sandi?' }).click();
        await page.getByRole('heading', { name: 'Lupa kata sandi?' }).waitFor();
        await page.getByRole('link', { name: 'Kembali ke Masuk' }).click();
        await page.getByRole('link', { name: 'Kirim ulang verifikasi' }).click();
        await page.getByRole('heading', { name: 'Verifikasi email' }).waitFor();
        await page.getByRole('link', { name: 'Kembali ke Masuk' }).click();

        const email = `sela-${Date.now()}@example.test`;
        const password = `Demo-${Date.now()}-Rajut!`;
        await page.getByRole('link', { name: 'Buat akun' }).click();
        await page.getByRole('heading', { name: 'Buat akun' }).waitFor();
        assert.equal(await page.getByRole('link', { name: 'Masuk', exact: true }).count(), 1);
        assert.equal(await page.locator('main input[name="phone"], main input[name="accepts_marketing"]').count(), 0);
        await capture(page, `${screen}-signup`);
        await page.locator('input[name="name"]').fill('Pembeli Sela');
        await page.locator('input[name="email"]').fill(email);
        await page.locator('input[name="password"]').fill(password);
        await page.locator('input[name="password_confirmation"]').fill(password);
        // The native Account form has a one-second honeypot threshold.
        await delay(1100);
        await page.getByRole('button', { name: 'Buat akun' }).click();
        await page.getByRole('heading', { name: 'Masuk' }).waitFor();
        await page.getByText('Cek email untuk melanjutkan.').waitFor();
        await page.getByText('Toko demo. Lihat tautan di log email.').waitFor();
        const link = new URL(await verificationLink(email));
        const response = await page.goto(`${origin}${link.pathname}${link.search}`);
        assert.equal(response.status(), 200);
        await page.waitForURL('**/checkout');
        await page.getByText('Pesanan demo. Tidak ada tagihan atau pengiriman.').waitFor();
        await page.locator('main').getByText(/Sweater Teduh/).first().waitFor();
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
        assert.equal(new URL(page.url()).pathname, storeLogin);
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
    test(`${width}px edge-to-edge product, back navigation, gallery and floating purchase clearance`, { timeout: 45000 }, () => mobileProduct(width));
}

async function mobileProduct(width) {
    const browser = await chromium.launch();
    const page = await browser.newPage({ viewport: { width, height: 844 }, isMobile: true, hasTouch: true });
    page.setDefaultTimeout(9000);
    try {
        await visit(page, '/products/sweater-teduh');
        const nav = page.getByRole('navigation', { name: 'Navigasi produk' });
        const back = nav.getByRole('link', { name: 'Kembali ke koleksi' });
        await back.tap();
        await page.waitForURL('**/products');
        await visit(page, '/products?sort=price');
        await page.getByRole('link', { name: /Sweater Teduh/ }).tap();
        await nav.getByRole('link', { name: 'Kembali', exact: true }).tap();
        await page.waitForURL('**/products?sort=price');
        await visit(page, '/products/sweater-teduh');

        const stage = page.locator('.commerce-gallery__stage');
        const bounds = await stage.boundingBox();
        assert.equal(bounds.x, 0);
        assert.equal(bounds.y, 0);
        assert.equal(bounds.width, width);
        assert(bounds.height >= 844 / 2);
        assert.equal(await page.locator('.sela-header').isVisible(), false);
        assert.equal(await page.locator('.commerce-breadcrumbs').isVisible(), false);
        assert.equal(await page.locator('.sela-dock').count(), 0);
        await page.addStyleTag({ content: 'html.sela-site { --sela-safe-left: 16px; --sela-safe-right: 22px; --sela-safe-top: 26px; --sela-safe-bottom: 24px; }' });
        await back.focus();
        assert(await back.evaluate((link) => link.matches(':focus-visible') && getComputedStyle(link).outlineStyle === 'solid'));
        for (const control of await nav.getByRole('link').all()) {
            const rect = await control.boundingBox();
            assert(rect.width >= 44 && rect.height >= 44 && rect.y >= 38);
            assert(rect.x >= 16 && rect.x + rect.width <= width - 22);
        }
        const floating = page.locator('.commerce-buy-bar.is-visible');
        const floatingCart = floating.getByRole('link', { name: 'Keranjang' });
        await floatingCart.tap({ trial: true });
        const bar = await floating.boundingBox();
        assert(bar.x >= 16 && bar.x + bar.width <= width - 22);
        assert(bar.y + bar.height <= 810);
        for (const control of [floatingCart, floating.getByRole('button', { name: 'Tambah ke keranjang' }), stage.getByRole('button', { name: 'Berikutnya' })]) {
            const rect = await control.boundingBox();
            assert(rect.width >= 44 && rect.height >= 44);
        }

        const cdp = await page.context().newCDPSession(page);
        await cdp.send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x: width * .85, y: 160 }] });
        for (const offset of [.72, .55, .35, .15]) {
            await cdp.send('Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [{ x: width * offset, y: 160 }] });
        }
        await cdp.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
        await page.getByRole('status').filter({ hasText: 'Foto 2 dari 2' }).waitFor();
        const activeSlide = stage.locator('.commerce-gallery__slide[tabindex="0"]');
        await activeSlide.focus();
        await page.keyboard.press('ArrowLeft');
        await page.getByRole('status').filter({ hasText: 'Foto 1 dari 2' }).waitFor();
        await page.keyboard.press('Enter');
        const dialog = page.getByRole('dialog');
        await dialog.waitFor();
        assert(await dialog.evaluate((element) => element.matches(':modal')));
        await page.keyboard.press('Escape');
        await dialog.waitFor({ state: 'hidden' });
        assert(await activeSlide.evaluate((slide) => document.activeElement === slide));

        const guide = page.getByRole('link', { name: 'Lihat panduan ukuran' });
        await guide.tap();
        await page.getByRole('columnheader', { name: 'Lebar dada' }).waitFor();
        const sizeDialog = page.getByRole('dialog', { name: 'Panduan ukuran' });
        if (await sizeDialog.isVisible()) {
            await page.keyboard.press('Escape');
            await sizeDialog.waitFor({ state: 'hidden' });
            assert(await guide.evaluate((element) => document.activeElement === element));
        } else {
            assert(await page.locator('#size-guide summary').evaluate((summary) => document.activeElement === summary));
        }
        const quantity = page.locator('.commerce-product__summary input[name="quantity"]');
        await quantity.fill('0');
        await quantity.blur();
        await page.locator('footer').scrollIntoViewIfNeeded();
        await floating.getByRole('button', { name: 'Tambah ke keranjang' }).tap();
        assert(await quantity.evaluate((field) => document.activeElement === field && !field.validity.valid));
        const footerLink = page.locator('footer nav a').last();
        await footerLink.evaluate((link) => window.scrollBy(0, link.getBoundingClientRect().top - (innerHeight - 55)));
        await footerLink.focus();
        assert(await footerLink.evaluate((link) => {
            const rect = link.getBoundingClientRect();
            return rect.bottom < document.querySelector('.commerce-buy-bar').getBoundingClientRect().top
                && link.contains(document.elementFromPoint(rect.left + 4, rect.top + 4));
        }));
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
    } finally {
        await browser.close();
    }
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
        await page.waitForURL((url) => url.pathname === storeLogin);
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
