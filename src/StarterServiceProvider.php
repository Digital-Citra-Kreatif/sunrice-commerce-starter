<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Illuminate\Support\ServiceProvider;
use Sunrice\Commerce\Facades\Commerce;
use Sunrice\Commerce\Starters\StarterRegistry;

final class StarterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sela.php', 'sela');
        if (config('sela.enabled') && config('sela.store_portal')
            && in_array(config('sunrice-account.layout', 'cms.layout'), ['cms.layout', 'sela::layout'], true)
            && ! $this->app['config']->has('sunrice-account.portals.store')
            && ! is_array(config('commerce.store-portal'))) {
            config(['sunrice-account.portals.store' => [
                'registrationForm' => true,
                'registrationByCode' => false,
                'registrationByGoogle' => false,
            ]]);
        }
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sela');
        $this->publishes([__DIR__.'/../config/sela.php' => config_path('sela.php')], 'sela-config');
        $this->publishes([__DIR__.'/../public' => public_path('vendor/sela')], 'sela-assets');

        if ($this->app->runningInConsole()) {
            $this->commands([ImportStorefront::class, InstallSample::class]);
            if (class_exists(StarterRegistry::class)) {
                $this->app->make(StarterRegistry::class)->register('sela', 'sela:import');
            }
        }

        if (config('sela.enabled')) {
            $this->app['view']->addLocation(__DIR__.'/../resources/views');
            foreach (['commerce.storefront.layout', 'sunrice-account.layout'] as $key) {
                if (config($key) === 'cms.layout') {
                    config([$key => 'sela::layout']);
                }
            }
            Commerce::registerStorefrontSlot('product.after_summary', 'sela::size-guide-link');
            if (config('sunrice-account.layout') === 'sela::layout') {
                if (config('sela.store_portal') && is_array(config('sunrice-account.portals.store'))) {
                    $this->app['router']->pushMiddlewareToGroup('web', RedirectLegacyStoreAuth::class);
                }
                $this->app->booted(function (): void {
                    $finder = $this->app['view']->getFinder();
                    $hints = $finder->getHints()['account'];
                    // Laravel adds the app's vendor/account paths before the Account package.
                    array_splice($hints, -1, 0, [__DIR__.'/../resources/account-views']);
                    $finder->replaceNamespace('account', $hints);

                    $translator = $this->app['translator'];
                    $translator->get('account::auth.code.title', [], 'id');
                    $translator->addLines(require __DIR__.'/../resources/lang/id/account-code.php', 'id', 'account');
                });
            }
            if (config('sela.demo')) {
                Commerce::registerStorefrontSlot('checkout.before', 'sela::checkout-demo-note');
                $this->app->booted(function (): void {
                    $translator = $this->app['translator'];
                    $translator->get('account::auth.login.title', [], 'id');
                    $translator->addLines(require __DIR__.'/../resources/lang/id/account-copy.php', 'id', 'account');
                    $translator->get('commerce::storefront.theme.ships_from', [], 'id');
                    $translator->addLines([
                        'storefront.theme.ships_from' => 'Pengiriman demo',
                    ], 'id', 'commerce');
                });
            }
        }
    }
}
