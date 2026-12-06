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
- Declare the faces in an inline `<style>` in the layout's `starter.fonts` section (or, as Furnishop does since Commerce 0.6.35, in the store's stylesheet with content-hash `?v=` matching the preloads, which keeps ~0.5 KB out of every page), with the `unicode-range` subsets Google Fonts serves (usually `latin` and `latin-ext`). Use a variable font with one `font-weight` range (`400 700`) instead of one file per weight.
- **Version every font URL** with `?v={{ filemtime(...) }}` in both the preload and the `@font-face`, like the stylesheets. Static files are cached for a month, so a regenerated icon subset under the same name keeps the old file in browsers, and a new icon shows as its name ("IOS_SHARE") until the cache expires.
- **Preload only the file the first screen needs** (normally the `latin` text font), with `as="font" type="font/woff2" crossorigin`.
- Text fonts use `font-display: swap`.
- Put a `README.md` in `public/fonts/` naming each file, its source, the axes and subset, and its license (Inter: SIL OFL 1.1; Material Symbols: Apache 2.0).

### 2. Icons: inline SVG, or a subset icon font

- Prefer `<x-starter::icon>` (inline SVG from `base/`). It costs nothing to load and can't show ligature text while a font loads.
- If a design needs Material Symbols, **never load the full variable font**. `Material+Symbols+Outlined:wght,FILL@100..700,0..1` is about 1.1 MB, and with `display=block` the icons (and on Furnishop the whole first paint) waited for it: mobile scored 57, with first paint at 8.3 s.
- Cut it to the icons the store uses with Google Fonts' `icon_names` parameter (names in **alphabetical order**), download the woff2 it links to and self-host it:

  ```
  https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&icon_names=favorite,favorite_border,grid_view,home,person,search,share,shopping_bag,straighten&display=block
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
- **Hero photos are 1920×1080** with an 800 px copy (`{name}.webp` + `{name}-800.webp`, and AVIF siblings for a bundled fallback in a `<picture>`). The home page preloads its hero in `<head>` (`@push('head')`, `<link rel="preload" as="image" imagesrcset imagesizes="100vw" fetchpriority="high">`, the same srcset as the `<img>`), so the LCP request doesn't wait for the header's markup to be parsed. Furnishop's `living-room` hero was regenerated at 1920×1080 from the 1376×768 original with Real-ESRGAN x2 (then Lanczos to 1920×1080); replace it with a real 1920 photo when one exists.

### 3b. Nothing moves when the scripts arrive

- `commerce.js` and the theme script are `defer`: a phone may paint the page before they run. Anything a script turns on must look the same before it runs. Commerce's mega menu does this from 0.6.32 (with scripting on, phones show the menu button and keep the drawer off the screen before `.is-ready`); a theme that restyles the ready button gives the not-ready one the same size (`.fs-mega:is(.is-ready, [data-commerce-mega="on"]:not(.is-ready)) .commerce-mega__toggle`), and theme overrides of `partials.mega-menu.menu` have no `hidden` on the button (Tailwind's preflight makes `[hidden]` `!important`).
- Check with commerce.js blocked (`Network.setBlockedURLs`) at 390 px: the header boxes must match the loaded page. Lighthouse's `layout-shifts` audit names the element when one doesn't.

### 4. Little CSS and script, nothing third-party in the head

- Ship one built stylesheet per store (Tailwind output committed to `public/`) after Commerce's `commerce.css`. Don't add a second framework or a CDN stylesheet.
- Scripts are `defer` (or at the end of the body), small, and only for presentation. No sliders, animation libraries, analytics or chat widgets in a starter's layout. A host adds its own tracking.
- Static files under `public/vendor/{slug}` are versioned with `?v={{ filemtime(...) }}`, so hosts can cache them for a year (see [Production server checklist](#production-server-checklist)).

### 5. The HTML fits the first round trip (~14 KB)

Lighthouse's mobile run (and a phone on a new connection) gets about **14.6 KB in the first network round trip**, headers and cookies included. A bigger document costs a whole extra round trip before the stylesheet even starts: Furnishop's product page fell from 99–100 to 97 when its HTML grew from 12.6 to 18.6 KB. **Budget: every page under 13 KB compressed** (brotli as browsers get it; gzip under 13 KB too), measured on the page with the most variants, reviews and the longest description:

```bash
bin/check-html-budget https://furnishop.stag.demo-ku.com /products/senja-sofa /products/kala-lounge-chair / /products
```

It prints each page's gzip and brotli size and exits non-zero when one is over (`HTML_BUDGET` bytes, default 13000), so it can run in CI against a deployed demo. What keeps Furnishop under it:

- Below-the-fold parts load as the shopper scrolls near them: the product page wraps the reviews and "Pairs well with" in `<x-commerce::deferred>` (Commerce ≥ 0.6.35, its `docs/performance.md`). Description, specifications, price and the buy form stay in the HTML.
- No inline `<style>`/`<script>` in the layout: the font faces live in `furnishop.css` with content-hash versions (`bin/stamp-font-versions.mjs` runs after `npm run build:furnishop`; the layout's preloads compute the same hash); the variant picker runs from Commerce's `commerce.js` (≥ 0.6.67).
- The header and footer carry one class per element; their Tailwind utilities are applied in `furnishop.css` (`@layer utilities { .fs-header { @apply … } }`), not repeated in every page.
- Commerce's `CompactHtml` middleware (≥ 0.6.67, `commerce.storefront.compact_html`) drops template indentation, tidies tags, makes the site's own links relative and writes JSON attributes in plain quotes.

Furnishop's Senja Sofa (6 variants, 5 reviews): 14.9 KB gzip / 13.1 KB brotli before Commerce 0.6.35, 12.3 / 11.2 KB after.

## Production server checklist

A 99 on Lighthouse is the front end's half. On the server, a store also needs the steps below. They come from the Furnishop staging host (RunCloud, nginx + Apache hybrid, PHP 8.4 FPM), where they took uncached pages from ~85–140 ms TTFB to ~65–80 ms and kept pages to ~25–45 ms.

### 1. Whole-page cache

The package requires `spatie/laravel-responsecache`, so Sunrice CMS's whole-page cache is available in every app, but it stays **off** until you turn it on:

```dotenv
SUNRICE_PAGE_CACHE=true
```

(or Settings → Cache → Whole-page cache in the panel, which wins over the env value). Commerce keeps it cart-safe: `commerce.*` routes and any visitor with a cart, wishlist, comparison or account cookie never get or make kept pages, product and listing pages live 300 s (`COMMERCE_PRODUCT_PAGES_TTL`) and are cleared on stock and price changes, and every visitor gets their own CSRF token. `/search?q=` is never kept.

Settings → Cache → Preloading can warm the cache after clearing, after content changes and hourly or daily. Preloading runs in queued jobs, so it needs the queue worker (§3) and the scheduler cron (`* * * * * php artisan schedule:run`).

Deploys must ship the `vendor/spatie` folder with the rest of `vendor/`: with the cache on, a missing package throws at boot.

### 2. Laravel caches in every deploy

End every deploy with:

```bash
php artisan migrate --force
php artisan optimize          # config, routes, events, views
php artisan cache:clear       # drops kept pages built from the old templates
php artisan queue:restart     # the worker keeps the old code in memory until told
```

Not `optimize:clear` as the last step: uncached config and routes cost ~30–50 ms on every request. After editing `.env`, run `php artisan optimize` again (cached config ignores `.env`). `artisan optimize` is safe with Sunrice and Commerce (CMS pages use a catch-all route, and the packages read env only in config files).

### 3. Database queue and a supervised worker

Commerce's order emails and Account's sign-in codes are queued (`ShouldQueue`). With `QUEUE_CONNECTION=sync` they are sent inside the checkout or sign-in request, so a slow mail server slows the shopper down, and a failure becomes their error page. Use the database queue (Laravel 13's default migrations already create `jobs`, `job_batches` and `failed_jobs`; on an older app run `php artisan make:queue-table && php artisan migrate`):

```dotenv
QUEUE_CONNECTION=database
```

and one supervised worker per app (RunCloud: Supervisor job; plain servers: a `supervisord` program or systemd unit), running as the app's user, auto-start and auto-restart:

```bash
/path/to/php /home/runcloud/webapps/{app}/artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --memory=256
```

Use the absolute `artisan` path: RunCloud's Supervisor jobs start in `/`. `--max-time` and `--memory` recycle the worker regularly; `queue:restart` in the deploy makes it pick up new code at once. Check it with a real job: request a sign-in code at `/account/login` (with `MAIL_MAILER=log` the mail lands in the log), see the `jobs` table drain within seconds and `failed_jobs` stay empty. `commerce:doctor` reports the worker's heartbeat.

### 4. OPcache big enough for Laravel

A Sunrice + Commerce app loads ~2,500–3,000 PHP files, and OPcache is shared by every app on the same PHP-FPM master. Distribution defaults (128–192 MB, `max_accelerated_files` 7963) fill up after two or three such apps; a full cache restarts itself and every app recompiles. Size it for the whole server, for example:

```ini
opcache.memory_consumption=384
opcache.interned_strings_buffer=32   ; or more
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=0            ; deploys rsync files without reloading FPM
```

On RunCloud, put these in an extra file such as `/etc/php84rc/conf.d/zz-opcache-tuning.ini` (RunCloud's own `opcache.ini` stays untouched), run `php-fpm -t`, then reload FPM gracefully. Check free RAM first: the cache is one shared block per PHP version, not per pool. Read the result with `opcache_get_status()` from a temporary file served by the app (delete it afterwards): `num_cached_keys` well below `max_cached_keys`, free memory left, `oom_restarts` 0.

### 5. Long-lived caching for versioned static files

Every stylesheet, script and font a starter links carries `?v={{ filemtime(...) }}`, CMS media URLs carry `?v=<media version>` (raised when a file is replaced or optimised), and Vite bundles have a content hash in the name. Those URLs never change content, so they can be cached for a year with `immutable`. Files without a version (`/vendor/{slug}/images/*.webp`, `favicon.ico`, images pasted with a bare URL) keep a shorter lifetime (30 days), because they can change in place. HTML stays `no-cache`.

On RunCloud's nginx (which already sets `expires 1M` on static files) this takes two extra files. An http-level map, `/etc/nginx-rc/extra.d/furnishop_staging.location.http.static-cache-map.conf`:

```nginx
map "$uri|$arg_v" $furnishop_staging_static_long {
    default                                                   0;
    "~^/(vendor|build|fonts|storage)/[^|]*\|[A-Za-z0-9._-]+$" 1;
    "~^/build/assets/"                                        1;
    "~^/vendor/[^|]+/assets/[^/|]+-[A-Za-z0-9_-]{8}\.(css|js|mjs|woff2?|svg|png|webp|avif|jpe?g)\|" 1;
}
map $furnishop_staging_static_long $furnishop_staging_static_expires { default 1M; 1 off; }
map $furnishop_staging_static_long $furnishop_staging_static_cc { default "max-age=2592000"; 1 "public, max-age=31536000, immutable"; }
```

and, inside RunCloud's static-file location, `/etc/nginx-rc/extra.d/furnishop_staging.location.static.long-cache.conf`:

```nginx
location ~ ^/(vendor|build|fonts|storage)/ {
    expires $furnishop_staging_static_expires;
    more_set_headers "Cache-Control: $furnishop_staging_static_cc";
    try_files $uri @proxy;
}
```

(Shown for the `furnishop_staging` app: use the app's own name in the file names and variables, so maps don't clash between apps.) Why it looks like this:

- `expires` would overwrite any `Cache-Control` set before it, and a second `expires` in the same location is a config error, so the nested location sets `expires off` for versioned files and lets headers-more write the header.
- headers-more (built into RunCloud's nginx) replaces the header without dropping the server's `add_header` lines (X-Frame-Options, X-Robots-Tag); a plain `add_header` in a location would drop them.
- `if ($arg_v)` blocks don't work here: `try_files` isn't inherited into an `if`, so missing files and routes that end in `.svg` (the admin's `/admin/branding/icon.svg`) would 404 in nginx instead of reaching Laravel.

Run `nginx-rc -t` before `systemctl reload nginx-rc`, then check with `curl -sI -H 'Accept-Encoding: br, gzip'`: a `?v=` stylesheet shows `public, max-age=31536000, immutable` and still `content-encoding: br` (or `gzip` from the `.gz` sibling), the same file without `?v=` shows `max-age=2592000`, a missing `?v=` file is Laravel's 404, and HTML is `no-cache, private`.

This is only safe while every version moves forward on change: deploys publish theme files with `rsync --no-times` (so `filemtime` is the deploy time), and a regenerated font or icon subset changes its `?v=` in the same deploy.

### 6. Redis only with its own database and prefix

Redis is faster than the file cache, but on a shared server it's shared by every app: Laravel's `cache:clear` on the redis store runs `FLUSHDB`, which empties every app's keys in that database. Switch `CACHE_STORE`/`SESSION_DRIVER` to redis only with a dedicated `REDIS_CACHE_DB` (and `REDIS_DB`) index for this app, its own `REDIS_PREFIX`, and the server's Redis password. Otherwise stay on `file`; with the whole-page cache on, the difference is small.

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
