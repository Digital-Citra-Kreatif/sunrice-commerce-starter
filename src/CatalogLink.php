<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Sunrice\Cms\Support\Locales;
use Sunrice\Commerce\Catalog\StorefrontStructure;

final class CatalogLink
{
    public static function url(): string
    {
        if ($path = config('sela.catalog_path')) {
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
