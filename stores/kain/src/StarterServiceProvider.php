<?php

declare(strict_types=1);

namespace Kain\Storefront;

use Sunrice\CommerceStarter\StarterServiceProvider as BaseProvider;

/**
 * KAIN, the apparel demo: `kain:import`, `commerce:starter kain` and
 * KAIN_STOREFRONT. Its templates keep the app-style names Commerce's
 * starter theme published (cms.layout, cms.home, cms.collections.pages.show,
 * cms.search, errors.404, cms.partials.store-*), served after the app's own.
 */
final class StarterServiceProvider extends BaseProvider
{
    protected function slug(): string
    {
        return 'kain';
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
        // cms.layout is already Commerce's and Account's default layout name.
        $this->useAppViewFallbacks();
        // Add-to-cart and wishlist toasts sit above the bottom bar on phones, where the thumb is (Commerce 0.6.1).
        config(['commerce.storefront.toast_position' => 'bottom']);
    }

    public function boot(): void
    {
        parent::boot();
        // A copy to edit: resources/views/cms/… and errors/404 in the app, which then win.
        $this->publishes([dirname(__DIR__).'/resources/views' => resource_path('views')], 'kain-views');
    }
}
