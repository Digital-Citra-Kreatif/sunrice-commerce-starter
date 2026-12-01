# Sunrice Commerce Starter

Sela Rajut is an Indonesian knitwear demo storefront for Sunrice Commerce. It combines an editable Sunrice CMS homepage and editorial pages with Commerce’s catalog, variant gallery, inventory, IDR pricing, search, filters, wishlist, cart, checkout and orders. Sunrice Account handles sign-in, verification, profile and the account menu.

## Start a local demo

Use Linux with PHP 8.4+, Composer 2, SQLite, and the Laravel and Sunrice PHP extensions, including PDO SQLite, GD and Fileinfo. A local install uses no API keys, Node build or external asset services.

```bash
git clone git@github.com:Digital-Citra-Kreatif/sunrice-commerce-starter.git
cd sunrice-commerce-starter
bin/demo-install
cd .demo
php artisan serve --host=127.0.0.1 --port=8765
```

Open [Sela Rajut](http://127.0.0.1:8765). The script accepts an optional path for a new Laravel app, such as `bin/demo-install /tmp/sela-demo`. It refuses to replace an existing directory. Use `php artisan sela:sample --yes` inside an already installed demo to add missing samples. The installer requires `APP_ENV=local` or `testing`, the two Sela flags, and Indonesian as the primary CMS language. It refuses a catalog with other SKUs and keeps existing entries, stock, media, vouchers, shipping settings and homepage assignments.

To try checkout, add any available size and color. On the sign-in screen, use **Buat akun** for a new account or **Masuk** if you already have one. The demo records verification emails in `.demo/storage/logs/laravel.log`. Open the signed link at the demo’s configured `APP_URL` to resume checkout with your cart. Use a sample Indonesian address and the simulated shipping and cash-on-delivery options. `SELA10` takes 10% off the first order. The resulting order appears in your account. The demo collects no payment and books no shipment.

To use the admin in this isolated demo, create a local administrator with `php artisan sunrice:make-admin` and open `/admin`. The installer creates no fixed login credentials.

## Use the package in a Sunrice app

Add the private VCS repository in the Laravel root and install the package with per-dependency development allowances.

```bash
composer config repositories.sunrice-starter vcs git@github.com:Digital-Citra-Kreatif/sunrice-commerce-starter.git
composer require digital-citra-kreatif/sunrice-commerce-starter:dev-main sunrice/commerce:@dev
php artisan vendor:publish --tag=sela-config
php artisan vendor:publish --tag=sela-assets
```

The host needs its own Sunrice panel provider with CMS, Account and Commerce registered in that order, a user model with `HasRoles` and `Notifiable`, and the normal Sunrice install, asset and media setup. See [the demo provider](demo/stubs/StorePanelProvider.php), [user model](demo/stubs/User.php) and [installer](bin/demo-install). Set `SELA_STOREFRONT=true` to select Sela’s page layout. `SELA_DEMO=true` labels simulated storefront messaging and is only intended for the local sample.

- Tune `config/sela.php` for the wordmark and catalog path. Sample links and copy assume Indonesian and the default Commerce product collection, category routes and site root.
- Edit the `Sela Rajut` CMS collection to change homepage copy and photography, journal, story, store information and shopper help. Fresh demos use the short sample titles. Existing CMS entries keep their content on a reseed. Blade owns the home merchandising composition, navigation and shared layout. The package registers `cms.sela-home` and `cms.sela-editorial` as app-view fallbacks, so host views at those paths take precedence.
- Manage products and categories in Sunrice, and checkout, shipping and vouchers in Commerce. Featured items use Commerce’s featured flag. The listing uses the native product query and facets. Product photos, color images, pricing, stock state and size tables are entered through the native Commerce product fields.
- The home account section leads guests to the native sign-in page and signed-in shoppers to their overview. The local sample sets Sunrice Account to password sign-in with a single registration form. It disables emailed login codes and Google sign-in because each can create a second account entry path while registration is open. Password recovery and email verification stay with Account. For an existing host, use **Settings → Accounts** to turn off emailed login codes and Google sign-in if adopting the same flow. An existing passwordless shopper can set a password through **Lupa kata sandi?**. The starter leaves settings on an existing host under that host’s control unless its local sample installer is run.
- Orders, profile and favorites use the installed packages. Live fulfillment, gateways, store appointments, a rewards or affiliate program, a native mobile app and external tracking are outside the starter.

## Compatibility

The tested dependency set is Laravel 13.44.1, PHP 8.4.1, Sunrice Admin 0.8.1, CMS 0.8.1, Account 0.2.1 and Commerce `dev-main` at `c9ae9275d1c2a178b13ede5e367a5b7e48cc6229`. The latest available Commerce tag during verification was v0.4.0. Its Composer manifest does not require Sunrice Account, and it predates the Accounts profile handoff. The starter therefore uses an explicit development revision. Composer still reads dependency metadata from `dev-main` for a commit reference. Keep the host app’s lockfile for repeatable installs and replace the commit reference once a compatible Commerce tag ships.

## Verification

```bash
php tests/seed.php           # Add an app directory argument if it differs from .demo
npm ci
npx playwright install chromium
npm run test:browser         # Start the Laravel server first
```

The browser suite creates an account, verifies via the local mail log, and creates an order using only demo rates and local COD. It consumes a unit of demo stock and is intended for a disposable app. It also checks editorial links, collection and sale filters, search, gallery and variant availability, wishlist, cart, profile, checkout, order history and mobile overflow. It saves screenshots in ignored `test-results/`. For custom paths, set `SELA_APP`, `SELA_URL` and, optionally, `SELA_SCREENSHOTS`. Match the demo app’s `APP_URL` to `SELA_URL` for signed email links.

See [verification results](docs/verification.md), [upstream candidates](docs/upstream-candidates.md), [photography and fonts](docs/assets.md) and [reference notes](docs/reference.md).
