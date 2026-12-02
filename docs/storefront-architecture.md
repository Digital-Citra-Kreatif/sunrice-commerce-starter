# Storefront architecture

This guide is for authors of starter sites in the Sunrice Commerce Starter repository. The companion responsibility guide lives at `docs/storefront-architecture.md` in Sunrice Commerce. The companion PR must land for that path to be available on Commerce `main`. [Sunrice Commerce repository](https://github.com/Digital-Citra-Kreatif/sunrice-commerce)

## Ownership

| Owner | Responsibilities | How a starter uses it |
| --- | --- | --- |
| Sunrice Commerce | Product data, stock, prices and variants. Native routes, actions and data for catalog, search, categories, product details, wishlist, compare where supported, cart and mini-cart, checkout, payment, shipping, thank-you, order detail and tracking, status, access and post-purchase. Shop-specific account sections include orders, addresses and downloads. | Start with working default storefront pages, accessible feature components and documented extension points. Compose features available on the installed revision and respect feature flags. |
| Sunrice Account | Identity, customer session and guard, sign-in, signup, verification, recovery, generic profile, account preferences and portal policy. | Present native menu destinations in the starter’s navigation. Account supplies the menu and session. Commerce supplies its shop sections within the account area. |
| Sunrice CMS | Editable entries, media and publishing. | Use native CMS fields and templates so editors can update content and media. |
| Individual starter | Unique slug, brand, layout, navigation, page composition, styles, sample assets and data, and importer. | Bring a homepage and editorial pages such as lookbook, journal, campaign and brand pages, with sample content where appropriate. Sample products use Commerce’s catalog. |

Commerce’s catalog listing, category and product pages use CMS storefront routing and templates with Commerce’s product data and behavior. The native product page includes a compare control when the compare feature is enabled. Account owns the sign-in and profile flow that shoppers can reach from the same site layout. [Commerce templates and routes](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/templates.md)

## Current and intended package structure

| Area | Current repository | Intended multi-starter layout |
| --- | --- | --- |
| Package and import | The root `composer.json` describes one Laravel package. Sela’s provider and importer live in `src/`. Sela registers the slug `sela` when the installed Commerce exposes the registry. | The repository houses multiple independently importable starters. Each starter owns its slug, package registration and importer, with its own install and activation instructions. |
| Theme and samples | Sela uses `config/sela.php`, `resources/views/`, `public/`, `resources/sample.php` and a Sela sample installer in `src/`. The demo bootstrap uses `bin/` and `demo/stubs/`. | Group each starter’s config, views, styles, scripts, samples, assets and import code together. Namespace view names, config, publish tags and asset destinations by starter to avoid collisions. |
| Reference and sharing | Sela is the existing starter package. KAIN is Commerce’s core demo and reference, seeded by `commerce:install --demo` in Commerce. | An eventual KAIN export could become its own starter. Extract visual patterns into shared starter code once multiple starters actually reuse them. |

KAIN has no registration in this repository today. The multi-starter layout is an agreed direction. The current Sela source still uses the root package layout. [Commerce installation and core demo](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/installation.md)

## Install and register a starter

Install a compatible starter package with Composer in the Laravel host first. Enable discovery of its service provider or register the provider explicitly. The importer must be available to Artisan. In console boot, the provider registers the importer command and maps a unique slug to its exact command name using `Sunrice\Commerce\Starters\StarterRegistry::register($slug, $command)`. Sela maps `sela` to `sela:import` when the registry class exists. [Sela’s provider](../src/StarterServiceProvider.php)

On Commerce versions with the shared registry and command, run these from the host app.

```bash
php artisan commerce:starter --list
php artisan commerce:starter sela --dry-run
php artisan commerce:starter sela
```

With no arguments, `commerce:starter` also lists registered slugs. `sunrice-commerce:starter` is an alias. The command dispatches to the installed starter’s importer, forwards `--dry-run` and `--demo`, and returns the importer’s exit status. Sela’s Composer pin `c9ae927` predates the shared command. On that pin, use `php artisan sela:import` with the same options. [Commerce command and registration](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/commands.md#commercestarter)

- Sela checks for the CMS, Account and Commerce plugins on the panel, the required schema and a Commerce collection. The Artisan `--dry-run` checks prerequisites and prints the plan without publishing files or seeding data. With `--demo --dry-run`, it also checks the demo prerequisites.
- A default Sela import stages missing config and assets. Existing files, settings and data stay in place. Activate the theme explicitly with `SELA_STOREFRONT=true` and refresh the host configuration.
- The optional `--demo` adds sample content and first-run simulated checkout and sample account settings. For Sela, use a disposable local or testing app with Indonesian as the primary CMS language, the default catalog configuration, and `SELA_STOREFRONT=true` and `SELA_DEMO=true`. Preview with `--demo --dry-run` before seeding. The first run rejects existing store data or page conflicts. [Sela’s import and activation instructions](../README.md#import-into-an-existing-sunrice-commerce-app)

## Customize a theme safely

- Change typography, color, spacing, imagery, page composition and the placement of navigation, menus and drawers in the theme. Start with a stylesheet over the native UI, the documented layout configuration and Commerce Blade components. Use slots for additions such as the Sela size-guide link in `product.after_summary`. Use supported Blade overrides for tighter composition and check them against the installed package on upgrades. [Commerce layout and override options](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/templates.md#choosing-an-override) · [Storefront slots](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/extending.md#storefront-slots)
- A mobile full-bleed product detail page can style the native gallery, position the purchase controls, and add a branded back link. Keep the native variant picker, form, action, validation and quantity input. In a custom layout, keep the Commerce asset include, Blade head and script stacks, content yield, slots and SEO handling. Preserve accessible names, focus and keyboard behavior, status announcements, and ordinary links and form submissions for the no-JavaScript path. [Commerce layout](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/templates.md#the-store-layout) · [Accessibility](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/templates.md#accessibility)
- Commerce owns cart badge state and updates, the mini-cart drawer, and add-to-cart toast behavior. Sela should compose those native features and style or position them in its own layout. Today Sela links to the native cart page and styles the mobile count with Commerce’s `data-commerce-cart-count` hook. It loads Commerce’s storefront script for add-to-cart feedback. The current Sela navigation does not mount the native drawer. To add it, compose `<x-commerce::mini-cart />` or the native header-links partial and keep its cart-page fallback. Use the behavior available on the installed revision. [Mini-cart component](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/blade-components.md#commercemini-cart)
- Account menu links and sessions stay native. The starter chooses labels, icons and placement, such as Sela’s mobile account tab pointing to Account’s overview route. Use Account route and session helpers and Commerce’s registered account destinations for shop sections. Follow the host’s Account portal settings for sign-in, signup and recovery. [Commerce account integration](https://github.com/Digital-Citra-Kreatif/sunrice-commerce/blob/main/docs/accounts.md)

| Change | Where it belongs |
| --- | --- |
| Sela’s full-bleed gallery, menu placement or mobile cart-badge styling | The Sela theme |
| A cart count, drawer or toast fix that serves multiple Commerce themes | Commerce, via its native feature or a documented extension point |
| Signup, session, verification or portal policy behavior | Sunrice Account |
| A new lookbook layout or an editor’s campaign content | The layout belongs to the starter. Content and media belong in CMS. |

See [Sela’s upstream candidates](upstream-candidates.md) for places where current theme composition could benefit from additional public hooks.

## Add a starter checklist

- Choose a unique slug and keep package registration, views, config, assets, samples and import code scoped to that starter.
- Compose native Commerce and Account features, document any revision or feature prerequisites, and use CMS for editorial content.
- Register the importer and slug through the Laravel provider. Document Composer installation, activation, dry-run behavior and any optional demo setup.
- Check the installed package appears in `commerce:starter --list` on compatible Commerce. Verify the dry run, default and repeated imports, existing host data and overrides, and demo opt-in on a disposable app.
- Smoke-test the branded layouts on mobile and desktop, including the native cart feedback, account destinations, checkout and order access. Use the [Sela verification notes](verification.md) as a starting point.
