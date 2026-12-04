<?php

declare(strict_types=1);

namespace Kain\Storefront;

use Sunrice\CommerceStarter\DemoSample;
use Sunrice\CommerceStarter\ImportCommand;

/** `kain:import [--dry-run] [--demo]`, which `commerce:starter kain` runs. */
final class ImportStorefront extends ImportCommand
{
    protected const SLUG = 'kain';

    protected const NAME = 'KAIN';

    protected const ENV = 'KAIN';

    protected function sample(): DemoSample
    {
        return app(DemoStore::class);
    }

    protected function demoPlan(): string
    {
        return 'Seed the KAIN apparel catalog, pages, menus, shipping, payments, promotions and a demo customer ('
            .Seeders\KainStoreSeeder::CUSTOMER_EMAIL.' / '.Seeders\KainStoreSeeder::CUSTOMER_PASSWORD.').';
    }
}
