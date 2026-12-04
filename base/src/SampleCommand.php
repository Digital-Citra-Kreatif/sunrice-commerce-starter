<?php

declare(strict_types=1);

namespace Sunrice\CommerceStarter;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** `{slug}:sample [--yes]`: the store's demo, gated by its DemoSample and run one at a time. */
abstract class SampleCommand extends Command
{
    protected const SLUG = '';

    protected const NAME = '';

    abstract protected function sample(): DemoSample;

    public function __construct()
    {
        $this->signature = static::SLUG.':sample {--yes : Install without prompting}';
        $this->description = 'Install the '.static::NAME.' sample catalog, pages and demo checkout';
        parent::__construct();
    }

    public function handle(): int
    {
        if (! $this->option('yes') && ! $this->confirm('Install sample content and a simulated checkout?')) {
            return self::SUCCESS;
        }
        $sample = $this->sample();

        return Cache::lock(static::SLUG.':sample', 300)->block(10, function () use ($sample): int {
            if (($blocker = $sample->blocker()) !== null) {
                $this->error($blocker);

                return self::FAILURE;
            }

            $sample->install();
            $this->info(static::NAME.' sample content is ready.');

            return self::SUCCESS;
        });
    }
}
