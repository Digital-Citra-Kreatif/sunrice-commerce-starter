# Working on storefront starters

Read the [storefront architecture and starter author guide](docs/storefront-architecture.md) before changing a theme, the shared base or an importer.

## The rule for new work

If a second store would want the behaviour, build it in Commerce behind a setting or component. If it's only the look or placement, it belongs in the starter. Themes restyle with CSS, components and slots; override a template only when the layout genuinely differs, and list each override.

- Shopping behaviour that more than one store could use goes to Sunrice Commerce. Identity, session, signup and portal policy go to Sunrice Account. Editable content goes in CMS entries.
- A store folder holds only its look and placement: layout, styles, scripts, assets, copy, sample data, config and its importer subclass.
- Every template a store overrides is listed in that store's README under **Overrides**, with the reason. Add the entry in the same change as the override.

## Repository layout

- `base/` is shared by every store: the page shell (`starter::shell`), Blade components (`<x-starter::icon>`), design tokens (`base/public/tokens.css`) and the importer framework in `base/src/` (import and sample commands, the demo gate, `StarterRegistry` registration, one active storefront at a time).
- `stores/{slug}/` is one store: `config/`, `public/`, `resources/`, `src/` and `tests/`, plus a README with its overrides. Keep each store's views, config, assets, sample content, translations and importer scoped to its slug.
- Change `base/` only for something every store uses. Check both stores' browser suites when you do.
