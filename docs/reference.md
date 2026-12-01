# Reference review

[Gomuda home](https://gomuda.id/) combines an editorial lead, merchandising, featured knitwear, material and workshop stories, sign-up and store information. [Category browsing](https://gomuda.id/kategori), [a category detail](https://gomuda.id/kategori/crewneck) and [product detail](https://gomuda.id/produk/mock-turtleneck-knitwear) provided the catalog-to-variant flow. Sela uses the same shopping stages with its own split hero, pine and mist palette, type, sample copy and product photography.

The site’s navigation led to the [story](https://gomuda.id/kisah), [physical store](https://gomuda.id/toko), [journal](https://gomuda.id/jurnal), [size guide](https://gomuda.id/panduan), [shipping](https://gomuda.id/pengiriman), [exchanges](https://gomuda.id/penukaran), [order tracking](https://gomuda.id/lacak) and [offers](https://gomuda.id/promo). All returned HTTP 200 in the original Chromium review at 1440×950 and 390×844. Reference checkout and account changes were outside the review.

## Mobile comparison

Chromium visits used 360×844 and 390×844 for both stores. The Gomuda catalog and product views were empty on some initial captures. Waiting for their visible page headings resolved this on both widths. Some catalog image tiles still showed loading placeholders in the captures.

| Page | Gomuda | Sela before this change |
| --- | --- | --- |
| Home | At both widths, the hydrated home has a 74px bottom bar labeled Beranda, Produk, Keranjang and Akun, with search and menu on top. | An editorial photo, introductory copy and a visible collection CTA lead into shopping. Cart and account are icon links in the top header. |
| Catalog | Two product columns, horizontally browsable category chips, separate sort access and a 74px fixed labeled navigation bar at both widths. | Two product columns with a visible search form and Commerce's combined Filter & Sort drawer. No persistent destinations after leaving the header. |
| Product | A gallery-led layout with the price above the variant controls, a size-guide shortcut beside sizes and a 79px fixed Keranjang and Beli Sekarang bar at both widths. | A gallery, thumbnails, product copy, a size-guide shortcut, and the native Commerce quantity and add-to-cart bar. The larger thumbnail block pushed product information farther down on mobile. |

Sela now gives Beranda, Koleksi, Keranjang and Akun their own floating mobile navigation with native links, current-location state and the Commerce cart count. It is available on browsing, cart and signed-in account pages. Sela keeps the Commerce filter drawer and gives the filter opener and product-card favorites larger touch targets.

The revisited Gomuda product page showed its image at the top, overlaid Back and other actions, an image count, and a persistent cart and buy bar. Sela now starts the photo at the top and fills the viewport width. The opening image is 450px high on a 360px viewport and 487.5px on a 390px viewport. Sela uses opaque pine controls for contrast, a labeled photo count, and a smaller inset purchase panel with Keranjang and Tambah ke keranjang. The Back control restores a prior in-store page when available and otherwise opens the collection. Swipe, arrows, keyboard and zoom continue to use the Commerce gallery. The native inline purchase form keeps its quantity field, and checkout and sign-in keep the bottom edge clear.
