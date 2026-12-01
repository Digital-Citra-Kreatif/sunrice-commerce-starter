# Starter verification

- Clean installation ran through `bin/demo-install /tmp/sela-release-demo`. It created a fresh Laravel app and SQLite database, discovered the package, migrated CMS, Accounts and Commerce, imported Indonesian regions, published local assets and installed the samples.
- The public GitHub repository was cloned anonymously over HTTPS. Both the bootstrap and the Composer command were tested against the PR branch before merge, using isolated Composer homes, no GitHub tokens, and disabled Git credential configuration.
- Existing SQLite Commerce apps were tested in two states. The first had an empty Commerce catalog. The second had five products, an order, a customer, an assigned CMS home, live-style checkout and promotion fixtures, a custom catalog route, an Account layout and customized CSS. Composer added only the starter. The `.env`, SQLite database and native Commerce CSS hashes stayed identical. Artisan dry runs and repeated imports preserved host files and staged overrides in both apps. The populated app refused the optional demo.
- Chromium verified the theme rendered in the blank and populated catalogs after explicit activation. The populated catalog kept its route and products, the host Account layout and assigned home stayed intact, and disabling Sela restored the previous Commerce layout. A separate bootstrap dry run refused a mismatched Commerce lock with both Composer files intact.
- `php tests/seed.php /tmp/sela-release-demo` passed. It checked 3 products with 24 variant SKUs, 7 editorial entries, 9 photos, the homepage, one shipping zone and one welcome voucher, then verified that a second install preserved the counts and homepage.
- The empty preinstalled Commerce app also passed the opt-in demo dry run, in-place demo import and sample idempotence check. The separate fresh-app installer and its seed check passed too. The seven-test Chromium suite covered the imported demo at 1440×1000, 360×844 and 390×844, including catalog filters, variant selection, sizing, wishlist, cart, one signup form, recovery links, verified registration, checkout return with the original cart, a simulated COD order, password sign-in and protected order history.
- At 360×844 and 390×844, the tests checked standalone Back and browser history, the full-width gallery, touch swipes, the photo counter, arrow keys, zoom and Escape focus return. They checked safe-area padding, 44px tap targets, keyboard focus after a sizing shortcut, invalid quantity feedback on the original form, footer clearance, filter stacking and a single floating purchase panel.
- Manual Chromium smoke checks confirmed the catalog fallback with JavaScript disabled at 360px and password recovery for an existing demo customer at 390px. The customer signed in with the replacement password and reached order history.
- The desktop product header and large gallery image matched the previous rendering pixel-for-pixel at 1440×1000. Desktop uses the new Poppins headings and simplified copy.
- The tested order was Rp370.100, including a 10% first-order discount on Rp389.000 and the Rp20.000 flat shipping rate. It persisted as a Commerce order in Processing with the native COD method.
- PHP syntax checks, `bash -n bin/demo-install` and `git diff --check` passed. Composer validated the manifest and warned about the explicit Commerce commit reference and absent package license metadata. The fresh app solved Laravel 13.44.1, Account 0.2.1, Admin and CMS 0.8.1, and Commerce `c9ae927`.

Representative Chromium screenshots are linked below. The test uses the log mailer. Real email delivery, physical devices and their browser chrome, other browser engines, real payment/fulfillment, and private admin operations were outside the verification.

- [Home at 390px](media/mobile-navigation/mobile-390-home.webp)
- [Catalog at 360px](media/mobile-navigation/mobile-360-catalog.webp)
- [Product at rest at 390px](media/mobile-navigation/mobile-390-product-rest.webp)
- [Product after scrolling at 390px](media/mobile-navigation/mobile-390-product-options.webp)
- [Checkout at 360px](media/mobile-navigation/mobile-360-checkout.webp)
- [Sign-in at 390px](media/mobile-navigation/mobile-390-login.webp)
- [Signup at 390px](media/mobile-navigation/mobile-390-signup.webp)
- [Desktop home](media/mobile-navigation/desktop-home.webp)
