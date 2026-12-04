<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Sunrice\Admin\Media\Media;
use Sunrice\Cms\Models\EntryTranslation;
use Sunrice\Cms\Settings\SiteSettings;
use Sunrice\Commerce\Catalog\Models\Variant;
use Sunrice\Commerce\Promotions\Vouchers\Voucher;
use Sunrice\Commerce\Shipping\Models\ShippingZone;

$demo = $argv[1] ?? dirname(__DIR__, 3).'/.demo';
require $demo.'/vendor/autoload.php';
$app = require $demo.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$measure = static fn (): array => [
    'variants' => Variant::query()->where('sku', 'like', 'SELA-%')->count(),
    'entries' => EntryTranslation::query()->whereHas('entry.collection', fn ($query) => $query->whereIn('handle', ['sela_pages', 'products']))->count(),
    'photos' => Media::query()->where('filename', 'like', 'sela-%.webp')->count(),
    'zones' => ShippingZone::query()->where('name', 'Indonesia (simulasi Sela)')->count(),
    'vouchers' => Voucher::query()->where('code', 'SELA10')->count(),
    'homepage' => app(SiteSettings::class)->homepage,
];

$before = $measure();
if (array_values(array_slice($before, 0, 5)) !== [24, 10, 9, 1, 1] || ! $before['homepage']) {
    throw new RuntimeException('Unexpected seed state: '.json_encode($before, JSON_THROW_ON_ERROR));
}
if (Artisan::call('sela:sample', ['--yes' => true]) !== 0 || $measure() !== $before) {
    throw new RuntimeException('A second install changed sample identities or counts.');
}
echo "Sample catalog, editorial, media, voucher and shipping are idempotent.\n";
