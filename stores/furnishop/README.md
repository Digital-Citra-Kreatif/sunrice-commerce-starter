# Furnishop

Furnishop is a solid-teak and linen furniture store from Jepara and Bandung: a full-bleed editorial home page, a mega menu with room photos, a filtered catalog with a grid and list view, an editorial product page, and restyled cart, drawer, checkout, order, wishlist and account pages. It has fourteen pieces with studio photography in several finishes and sizes, two makers, room categories, editorial and policy pages, Java and Bali delivery, bank transfer and pay on delivery, the `FURNI10` voucher, reviews and a demo customer. English.

It was built as a standalone Laravel app (`furnishop.test`) and moved here so that installing the starter into a fresh app reproduces it. See [Where everything went](#where-everything-went).

| | |
| --- | --- |
| Slug and commands | `furnishop`: `commerce:starter furnishop`, `furnishop:import`, `furnishop:sample` |
| Settings | `FURNISHOP_STOREFRONT` (serve the theme) |
| Provider | `Furnishop\Storefront\StarterServiceProvider` |
| Staged files | `config/furnishop.php`, `public/vendor/furnishop` (stylesheet, script, room photos), `public/vendor/sunrice-starter` |
| Demo data | `Furnishop\Storefront\Seeders\DatabaseSeeder`, run by `commerce:starter furnishop --demo` or by the app's `migrate --seed` (below) |
| Optional copy | `php artisan vendor:publish --tag=furnishop-views` copies the templates into `resources/views` to edit them there |
| Demo app | `bin/demo-install --store=furnishop` (an English app in `.demo-furnishop`) |

## Install

In an app with Sunrice CMS, Account and Commerce installed (`account:install`, `commerce:install`):

```bash
php artisan commerce:starter furnishop          # stage config/furnishop.php and public/vendor/furnishop
echo FURNISHOP_STOREFRONT=true >> .env
```

Then seed the demo, either through the gated importer:

```bash
php artisan commerce:starter furnishop --demo   # local or testing app, English primary CMS language, empty store
```

or with `php artisan migrate --seed`, after calling the store's seeder from the app's `database/seeders/DatabaseSeeder.php`:

```php
public function run(): void
{
    $this->call(\Furnishop\Storefront\Seeders\DatabaseSeeder::class);
}
```

`php artisan db:seed --class="Furnishop\Storefront\Seeders\DatabaseSeeder"` does the same once. The seeder syncs permissions and roles, imports Indonesian regions when the app has none (`commerce:regions:import`), then seeds the store and grants the new collection, taxonomy and form permissions to the seeded roles. It creates the demo customer `customer@furnishop.test` with the password `password`, so use it only where that login is acceptable.

The demo signs shoppers in on Account's default sign-in page (`/account/login`). `commerce:install` also publishes `config/commerce/store-portal.php`, which moves checkout sign-in to Account's store portal (`/account/portal/store/login`). Furnishop renders both in its layout; `bin/demo-install --store=furnishop` removes that file to match the original app. Keeping or removing it is the host's sign-in policy, not the starter's.

Furnishop needs Commerce 0.6 and Account 0.3, which the package requires (`^0.6`, `^0.3`).

## Folder

- `config/furnishop.php` — settings, merged under `furnishop`.
- `public/` — `furnishop.css` (built, see below), `furnishop.js` (header search drawer, product-card finish swatches, catalog toolbar), `images/` (the eight room photos the home page shows and the seeder uploads for categories and pages, plus `-800.webp` copies of the home page's static photos for phones, and the 1920×1080 hero slides `living-room`, `dining-hero` and `bedroom-hero` with 800 px and AVIF copies), `splide/` (Splide 4.1.4, MIT, for the home hero slideshow only; see [Home hero slideshow](#home-hero-slideshow)) and `fonts/` (self-hosted Inter and a Material Symbols subset of the icons the store uses; its README lists them and how to regenerate the subset when a template adds an icon). See [Performance](../../docs/performance.md).
- `resources/css/furnishop.css` — the stylesheet source, Tailwind CSS 4. Rebuild with `npm run build:furnishop` and commit `public/furnishop.css`; stores ship no Node build. `package-classes.txt` lists the utility classes the original app's Vite build found in compiled package views, so the built file matches it.
- `resources/images/products/` — the 55 product photos (`{code}-{finish or angle}.webp`) the seeder uploads to the media library. Not published.
- `resources/views/` — the templates under [Overrides](#overrides) and the `<x-furnishop::…>` components (`site-header`, `site-footer`, `product-card`, `page-head`, `account-side`).
- `resources/lang/{en,id}/theme.php` — Furnishop's template copy (`furnishop::theme.*`). `resources/lang/vendor/commerce/{en,id}/storefront.php` — Furnishop's wording for two of Commerce's cart assurances, merged over Commerce's strings (an app's own `lang/vendor/commerce` still wins).
- `src/` — the provider, `ImportStorefront` and `InstallSample` (base command subclasses), `DemoStore` (the demo gate, a `DemoSample`), `FreeDelivery` (the free-delivery threshold from the shipping rule, and the `{free_delivery_minimum}` placeholder in CMS copy) and `Seeders/` (`DatabaseSeeder`, `FurnishopSeeder`, `EditorialFieldsSeeder`).
- `tests/` — `FurnishopStorefrontTest.php` (the original app's feature tests) and `run.sh`, which runs them in an app: `stores/furnishop/tests/run.sh /path/to/app`; `seed.php`, which checks the seeded counts and that a second `db:seed` changes nothing; and `storefront.test.cjs`, the Playwright suite (`npm run test:browser:furnishop` against a served demo at `FURNISHOP_URL`).

## Behaviour the provider adds

While `FURNISHOP_STOREFRONT` is on:

- Commerce's add-to-cart and wishlist toasts sit above the bottom bar (`commerce.storefront.toast_position` = `bottom`); Furnishop's own bottom navigation adds its height through `--commerce-toast-bottom-offset`.

- The templates are served under their app-style names after the app's own views (like KAIN), and `vendor/account/*` is served for Account's `account::` views after the app's `resources/views/vendor/account` and before Account's own.
- The header's mega menu starts with **Shop all**, the products collection's listing page (`MegaMenu::modifyTreeUsing`).
- Commerce's `storefront.theme.shipping_estimate` and `secure_checkout` strings use Furnishop's wording.
- The shop search treats common Indonesian furniture words as their English product words (`commerce.catalog.search_synonyms`: kursi → chair, meja → table, jati → teak, lampu → lamp…; Commerce 0.6.8).

## Home hero slideshow

The home hero is CMS content. Slide 1 is the **Hero** fields of the home page (eyebrow, title, text, image, button and link, second button and link). **More hero slides** (`hero_slides`, a repeater of up to 4 rows: image, eyebrow, title, one-line text, button and link, optional second button and link, phone crop left/centre/right) adds slides; a row needs a title. With one slide the page renders the static hero and loads no slider script. The seeder adds the field to existing stores (`addHeroSlidesField()`) and seeds Dining and Bedroom slides on a new install (`dining-hero`, `bedroom-hero`: the 1376×768 room photos upscaled with Real-ESRGAN x2 to 1920×1080; replace them with real 1920 photos when there are some).

With 2–5 slides:

- Slide 1 is server-rendered exactly like the static hero: preloaded, `fetchpriority="high"`, the only `<h1>`. The other slides' photos are `loading="lazy"` and sit clipped to the right of the track, so the browser doesn't fetch them until the slider stacks them.
- `furnishop.js` loads `public/splide/splide.min.js` 2 s after the page's `load` event (or at once on the first touch, focus or key in the hero), so neither the script nor the other photos start before the LCP. Splide's CSS isn't loaded: the few rules the fade needs are in `furnishop.css` (`.fs-hero…`), and before Splide mounts the controls are hidden and slides 2+ invisible, so nothing moves when it arrives (CLS 0).
- Crossfade (1.4 s, the outgoing slide stays visible underneath; texts fade out first and in after) with the slow settle zoom on the active photo; 6 s autoplay that pauses on hover, focus, touch and while the tab is hidden; a pause/play button first in the tab order (WCAG 2.2.2); thin line pagination with the autoplay progress (tabs, arrow keys); arrow keys while focus is in the hero; swipe on phones (Furnishop's own, since Splide's fade drag reads a slow swipe as "next"); subtle arrows on desktop only. With `prefers-reduced-motion` there is no autoplay (the button starts it), no zoom and no fade.
- Labels are `furnishop::theme.hero_label` and `hero_i18n.*` (English and Indonesian).
- Splide is the one slider allowed in the starter, and only here: Henry asked for it for this hero. Don't load it on other pages.

## Overrides

Furnishop replaces many of Commerce's storefront templates: its catalog, product, cart, checkout and account pages have their own page heads, editorial copy and layout, not only colours. Each one is served after the app's own copy, so a host's view at the same path still wins. Check them against Commerce on upgrades (`resources/commerce-overrides.json` in the original app recorded the Commerce `dev-main` templates they started from).

| Template | Replaces | Why |
| --- | --- | --- |
| `cms.layout` | The CMS's, Commerce's and Account's default site layout name | Furnishop's page frame: announcement bar, header, footer, Inter and Material Symbols. Extends `starter::shell`. |
| `cms.home` | Nothing; the seeded home page's template | Hero (a crossfading slideshow when the home page has more hero slides, see [Home hero slideshow](#home-hero-slideshow)), delivery and warranty facts, shop by room, best sellers, materials, workshop and showroom, or the page's custom editorial sections. |
| `cms.collections.pages.show` | The CMS's entry template for `pages` | Content and policy pages with intro, image, body, editorial sections and the showroom contact form. |
| `cms.collections.products.index` | Commerce's `storefront.shop` | The catalog page with its editable heading and intro (`storefront_pages` global). |
| `cms.collections.products.show` | Commerce's `storefront.product` | The editorial product page: gallery, buying block, service note, specifications, reviews and "Pairs well with". Below 64rem it is app-style: no site header (its menu button floats over the photo), an edge-to-edge swipe carousel with the "1 / 4" counter and no thumbnails, share and save buttons on the photo, and a rounded panel with category, rating, title and price above the fold. |
| `cms.taxonomies.product_categories.show`, `.brands.show`, `.product_tags.show` | Commerce's `storefront.category`, `brand`, `tag` | Category, maker and tag pages in the catalog frame, with the category banner. |
| `cms.partials.catalog`, `cms.partials.editorial-sections` | Nothing; shared partials of the templates above | The catalog frame (category links first in the filter, toolbar, grid or list) and the repeatable editorial sections. |
| `cms.search` | The CMS's search page | A shop first: the shop search's matching products as cards (up to 8, then "See all N products"), then pages and guides only when some match; "Nothing found" (with "Did you mean") only when neither does. |
| `commerce.errors.page` | Commerce's error pages in the layout (403, 404, 419, 429; Commerce ≥ 0.6.29) | The 404 gets the hero's living room beside the text, the pill search bar and the menu's categories as chips; the others a centred note. |
| `commerce.errors.minimal` | Commerce's self-contained 500 and 503 pages | Inter (static font), the wordmark, pill buttons, WhatsApp/phone/email pills; 503 shows the showroom photo. Still no database, session or layout. |
| `commerce.partials.product-card`, `products`, `badges`, `price` | Commerce's listing partials | Furnishop's card (square photo, finish swatches, save heart); the list view (`?view=table`) is Commerce's own calm row (photo; name + rating, one line of description, swatches + stock, the action left under them; "From" price with sale badge and flash countdown on the right; no heart), restyled in `furnishop.css`; the count moves to the toolbar (Commerce's listing pagination keeps it current: infinite scroll by default, then a Load more button; `products` includes `partials.listing-pager` around the grid); the featured badge is hidden; a variant price change is announced. |
| `commerce.partials.listing-toolbar` | Nothing; new | Result count, filter button, sort joined to the filter form, grid and list switch. |
| `commerce.partials.buy`, `product-summary`, `variant-picker`, `recommendations`, `commerce.product.information-block` | Commerce's product partials | Price before rating, size guide under the picker, the stock line ("Only 2 left") right above the quantity and Add to cart, Commerce's sold-out block (with "This finish is sold out.") in their place while a finish is sold out (0.6.21), the chosen value's name only beside swatches, four "Pairs well with" cards with an editable heading, a ruler icon on the size-guide popup link, and the `{free_delivery_minimum}` placeholder filled in product information. |
| `commerce.cart`, `commerce.cart.cross-sells` | Commerce's cart page | Furnishop page head and editable heading, cross-sells as Furnishop cards. |
| `commerce.checkout`, `commerce.checkout-payment-check`, `commerce.pay`, `commerce.confirm-payment` | Commerce's checkout and payment pages | Page heads with eyebrows, "Back to bag" and "Review order" shortcuts at checkout, the payment forms as cards. Order notes open on load (`notesOpen`, Commerce 0.6.136; still collapsible). |
| `commerce.order.thanks` | Commerce's thank-you line on the order page (Commerce ≥ 0.6.110 lays the page out itself) | Furnishop's thank-you copy from Storefront pages → Order (heading and intro) when set. |
| `commerce.wishlist`, `commerce.compare`, `commerce.partials.compare-table`, `commerce.brands`, `commerce.flash-sale`, `commerce.flash-sales` | Commerce's pages of the same name | Furnishop page heads, cards and empty states. Signed in, the wishlist sits in the My Account frame (greeting and tabs) so it reads as the account's Wishlist tab. The wishlist has the catalog toolbar's look: "6 saved items" and Commerce's wishlist sort (newest added first by default; Commerce ≥ 0.6.22). |
| `commerce.partials.whatsapp` | Commerce's WhatsApp button (0.6.33) | The product page's plain "Ask about this piece on WhatsApp" link is printed as its own `<a>` (same `/go/whatsapp` link, `data-commerce-whatsapp`, the bottom bar's glyph) without Sunrice CMS's inline WhatsApp CSS and script, ~2 KB compressed less per product page; other variants and pages use Commerce's. Commerce ≥ 0.6.67 runs the variant picker from `commerce.js` (no inline script) and sends storefront pages compacted (`Http\Middleware\CompactHtml`, `commerce.storefront.compact_html`), so Furnishop no longer carries its own copies of either: together they keep a product page's HTML inside the first round trip (~14 KB). |
| `commerce.partials.mega-menu.menu` | Commerce's mega menu frame (0.6.33: no `hidden` on the button) | A `brand` slot replaces the phone drawer's "Main menu" title with the store's wordmark (the drawer is a dialog named "Menu", set in `furnishop.js`). `site-header` fills it and the `after` slot: the footer menu's pages that aren't shop, account or legal links, the showroom hours, Call us and WhatsApp (Settings → Store phone, Settings → Site WhatsApp) and a language switch only with more than one language. Only the drawer head differs from Commerce's copy. |
| `commerce.account.orders` | Commerce's orders page | A compact title, the filters folded under "Order filters" (only once there is an order), Commerce's order cards (`account.order-list`) and an empty state with Start shopping. |
| `commerce.account.addresses`, `commerce.account.address-list`, `commerce.account.address-card` | Commerce's address book (an accordion) | Open cards with one "Default" badge when an address is both defaults, small Edit and Delete pills (Delete asks first in Commerce's confirm dialog), a two-column grid on wide screens and an empty state with Add an address. Add and Edit open Commerce's address popup (≥ 0.6.13: `data-commerce-address-book`, `data-commerce-address-list`, `commerce_address_dialog_attributes()`, `account.address-dialog`); the title row lives in `address-list` so the popup's in-place save updates it too. |
| `account::layout`, `account::partials.navigation`, `account::dashboard`, `account::auth.login` (`vendor/account/…`) | Account's account frame, menu, dashboard and sign-in page | `<x-furnishop::account-side>`: a greeting with the customer's real name (`Customer::realName()`; "Welcome back" and the email when the account's name is only the email's first part) and the menu. On phones the menu is one row of tabs (scrolls sideways when they don't fit, current one underlined, 46px tall) and Sign out sits at the end of the Profile page; on wide screens a sticky side column with Sign out last. Furnishop's page head on the dashboard, and a note on the sign-in page when checkout sent the shopper there. My Account opens on Orders (Commerce 0.6.11's `commerce.storefront.account_home`). |

Components (`<x-furnishop::site-header>`, `site-footer`, `product-card`, `page-head`, `account-side`) are Furnishop's own. The header places Commerce's `<x-commerce::mega-menu>` and `<x-commerce::mini-cart>` (the drawer).

Furnishop keeps its own mobile bottom bar in `site-header` (Home, Shop, Saved, Bag, Account) rather than Commerce's `<x-commerce::bottom-nav>`, to keep the original look. Moving it to the component is a candidate follow-up.

## Where everything went

What made up `furnishop.test`, compared with a fresh Laravel 13 app with Sunrice CMS, Account and Commerce installed:

| In furnishop.test | Here |
| --- | --- |
| `resources/views/cms/**`, `commerce/**` (incl. `commerce/errors/*`), `vendor/account/**` | `resources/views/` at the same paths, listed under Overrides |
| `resources/views/components/plinth/*` (`<x-plinth.*>`) | `resources/views/components/*` (`<x-furnishop::*>`) |
| `resources/views/cms/partials/store-header`, `store-footer`, `store-languages` | Not ported: unused leftovers from KAIN (the two wrappers only included the components; the language list was never included) |
| `resources/css/app.css` (Tailwind via Vite) | `resources/css/furnishop.css`, built to `public/furnishop.css` (same selectors as the app's `public/build` file) |
| `resources/js/app.js` | `public/furnishop.js` |
| `public/images/furnishop/*.webp` | `public/images/` → `public/vendor/furnishop/images` |
| `database/seeders/images/products/*.webp` | `resources/images/products/` |
| `lang/vendor/commerce/{en,id}/storefront.php` | `shipping_estimate` and `secure_checkout` in `resources/lang/vendor/commerce/`; the strings only Furnishop's templates used in `resources/lang/{en,id}/theme.php` (`furnishop::theme.*`) |
| `app/Support/FreeDelivery.php` | `src/FreeDelivery.php` |
| `app/Providers/AppServiceProvider.php` (`MegaMenu::modifyTreeUsing`, "Shop all") | `src/StarterServiceProvider.php` |
| `app/Providers/AdminPanelProvider.php` (`->brand('Furnishop')`) | Host code; `bin/demo-install --store=furnishop` sets the brand on the demo panel |
| `app/Models/User.php` (`HasRoles`) | Host code; the demo's `demo/stubs/User.php` |
| `routes/web.php` (`/contact` → `/showroom`, `/faq` → `/care-warranty`, `/storefront` → `/`) | CMS redirects (302) the seeder creates |
| `database/seeders/DatabaseSeeder.php`, `FurnishopSeeder.php`, `FurnishopEditorialFieldsSeeder.php` | `src/Seeders/DatabaseSeeder.php`, `FurnishopSeeder.php`, `EditorialFieldsSeeder.php` |
| CMS content and settings: blueprints, `pages` collection, colour and size taxonomies, site, footer and storefront-pages globals, contact form, home, About, Materials, Showroom, Care and the four policy pages, main and footer menus, site name and description | `FurnishopSeeder` (`structure`, `settings`, `pages`, `menus`) and `EditorialFieldsSeeder` |
| Commerce data: store details and brand colour, features, catalog and document settings, the size-guide popup, 9 room categories, 2 makers, 2 tags, 10 finishes, 7 sizes, 14 products with 38 variants, related products, the Java & Bali zone (provinces 31–36, 51) with weight-based, free (from Rp8.000.000) and showroom pickup methods plus a Biteship method after them (JNE, J&T Cargo, Sentral Cargo, Lion Parcel, Lalamove; pickup from the store address in Dago, postal code 40135; insured; booked from the order page; off until `BITESHIP_API_KEY` is set), bank transfer (BCA, Mandiri) and pay on delivery (provinces 31, 32, 36, with the store's own delivery and pickup only), `FURNI10`, 16 reviews, the demo customer and address, the checkout terms page | `FurnishopSeeder` (`settings`, `taxonomies`, `products`, `shipping`, `payments`, `promotions`, `customerAndReviews`) |
| Roles, permissions and Indonesian regions | `Seeders\DatabaseSeeder` |
| `tests/Feature/FurnishopStorefrontTest.php` | `tests/FurnishopStorefrontTest.php` (users made without the host's factory; the redirects come from the seeder) |
| `tests/Feature/ExampleTest.php` | Not ported: Laravel's example, adapted to a CMS home page |
| `.env` | Nothing store-specific (`APP_LOCALE=en`); add `FURNISHOP_STOREFRONT=true` |
| `config/sunrice-admin.php` | Not ported: identical to the package's default |
| `resources/commerce-overrides.json` | The Overrides table above |
| `public/commerce-theme/fonts/hanken-grotesk-*.woff2` | Not ported: never loaded (Commerce loads `public/vendor/commerce/theme`, and no stylesheet references them) |
| The Instrument Sans fonts from `vite.config.js` | Not ported: built but never linked; the site uses Inter |
| `database/migrations/…_create_one_time_passwords_table.php` | Not ported: from a package the app no longer uses |
| `vite.config.js`, `package.json` (Tailwind 4, Vite) | The repository's `npm run build:furnishop` (`@tailwindcss/cli`) |

The seeder also fixes one first-run gap the original had: Commerce scaffolds the policy pages as drafts, so the original replaced their starter text only on a second `db:seed`. The port finds drafts by their draft slug and fills them on the first run.
