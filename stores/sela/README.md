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
- `public/` — `storefront.css` (fonts, tokens, header, dock, product page), `product.js` (Back link, buy-bar cart link and photo counter), `photos/`, `fonts/`.
- `resources/views/` — `layout` (the site layout, extends `starter::shell`), `shopping-navigation` (mobile bottom bar), `product-navigation`, `size-guide-link`, `checkout-demo-note`, and the CMS templates `cms/sela-home` and `cms/sela-editorial`.
- `resources/lang/id/account-copy.php` — shorter Indonesian Account copy, demo only.
- `resources/sample.php` — the sample catalog, pages and size guide.
- `src/` — the provider, `ImportStorefront` and `InstallSample` (base command subclasses), `SampleStore` (the demo, a `DemoSample`) and `CatalogLink`.
- `tests/` — `seed.php` (sample counts and idempotence) and `storefront.test.cjs` (Chromium).

## Overrides

Templates Sela replaces instead of restyling, and why:

| Template | Replaces | Why |
| --- | --- | --- |
| `sela::layout` | The default site layout (`cms.layout`) for `commerce.storefront.layout` and `sunrice-account.layout`, only while those are still `cms.layout` | Sela's header, mobile bottom bar, product navigation and footer are a different page frame. It extends the shared `starter::shell`, so Commerce's assets, stacks, slots, SEO and skip link stay. |

Sela's other templates (`cms.sela-home`, `cms.sela-editorial`) are its own CMS templates, not overrides. Everything else is composed through extension points:

- Slots: `product.after_summary` (size-guide link) and, in the demo, `checkout.before` (simulated-checkout note).
- Translations: shorter Indonesian Account copy and Commerce's `storefront.theme.ships_from`, in the demo only.
- Script enhancements in `product.js` on Commerce's native product page: a Back link, a cart link added to the generated buy bar and a photo counter. The bottom bar, buy-bar swap, gallery counter and From-price are moving into Commerce components (see [upstream candidates](../../docs/upstream-candidates.md)); Sela switches to them once that Commerce release is required.
