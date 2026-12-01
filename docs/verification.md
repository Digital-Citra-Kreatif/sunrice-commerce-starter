# Starter verification

- Clean installation ran through `bin/demo-install /tmp/sela-release-demo`. It created a fresh Laravel app and SQLite database, discovered the package, migrated CMS, Accounts and Commerce, imported Indonesian regions, published local assets and installed the samples.
- A fresh clone of the private GitHub `main` branch passed the same installer and seed checks. A separate installation using the documented Composer VCS repository resolved the starter as `dev-main` from GitHub and passed the seed check too.
- `php tests/seed.php /tmp/sela-release-demo` passed. It checked 3 products with 24 variant SKUs, 7 editorial entries, 9 photos, the homepage, one shipping zone and one welcome voucher, then verified that a second install preserved the counts and homepage.
- `npm run test:browser` covers the full shopping flow in Chromium at 1440×1000, 360×844 and 390×844. Each run covers catalog search and filters, gallery selection, an unavailable and an available variant, sizing, wishlist, cart, email-verified registration, profile, voucher, local shipping and simulated COD. It checks order history and password sign-in to recover access to the protected order.
- At 360×844 and 390×844, the browser tests also check 44px minimum targets, keyboard order and visible focus, unobscured footer focus, filter stacking and Escape focus return. They simulate a 24px bottom inset and left and right insets of 16px and 12px. They check the native buy control on product pages and the clear checkout and sign-in layouts.
- Desktop Chromium screenshots of the home, catalog and product page matched the previous layout pixel-for-pixel at 1440×1000.
- The tested order was Rp370.100, including a 10% first-order discount on Rp389.000 and the Rp20.000 flat shipping rate. It persisted as a Commerce order in Processing with the native COD method.
- PHP syntax checks, `bash -n bin/demo-install` and `git diff --check` passed. Composer validated the manifest and warned about the explicit Commerce commit reference and absent package license metadata. The fresh app solved Laravel 13.44.1, Account 0.2.1, Admin and CMS 0.8.1, and Commerce `c9ae927`.

Representative Chromium screenshots are linked below. The test uses the log mailer. Real email delivery, physical devices and their browser chrome, other browser engines, real payment/fulfillment, and private admin operations were outside the verification.

- [Home at 390px](media/mobile-navigation/mobile-390-home.webp)
- [Catalog at 360px](media/mobile-navigation/mobile-360-catalog.webp)
- [Product at 390px](media/mobile-navigation/mobile-390-product.webp)
- [Checkout at 360px](media/mobile-navigation/mobile-360-checkout.webp)
