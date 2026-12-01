<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Sunrice\Cms\Support\Locales;
use Sunrice\Commerce\Catalog\Models\Variant;

final class InstallSample extends Command
{
    protected $signature = 'sela:sample {--yes : Install without prompting}';

    protected $description = 'Install the Sela Rajut sample catalog, editorial pages and simulated checkout';

    public function handle(SampleStore $store): int
    {
        if (! app()->environment('local', 'testing') || ! config('sela.enabled') || ! config('sela.demo') || Locales::default() !== 'id') {
            $this->error('Sela sample content needs an enabled local or testing demo with Indonesian as the primary locale.');

            return self::FAILURE;
        }

        if (! $this->option('yes') && ! $this->confirm('Install sample content and a simulated checkout?')) {
            return self::SUCCESS;
        }

        return Cache::lock('sela:sample', 300)->block(10, function () use ($store): int {
            if (Variant::query()->whereNot('sku', 'like', 'SELA-%')->exists()) {
                $this->error('Use a dedicated demo app with an empty Commerce catalog.');

                return self::FAILURE;
            }

            $store->install();
            $this->info('Sela sample content is ready.');

            return self::SUCCESS;
        });
    }
}
