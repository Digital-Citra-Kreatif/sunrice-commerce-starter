<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class InstallSample extends Command
{
    protected $signature = 'sela:sample {--yes : Install without prompting}';

    protected $description = 'Install the Sela Rajut sample catalog, editorial pages and simulated checkout';

    public function handle(SampleStore $store): int
    {
        if (! $this->option('yes') && ! $this->confirm('Install sample content and a simulated checkout?')) {
            return self::SUCCESS;
        }

        return Cache::lock('sela:sample', 300)->block(10, function () use ($store): int {
            if (($blocker = $store->blocker()) !== null) {
                $this->error($blocker);

                return self::FAILURE;
            }

            $store->install();
            $this->info('Sela sample content is ready.');

            return self::SUCCESS;
        });
    }
}
