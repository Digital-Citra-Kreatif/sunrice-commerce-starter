<?php

declare(strict_types=1);

use Furnishop\Storefront\Seeders\FurnishopSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Sunrice\Admin\Media\Media;
use Sunrice\Cms\Models\EntryTranslation;
use Sunrice\Cms\Models\Menu;
use Sunrice\Cms\Models\Redirect;
use Sunrice\Cms\Settings\SiteSettings;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\Catalog\Models\Variant;
use Sunrice\Commerce\Promotions\Vouchers\Voucher;
use Sunrice\Commerce\Reviews\Models\Review;
use Sunrice\Commerce\Shipping\Models\ShippingZone;
use Sunrice\Commerce\Support\Staff;

// Run against a seeded Furnishop app: php stores/furnishop/tests/seed.php [/path/to/app]
$demo = $argv[1] ?? dirname(__DIR__, 3).'/.demo-furnishop';
require $demo.'/vendor/autoload.php';
$app = require $demo.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$user = Staff::userModel();
$measure = static fn (): array => [
    'variants' => Variant::query()->where('sku', 'like', FurnishopSeeder::SKU_PREFIX.'%')->count(),
    'products' => Product::query()->count(),
    'pages' => EntryTranslation::query()->whereHas('entry.collection', fn ($query) => $query->where('handle', 'pages'))->where('status', 'published')->count(),
    'starter_text' => EntryTranslation::query()->where('data', 'like', '%Starter text:%')->count(),
    'menus' => Menu::query()->whereIn('handle', ['main', 'footer'])->count(),
    'zones' => ShippingZone::query()->where('name', 'Java & Bali')->count(),
    'vouchers' => Voucher::query()->where('code', 'FURNI10')->count(),
    'reviews' => Review::query()->count(),
    'redirects' => Redirect::query()->whereIn('from_path', ['/contact', '/faq', '/storefront'])->count(),
    'customer' => $user::query()->where('email', FurnishopSeeder::CUSTOMER_EMAIL)->count(),
    'media' => Media::query()->count(),
    'homepage' => (bool) app(SiteSettings::class)->homepage,
];

$before = $measure();
$expected = ['variants' => 38, 'products' => 14, 'pages' => 9, 'starter_text' => 0, 'menus' => 2, 'zones' => 1, 'vouchers' => 1,
    'reviews' => 16, 'redirects' => 3, 'customer' => 1, 'media' => 65, 'homepage' => true];
if ($before !== $expected) {
    throw new RuntimeException('Unexpected seed state: '.json_encode($before, JSON_THROW_ON_ERROR));
}
if (Artisan::call('db:seed', ['--class' => \Furnishop\Storefront\Seeders\DatabaseSeeder::class, '--force' => true]) !== 0 || $measure() !== $before) {
    throw new RuntimeException('A second seed changed the demo: '.json_encode($measure(), JSON_THROW_ON_ERROR));
}
echo "Furnishop catalog, pages, menus, redirects, shipping, voucher, reviews and demo customer are idempotent.\n";
