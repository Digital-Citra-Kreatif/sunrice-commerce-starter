# Sunrice Commerce starters

Storefront starters for Sunrice Commerce, on a shared base. Each starter is a complete branded site around Commerce’s native catalog, cart, checkout and orders, Sunrice Account’s sign-in and profile, and Sunrice CMS pages. Each one imports into an existing Commerce app or installs as a local demo.

| Starter | Slug | Look | Language |
| --- | --- | --- | --- |
| [Sela Rajut](stores/sela/README.md) | `sela` | An Indonesian knitwear studio: editorial homepage, journal and story pages, pine and linen palette, a mobile bottom bar and an edge-to-edge product page. | Indonesian |
| [KAIN](stores/kain/README.md) | `kain` | An apparel store with women, men and kids departments: a clean product-first look with a mega menu, flash sale, bundles, digital products and a demo customer with orders. Formerly Commerce’s bundled demo. | Indonesian or English |
| [Furnishop](stores/furnishop/README.md) | `furnishop` | A solid-teak and linen furniture store: full-bleed editorial home page, a mega menu with room photos, a filtered catalog with grid and list views, an editorial product page, studio photography, reviews and a demo customer. | English |

## Repository layout

```
base/          shared by every store: the page shell, Blade components, design tokens and the importer framework
stores/sela/   Sela Rajut: config, views, styles, scripts, assets, sample data, importer and tests
stores/kain/   KAIN: the same, for the apparel demo
stores/furnishop/  Furnishop: the same, for the furniture demo, with its Tailwind stylesheet source
bin/           demo-install and import-into-app
tests/         the existing-app import check for any store
```

It is one Composer package, `digital-citra-kreatif/sunrice-commerce-starter`, with a service provider per store. Installing it makes every store available to `commerce:starter`. A store changes nothing on the site until its `{SLUG}_STOREFRONT` setting is on, and only one storefront is active at a time. See the [architecture guide](docs/storefront-architecture.md#repository-structure) for why, and for how to add a store.

## Start a local demo

Use Linux with PHP 8.4+, Composer 2, SQLite, and the Laravel and Sunrice PHP extensions, including PDO SQLite, GD and Fileinfo. A local install uses no API keys and no Node build.

```bash
git clone https://github.com/Digital-Citra-Kreatif/sunrice-commerce-starter.git
cd sunrice-commerce-starter
bin/demo-install                 # Sela Rajut in .demo
bin/demo-install --store=kain    # KAIN in .demo-kain
bin/demo-install --store=furnishop  # Furnishop in .demo-furnishop (English)
cd .demo                         # or .demo-kain, .demo-furnishop
php artisan serve --host=127.0.0.1 --port=8765
```

Open the demo at [127.0.0.1:8765](http://127.0.0.1:8765). The script creates a new Laravel app. It installs the package from this checkout, sets up Account and Commerce, imports Indonesian regions and runs `commerce:starter {store} --demo`. It accepts an optional path for the new app, such as `bin/demo-install --store=kain /tmp/kain-demo`. It refuses to replace an existing directory. Both demos default to `APP_URL=http://127.0.0.1:8765`. Change `APP_URL` in the app’s `.env` to serve them side by side on another port, because signed email links use it.

To use the admin, create a local administrator with `php artisan sunrice:make-admin` and open `/admin`. The installer creates no administrator credentials.

### Sela Rajut

Add any available size and color to the cart. At checkout, Account’s sign-in page has a **Masuk** tab and a **Daftar** tab for a new account. The demo records verification emails in `storage/logs/laravel.log`. Open the signed link at the demo’s `APP_URL` to resume checkout with your cart. Use a sample Indonesian address and the simulated shipping and cash-on-delivery options. `SELA10` takes 10% off the first order. The resulting order appears in your account. The demo collects no payment and books no shipment.

### KAIN

Sign in as the demo customer `customer@example.com` with the password `password` to see addresses, orders in several states, a download and a wishlist. Shipping covers Java and Bali, the rest of Indonesia and store pickup. Payment is by bank transfer, QRIS or cash on delivery in Greater Jakarta. All of it is demo data, and nothing is charged. The vouchers are `HALOKAIN`, `HEMAT50` and `ONGKIRGRATIS`. A weekend flash sale starts six hours before the import and runs for about two and a half days after it.

### Furnishop

Sign in as the demo customer `customer@furnishop.test` with the password `password`, or create an account. Delivery and placement covers Java and Bali, free from Rp8.000.000, with pickup at the Dago showroom. Payment is by bank transfer or pay on delivery in Jakarta, Banten and West Java. `FURNI10` takes 10% off orders from Rp3.000.000. The demo installer leaves out Commerce's store-portal configuration, as the original app did; see the [Furnishop README](stores/furnishop/README.md#install).

## Import into an existing Sunrice Commerce app

The package needs Commerce 0.6, which provides `commerce:starter`, `Sunrice\Commerce\Starters\StarterRegistry` and the storefront components the stores use. It also needs Account 0.3 (see [Compatibility](#compatibility)). Once the package is installed:

```bash
php artisan commerce:starter --list
php artisan commerce:starter kain --dry-run    # or sela, furnishop
php artisan commerce:starter kain
```

This is also where Commerce now sends `commerce:install --starter`: Commerce 0.6 no longer bundles KAIN, and that option stops before installing anything and points to `commerce:starter kain`. Run `php artisan commerce:install` (with `--templates` or `--demo` as before) and then `php artisan commerce:starter kain`. A store that had published Commerce's old KAIN templates keeps its copies; `commerce:starter kain --dry-run` shows what the maintained KAIN would stage beside them.

`php artisan sunrice-commerce:starter` is an alias. Both forward `--dry-run` and `--demo` to the store’s importer, `sela:import`, `kain:import` or `furnishop:import`, which can also be run directly with the same options.

To install the package anonymously and stage a store at once, run this from the app’s Laravel root if `repositories.sunrice-starter` is free in the app’s Composer configuration. Replace `kain` with `sela` for Sela.

```bash
composer config repositories.sunrice-starter '{"type":"vcs","url":"https://github.com/Digital-Citra-Kreatif/sunrice-commerce-starter.git","no-api":true}' && composer require digital-citra-kreatif/sunrice-commerce-starter:dev-main --no-interaction --no-scripts && php artisan package:discover && php artisan commerce:starter kain
```

To check compatibility and the existing repository entry before Composer runs, use a reviewed checkout of this repository. From the app root, run `/path/to/sunrice-commerce-starter/bin/import-into-app --store=kain --dry-run`, then repeat without `--dry-run`. The bootstrap requires installed and locked Commerce 0.6.57 (or later 0.6) and Account 0.3 releases. It refuses a different repository already using the `sunrice-starter` key. Rerun the import command at any time to stage missing files.

This path uses anonymous HTTPS Git through Composer and needs no GitHub account or token. The app needs Sunrice CMS, Account and Commerce on its panel, completed native migrations and a Commerce collection. Leave Laravel’s package discovery enabled, or register `Sela\Storefront\StarterServiceProvider`, `Kain\Storefront\StarterServiceProvider` and `Furnishop\Storefront\StarterServiceProvider` in the app. The bootstrap does not upgrade Commerce or Account or rewrite their constraints; on an older app, run `composer require 'sunrice/commerce:^0.6.57' 'sunrice/account:^0.3' -W` first. If Composer fails, review its error and retry. A newly added VCS entry can remain for the retry.

**Default import.** Composer adds the repository and the package to the host manifest and lockfile. The command skips Composer scripts, including Laravel’s default post-update hook that can republish vendor assets with `--force`. It runs package discovery explicitly. The import then publishes missing files to `config/{slug}.php`, `public/vendor/{slug}` and `public/vendor/sunrice-starter`. It keeps existing files, `.env`, application routes, the database, the homepage, and customer, shipping, payment, promotion and mail settings. It runs no migrations and creates no demo records. On an upgrade, compare any customized published assets with the new versions before deliberately republishing them.

**Activate and revert.** Set one of `SELA_STOREFRONT=true`, `KAIN_STOREFRONT=true` or `FURNISHOP_STOREFRONT=true` in the host environment, not more than one. Refresh Laravel’s configuration cache through the normal deployment process, or run `php artisan config:clear` during local development. Sela replaces the default Commerce and Account layout choice (`cms.layout`) with `sela::layout`. KAIN serves its templates under the app-style names Commerce’s starter theme used: `cms.layout`, `cms.home`, `cms.collections.pages.show`, `cms.search` and `errors.404`. Furnishop does the same for `cms.*`, `commerce.*` and `errors.404` and Account's `vendor/account` views; its [README](stores/furnishop/README.md#overrides) lists them. An explicitly configured custom layout and app-level views at the same paths keep precedence in every case. The CMS still owns the current homepage. Set the setting back to `false` and refresh the configuration to return to the host’s previous layout. The staged files and any explicitly seeded data remain.

**Optional demo data.** Seed a demo only into a disposable local or testing app with the default Commerce catalog configuration. Preview it with `php artisan commerce:starter {slug} --demo --dry-run`, then run it without `--dry-run`. The first demo import refuses existing products, an assigned homepage, customer data, checkout setup or promotions. A repeat can fill in missing sample content and keeps what exists. To remove a seeded demo, use a disposable app or restore its previous database and media backup.

- **Sela** needs Indonesian as the primary CMS language, `SELA_STOREFRONT=true` and `SELA_DEMO=true`, and the log mailer. It also refuses conflicting page slugs. It creates the sample catalog and editorial pages and assigns the demo homepage. It configures simulated shipping and cash on delivery, the `SELA10` voucher and the demo signup policy.
- **Furnishop** needs English as the primary CMS language and `FURNISHOP_STOREFRONT=true`. It imports Indonesian regions when the app has none, and creates the furniture catalog with photography, pages, menus, redirects, shipping, payments, the `FURNI10` voucher, reviews and the demo customer `customer@furnishop.test` with the password `password`. The same seeder runs from the app's `migrate --seed` when its `DatabaseSeeder` calls `Furnishop\Storefront\Seeders\DatabaseSeeder`.
- **KAIN** needs Indonesian or English as the primary CMS language, `KAIN_STOREFRONT=true` and Indonesian regions down to districts (`php artisan commerce:regions:import`). It creates the apparel catalog with placeholder SVG artwork, pages, menus, site globals, shipping, payments, promotions, and the demo customer `customer@example.com` with the password `password`. Use it only where that known login is acceptable.

## Customize Sela

- Tune `config/sela.php` for the wordmark, the optional `catalog_path` override, or `editorial_links` as a label-to-path map. The default catalog link follows the installed CMS collection’s listing route. Links to sample editorial pages appear in demo mode.
- Edit the `Sela Rajut` CMS collection to change homepage copy and photography, journal, story, store information and shopper help. Fresh demos use the short sample titles. Existing CMS entries keep their content on a reseed. Blade owns the home merchandising composition, navigation and shared layout. The package registers `cms.sela-home` and `cms.sela-editorial` as app-view fallbacks, so host views at those paths take precedence.
- Manage products and categories in Sunrice, and checkout, shipping and vouchers in Commerce. Featured items use Commerce’s featured flag. The listing uses the native product query and facets. Product photos, color images, pricing, stock state and size tables are entered through the native Commerce product fields.
- To make the native product-information popup the Sela store default, set `catalog.size_guide_presentation` to `'popup'` in the host’s `config/commerce.php`. The local demo does this. A product’s explicit presentation or visibility still takes precedence. Deploy the `commerce.css` and `commerce.js` from the same Commerce build through the host’s normal asset publishing process. Commerce loads `public/commerce-theme` when a custom published theme is present, or `public/vendor/commerce/theme` otherwise. The Sela link still leads to the guide in the product details when scripts are unavailable.
- The home account section leads guests to the native sign-in page and signed-in shoppers to their overview. The local sample sets Sunrice Account to password sign-in with a single registration form. It disables emailed login codes and Google sign-in because each can create a second account entry path while registration is open. Password recovery and email verification stay with Account. For an existing host, use **Settings → Accounts** to turn off emailed login codes and Google sign-in if adopting the same flow. An existing passwordless shopper can set a password through **Lupa kata sandi?**. The starter leaves settings on an existing host under that host’s control unless its local sample installer is run.
- Orders, profile and favorites use the installed packages. Live fulfillment, gateways, store appointments, a rewards or affiliate program, a native mobile app and external tracking are outside the starter.

## Customize KAIN

- Edit the store name, logo and announcement in the CMS `site` global, the footer text and social links in the `footer` global, and the header and footer in the `main` and `footer` menus. The home hero is a field on the seeded home page. Its tiles, flash sale, new arrivals, best sellers and brands follow the catalog.
- Restyle with Commerce’s custom properties (`--commerce-accent`, `--commerce-font` and the rest) in a stylesheet loaded after `public/vendor/kain/kain.css`, or set `commerce.storefront.skin`. To change a template, run `php artisan vendor:publish --tag=kain-views`, which copies the templates into `resources/views`, where they take precedence. Then edit that copy and note it in your project.
- KAIN self-hosts Plus Jakarta Sans in `public/vendor/kain/fonts`. Remove the `starter.fonts` section of `cms.layout` (after publishing it) to use the system font.

## Compatibility

The tested baseline is Laravel 13.45.0, PHP 8.4.1, Sunrice Admin 0.8.5, CMS 0.8.5, Account 0.3.0 and Commerce 0.6.57. The package requires Commerce `^0.6.57` and Account `^0.3`. Commerce 0.6.1 adds what the stores rely on for phones: the low-stock count and quantity limit for products with options, no keyboard from cart steppers, the swipeable lightbox with its photo number, and toasts above the bottom bar (each store sets `commerce.storefront.toast_position` to `bottom`); 0.6.2 updates cart lines in place (no reload or jump), shows the voucher confirmation and keeps the lightbox counter out of theme rules; 0.6.3 makes the full-screen photos swipe natively and places bottom toasts just above the visible bar; 0.6.4 says "Only N available" when the quantity reaches its limit; 0.6.5 counts what is already in the bag; 0.6.6 limits product-page reviews (default 5) with a See all reviews popup; 0.6.8 searches word by word (plurals, categories, options, synonyms such as Furnishop's Indonesian words), lists the first products under the search box and suggests "Did you mean" for typos; 0.6.9 lists titles that match more of the words first; 0.6.11 opens My Account on Orders (`commerce.storefront.account_home`), drops the empty "My account" tab and lists orders as cards with photos; 0.6.13 opens Add address and Edit in My Account in the same popup as checkout's address (with a close button on both); 0.6.16 keeps the storefront theme (`public/vendor/commerce/theme`) when a deploy runs `php artisan sunrice:assets` (the admin bundle moved to `public/vendor/commerce/admin`) and reports a missing theme in `commerce:doctor`; 0.6.17–0.6.20 let "Use my location" look addresses up with Google Maps (`COMMERCE_GOOGLE_GEOCODING_KEY`) or LocationIQ (`COMMERCE_LOCATIONIQ_KEY`); 0.6.21 shows a sold-out block (with the back-in-stock form) in place of the quantity and Add to cart, marks cards sold out only when no variant can be bought, says low stock once and opens variant links on their photo. 0.6.22 sorts the wishlist (newest added first by default; `?sort=`, `commerce.wishlist.default_sort`); 0.6.23 (on Sunrice CMS 0.8.4) gives every store SEO defaults (product and category titles and descriptions, product share cards, Product, ItemList and breadcrumb structured data, product photos in the sitemap; see Commerce's `docs/seo.md`) and starts the live search at 3 characters (`COMMERCE_LIVE_SEARCH_MIN_CHARS`). 0.6.26 (0.6.27: fixes) pages product listings with infinite scroll by default (then a Load more button after 3 pages; `COMMERCE_LISTING_PAGINATION=load_more` or `pages` to change it, or per listing in code: Commerce's `docs/listing-pagination.md`); Furnishop's products partial includes Commerce's `partials.listing-pager` and styles the button and progress line. 0.6.28 (on Sunrice CMS 0.8.5) gives each category, brand and tag one address (`/products/category/sofas`; the CMS's `/products/product-categories/sofas` copies redirect there and leave the sitemap) and leaves sold-out products out of the sitemap while they are hidden from search engines. 0.6.29 gives every store error pages (404 with search, Shop all and the menu's categories; 403, 419, 429 in the layout; self-contained 500 and 503 with the store's contact details; Commerce's `docs/error-pages.md`); Furnishop restyles them (`commerce/errors/page` and `minimal`) and drops its own `errors/404`. Furnishop seeds a 1200×630 share image (Settings → SEO) from its living-room scene. 0.6.30 gives every popup one shell (title and close × on top, the text scrolling, a full-width Close; full screen on phones for forms and long text, bottom sheets for short ones; Commerce's `docs/dialogs.md`), so Furnishop no longer overrides the checkout terms popup and only sets the `--commerce-dialog-*` tokens; pickup orders show a Pickup row ("Siap diambil · Showroom") instead of "Shipping: Unfulfilled". 0.6.31 fixes race conditions found with parallel checkouts on MySQL (order and invoice numbers on a new day, per-customer voucher limits, points, double taps on Add to cart, a second Place order click); no theme change. 0.6.32 makes the terms and address popups fill a phone's screen. 0.6.33 removes the phone header's layout shift (the mega menu shows its button and keeps the drawer off the screen before `commerce.js` runs; Furnishop's menu override drops `hidden` from the button and sizes the not-yet-ready button like the ready one) and starts product pages without a forced layout pass; Furnishop's home hero is 1920×1080 (an 800 copy, AVIF + WebP for the bundled photo) and preloaded. 0.6.34 puts a guest's parallel first taps of Add to cart into one cart and, once a shopper has bought their flash sale allowance, sells the item at the regular price with a notice instead of refusing it; no theme change. 0.6.35 shows free shipping as Free with the option's name, offers the invoice before payment and says who cancelled an order (Furnishop's order sidebar shows it). 0.6.36 keeps a guest's parallel first wishlist taps in one wishlist, writes product photo alt text from the product (Furnishop's seeder now gives every product photo its own alt text), loads the product page's reviews and "Pairs well with" as the shopper scrolls near them (`<x-commerce::deferred>`: Furnishop's product page HTML is ~12 KB gzip, was ~15; see `docs/performance.md`) and brings back the compact product information and size guide popup on phones. 0.6.37 shows bulk prices as they apply: the product page's quantity ladder ("1–3 pcs", "4–5 pcs -5%", "6+ pcs -10%") follows the quantity and what the bag holds, with the unit price and an "Add 2 more" note; cart lines show their bulk saving and the next step, cards a "Buy more, save up to 10%" hint (Furnishop styles them, includes the hint in its card and seeds Aruna Dining Chair with 4+ and 6+ prices; Commerce's `docs/pricing.md`). 0.6.38 adds marketing automations (review request, wishlist price drop, welcome on newsletter sign-up) with quiet hours, a frequency cap and stopping once the customer orders; Furnishop seeds seven of them as drafts (abandoned cart at 1 and 24 hours with `FURNI-COMEBACK5`, welcome with `FURNI10`, first-order nudge, review request, win-back, wishlist price drop; Shop → Marketing → Automations, quiet hours on Jakarta's clock) and an email logo (Settings → Store → General → Logo, for emails and invoices); Commerce's `docs/marketing.md`. 0.6.39 lists the store's vouchers under the cart's and checkout's voucher field (each tried on the bag: Use + what it saves, or why not yet; the best one suggested), shows "Spend Rp… more to get 10% off" for spend tiers, applies codes from `?voucher=CODE` links with a notice, and makes single-use code batches with a CSV; buy X get Y counts each unit once and minimum spend uses the items' prices. Furnishop styles them quietly and seeds WELCOME10 (first order), ONGKIR (free delivery from Rp5.000.000), the automatic "Belanja 20jt" tiers (5% from Rp10.000.000, 10% from Rp20.000.000) and LAMPU3 (lighting: buy 2, get 1 free). 0.6.42 adds loyalty earning rules (per category, priority, date windows, roles), spending rules (minimum, maximum, share of the order, steps), sign-up and review bonuses, "Earn N points" on product pages, "You'll earn N points" in the cart and checkout, and the points earned and expiring-soon emails; Furnishop shows the points line under its price, styles it and the checkout's points section, and seeds a showcase setup (2% back, 5% on sofas, up to 500.000 points an order; spend from 10.000 points, up to 30% of an order). 0.6.43 fixes flash sales in a store timezone other than UTC (they started and ended 7 hours late on Asia/Jakarta) and keeps cached pages right at a sale's start and end, and makes sales urgent: a sale block under the product page's price ("Ends in" countdown on the server's clock, sold/left bar, limit per customer), "-20%" badges, the countdown on cards and cart and checkout lines, "Starts in" with a "Remind me" email for announced sales, and the ended sale's page for 30 days. Furnishop styles them, shows the running sale as a home section and seeds two showcase sales (Year-End running for a week, Bedroom announced two days ahead). 0.6.44 shows a live subtotal under the product page's quantity and Add to cart ("Subtotal 7 × Rp1.755.000 = Rp12.285.000", "You save Rp1.365.000"; the cart's tier math, following the quantity, finish and bag) in place of the "Bulk price: … each" note under the ladder, and makes the cart lines' bulk info compact (a "Bulk −5%" tag with "Saved Rp390.000", then "Add 2 more to save 10%"); Furnishop styles both. 0.6.45 keeps the stepper still when + reaches the last bulk step. 0.6.46 lets shoppers pick a set's finishes (a bundle component marked "Shopper picks the variant"), shows what a set saves against buying its pieces separately (at the pieces' own bulk prices, so the saving is never overstated) with its pieces' photos, quantities and worth, a "Set · Save 12%" card badge, the set's contents in the bag, and "Buy it as a set and save" on each piece's page; Furnishop includes these in its product page, card and buying block overrides and seeds three sets (Surya Dining Set, Teduh Bedroom Set, Senja Living Set; Commerce's `docs/catalog.md#bundles`). 0.6.49 adds a voucher condition "Not for items at a bulk price" (off by default; items at a quantity price get no discount and the code says why), listed in the store voucher details; no theme change. 0.6.50 and 0.6.51 fix the promotion admin screens (date-times typed in the store's time zone, End now for a running flash sale, readable spend tiers and messages, a deleted voucher's code free again); no theme change. 0.6.52 makes the admin's pickers show names instead of codes (payment and shipping methods by the store's own titles, roles, places, channels); no theme change. 0.6.53 (0.6.54, 0.6.55: admin bundle, Stock columns) makes the dashboard and reports match the orders (refunded items out of best sellers and customers' spend, bundles counted per piece too, calendar comparisons such as this week against last week) and adds a Promotions report and restock demand (recent sales, shoppers waiting) to the Stock report; run `php artisan migrate` and `php artisan commerce:stats --rebuild`; no theme change. 0.6.56 shows the Shop admin in Indonesian for staff whose panel language is Bahasa Indonesia; no theme change. 0.6.57 shows and takes times in the store's time zone (`COMMERCE_TIMEZONE`, else `app.timezone`) with names shoppers know ("Ends 13 Dec, 22:00 WIB"), on the storefront, emails, invoices, the admin and report days, while dates stay stored as they are; Furnishop runs on Jakarta time, so set `COMMERCE_TIMEZONE=Asia/Jakarta` on a UTC app, then run `php artisan commerce:stats --rebuild` and `php artisan cache:clear` (Commerce's `docs/time-zones.md`); no theme change.

| Commerce | Starters |
| --- | --- |
| 0.6 | Supported, with Account 0.3. |
| 0.5 | Not supported by this version. Pin the package to a commit from before the switch to Commerce's components (it requires Commerce `^0.5.0`). |

The package also requires `spatie/laravel-responsecache` (`^8.4`), so Sunrice CMS's whole-page cache can be switched on without a Composer change. It does nothing until `SUNRICE_PAGE_CACHE=true` or Settings → Cache turns it on; see the [production server checklist](docs/performance.md#production-server-checklist).

Furnishop's account templates use Account 0.3, and the stores are tested on it, so the package requires `^0.3` although Commerce 0.6 still accepts Account 0.2.

Commerce 0.6 removes its bundled KAIN theme and adds the storefront components both stores now use: `<x-commerce::bottom-nav>`, one sticky bar at a time (`html[data-commerce-sticky]`, `--commerce-sticky-space`), the `product.buy_bar` slot and the gallery counter. Sela's own bottom bar and product script depended on 0.5 markup, so keeping 0.5 support would mean shipping both versions of each; the package requires 0.6 instead.

On Commerce 0.5 and later, a fresh store uses Account’s store portal for checkout sign-in (`/account/portal/store/login`). Account 0.2.3 and later show sign-in and account creation as two tabs on one page. The stores render those pages in their own layouts.

## Verification

```bash
php stores/sela/tests/seed.php      # app directory argument optional (.demo)
php stores/kain/tests/seed.php      # app directory argument optional (.demo-kain)
php stores/furnishop/tests/seed.php # app directory argument optional (.demo-furnishop)
stores/furnishop/tests/run.sh APP   # Furnishop's feature tests (PHPUnit) inside an app
php tests/import.php APP blank|populated sela|kain|furnishop [commerce:starter]  # a populated Furnishop fixture must be English with the other storefront off
npm ci
npx playwright install chromium
npm run test:browser:sela           # serve .demo at SELA_URL (default http://127.0.0.1:8765)
npm run test:browser:kain           # serve .demo-kain at KAIN_URL (default http://127.0.0.1:8766)
npm run test:browser:furnishop      # serve .demo-furnishop at FURNISHOP_URL (default http://127.0.0.1:8767)
```

The Sela and KAIN suites create orders and consume demo stock, and the Furnishop suite fills the demo customer's cart and wishlist, so run them against disposable apps. Screenshots go to the ignored `test-results/{sela,kain,furnishop}`.

The Sela suite creates an account, verifies it through the local mail log and places a cash-on-delivery order. It also checks editorial links, collection and sale filters, search, the gallery and variant availability, wishlist, cart, profile, checkout, order history and mobile overflow. For custom paths, set `SELA_APP`, `SELA_URL` and, optionally, `SELA_SCREENSHOTS`. Match the demo app’s `APP_URL` to `SELA_URL` for signed email links. With `catalog.size_guide_presentation` set to `'popup'`, set `SELA_REQUIRE_SIZE_GUIDE_POPUP=1` to also test the native size-guide popup’s scroll, focus and no-script behavior at all three widths. `npm run test:browser` still runs the Sela suite.

The KAIN suite checks the home page, the mobile menu drawer and desktop mega menu, header search, content pages, CMS search and the 404 page. It also signs in as the demo customer and places a bank-transfer order, at 1440px and 390px. Set `KAIN_URL` and, optionally, `KAIN_SCREENSHOTS`.

The Furnishop suite checks the home page, header search, catalog, a category, the showroom, care and policy pages (no Commerce starter text left), the /contact and /faq redirects and the 404 page. It also adds to the cart (opening the cart drawer on desktop), signs in as the demo customer, saves to the wishlist and opens checkout, at 1440px and 390px. Set `FURNISHOP_URL` and, optionally, `FURNISHOP_SCREENSHOTS`.

Furnishop's stylesheet is built from `stores/furnishop/resources/css/furnishop.css` with `npm run build:furnishop`; commit the result in `stores/furnishop/public/furnishop.css`.

## Documentation

- [Storefront architecture and starter author guide](docs/storefront-architecture.md), including the rule for new work and how to add a store
- [Sela](stores/sela/README.md), [KAIN](stores/kain/README.md) and [Furnishop](stores/furnishop/README.md), with each store’s overrides
- [Performance](docs/performance.md): the mobile budget, fonts, icons and images, how to measure, and the [production server checklist](docs/performance.md#production-server-checklist) (whole-page cache, `artisan optimize`, queue worker, OPcache, long-lived static caching)
- [Verification results](docs/verification.md)
- [Upstream candidates](docs/upstream-candidates.md)
- [Sela photography and fonts](docs/assets.md)
- [Sela reference notes](docs/reference.md)
