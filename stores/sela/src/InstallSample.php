<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Sunrice\CommerceStarter\DemoSample;
use Sunrice\CommerceStarter\SampleCommand;

/** `sela:sample [--yes]`: the Sela Rajut sample catalog, editorial pages and simulated checkout. */
final class InstallSample extends SampleCommand
{
    protected const SLUG = 'sela';

    protected const NAME = 'Sela';

    protected function sample(): DemoSample
    {
        return app(SampleStore::class);
    }
}
