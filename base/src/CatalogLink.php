<?php

declare(strict_types=1);

namespace Sunrice\CommerceStarter;

use Sunrice\Cms\Support\Locales;
use Sunrice\Commerce\Catalog\StorefrontStructure;

/** The product listing's URL: an explicit path, else the first Commerce collection's listing route, else home. */
final class CatalogLink
{
    public static function url(?string $path = null): string
    {
        if ($path) {
            return url($path);
        }

        $structure = app(StorefrontStructure::class);
        foreach ((array) config('commerce.catalog.collections', ['products']) as $handle) {
            if ($listing = $structure->collection($handle)?->listingUrl()) {
                return $listing;
            }
        }

        return url(Locales::prefix(app()->getLocale()) ?: '/');
    }
}
