<?php

declare(strict_types=1);

namespace Furnishop\Storefront;

use Sunrice\Commerce\Shipping\Models\ShippingMethod;
use Sunrice\Commerce\Shipping\Types\FreeShipping;

/**
 * The free-delivery threshold as the store's shipping rules set it (Settings → Shipping), so
 * storefront copy never repeats a number that can drift from the rule.
 *
 * CMS copy (announcement, page intros and bodies, product information) can write
 * {free_delivery_minimum}; the templates that print it pass it through fill().
 */
class FreeDelivery
{
    public const PLACEHOLDER = '{free_delivery_minimum}';

    /**
     * The lowest minimum subtotal of an active free method that ships free from a minimum
     * subtotal, or null when no such method exists.
     */
    public function minimum(): ?int
    {
        return ShippingMethod::query()
            ->where('type', FreeShipping::key())
            ->where('active', true)
            ->get()
            ->filter(fn (ShippingMethod $method): bool => $method->setting('requires') === 'min_subtotal')
            ->map(fn (ShippingMethod $method): int => (int) $method->setting('min_subtotal', 0))
            ->filter(fn (int $minimum): bool => $minimum > 0)
            ->min();
    }

    /**
     * The threshold as money (e.g. "Rp8.000.000"), or null without a rule.
     */
    public function formattedMinimum(): ?string
    {
        $minimum = $this->minimum();

        return $minimum === null ? null : commerce_money($minimum);
    }

    /**
     * Replace the {free_delivery_minimum} placeholder in CMS copy with the current threshold.
     */
    public function fill(?string $copy): ?string
    {
        if ($copy === null || ! str_contains($copy, self::PLACEHOLDER)) {
            return $copy;
        }

        return str_replace(self::PLACEHOLDER, $this->formattedMinimum() ?? '', $copy);
    }
}
