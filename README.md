# Sunrice Commerce Starter

Sela Rajut is an Indonesian knitwear demo storefront for Sunrice Commerce. It combines an editable Sunrice CMS homepage and editorial pages with Commerce’s catalog, variant gallery, inventory, IDR pricing, search, filters, wishlist, cart, checkout and orders. Sunrice Account handles sign-in, verification, profile and the account menu.

## Start a local demo

Use Linux with PHP 8.4+, Composer 2, SQLite, and the Laravel and Sunrice PHP extensions, including PDO SQLite, GD and Fileinfo. A local install uses no API keys, Node build or external asset services.

```bash
git clone https://github.com/Digital-Citra-Kreatif/sunrice-commerce-starter.git
cd sunrice-commerce-starter
bin/demo-install
cd .demo
php artisan serve --host=127.0.0.1 --port=8765
```

Open [Sela Rajut](http://127.0.0.1:8765). The script accepts an optional path for a new Laravel app, such as `bin/demo-install /tmp/sela-demo`. It refuses to replace an existing directory. Use the in-place import below when Laravel and Sunrice Commerce are already installed.

To try checkout, add any available size and color. On the sign-in screen, use **Buat akun** for a new account or **Masuk** if you already have one. The demo records verification emails in `.demo/storage/logs/laravel.log`. Open the signed link at the demo’s configured `APP_URL` to resume checkout with your cart. Use a sample Indonesian address and the simulated shipping and cash-on-delivery options. `SELA10` takes 10% off the first order. The resulting order appears in your account. The demo collects no payment and books no shipment.

To use the admin in this isolated demo, create a local administrator with `php artisan sunrice:make-admin` and open `/admin`. The installer creates no fixed login credentials.

## Import into an existing Sunrice Commerce app

Once Sela is installed, use the shared Commerce command on a compatible Commerce build that provides `commerce:starter` and `Sunrice\Commerce\Starters\StarterRegistry`:

```bash
php artisan commerce:starter --list
php artisan commerce:starter sela --dry-run
php artisan commerce:starter sela
```

`php artisan sunrice-commerce:starter sela` is an alias. Both command names forward `--dry-run` and `--demo` to Sela. The shared command discovers Sela through Laravel’s package registration, so Sela must already be installed. Commerce 0.5.0 provides both names. You can also run `php artisan sela:import` directly with the same options.

To install the starter package anonymously against the supported Commerce release and stage it at once, run this from the app’s Laravel root if `repositories.sunrice-starter` is available in the app’s Composer configuration.

```bash
composer config repositories.sunrice-starter '{"type":"vcs","url":"https://github.com/Digital-Citra-Kreatif/sunrice-commerce-starter.git","no-api":true}' && composer require digital-citra-kreatif/sunrice-commerce-starter:dev-main --no-interaction --no-scripts && php artisan package:discover && php artisan sela:import
```

Use a reviewed checkout of this public repository if you want to check compatibility and the existing repository entry before Composer runs. From the app root, run `/path/to/sunrice-commerce-starter/bin/import-into-app --dry-run`, then repeat without `--dry-run` to import. The bootstrap checks for the supported Commerce release and refuses a different repository already using that key. Once installed, the import command can be rerun to stage missing files.

This path uses anonymous HTTPS Git through Composer and needs no GitHub account or token. The app needs Sunrice CMS, Account and Commerce on its panel, completed native migrations and a Commerce collection. Leave Laravel’s package discovery enabled for the starter, or register its service provider in the app. The host must already have the compatible Commerce release installed and locked. The bootstrap does not upgrade Commerce or rewrite its root constraint. If Composer fails, review its error and retry. A newly added VCS entry can remain for the retry.

**Default import.** Composer adds the repository and starter dependency to the host manifest and lockfile. The command skips Composer scripts, including Laravel’s default post-update hook that can republish vendor assets with `--force`. It runs package discovery explicitly, then publishes missing files to `config/sela.php` and `public/vendor/sela`. It keeps existing files, `.env`, application routes, the database, the homepage, and customer, shipping, payment, promotion and mail settings. It runs no migrations and creates no demo records. On an upgrade, compare any customized published assets with the new versions before deliberately republishing them.

**Activate and revert.** Set `SELA_STOREFRONT=true` in the host environment and refresh Laravel’s configuration cache using its normal deployment process, or run `php artisan config:clear` during local development. Sela replaces the default Commerce and Account layout choice. An explicitly configured custom layout and app-level view overrides retain precedence. The CMS still owns the current homepage. Set `SELA_STOREFRONT=false` and refresh the configuration again to return to the host’s prior layout selection. The staged files and any explicitly seeded data will remain.

**Optional demo data.** On a disposable local or testing app with Indonesian as its primary CMS language and the default Commerce catalog configuration, set `SELA_STOREFRONT=true` and `SELA_DEMO=true` yourself. Use the log mailer, refresh configuration, and run `php artisan commerce:starter sela --demo --dry-run`, then `php artisan commerce:starter sela --demo`. The direct equivalent is `php artisan sela:import --demo`. The first demo import refuses existing products, an assigned homepage, customer data, checkout setup, promotions, or conflicting page slugs. It creates the sample catalog and pages, assigns the demo homepage, and configures simulated checkout and the demo form fields. A repeat can fill missing sample content while retaining existing sample entries, stock, homepage and checkout settings. To remove a seeded demo, use a disposable app or restore its prior database and media backup.

- Tune `config/sela.php` for the wordmark, optional `catalog_path` override, or `editorial_links` as a label-to-path map. The default catalog link follows the installed CMS collection’s listing route. Links to sample editorial pages appear in demo mode.
- Edit the `Sela Rajut` CMS collection to change homepage copy and photography, journal, story, store information and shopper help. Fresh demos use the short sample titles. Existing CMS entries keep their content on a reseed. Blade owns the home merchandising composition, navigation and shared layout. The package registers `cms.sela-home` and `cms.sela-editorial` as app-view fallbacks, so host views at those paths take precedence.
- Manage products and categories in Sunrice, and checkout, shipping and vouchers in Commerce. Featured items use Commerce’s featured flag. The listing uses the native product query and facets. Product photos, color images, pricing, stock state and size tables are entered through the native Commerce product fields.
- Set `catalog.size_guide_presentation` to `'popup'` in the host’s `config/commerce.php` to make it the Sela store default. A product’s explicit presentation or visibility still takes precedence. Deploy the `commerce.css` and `commerce.js` from the same Commerce build through the host’s normal asset publishing process. Commerce loads `public/commerce-theme` when a custom published theme is present, or `public/vendor/commerce/theme` otherwise. Compare customized assets before updating them. The Sela link still leads to the guide in the product details when the native popup is unavailable or scripts are disabled.
- Sela uses the native Accounts store portal. **Buat akun** is the only signup path in the default store policy. Password sign-in is primary. Enabled email codes and Google sign in existing accounts, including customers who never set a password. Account still owns passwords, verification, sessions and checkout return. Sela uses the host’s `commerce.store-portal` or `sunrice-account.portals.store` policy when one is configured. With Sela’s default Account layout and `sela.store_portal` enabled, legacy sign-in and registration URLs redirect to their portal equivalents. Set `store_portal` to `false` in `config/sela.php` if the host manages those entry points itself. Refresh Laravel’s config and route caches after settings changes.
- Orders, profile and favorites use the installed packages. Live fulfillment, gateways, store appointments, a rewards or affiliate program, a native mobile app and external tracking are outside the starter.

## Compatibility

Sela requires Account ^0.2.2 and Commerce 0.5.0. This tagged release includes the customer profile handoff, shared starter CLI, store portal and native product-information popup. The fresh test app used Laravel 13.45.0, Account 0.2.3, and Sunrice Admin and CMS 0.8.1. Upgrade the host’s Commerce lock before importing this version of Sela. Earlier releases of Sela used Commerce `c9ae927` with Account 0.2.1.

## Verification

```bash
php tests/seed.php           # Add an app directory argument if it differs from .demo
npm ci
npx playwright install chromium
npm run test:browser         # Start the Laravel server first
```

The browser suite creates an account, verifies via the local mail log, and creates an order using only demo rates and local COD. It consumes a unit of demo stock and is intended for a disposable app. It also checks editorial links, collection and sale filters, search, gallery and variant availability, wishlist, cart, profile, checkout, order history and mobile overflow. It saves screenshots in ignored `test-results/`. For custom paths, set `SELA_APP`, `SELA_URL` and, optionally, `SELA_SCREENSHOTS`. Match the demo app’s `APP_URL` to `SELA_URL` for signed email links.

On a disposable app with email codes enabled and the log mailer, run `SELA_TEST_EMAIL_CODE=1 node --test --test-name-pattern="email-code screen" tests/storefront.test.cjs`. The tests use synthetic addresses and verify that an existing passwordless customer can sign in at checkout, while an unknown address receives no code and gains no account.

With `catalog.size_guide_presentation` set to `'popup'` in a compatible test app, set `SELA_REQUIRE_SIZE_GUIDE_POPUP=1` when running the browser suite to require the native size-guide popup and test its scroll, focus and no-script behavior at all three widths.

## Documentation

- [Storefront architecture and starter author guide](docs/storefront-architecture.md)
- [Verification results](docs/verification.md)
- [Upstream candidates](docs/upstream-candidates.md)
- [Photography and fonts](docs/assets.md)
- [Reference notes](docs/reference.md)
