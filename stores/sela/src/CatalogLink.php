<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Sunrice\CommerceStarter\CatalogLink as BaseCatalogLink;

final class CatalogLink
{
    public static function url(): string
    {
        return BaseCatalogLink::url(config('sela.catalog_path'));
    }
}
