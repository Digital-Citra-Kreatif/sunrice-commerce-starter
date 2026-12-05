# Working on storefront starters

Read the [storefront architecture and starter author guide](docs/storefront-architecture.md) before changing a theme, the shared base or an importer.

## The rule for new work

If a second store would want the behaviour, build it in Commerce behind a setting or component. If it's only the look or placement, it belongs in the starter. Themes restyle with CSS, components and slots; override a template only when the layout genuinely differs, and list each override.

- Shopping behaviour that more than one store could use goes to Sunrice Commerce. Identity, session, signup and portal policy go to Sunrice Account. Editable content goes in CMS entries.
- A store folder holds only its look and placement: layout, styles, scripts, assets, copy, sample data, config and its importer subclass.
- Every template a store overrides is listed in that store's README under **Overrides**, with the reason. Add the entry in the same change as the override.

## Performance is part of done

Read [Performance](docs/performance.md) before adding fonts, icons, images or scripts to a store. A store passes when home, catalog and product score 90+ on mobile Lighthouse (aim for 99).

- Self-host fonts in `stores/{slug}/public/fonts/` with inline `@font-face` and a preload. Never link Google Fonts or another font CDN.
- Icons: `<x-starter::icon>` (inline SVG). If a design needs Material Symbols, ship an `icon_names` subset, never the full ~1.1 MB font. Adding an icon to a template means regenerating the subset in the same change.
- Images: `srcset` + `sizes` on every large image (`$media->srcset()` for CMS media, a committed `-800.webp` copy for static ones). The LCP image gets `fetchpriority="high"` and no lazy loading; everything below the fold is lazy.
- No third-party CSS or scripts in a starter's head. Scripts are `defer`.
- Measure with local Lighthouse (3 runs, median) on a deployed demo, then check icons and fonts in a browser at 390 and 1440 px.

## Repository layout

- `base/` is shared by every store: the page shell (`starter::shell`), Blade components (`<x-starter::icon>`), design tokens (`base/public/tokens.css`) and the importer framework in `base/src/` (import and sample commands, the demo gate, `StarterRegistry` registration, one active storefront at a time).
- `stores/{slug}/` is one store: `config/`, `public/`, `resources/`, `src/` and `tests/`, plus a README with its overrides. Keep each store's views, config, assets, sample content, translations and importer scoped to its slug.
- Change `base/` only for something every store uses. Check both stores' browser suites when you do.

## Touch screens

- Wrap `:hover` rules in `@media (hover: hover) { … }`. On phones a tapped button keeps its hover colour until the next tap elsewhere, so a dark button turns grey after Add to cart and looks disabled. Rules that share a selector with an active state (`:is(:hover, .is-active)`) may stay as they are.
