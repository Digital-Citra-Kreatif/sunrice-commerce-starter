# Upstream candidates

Places where a starter composes or works around Commerce, Account or CMS, and what could move upstream. Under the [rule for new work](storefront-architecture.md#the-rule-for-new-work), behaviour a second store would want belongs in Commerce.

## Moving to Commerce

A pending Commerce pull request adds these as Commerce settings and components. Sela keeps its own versions until a Commerce release with them is required here. Then Sela switches to the components and keeps only its styling and placement.

| Feature | Sela today | In Commerce |
| --- | --- | --- |
| Mobile bottom bar | `sela::shopping-navigation`: Beranda, Koleksi, Keranjang and Akun with the cart count and current location, plus `storefront.css` insets around Commerce overlays. | A bottom-bar component with the native cart count and safe-area insets, placed and styled by the theme. |
| Buy-bar swap | `product.js` adds a Keranjang link to Commerce's generated sticky buy bar, and `storefront.css` reshapes it. | A buy-bar setting or slot for the cart link, with documented insets. |
| Gallery counter | `product.js` watches the active thumbnail and announces “Foto 1 dari 2”. | A counter on the native gallery, with a selected-photo event. |
| From-price | Sela does not show one. Variable products show Commerce's default price. | A “from” price on cards and product pages for products whose variants differ in price. |

## All candidates


| Area | Starter implementation and limits | Candidate |
| --- | --- | --- |
| Package versions | Done in Commerce 0.5.0, which carries the Account profile handoff and the starter registry. The package now requires Commerce `^0.5.0` and Account `^0.2.2` instead of the `c9ae927` pin. | Keep a fresh-app compatibility matrix per Commerce release. A Commerce 0.6 needs a matching constraint here before hosts can upgrade. |
| Storefront assembly | The package configures the two documented layout keys. Commerce continues to render catalog, product, wishlist, cart, checkout and order views. Account renders identity and profile. Sela layers local CSS and its Blade site frame over both. | Publish a shared storefront visual contract for page tokens, header actions, the skip target and native Account/Commerce page containers. Themes could target that contract instead of both packages’ internal class names. |
| Editable editorial pages | Sela supplies CMS blueprints and Blade templates. Its provider adds the named views to Laravel’s app view finder because saved CMS template names are app-style names. Editorial body copy, title and photos are stored in CMS. Home section composition and the nav live in Blade. | Provide an explicit CMS API for registering named editorial templates from an installed package. Let the registration advertise editable fields and include it in the editor’s template picker. |
| Physical product messaging | The stock template includes a language string promising dispatch within a working day. Sela overrides that string only in the simulated Indonesian demo. | Expose the fulfillment line as optional localized Commerce settings or a product presentation field. Support omission when the shop has not set a fulfillment policy. |
| Safe fixtures | Sela adds an opt-in, local-only sample installer with native structure, media, entry, inventory, voucher and checkout APIs. The sample creates no admin or customer passwords. | Share a fixture installer interface for provider-owned sample profiles with a dry run, known fixture identities, and cross-app idempotency checks. |
| In-place import | Done. Every store registers `{slug}:import` for `commerce:starter {slug}` through the base provider. KAIN, formerly Commerce’s bundled theme, imports the same way as Sela. | Commerce’s `commerce:install --starter` hands over to `commerce:starter kain` once KAIN is removed from Commerce. Package installation stays with Composer. |
| Local checkout | Sela configures a native flat rate and simulated COD. Account verification uses the Laravel log mailer. | Offer first-class, visibly simulated checkout and mail profiles for theme workbenches. Keep the same native request, stock and order paths exercised by production. |
| Shopping destinations | The Commerce collection and term URLs remain native. The editorial nav follows the root-level CMS slugs and the configured catalog path. | Expose a storefront destination resolver usable in CMS menus, themes, Account, cart and order links without repeating route names across apps. |
| Mobile shopping navigation | Sela uses Commerce cart state and update hooks, Account route names, and CMS page metadata. Its Blade and CSS supply the labeled bar and reserve space around native Commerce overlays, including the product buy bar. | **Moving to Commerce** in a pending pull request as the bottom-bar component (see above). |
| Product gallery and buy bar | Sela styles the native gallery and buy bar. It observes the active thumbnail for the photo counter and adds a native cart link to the generated purchase bar. The inline form still owns quantity and validation. | **Moving to Commerce** in a pending pull request: the gallery counter and the buy-bar swap (see above). |
| KAIN site shell | KAIN carries copies of Commerce 0.5.0’s starter-only shell CSS (header, mega menu, footer, home, content and search pages), the menu drawer script and the `storefront.theme.*` strings its templates use. | Commerce can drop those once KAIN no longer depends on its copies there. Patterns a second store needs, such as the mega menu, would return to Commerce as components. |
| Account entry points | The native email-code button used to create accounts for new email addresses alongside the registration form. Google can do the same when enabled. The local sample disables both through Account settings and keeps the native signup, password recovery, and verification. Sela supplies Indonesian copy through Laravel translations. | Add an existing-account-only policy for alternative sign-in methods while registration remains open, and a status slot for adding a local verification hint without overriding the native auth views. |

No upstream source was changed in this repository. The starters own storefront composition and text, asset fixtures, demo configuration, and integration verification. Affiliates, real shipping and payment integrations, native apps and production email are merchant configuration or separate projects.
