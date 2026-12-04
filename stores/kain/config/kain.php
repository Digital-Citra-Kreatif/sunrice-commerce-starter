<?php

declare(strict_types=1);

return [
    // Serve KAIN's layout, home, content, search and 404 pages (KAIN_STOREFRONT=true).
    'enabled' => env('KAIN_STOREFRONT', false),
    // Add Commerce's mobile bottom navigation (<x-commerce::bottom-nav>, its items from
    // commerce.storefront.bottom_nav.items). Off by default: KAIN's header already has the
    // search, account, wishlist and cart links.
    'bottom_nav' => env('KAIN_BOTTOM_NAV', false),
];
