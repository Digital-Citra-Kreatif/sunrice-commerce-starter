<?php

declare(strict_types=1);

namespace Sunrice\CommerceStarter;

use Sunrice\Account\Profiles\Models\Profile;
use Sunrice\Cms\Settings\SiteSettings;
use Sunrice\Cms\Support\Locales;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\Customers\Models\Customer;
use Sunrice\Commerce\Orders\Models\Order;
use Sunrice\Commerce\Promotions\FlashSales\FlashSale;
use Sunrice\Commerce\Promotions\PriceRules\PriceRule;
use Sunrice\Commerce\Promotions\Vouchers\Voucher;
use Sunrice\Commerce\Settings\StoreSettings;
use Sunrice\Commerce\Shipping\Models\ShippingZone;

/**
 * A store's opt-in demo: sample catalog, pages and simulated checkout.
 * `{slug}:import --demo` and `{slug}:sample` run blocker() first and
 * install() only when it returns null. install() must be safe to repeat:
 * it adds what is missing and keeps what exists.
 */
abstract class DemoSample
{
    abstract public function blocker(): ?string;

    abstract public function install(): void;

    /**
     * The gate every demo shares: a local or testing app, this store's
     * storefront on (and its demo setting, when the store has one), no
     * other active starter, and a supported primary CMS language.
     *
     * @param  list<string>  $locales
     */
    protected function environmentBlocker(string $slug, string $env, array $locales, bool $demoSetting): ?string
    {
        $flags = "{$env}_STOREFRONT=true".($demoSetting ? ", {$env}_DEMO=true" : '');
        $languages = implode(' or ', array_map(fn (string $locale): string => ['id' => 'Indonesian', 'en' => 'English'][$locale] ?? $locale, $locales));
        if (! app()->environment('local', 'testing') || ! config("{$slug}.enabled") || ($demoSetting && ! config("{$slug}.demo"))
            || ! in_array(Locales::default(), $locales, true)) {
            return "Demo import requires a local or testing app with {$flags} and {$languages} as the primary CMS language.";
        }
        if (($active = ActiveStarter::current()) !== null && $active !== $slug) {
            return "Another starter ({$active}) is active. Turn its storefront setting off before seeding this demo.";
        }

        return null;
    }

    /** True when the store has nothing a demo could overwrite or mix with. */
    protected function storeIsEmpty(): bool
    {
        $settings = app(StoreSettings::class)->stored();

        return ! (Product::query()->exists() || app(SiteSettings::class)->homepage
            || Profile::query()->exists() || Customer::query()->exists() || Order::query()->exists()
            || ShippingZone::query()->exists() || ! empty($settings['payments'])
            || Voucher::query()->exists() || PriceRule::query()->exists() || FlashSale::query()->exists());
    }
}
