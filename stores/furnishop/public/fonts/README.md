# Fonts

Self-hosted so the first paint does not wait on Google Fonts.

- `inter-latin.woff2`, `inter-latin-ext.woff2`: Inter variable (wght 400–700), the Google Fonts latin and latin-ext subsets. SIL Open Font License 1.1, https://github.com/rsms/inter
- `material-symbols-outlined.woff2`: Material Symbols Outlined (wght 100–700, FILL 0–1), cut by Google Fonts' `icon_names` to the icons the store uses: arrow_upward, favorite, favorite_border, grid_view, home, person, search, shopping_bag, straighten. Apache License 2.0, https://github.com/google/material-design-icons

A template that uses a new icon name must add it here: regenerate the file from
`https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&icon_names=<sorted,comma,list>&display=block`
(the names must be in alphabetical order) and download the woff2 it links to.
