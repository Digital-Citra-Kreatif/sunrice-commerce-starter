<?php

declare(strict_types=1);

namespace Furnishop\Storefront;

use Sunrice\CommerceStarter\DemoSample;
use Sunrice\CommerceStarter\ImportCommand;

/** `furnishop:import [--dry-run] [--demo]`, which `commerce:starter furnishop` runs. */
final class ImportStorefront extends ImportCommand
{
    protected const SLUG = 'furnishop';

    protected const NAME = 'Furnishop';

    protected const ENV = 'FURNISHOP';

    protected function sample(): DemoSample
    {
        return app(DemoStore::class);
    }

    protected function demoPlan(): string
    {
        return 'Seed the Furnishop furniture catalog with photography, pages, menus, shipping, payments, the FURNI10 voucher, reviews and a demo customer ('
            .Seeders\FurnishopSeeder::CUSTOMER_EMAIL.' / '.Seeders\FurnishopSeeder::CUSTOMER_PASSWORD.').';
    }
}
