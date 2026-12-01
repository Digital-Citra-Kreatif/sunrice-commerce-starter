<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Sunrice\Cms\Settings\SiteSettings;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\Orders\Models\Order;

// Run in a disposable, installed SQLite fixture after requiring the starter.
[$script, $root, $state] = $argv + [null, null, null];
$command = $argv[3] ?? 'sela:import';
if (! is_string($root) || ! in_array($state, ['blank', 'populated'], true)
    || ! in_array($command, ['sela:import', 'commerce:starter', 'sunrice-commerce:starter'], true)) {
    throw new InvalidArgumentException('Usage: php tests/import.php /path/to/app blank|populated [sela:import|commerce:starter|sunrice-commerce:starter]');
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$arguments = $command === 'sela:import' ? [] : ['starter' => 'sela'];
$import = static fn (array $options = []): int => Artisan::call($command, $arguments + $options);

$must = static function (bool $condition, string $description): void {
    if (! $condition) {
        throw new RuntimeException($description.PHP_EOL.Artisan::output());
    }
};
$fingerprint = static function (array $files) use ($root): array {
    return array_map(static function (string $file) use ($root): ?string {
        $path = $root.'/'.$file;

        return is_file($path) ? hash_file('sha256', $path) : null;
    }, $files);
};
$hostFiles = [
    '.env', 'database/database.sqlite', 'composer.json', 'composer.lock', 'routes/web.php',
    'config/commerce.php', 'config/sunrice-account.php', 'resources/views/host-account.blade.php', 'public/vendor/commerce/theme/commerce.css',
];
$stagedFiles = ['config/sela.php', 'public/vendor/sela/storefront.css', 'public/vendor/sela/product.js'];
$before = $fingerprint($hostFiles);
$stagedBefore = $fingerprint($stagedFiles);
$homepage = app(SiteSettings::class)->homepage;
$populated = $state === 'populated';
$must($populated
    ? Product::query()->exists() && Order::query()->exists() && $homepage !== null
    : Product::query()->doesntExist() && $homepage === null, 'Fixture state is incorrect.');
$must(! config('sela.enabled'), 'Test requires an inactive import.');

$must($import(['--dry-run' => true]) === 0, 'Dry run failed.');
$must($fingerprint($hostFiles) === $before && $fingerprint($stagedFiles) === $stagedBefore, 'Dry run changed the fixture.');

$must($import() === 0, 'Import failed.');
$staged = $fingerprint($stagedFiles);
$must(! in_array(null, $staged, true), 'The staged files are incomplete.');
foreach ($stagedBefore as $index => $hash) {
    $must($hash === null || $hash === $staged[$index], 'Import overwrote a host file.');
}
$must($import() === 0 && $fingerprint($stagedFiles) === $staged, 'Repeat import changed staged files.');
$must($fingerprint($hostFiles) === $before && ! config('sela.enabled'), 'Import changed the app or activated the theme.');

if ($populated) {
    config(['sela.enabled' => true, 'sela.demo' => true]);
    $must($import(['--demo' => true]) === 1, 'Demo import should refuse the populated app.');
    $must(str_contains(Artisan::output(), 'needs a disposable app'), 'Demo import failed for the wrong reason.');
    $must($fingerprint($hostFiles) === $before && $fingerprint($stagedFiles) === $staged, 'Rejected demo import changed the app.');
}

echo "Existing $state Commerce import passed dry run, publication, preservation and repeat checks.".PHP_EOL;
