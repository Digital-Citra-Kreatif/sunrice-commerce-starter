<?php

/*
 * Furnishop wording for Commerce's own English storefront strings, merged over
 * sunrice/commerce's lang/en/storefront.php while FURNISHOP_STOREFRONT is on. An app's
 * lang/vendor/commerce/en/storefront.php still wins.
 */
return [
    'price' => [
        // The last bulk step: short, one line under the table (Commerce 0.6.47).
        'tier_best' => 'Best price reached (save :percent)',
        // Bulk prices count every finish of a piece together (Commerce 0.6.37).
        'tier_next_any' => 'Add :count more, in any finish, to pay :price each (save :percent)',
    ],
    'product' => [
        // The live subtotal: just the total, the saving beside it (Commerce >= 0.6.44).
        'subtotal_many' => ':total',
        'subtotal_saving' => 'Save :amount',
    ],
    'theme' => [
        // The cart summary's two assurances.
        'shipping_estimate' => 'Delivery and placement in Java & Bali.',
        'secure_checkout' => '14-day returns on in-stock pieces, 5-year frame warranty',
    ],
];
