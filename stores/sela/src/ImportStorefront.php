<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Sunrice\CommerceStarter\DemoSample;
use Sunrice\CommerceStarter\ImportCommand;

/** `sela:import [--dry-run] [--demo]`, which `commerce:starter sela` runs. */
final class ImportStorefront extends ImportCommand
{
    protected const SLUG = 'sela';

    protected const NAME = 'Sela';

    protected const ENV = 'SELA';

    protected function sample(): DemoSample
    {
        return app(SampleStore::class);
    }

    protected function demoPlan(): string
    {
        return 'Seed Sela sample content and, on first setup, configure local demo checkout and account options.';
    }
}
