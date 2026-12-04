<?php

declare(strict_types=1);

return [
    // Serve KAIN's layout, home, content, search and 404 pages (KAIN_STOREFRONT=true).
    'enabled' => env('KAIN_STOREFRONT', false),
];
