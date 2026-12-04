<?php

declare(strict_types=1);

namespace Kain\Storefront;

use Sunrice\CommerceStarter\DemoSample;
use Sunrice\CommerceStarter\SampleCommand;

/** `kain:sample [--yes]`: the KAIN apparel demo store. */
final class InstallSample extends SampleCommand
{
    protected const SLUG = 'kain';

    protected const NAME = 'KAIN';

    protected function sample(): DemoSample
    {
        return app(DemoStore::class);
    }
}
