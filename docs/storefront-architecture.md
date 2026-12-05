# Storefront architecture

This guide is for authors of starter sites in the Sunrice Commerce Starter repository. For the responsibilities and extension points of the core package, see the [Sunrice Commerce storefront architecture guide](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/storefront-architecture.md).

## Ownership

| Owner | Responsibilities | How a starter uses it |
| --- | --- | --- |
| Sunrice Commerce | Product data, stock, prices and variants. Native routes, actions and data for catalog, search, categories, product details, wishlist, compare where supported, cart and mini-cart, checkout, payment, shipping, thank-you, order detail and tracking, status, access and post-purchase. Shop-specific account sections include orders, addresses and downloads. | Start with working default storefront pages, accessible feature components and documented extension points. Compose features available on the installed revision and respect feature flags. |
| Sunrice Account | Identity, customer session and guard, sign-in, signup, verification, recovery, generic profile, account preferences and portal policy. | Present native menu destinations in the starter’s navigation. Account supplies the menu and session. Commerce supplies its shop sections within the account area. |
| Sunrice CMS | Editable entries, media and publishing. | Use native CMS fields and templates so editors can update content and media. |
| Individual starter | Unique slug, brand, layout, navigation, page composition, styles, sample assets and data, and importer. | Bring a homepage and editorial pages such as lookbook, journal, campaign and brand pages, with sample content where appropriate. Sample products use Commerce’s catalog. |

Commerce’s catalog listing, category and product pages use CMS storefront routing and templates with Commerce’s product data and behavior. The native product page includes a compare control when the compare feature is enabled. Account owns the sign-in and profile flow that shoppers can reach from the same site layout. [Commerce templates and routes](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/templates.md)

## The rule for new work

If a second store would want the behaviour, build it in Commerce behind a setting or component. If it's only the look or placement, it belongs in the starter. Themes restyle with CSS, components and slots; override a template only when the layout genuinely differs, and list each override.

In practice:

- A shopping behaviour, such as a cart count, a sticky buy bar, a gallery counter or a price label, goes to Commerce as a setting, a Blade component or a slot. A store then turns it on, places it and styles it.
- Identity, session, signup and portal policy go to Sunrice Account. Editable content goes in CMS entries.
- A store's folder holds its look and placement: layout, CSS, small presentation scripts, copy, assets, sample data and config.
- Every template a store overrides appears in its README's **Overrides** table with the reason: [Sela](../stores/sela/README.md#overrides), [KAIN](../stores/kain/README.md#overrides) and [Furnishop](../stores/furnishop/README.md#overrides).

## Repository structure

The repository is one Composer package, `digital-citra-kreatif/sunrice-commerce-starter`, with a shared base and one folder per store. Each store has its own Laravel service provider. Laravel's package discovery registers all of them, and each store stays off until its own `{SLUG}_STOREFRONT` setting is on.

```
base/
  src/                  Sunrice\CommerceStarter: StarterServiceProvider, ImportCommand, SampleCommand,
                        DemoSample, ActiveStarter, CatalogLink
  resources/views/      starter::shell (the page shell) and components/ (<x-starter::icon>)
  public/tokens.css     shared design tokens, staged to public/vendor/sunrice-starter
stores/
  sela/                 Sela\Storefront: config/, public/, resources/, src/, tests/, README.md
  kain/                 Kain\Storefront: config/, public/, resources/, src/, tests/, README.md
  furnishop/            Furnishop\Storefront: the same, plus resources/css (Tailwind source) and resources/images
bin/                    demo-install (--store=sela|kain|furnishop) and import-into-app
demo/stubs/             host-app stubs the demo installer copies
tests/import.php        existing-app import check for any store
```

**Why one package with per-store providers.** A host adds one Composer repository and one requirement, and every starter is installed and discoverable through `commerce:starter --list`. The base and the stores change together in one pull request and one version, so a base change can't strand a store on an older copy. A monorepo of separately published packages would add a split tool, path repositories, per-package versions and constraints between them, with no benefit while the starters ship together. The cost is that installing the package installs every store's files. No store does anything until its setting is on: until then it only merges config, registers namespaced views and its Artisan commands, and adds its slug to Commerce's `StarterRegistry`. If a store later needs its own release cycle, its folder already has the shape of a package, with its own provider, namespace, config and assets.

**What the base provides.** A store's provider extends `Sunrice\CommerceStarter\StarterServiceProvider` and names its slug, folder, commands and an `activate()` step. The base merges `config/{slug}.php` and loads `{slug}::` views and translations. It publishes the `{slug}-config` and `{slug}-assets` tags, with the store's `public/` going to `public/vendor/{slug}` and the base assets to `public/vendor/sunrice-starter`. It registers the commands and maps the slug to `{slug}:import` in Commerce's `StarterRegistry`. It calls `activate()` only for the one active starter. When two stores are switched on, the first provider booted keeps the site, and the other store's importer warns about the clash and refuses its demo. Helpers cover the usual activation steps: `useLayout()` replaces the default `cms.layout` choice, and `useAppViewFallbacks()` serves app-style view names such as `cms.home` or `errors.404` after the host's own views.

`ImportCommand` (`{slug}:import [--dry-run] [--demo]`) checks the panel plugins, schema and Commerce collection. It prints the plan and stages missing files. With `--demo` it runs `{slug}:sample`. `SampleCommand` runs the store's `DemoSample` under a cache lock. `DemoSample::environmentBlocker()` is the shared demo gate: a local or testing app, the store's settings on, no other active starter and a supported primary CMS language. `storeIsEmpty()` is the shared first-install check that the store has no existing data.

The shell `starter::shell` keeps what every layout needs: Commerce's asset include, the `head` and `scripts` stacks, Commerce's `head` slot, the CMS's SEO tags and site code, the skip link and `<main id="content">`. A store layout extends it and fills the `starter.fonts`, `starter.head`, `starter.header`, `starter.main`, `starter.footer` and `starter.scripts` sections.

| Store | Slug | Settings | Override list |
| --- | --- | --- | --- |
| Sela Rajut | `sela` | `SELA_STOREFRONT`, `SELA_DEMO` | [Sela overrides](../stores/sela/README.md#overrides) |
| KAIN | `kain` | `KAIN_STOREFRONT` | [KAIN overrides](../stores/kain/README.md#overrides) |
| Furnishop | `furnishop` | `FURNISHOP_STOREFRONT` | [Furnishop overrides](../stores/furnishop/README.md#overrides) |

KAIN was Commerce's bundled demo, installed with `commerce:install --starter --demo`. Commerce 0.6 removed it. It now lives here, and Commerce's `commerce:install --starter` stops and points to `commerce:starter kain`. KAIN carries the shell CSS, menu script and template copy that only its templates use, so it keeps its look once Commerce no longer ships them.

## Customize a theme safely

- Change typography, color, spacing, imagery, page composition and the placement of navigation, menus and drawers in the theme. Start with a stylesheet over the native UI, the documented layout configuration and Commerce Blade components. Use slots for additions such as the Sela size-guide link in `product.after_summary`. Use supported Blade overrides for tighter composition and check them against the installed package on upgrades. [Commerce layout and override options](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/templates.md#choosing-an-override) · [Storefront slots](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/extending.md#storefront-slots)
- A mobile full-bleed product detail page can style the native gallery, position the purchase controls, and add a branded back link. Keep the native variant picker, form, action, validation and quantity input. In a custom layout, keep the Commerce asset include, Blade head and script stacks, content yield, slots and SEO handling. Preserve accessible names, focus and keyboard behavior, status announcements, and ordinary links and form submissions for the no-JavaScript path. [Commerce layout](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/templates.md#the-store-layout) · [Accessibility](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/templates.md#accessibility)
- Commerce owns cart badge state and updates, the mini-cart drawer, and add-to-cart toast behavior. Sela should compose those native features and style or position them in its own layout. Today Sela links to the native cart page and places Commerce’s bottom navigation, whose Bag count Commerce keeps current. It loads Commerce’s storefront script for add-to-cart feedback. The current Sela navigation does not mount the native drawer. To add it, compose `<x-commerce::mini-cart />` or the native header-links partial and keep its cart-page fallback. Use the behavior available on the installed revision. [Mini-cart component](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/blade-components.md#commercemini-cart)
- Account menu links and sessions stay native. The starter chooses labels, icons and placement, such as Sela’s header account icon pointing to Account’s overview route; Commerce’s bottom navigation picks the dashboard or the store portal’s sign-in itself. Use Account route and session helpers and Commerce’s registered account destinations for shop sections. Follow the host’s Account portal settings for sign-in, signup and recovery. [Commerce account integration](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/accounts.md)

| Change | Where it belongs |
| --- | --- |
| Sela’s full-bleed gallery, menu placement or mobile cart-badge styling | The Sela theme |
| KAIN’s mega menu, footer columns or home sections | The KAIN theme |
| A mobile bottom bar, buy-bar contents, gallery counter or From-price that another store would also show | Commerce, as a setting or component the theme places and styles |
| A cart count, drawer or toast fix that serves multiple Commerce themes | Commerce, via its native feature or a documented extension point |
| Signup, session, verification or portal policy behavior | Sunrice Account |
| A new lookbook layout or an editor’s campaign content | The layout belongs to the starter. Content and media belong in CMS. |

See the [upstream candidates](upstream-candidates.md) for places where current theme composition could benefit from additional public hooks.

## Add a new store folder

1. **Pick a slug.** Use lowercase letters, digits and hyphens, unique among installed starters. It names the folder, the config key, the `{slug}::` views, the publish tags, the commands, `public/vendor/{slug}` and the `{SLUG}_STOREFRONT` setting.
2. **Create `stores/{slug}/`** with `config/{slug}.php` (at least `'enabled' => env('{SLUG}_STOREFRONT', false)`), `public/`, `resources/views/`, `src/`, `tests/` and a `README.md` with an empty **Overrides** table.
3. **Add the provider.** Create `src/StarterServiceProvider.php` extending `Sunrice\CommerceStarter\StarterServiceProvider`, with `slug()`, `storePath()`, `commandClasses()` and `activate()`. In `activate()`, call `useLayout('{slug}::layout')` for a namespaced layout, or `useAppViewFallbacks()` for app-style template names. Register slots there too.
4. **Add the commands.** `ImportStorefront extends ImportCommand` and `InstallSample extends SampleCommand`, each with `SLUG`, `NAME` and, for the importer, `ENV`. Both return the store's `DemoSample`.
5. **Add the demo.** Create a `DemoSample` whose `blocker()` starts with `environmentBlocker()`, refuses a populated first install with `storeIsEmpty()`, and whose `install()` is safe to repeat. Seed through Commerce and CMS actions, not raw inserts.
6. **Register it.** Add the namespace to `autoload.psr-4` and the provider to `extra.laravel.providers` in `composer.json`, and the store to `bin/demo-install`, `tests/import.php` and the `package.json` scripts.
7. **Build the theme.** Use the rule above and the [performance rules](performance.md): self-hosted fonts, inline SVG or subset icons, `srcset` on large images. Extend `starter::shell` for the layout, set Commerce's and Account's custom properties in the store's CSS, use `<x-starter::icon>` and Commerce components and slots, and list every template override in the README.
8. **Verify.** Run `composer dump-autoload`, `bin/demo-install --store={slug}` and `commerce:starter --list`. Run `php tests/import.php APP blank|populated {slug}` and the store's seed check. Run a browser suite covering home, navigation, a product, the cart, sign-in, checkout and an order at desktop and mobile widths. Run both existing stores' suites too when `base/` changed. Run Lighthouse on home, a catalog page and a product page at mobile and desktop, and meet the [budget](performance.md#budget).

## Release checklist for a store

- Choose a unique slug and keep package registration, views, config, assets, samples and import code scoped to that starter.
- Compose native Commerce and Account features, document any revision or feature prerequisites, and use CMS for editorial content.
- Register the importer and slug through the Laravel provider. Document Composer installation, activation, dry-run behavior and any optional demo setup.
- Check the installed package appears in `commerce:starter --list`. Verify the dry run, default and repeated imports, existing host data and overrides, and demo opt-in on a disposable app.
- Meet the [performance budget](performance.md#budget) on mobile: no font CDN, no full icon font, responsive images.
- Smoke-test the branded layouts on mobile and desktop, including the native cart feedback, account destinations, checkout and order access. Use the [verification notes](verification.md) as a starting point.
