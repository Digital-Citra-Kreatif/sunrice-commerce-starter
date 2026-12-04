# Sela Rajut

An Indonesian knitwear storefront: an editable CMS homepage and editorial pages around Commerce's catalog, variant gallery, wishlist, cart and checkout, with Sunrice Account for sign-in and profile. Indonesian only.

| | |
| --- | --- |
| Slug and commands | `sela`: `commerce:starter sela`, `sela:import`, `sela:sample` |
| Settings | `SELA_STOREFRONT` (serve the theme), `SELA_DEMO` (demo copy and links); `config/sela.php` for the wordmark, `catalog_path` and `editorial_links` |
| Provider | `Sela\Storefront\StarterServiceProvider` |
| Staged files | `config/sela.php`, `public/vendor/sela`, `public/vendor/sunrice-starter` |
| Demo | `bin/demo-install` (or `--store=sela`); see the [main README](../../README.md#sela-rajut) |

## Folder

- `config/sela.php` — settings, merged under `sela`.
- `public/` — `storefront.css` (fonts, tokens, header, the restyled Commerce bottom navigation and buy bar, product page), `product.js` (Back link, photo announcement and buy-bar quantity focus), `photos/`, `fonts/`.
- `resources/views/` — `layout` (the site layout, extends `starter::shell`), `product-navigation`, `buy-bar-cart`, `size-guide-link`, `checkout-demo-note`, and the CMS templates `cms/sela-home` and `cms/sela-editorial`.
- `resources/lang/id/account-copy.php` — shorter Indonesian Account copy, demo only.
- `resources/sample.php` — the sample catalog, pages and size guide.
- `src/` — the provider, `ImportStorefront` and `InstallSample` (base command subclasses), `SampleStore` (the demo, a `DemoSample`) and `CatalogLink`.
- `tests/` — `seed.php` (sample counts and idempotence) and `storefront.test.cjs` (Chromium).

## Overrides

Templates Sela replaces instead of restyling, and why:

| Template | Replaces | Why |
| --- | --- | --- |
| `sela::layout` | The default site layout (`cms.layout`) for `commerce.storefront.layout` and `sunrice-account.layout`, only while those are still `cms.layout` | Sela's header, product navigation and footer are a different page frame. It places Commerce's `<x-commerce::bottom-nav>` after the footer. It extends the shared `starter::shell`, so Commerce's assets, stacks, slots, SEO and skip link stay. |

Sela's other templates (`cms.sela-home`, `cms.sela-editorial`) are its own CMS templates, not overrides. Everything else is composed through extension points:

- Components: `<x-commerce::bottom-nav>` with Beranda, Koleksi (the catalog link, so `sela.catalog_path` still applies), Keranjang and Akun. It is left off checkout, order, payment-confirmation and quote pages and, for a signed-out shopper, the Account pages. On a product page Commerce swaps it for the buy bar once the buy form has scrolled past. `storefront.css` restyles both bars as the floating cards Sela had, with the `--commerce-bottom-nav-*` properties and the `commerce-bottom-nav__*` and `commerce-buy-bar*` classes, shows them below 821px only, and keeps `--commerce-sticky-space` plus the card's gap clear for the page, the toast and the size-guide popup.
- Gallery: Commerce's counter (`commerce.storefront.gallery_counter`), restyled and worded “Foto 1 dari 2” in CSS. Sela hides the thumbnails on phones, so `product.js` announces the photo from the `commerce:gallery` event.
- Slots: `product.after_summary` (size-guide link), `product.buy_bar` (the Keranjang link in the buy bar) and, in the demo, `checkout.before` (simulated-checkout note).
- Translations: shorter Indonesian Account copy and Commerce's `storefront.theme.ships_from`, in the demo only.
- Script enhancements in `product.js` on Commerce's native product page: the Back link, the photo announcement, and focusing the form's quantity field when the buy bar (which hides its own copy) is used with an invalid quantity.
- Not used: `commerce.storefront.card_price` stays at the store setting; Sela's sample variants share a price.
