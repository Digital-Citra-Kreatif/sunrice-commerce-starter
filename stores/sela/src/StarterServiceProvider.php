<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Sunrice\Commerce\Facades\Commerce;
use Sunrice\CommerceStarter\StarterServiceProvider as BaseProvider;

/** Sela Rajut: `sela::` views, `sela:import`, `commerce:starter sela`, SELA_STOREFRONT and SELA_DEMO. */
final class StarterServiceProvider extends BaseProvider
{
    protected function slug(): string
    {
        return 'sela';
    }

    protected function storePath(): string
    {
        return dirname(__DIR__);
    }

    protected function commandClasses(): array
    {
        return [ImportStorefront::class, InstallSample::class];
    }

    protected function activate(): void
    {
        // Sela's CMS templates (cms.sela-home, cms.sela-editorial) are saved as app-style names.
        $this->useAppViewFallbacks();
        $this->useLayout('sela::layout');
        // Add-to-cart and wishlist toasts sit above the bottom bar on phones, where the thumb is (Commerce 0.6.1).
        config(['commerce.storefront.toast_position' => 'bottom']);
        Commerce::registerStorefrontSlot('product.after_summary', 'sela::size-guide-link');
        Commerce::registerStorefrontSlot('product.buy_bar', 'sela::buy-bar-cart');
        if (config('sela.demo')) {
            Commerce::registerStorefrontSlot('checkout.before', 'sela::checkout-demo-note');
            $this->app->booted(function (): void {
                $translator = $this->app['translator'];
                $translator->get('account::auth.login.title', [], 'id');
                $translator->addLines(require dirname(__DIR__).'/resources/lang/id/account-copy.php', 'id', 'account');
                $translator->get('commerce::storefront.theme.ships_from', [], 'id');
                $translator->addLines([
                    'storefront.theme.ships_from' => 'Pengiriman demo',
                ], 'id', 'commerce');
            });
        }
    }
}
