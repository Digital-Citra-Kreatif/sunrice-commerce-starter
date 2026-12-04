<?php

declare(strict_types=1);

namespace Kain\Storefront;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Kain\Storefront\Seeders\KainStoreSeeder;
use Sunrice\Commerce\Catalog\Models\Variant;
use Sunrice\CommerceStarter\DemoSample;

/**
 * The KAIN demo: about fifty apparel products with placeholder artwork,
 * bundles and digital products, pages, menus, shipping, payments,
 * promotions and a demo customer with orders (KainStoreSeeder). The first
 * run needs a disposable app; a repeat adds what is missing.
 */
final class DemoStore extends DemoSample
{
    public function blocker(): ?string
    {
        if (($blocker = $this->environmentBlocker('kain', 'KAIN', ['id', 'en'], demoSetting: false)) !== null) {
            return $blocker;
        }
        // The store, demo customer and orders have Indonesian addresses.
        if (! Schema::hasTable('commerce_regions') || DB::table('commerce_regions')->where('level', 3)->doesntExist()) {
            return 'Demo import needs Indonesian regions down to districts. Run php artisan commerce:regions:import first.';
        }
        if ($this->installed()) {
            return Variant::query()->whereNot('sku', 'like', KainStoreSeeder::SKU_PREFIX.'%')->exists()
                ? 'Demo import stopped because the catalog now contains non-demo stock.'
                : null;
        }
        if (! $this->storeIsEmpty()) {
            return 'Demo import needs a disposable app without existing products, homepage, customer data, checkout setup or promotions.';
        }

        return null;
    }

    public function install(): void
    {
        // Not in one transaction: Commerce syncs published products after commit, and bundles need them.
        app(KainStoreSeeder::class)->run();
    }

    private function installed(): bool
    {
        return Variant::query()->where('sku', 'like', KainStoreSeeder::SKU_PREFIX.'%')->exists();
    }
}
