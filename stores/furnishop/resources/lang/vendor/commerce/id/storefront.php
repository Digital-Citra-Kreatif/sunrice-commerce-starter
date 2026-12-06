<?php

/*
 * Furnishop wording for Commerce's own Indonesian storefront strings, merged over
 * sunrice/commerce's lang/id/storefront.php while FURNISHOP_STOREFRONT is on. An app's
 * lang/vendor/commerce/id/storefront.php still wins.
 */
return [
    'price' => [
        // The last bulk step: short, one line under the table (Commerce 0.6.47).
        'tier_best' => 'Harga terbaik tercapai (hemat :percent)',
        // Bulk prices count every finish of a piece together (Commerce 0.6.37).
        'tier_next_any' => 'Tambah :count lagi (finishing apa saja), jadi :price per pcs (hemat :percent)',
    ],
    'product' => [
        // The live subtotal: just the total, the saving beside it (Commerce >= 0.6.44).
        'subtotal_many' => ':total',
        'subtotal_saving' => 'Hemat :amount',
    ],
    'theme' => [
        // The cart summary's two assurances.
        'shipping_estimate' => 'Pengiriman dan penataan di Jawa & Bali.',
        'secure_checkout' => 'Retur 14 hari untuk barang ready stock, garansi rangka 5 tahun',
    ],
];
