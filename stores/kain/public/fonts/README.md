# Fonts

Self-hosted so the first paint does not wait on Google Fonts.

- `plus-jakarta-sans-latin.woff2`, `plus-jakarta-sans-latin-ext.woff2`: Plus Jakarta Sans 2.071 variable (wght axis 200–800; the layout declares 400–800, the weights KAIN uses), the Google Fonts latin and latin-ext subsets (Google Fonts `plusjakartasans/v12`). SIL Open Font License 1.1 (`OFL.txt`), https://github.com/tokotype/PlusJakartaSans

The faces, their `unicode-range`s and the preload (latin only) are in `resources/views/cms/layout.blade.php`. KAIN uses no icon font: its icons are inline SVG.

To update, request Google Fonts' CSS API (`/css2?family=Plus+Jakarta+Sans:wght@400..800&display=swap`) with a current browser user agent, download the latin and latin-ext woff2 files it links to under the names above, and copy the `unicode-range`s into the layout if they changed.
