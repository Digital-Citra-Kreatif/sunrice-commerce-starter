<?php

declare(strict_types=1);

namespace Sunrice\CommerceStarter;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Sunrice\Commerce\Starters\StarterRegistry;

/**
 * The base every store's provider extends. From the store's slug and
 * folder (stores/{slug}) it:
 *
 *  - merges config/{slug}.php under the `{slug}` key;
 *  - loads the store's views and, when it has them, translations as `{slug}::`;
 *  - registers the shared `starter::` views (the shell) and components (<x-starter::icon>);
 *  - publishes `{slug}-config` (config/{slug}.php) and `{slug}-assets`
 *    (the store's public/ to public/vendor/{slug}, with the shared base
 *    assets to public/vendor/sunrice-starter);
 *  - registers the store's Artisan commands and, on Commerce builds with the
 *    starter registry, maps the slug to `{slug}:import` for `commerce:starter`;
 *  - activates the storefront when `{slug}.enabled` is on and no other
 *    starter is active (see ActiveStarter).
 */
abstract class StarterServiceProvider extends ServiceProvider
{
    /** The store's unique slug: names its config, views, publish tags, commands and asset folder. */
    abstract protected function slug(): string;

    /** The store's folder (stores/{slug}). */
    abstract protected function storePath(): string;

    /**
     * The store's Artisan commands. The first is the importer the slug maps to.
     *
     * @return list<class-string<\Illuminate\Console\Command>>
     */
    abstract protected function commandClasses(): array;

    /** Switch the storefront on: layouts, slots, view fallbacks, copy. Called once, only for the active starter. */
    abstract protected function activate(): void;

    public function register(): void
    {
        $this->mergeConfigFrom($this->storePath().'/config/'.$this->slug().'.php', $this->slug());
    }

    public function boot(): void
    {
        $slug = $this->slug();
        $this->bootBase();
        $this->loadViewsFrom($this->storePath().'/resources/views', $slug);
        if (is_dir($lang = $this->storePath().'/resources/lang')) {
            $this->loadTranslationsFrom($lang, $slug);
        }
        $this->publishes([$this->storePath()."/config/{$slug}.php" => config_path("{$slug}.php")], "{$slug}-config");
        $this->publishes([
            $this->storePath().'/public' => public_path("vendor/{$slug}"),
            self::basePath().'/public' => public_path('vendor/sunrice-starter'),
        ], "{$slug}-assets");

        if ($this->app->runningInConsole()) {
            $this->commands($this->commandClasses());
            if (class_exists(StarterRegistry::class)) {
                $this->app->make(StarterRegistry::class)->register($slug, "{$slug}:import");
            }
        }

        if (config("{$slug}.enabled") && ActiveStarter::claim($slug)) {
            $this->activate();
        }
    }

    /**
     * Serve the store's views under app-style names (cms.layout, cms.home,
     * errors.404) after the app's own: a host view with the same name, or a
     * published copy, still wins.
     */
    protected function useAppViewFallbacks(): void
    {
        $views = $this->storePath().'/resources/views';
        $this->app['view']->addLocation($views);
        // Laravel builds the errors:: namespace (errors/404) from view.paths when it renders an error.
        config(['view.paths' => [...(array) config('view.paths', []), $views]]);
    }

    /** Replace the default CMS layout choice with the store's, leaving a host's explicit layout alone. */
    protected function useLayout(string $view): void
    {
        foreach (['commerce.storefront.layout', 'sunrice-account.layout'] as $key) {
            if (config($key) === 'cms.layout') {
                config([$key => $view]);
            }
        }
    }

    public static function basePath(): string
    {
        return dirname(__DIR__);
    }

    private function bootBase(): void
    {
        static $booted = [];
        $id = spl_object_id($this->app);
        if (isset($booted[$id])) {
            return;
        }
        $booted[$id] = true;
        $this->loadViewsFrom(self::basePath().'/resources/views', 'starter');
        Blade::anonymousComponentPath(self::basePath().'/resources/views/components', 'starter');
    }
}
