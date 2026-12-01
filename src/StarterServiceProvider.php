<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Illuminate\Support\ServiceProvider;
use Sunrice\Commerce\Facades\Commerce;

final class StarterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sela.php', 'sela');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sela');
        $this->publishes([__DIR__.'/../config/sela.php' => config_path('sela.php')], 'sela-config');
        $this->publishes([__DIR__.'/../public' => public_path('vendor/sela')], 'sela-assets');

        if ($this->app->runningInConsole()) {
            $this->commands([InstallSample::class]);
        }

        if (config('sela.enabled')) {
            $this->app['view']->addLocation(__DIR__.'/../resources/views');
            config([
                'commerce.storefront.layout' => 'sela::layout',
                'sunrice-account.layout' => 'sela::layout',
            ]);
            Commerce::registerStorefrontSlot('product.after_summary', 'sela::size-guide-link');
            if (config('sela.demo')) {
                $this->app->booted(function (): void {
                    $translator = $this->app['translator'];
                    $translator->get('commerce::storefront.theme.ships_from', [], 'id');
                    $translator->addLines([
                        'storefront.theme.ships_from' => 'Pengiriman hanya simulasi di toko demo.',
                    ], 'id', 'commerce');
                });
            }
        }
    }
}
