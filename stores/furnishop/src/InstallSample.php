<?php

declare(strict_types=1);

namespace Furnishop\Storefront;

use Sunrice\CommerceStarter\DemoSample;
use Sunrice\CommerceStarter\SampleCommand;

/** `furnishop:sample [--yes]`: the Furnishop furniture demo store. */
final class InstallSample extends SampleCommand
{
    protected const SLUG = 'furnishop';

    protected const NAME = 'Furnishop';

    protected function sample(): DemoSample
    {
        return app(DemoStore::class);
    }
}
