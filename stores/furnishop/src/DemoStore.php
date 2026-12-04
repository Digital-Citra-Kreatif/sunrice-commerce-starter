<?php

declare(strict_types=1);

namespace Furnishop\Storefront;

use Furnishop\Storefront\Seeders\DatabaseSeeder;
use Furnishop\Storefront\Seeders\FurnishopSeeder;
use Sunrice\Commerce\Catalog\Models\Variant;
use Sunrice\CommerceStarter\DemoSample;

/**
 * The Furnishop demo: fourteen solid-teak and linen pieces with studio
 * photography, rooms and makers, editorial and policy pages, menus, Java
 * and Bali delivery, bank transfer and pay on delivery, the FURNI10
 * voucher, reviews and a demo customer (Seeders\DatabaseSeeder). The
 * first run needs a disposable app; a repeat adds what is missing.
 */
final class DemoStore extends DemoSample
{
    public function blocker(): ?string
    {
        if (($blocker = $this->environmentBlocker('furnishop', 'FURNISHOP', ['en'], demoSetting: false)) !== null) {
            return $blocker;
        }
        if ($this->installed()) {
            return Variant::query()->whereNot('sku', 'like', FurnishopSeeder::SKU_PREFIX.'%')->exists()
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
        // Not in one transaction: Commerce syncs published products after commit.
        app(DatabaseSeeder::class)->setContainer(app())->__invoke();
    }

    private function installed(): bool
    {
        return Variant::query()->where('sku', 'like', FurnishopSeeder::SKU_PREFIX.'%')->exists();
    }
}
