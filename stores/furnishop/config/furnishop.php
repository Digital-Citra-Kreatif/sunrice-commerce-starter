<?php

declare(strict_types=1);

return [
    // Serve Furnishop's layout, home, catalog, product, cart, checkout, account and content
    // pages (FURNISHOP_STOREFRONT=true).
    'enabled' => env('FURNISHOP_STOREFRONT', false),
];
