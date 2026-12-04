<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Sunrice\Cms\Models\EntryTranslation;
use Sunrice\Cms\Models\Menu;
use Sunrice\Cms\Settings\SiteSettings;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\Catalog\Models\Variant;
use Sunrice\Commerce\Orders\Models\Order;
use Sunrice\Commerce\Promotions\FlashSales\FlashSale;
use Sunrice\Commerce\Promotions\Vouchers\Voucher;
use Sunrice\Commerce\Shipping\Models\ShippingZone;
use Sunrice\Commerce\Support\Staff;

// Run against the KAIN demo app: php stores/kain/tests/seed.php [/path/to/app]
$demo = $argv[1] ?? dirname(__DIR__, 3).'/.demo-kain';
require $demo.'/vendor/autoload.php';
$app = require $demo.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$user = Staff::userModel();
$measure = static fn (): array => [
    'variants' => Variant::query()->where('sku', 'like', 'KN-%')->count(),
    'products' => Product::query()->count(),
    'pages' => EntryTranslation::query()->whereHas('entry.collection', fn ($query) => $query->where('handle', 'pages'))->where('status', 'published')->count(),
    'menus' => Menu::query()->whereIn('handle', ['main', 'footer'])->count(),
    'zones' => ShippingZone::query()->whereIn('name', ['Jawa & Bali', 'Indonesia'])->count(),
    'vouchers' => Voucher::query()->whereIn('code', ['HALOKAIN', 'HEMAT50', 'ONGKIRGRATIS'])->count(),
    'sales' => FlashSale::query()->where('slug', 'weekend-flash-sale')->count(),
    'customer' => $user::query()->where('email', 'customer@example.com')->count(),
    'homepage' => app(SiteSettings::class)->homepage,
    'orders' => Order::query()->count(),
];

$before = $measure();
if (array_values(array_slice($before, 0, 8)) !== [551, 49, 7, 2, 2, 3, 1, 1] || ! $before['homepage'] || $before['orders'] < 6) {
    throw new RuntimeException('Unexpected seed state: '.json_encode($before, JSON_THROW_ON_ERROR));
}
if (Artisan::call('kain:sample', ['--yes' => true]) !== 0 || $measure() !== $before) {
    throw new RuntimeException('A second install changed the demo: '.Artisan::output());
}
echo "KAIN catalog, pages, menus, shipping, promotions and demo customer are idempotent.\n";
