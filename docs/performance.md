# Performance

Every starter ships fast on a phone. A store isn't done until its home page, a catalog page and a product page pass the budget below on mobile. This guide is the checklist; Furnishop is the worked example.

## Budget

Measured with local Lighthouse (performance only, 3 runs, median), on a deployed demo, not `php artisan serve`:

| Page | Mobile score | Mobile LCP | CLS | Page weight |
| --- | --- | --- | --- | --- |
| Home, catalog, product | 90 or more (aim for 99) | under 2.5 s | under 0.1 | under 800 KB |

Desktop should be 95 or more. Total blocking time is usually 0–20 ms because the stores ship little script; keep it that way.

## The rules

### 1. Fonts never block the first paint

- **Self-host every web font** in `stores/{slug}/public/fonts/` (published to `public/vendor/{slug}/fonts`). Don't link Google Fonts or any other font CDN: the CSS is a render-blocking request to another origin, followed by a second connection for the files. On Furnishop that cost about 750 ms on mobile before anything painted.
- Declare the faces in an inline `<style>` in the layout's `starter.fonts` section, with the `unicode-range` subsets Google Fonts serves (usually `latin` and `latin-ext`). Use a variable font with one `font-weight` range (`400 700`) instead of one file per weight.
- **Version every font URL** with `?v={{ filemtime(...) }}` in both the preload and the `@font-face`, like the stylesheets. Static files are cached for a month, so a regenerated icon subset under the same name keeps the old file in browsers, and a new icon shows as its name ("IOS_SHARE") until the cache expires.
- **Preload only the file the first screen needs** (normally the `latin` text font), with `as="font" type="font/woff2" crossorigin`.
- Text fonts use `font-display: swap`.
- Put a `README.md` in `public/fonts/` naming each file, its source, the axes and subset, and its license (Inter: SIL OFL 1.1; Material Symbols: Apache 2.0).

### 2. Icons: inline SVG, or a subset icon font

- Prefer `<x-starter::icon>` (inline SVG from `base/`). It costs nothing to load and can't show ligature text while a font loads.
- If a design needs Material Symbols, **never load the full variable font**. `Material+Symbols+Outlined:wght,FILL@100..700,0..1` is about 1.1 MB, and with `display=block` the icons (and on Furnishop the whole first paint) waited for it: mobile scored 57, with first paint at 8.3 s.
- Cut it to the icons the store uses with Google Fonts' `icon_names` parameter (names in **alphabetical order**), download the woff2 it links to and self-host it:

  ```
  https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&icon_names=favorite,favorite_border,grid_view,home,ios_share,person,search,shopping_bag,straighten&display=block
  ```

  Furnishop's nine icons come to under 5 KB.
- Collect the names from **templates and scripts**, including names a script swaps in (Furnishop's `furnishop.js` turns `favorite` into `favorite_border`). Check the rendered pages too:

  ```bash
  for u in / /products /products/{a-product} /cart /account/login /wishlist; do
    curl -s "$APP_URL$u" | tr '\n' ' ' | grep -oE 'material-symbols-outlined[^>]*>[^<]*<'
  done | sed -E 's/.*>\s*([^<]*)\s*</\1/' | sort -u
  ```

- List the names in `public/fonts/README.md`. **A template change that adds an icon must regenerate the subset in the same change**, or that icon renders as its name in text.

### 3. Images are sized for the screen

- **CMS media** (`Sunrice\Admin\Media\Media`): print `srcset="{{ $media->srcset() }}"` with a `sizes` that matches the CSS grid at each breakpoint. The CMS already makes `medium` (800 px) and `large` (1600 px) copies on upload; `srcset()` lists them with the original.

  ```blade
  <img src="{{ $image->url() }}" srcset="{{ $image->srcset() }}" sizes="(min-width: 64rem) 25vw, 50vw" alt="" loading="lazy" width="1376" height="768">
  ```

- **Static images** shipped in `public/images/`: commit an 800 px copy next to each large one (`{name}-800.webp`, WebP quality about 80) and list both in `srcset`. Furnishop's 1376 px home photos went from 110–210 KB to 40–86 KB on a phone.
- Product cards use `url('medium')`, not the original.
- The **LCP image** (usually the home hero) gets `fetchpriority="high"`, no `loading="lazy"`, and `sizes="100vw"` when it's full-bleed. Everything below the fold gets `loading="lazy"`.
- Every `<img>` has `width` and `height` (or a CSS `aspect-ratio`) so nothing shifts.

### 4. Little CSS and script, nothing third-party in the head

- Ship one built stylesheet per store (Tailwind output committed to `public/`) after Commerce's `commerce.css`. Don't add a second framework or a CDN stylesheet.
- Scripts are `defer` (or at the end of the body), small, and only for presentation. No sliders, animation libraries, analytics or chat widgets in a starter's layout. A host adds its own tracking.
- Static files under `public/vendor/{slug}` are versioned with `?v={{ filemtime(...) }}`, so hosts can cache them for a long time.

## Measure

The anonymous PageSpeed Insights API is often over quota (HTTP 429). Run Lighthouse locally against the deployed demo:

```bash
export CHROME_PATH=/path/to/chrome   # e.g. a Playwright Chromium
for page in / /products /products/{a-product}; do
  for i in 1 2 3; do
    npx -y lighthouse@12 "$APP_URL$page" --only-categories=performance --form-factor=mobile \
      --output=json --output-path="lh-$(echo $page | tr / _)-$i.json" --quiet \
      --chrome-flags="--headless=new --no-sandbox"
  done
done
# Desktop: replace --form-factor=mobile with --preset=desktop
```

Read the median of `categories.performance.score`, `largest-contentful-paint`, `first-contentful-paint`, `cumulative-layout-shift` and `total-byte-weight`. When the score is low, open the audits in this order: `largest-contentful-paint-element` (its phase table says whether the time goes to load delay or render delay), `render-blocking-resources`, `network-requests` sorted by size, then `uses-responsive-images`.

Local Lighthouse on a server usually reads 10–15 points higher than pagespeed.web.dev. Say which one you quote.

## Check that nothing broke

A faster page that shows broken icons is a regression. After a font or image change:

- The rendered HTML has no `fonts.googleapis.com` or `fonts.gstatic.com`.
- In a browser at 390 px and 1440 px: `document.fonts.check('16px Inter')` (or the store's font) is true, and every visible `.material-symbols-outlined` is about as wide as it is tall (24 × 24), not the width of its name.
- Toggle anything a script changes the icon of (wishlist heart) and check it again.
- No horizontal overflow at 390 px, and the store's browser suite still passes.

## Furnishop, before and after

Local Lighthouse, mobile, median of 3 runs, on a RunCloud staging host:

| Page | Before | After |
| --- | --- | --- |
| Home | 57 (FCP 8.3 s, LCP 11.1 s, 2.2 MB) | 99 (FCP 1.2 s, LCP 1.8 s, 504 KB) |
| Catalog | 71 (LCP 8.6 s, 1.4 MB) | 99–100 (LCP 1.8 s, 304 KB) |
| Product | 57 (FCP 8.3 s, LCP 9.0 s, 1.5 MB) | 99–100 (LCP 1.7 s, 339 KB) |

Desktop went from 84–94 to 100 on all three. The changes: self-hosted Inter with a preload, a Material Symbols subset of the store's icons instead of the full font, and `srcset` on the home page's hero, room tiles and editorial photos.

## Known gaps

- KAIN still loads Plus Jakarta Sans from Google Fonts. Self-host it the same way when KAIN is next changed.
