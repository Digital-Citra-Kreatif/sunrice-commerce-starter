<?php

declare(strict_types=1);

namespace Furnishop\Storefront;

use Sunrice\Cms\Models\Collection;
use Sunrice\Commerce\Storefront\MegaMenu;
use Sunrice\CommerceStarter\StarterServiceProvider as BaseProvider;

/**
 * Furnishop, the solid-teak furniture demo: `furnishop:import`,
 * `commerce:starter furnishop` and FURNISHOP_STOREFRONT. Its templates keep
 * the app-style names a Commerce app publishes (cms.*, commerce.*,
 * incl. commerce.errors.*) and Account's vendor/account overrides, all served after the
 * app's own. Its components are <x-furnishop::…>.
 */
final class StarterServiceProvider extends BaseProvider
{
    protected function slug(): string
    {
        return 'furnishop';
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
        // Product names are English; shoppers often search in Indonesian. Each group is searched as one
        // word (Commerce 0.6.8's catalog.search_synonyms): "kursi" finds chairs, "meja makan" dining tables.
        config(['commerce.catalog.search_synonyms' => [
            ...(array) config('commerce.catalog.search_synonyms', []),
            ['kursi', 'chair', 'armchair'],
            ['meja', 'table'],
            ['makan', 'dining'],
            ['sofa', 'couch', 'settee'],
            ['jati', 'teak'],
            ['kayu', 'wood', 'wooden'],
            ['lampu', 'lamp', 'lighting', 'pendant'],
            ['gantung', 'pendant'],
            ['tempat', 'tidur', 'ranjang', 'kasur', 'bed'],
            ['nakas', 'bedside'],
            ['lemari', 'cabinet', 'wardrobe', 'sideboard', 'storage'],
            ['rak', 'shelf', 'bookshelf', 'shelving'],
            ['buku', 'book'],
            ['cermin', 'kaca', 'mirror'],
            ['sudut', 'corner'],
            ['kopi', 'coffee'],
            ['santai', 'lounge'],
            ['baca', 'reading'],
            ['putih', 'white', 'ivory'],
            ['hitam', 'black', 'charcoal'],
            ['hijau', 'green', 'sage'],
            ['batu', 'stone', 'travertine'],
        ]]);
        $this->app->booted(function (): void {
            // Storefront HTML without the templates' indentation (CompactHtml): keeps a product page in one round trip.
            $this->app['router']->pushMiddlewareToGroup('web', CompactHtml::class);
            $this->overridePackageViews('account', $this->storePath().'/resources/views/vendor/account');
            $this->overridePackageTranslations($this->storePath().'/resources/lang');
        });

        // The header's mega menu starts with "Shop all", the catalog's listing page.
        $this->app->afterResolving(MegaMenu::class, function (MegaMenu $megaMenu): void {
            $megaMenu->modifyTreeUsing(fn (array $items): array => [
                ...$megaMenu->normalize([['key' => 'shop-all', 'label' => __('Shop all'), 'url' => self::productsListingUrl()]], 'shop'),
                ...$items,
            ]);
        });
    }

    public function boot(): void
    {
        parent::boot();
        // A copy to edit: resources/views/{cms,commerce,components,vendor} in the app, which then win.
        $this->publishes([dirname(__DIR__).'/resources/views' => resource_path('views')], 'furnishop-views');
    }

    /** The products collection's listing page: the header menu's first item, "Shop all". */
    public static function productsListingUrl(): string
    {
        $handle = (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products');

        return Collection::query()->where('handle', $handle)->first()?->listingUrl() ?? url('/products');
    }

    /**
     * Serve the store's copies of a package's views (account::auth.login from
     * vendor/account/auth/login.blade.php) after the app's own
     * resources/views/vendor/{namespace} and before the package's.
     */
    private function overridePackageViews(string $namespace, string $path): void
    {
        $finder = $this->app['view']->getFinder();
        $hints = $finder->getHints()[$namespace] ?? null;
        if ($hints === null || in_array($path, $hints, true)) {
            return;
        }
        $appPaths = array_map(fn (string $viewPath): string => rtrim($viewPath, '/')."/vendor/{$namespace}", (array) config('view.paths', []));
        $app = array_values(array_filter($hints, fn (string $hint): bool => in_array($hint, $appPaths, true)));
        $package = array_values(array_filter($hints, fn (string $hint): bool => ! in_array($hint, $appPaths, true)));
        $finder->replaceNamespace($namespace, [...$app, $path, ...$package]);
    }

    /**
     * Merge the store's lang/vendor/{namespace} files over the packages'
     * strings, before the app's lang/vendor overrides so those still win.
     */
    private function overridePackageTranslations(string $path): void
    {
        $loader = $this->app['translator']->getLoader();
        if (! $loader instanceof \Illuminate\Translation\FileLoader) {
            return;
        }
        (function () use ($path): void {
            if (! in_array($path, $this->paths, true)) {
                array_unshift($this->paths, $path);
            }
        })->call($loader);
    }
}
