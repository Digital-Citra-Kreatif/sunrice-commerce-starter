# KAIN

KAIN is the apparel demo store that Sunrice Commerce used to ship as its bundled starter theme (`commerce:install --starter --demo`, the `commerce-starter` publish tag) until 0.6. On Commerce 0.6, `commerce:install --starter` stops and points here: install it with `php artisan commerce:starter kain`. It is a clean, product-first look: white and light grey, near-black text, one red accent, square corners. The store has about fifty products in women, men and kids departments with colour and size variants, bundles, a downloadable lookbook and a digital gift card. It has brands, tags, a flash sale, vouchers, a pricing rule, Indonesian shipping zones, bank transfer, QRIS and cash on delivery, pages, menus, and a demo customer with orders, a wishlist and reviews. It runs in Indonesian or English.

| | |
| --- | --- |
| Slug and commands | `kain`: `commerce:starter kain`, `kain:import`, `kain:sample` |
| Settings | `KAIN_STOREFRONT` (serve the theme), `KAIN_BOTTOM_NAV` (add Commerce's mobile bottom navigation; off by default) |
| Provider | `Kain\Storefront\StarterServiceProvider` |
| Staged files | `config/kain.php`, `public/vendor/kain`, `public/vendor/sunrice-starter` |
| Optional copy | `php artisan vendor:publish --tag=kain-views` copies the templates into `resources/views` to edit them there |
| Demo | `bin/demo-install --store=kain`; see the [main README](../../README.md#kain) |

## Folder

- `config/kain.php` — settings, merged under `kain`.
- `public/kain.css` — the site shell: base, header and mega menu, footer, home sections, content and search pages. It is copied from Commerce 0.5.0's `commerce.css` sections 2–5 and 15, so KAIN keeps its look when Commerce stops shipping them. Commerce's `commerce.css` still styles the store components and sets the design tokens.
- `public/kain.js` — the header menu drawer and mega-panel keyboard handling, on KAIN's own `data-kain-nav` hooks.
- `public/fonts/` — self-hosted Plus Jakarta Sans (variable, latin and latin-ext subsets, SIL OFL 1.1); the layout declares the faces inline, preloads the latin file and versions both URLs with `?v=filemtime`. Its README names the source and how to update. See [Performance](../../docs/performance.md).
- `resources/views/` — the templates listed under Overrides.
- `resources/lang/{en,id}/theme.php` — KAIN's template copy (`kain::theme.*`), taken from Commerce's `storefront.theme.*` strings.
- `src/` — the provider, `ImportStorefront` and `InstallSample` (base command subclasses), `DemoStore` (the demo gate, a `DemoSample`) and `Seeders/` (`KainStoreSeeder` with its `Catalog` data and SVG `Artwork`, ported from Commerce's `StarterStoreSeeder`).
- `tests/` — `seed.php` (demo counts and idempotence) and `storefront.test.cjs` (Chromium).

## Overrides

KAIN keeps the app-style view names Commerce's starter theme was published under. They are served after the app's own views, so a host copy at the same path, or one published with `kain-views`, still wins.

| Template | Replaces | Why |
| --- | --- | --- |
| `cms.layout` | The CMS's and Commerce's default site layout name (Commerce falls back to its minimal store layout when no `cms.layout` exists) | KAIN's site frame: announcement bar, header with department mega menu and search, footer with menus and payment methods. It extends the shared `starter::shell`. |
| `cms.partials.store-header`, `cms.partials.store-footer`, `cms.partials.store-languages` | Nothing; partials of KAIN's layout | Split out so a host can override the header or footer alone. |
| `cms.home` | Nothing; the seeded home page's template | The home page composition: hero, department and category tiles, flash sale, new arrivals, best sellers and brands. |
| `cms.collections.pages.show` | The CMS's default entry template for the `pages` collection | Content pages with an intro and image in KAIN's page frame. |
| `cms.search` | The CMS's search page (`sunrice-cms::search`) | Site search results in KAIN's page frame. |
| `errors.404` | Laravel's default 404 page | A not-found page with search and links back to the shop, in the site layout. |

### Commerce components

On Commerce 0.6, KAIN's product pages get Commerce's gallery counter (“1 / 5”) and the one-sticky-bar padding without any change here, because they are Commerce's own product templates. `<x-commerce::bottom-nav>` is opt-in (`KAIN_BOTTOM_NAV=true`), because KAIN's header already carries search, account, wishlist and cart on phones and the theme should look as it did. When it is on, the layout places the component after the footer with the items from `commerce.storefront.bottom_nav.items`, in Commerce's default style on KAIN's tokens, and Commerce swaps it for the buy bar on product pages. `commerce.storefront.card_price` is left at the store setting.
