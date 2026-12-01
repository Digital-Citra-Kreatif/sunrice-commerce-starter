<?php

declare(strict_types=1);

namespace Sela\Storefront;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Sunrice\Account\Facades\Account;
use Sunrice\Account\Profiles\Models\Profile;
use Sunrice\Admin\Actions\Media\SaveMediaFolder;
use Sunrice\Admin\Actions\Media\UploadMedia;
use Sunrice\Admin\Media\Media;
use Sunrice\Admin\Media\MediaFolder;
use Sunrice\Cms\Actions\Collections\SaveCollection;
use Sunrice\Cms\Actions\Entries\CreateEntry;
use Sunrice\Cms\Actions\Entries\PublishEntry;
use Sunrice\Cms\Actions\Entries\SaveEntrySettings;
use Sunrice\Cms\Actions\Entries\SetHomepage;
use Sunrice\Cms\Actions\Terms\CreateTerm;
use Sunrice\Cms\Models\Collection;
use Sunrice\Cms\Models\Entry;
use Sunrice\Cms\Models\EntryTranslation;
use Sunrice\Cms\Models\Taxonomy;
use Sunrice\Cms\Models\TermTranslation;
use Sunrice\Cms\Settings\SiteSettings;
use Sunrice\Cms\Structure\StructureImporter;
use Sunrice\Cms\Support\Locales;
use Sunrice\Commerce\Catalog\Actions\ScaffoldStore;
use Sunrice\Commerce\Catalog\Models\Product;
use Sunrice\Commerce\Catalog\Models\Variant;
use Sunrice\Commerce\Customers\Models\Customer;
use Sunrice\Commerce\Orders\Models\Order;
use Sunrice\Commerce\Promotions\Actions\SaveVoucher;
use Sunrice\Commerce\Promotions\FlashSales\FlashSale;
use Sunrice\Commerce\Promotions\PriceRules\PriceRule;
use Sunrice\Commerce\Promotions\Vouchers\Voucher;
use Sunrice\Commerce\Settings\StoreSettings;
use Sunrice\Commerce\Shipping\Models\ShippingZone;

final class SampleStore
{
    public function blocker(): ?string
    {
        if (! app()->environment('local', 'testing') || ! config('sela.enabled') || ! config('sela.demo') || Locales::default() !== 'id') {
            return 'Demo import requires a local or testing app with SELA_STOREFRONT=true, SELA_DEMO=true and Indonesian as the primary CMS language.';
        }
        if (config('commerce.catalog.collections') !== ['products']
            || config('commerce.catalog.category_taxonomy') !== 'product_categories'
            || config('commerce.catalog.field') !== 'product') {
            return 'Demo import needs the default Commerce catalog configuration.';
        }
        if ($this->installed()) {
            return Variant::query()->whereNot('sku', 'like', 'SELA-%')->exists()
                ? 'Demo import stopped because the catalog now contains non-demo stock.'
                : null;
        }

        $data = require __DIR__.'/../resources/sample.php';
        $slugs = array_keys($data['pages']);
        $catalogEntries = Entry::withTrashed()->whereHas('collection', fn ($query) => $query->where('handle', 'products'));
        $editorialCollision = EntryTranslation::query()->whereIn('slug', $slugs)->orWhereIn('draft_slug', $slugs)->exists();
        $settings = app(StoreSettings::class)->stored();

        if (Product::query()->exists() || $catalogEntries->exists() || app(SiteSettings::class)->homepage
            || $editorialCollision || Profile::query()->exists() || Customer::query()->exists() || Order::query()->exists()
            || ShippingZone::query()->exists() || ! empty($settings['payments'])
            || Voucher::query()->exists() || PriceRule::query()->exists() || FlashSale::query()->exists()) {
            return 'Demo import needs a disposable app without existing products, homepage, customer data, checkout setup, promotions or conflicting page slugs.';
        }

        return null;
    }

    private function installed(): bool
    {
        return Collection::query()->where('handle', 'sela_pages')->where('blueprint', 'sela_editorial')->exists();
    }

    public function install(): void
    {
        $data = require __DIR__.'/../resources/sample.php';
        $images = $this->images($data['images']);

        DB::transaction(function () use ($data, $images): void {
            $firstInstall = ! $this->installed();
            app(ScaffoldStore::class)->handle();
            app(StructureImporter::class)->import($data['structure']);
            $this->catalog($data, $images, $firstInstall);
            $this->editorial($data['pages'], $images, $firstInstall);
            if ($firstInstall) {
                $this->accounts();
                $this->checkout();
                $this->offers();
            }
        });
    }

    private function catalog(array $data, array $images, bool $firstInstall): void
    {
        if ($firstInstall) {
            $collection = Collection::query()->where('handle', 'products')->where('title', 'Products')->first();
            if ($collection !== null) {
                app(SaveCollection::class)->handle(['title' => 'Koleksi Rajut'], $collection);
            }
            $settings = app(StoreSettings::class);
            if (! isset($settings->stored()['catalog']['attribute_taxonomies'])) {
                $settings->saveSection('catalog', ['attribute_taxonomies' => ['sela_colors', 'sela_sizes'], 'show_stock' => 'low']);
            }
            if (! isset($settings->stored()['general']['name'])) {
                $settings->saveSection('general', ['name' => 'Sela Rajut']);
            }
        }

        $categories = [];
        foreach ($data['categories'] as $slug => $label) {
            $categories[$slug] = $this->term('product_categories', $slug, $label);
        }
        $colors = [];
        foreach ($data['colors'] as $slug => [$label, $color]) {
            $colors[$slug] = $this->term('sela_colors', $slug, $label, ['swatch' => $color]);
        }
        $sizes = [];
        foreach (['s' => 'S', 'm' => 'M', 'l' => 'L', 'xl' => 'XL'] as $slug => $label) {
            $sizes[$slug] = $this->term('sela_sizes', $slug, $label);
        }

        foreach ($data['products'] as $slug => $item) {
            $variants = [];
            foreach ($item['colors'] as $color => $image) {
                foreach ($sizes as $size => $id) {
                    $variants[] = [
                        'id' => "$slug-$color-$size",
                        'sku' => strtoupper("SELA-$slug-$color-$size"),
                        'options' => ['color' => $color, 'size' => $size],
                        'price' => $item['price'],
                        'compare_at_price' => $item['compare'] ?? null,
                        'weight' => $item['weight'],
                        'image' => $images[$image],
                        'track_stock' => true,
                        'initial_stock' => $item['stock'][$color][$size],
                    ];
                }
            }
            $values = fn (array $terms): array => array_values(array_map(
                fn (string $key, int $term): array => ['id' => $key, 'term_id' => $term],
                array_keys($terms), array_values($terms),
            ));
            $this->entry('products', $slug, $item['title'], [
                'product' => [
                    'type' => 'variable',
                    'featured' => true,
                    'options' => [
                        ['id' => 'color', 'name' => 'Warna', 'taxonomy' => 'sela_colors', 'values' => $values(array_intersect_key($colors, $item['colors']))],
                        ['id' => 'size', 'name' => 'Ukuran', 'taxonomy' => 'sela_sizes', 'values' => $values($sizes)],
                    ],
                    'variants' => $variants,
                ],
                'excerpt' => $item['excerpt'],
                'description' => $item['body'],
                'gallery' => array_map(fn (string $name): int => $images[$name], array_values($item['colors'])),
                'commerce_presentation' => ['size_guide_visibility' => 'show'],
                'size_guide' => $data['size_guide'],
                'specifications' => [
                    ['label' => 'Bahan', 'value' => $item['material']],
                    ['label' => 'Perawatan', 'value' => 'Cuci dingin dengan tangan, lalu keringkan mendatar.'],
                ],
            ], terms: ['product_categories' => [$categories[$item['category']]]]);
        }
    }

    private function editorial(array $pages, array $images, bool $firstInstall): void
    {
        foreach ($pages as $slug => [$title, $intro, $body, $image]) {
            $template = $slug === 'beranda' ? 'cms.sela-home' : 'cms.sela-editorial';
            $page = $this->entry('sela_pages', $slug, $title, [
                'intro' => $intro,
                'body' => $body,
                'image' => $image === null ? null : $images[$image],
            ], $template);
            if ($firstInstall && $slug === 'beranda' && ! app(SiteSettings::class)->homepage) {
                app(SetHomepage::class)->handle($page);
            }
        }
    }

    private function accounts(): void
    {
        $accounts = Account::settings();
        if ($accounts->loginCode || $accounts->googleLogin || $accounts->phone === 'optional' || $accounts->marketingConsent) {
            $accounts->fill([
                'loginCode' => false,
                'googleLogin' => false,
                'phone' => $accounts->phone === 'optional' ? 'off' : $accounts->phone,
                'marketingConsent' => false,
            ])->save();
        }
    }

    private function checkout(): void
    {
        if (! ShippingZone::query()->exists()) {
            $zone = ShippingZone::query()->create(['name' => 'Indonesia (simulasi Sela)', 'position' => 0]);
            $zone->regions()->create(['country' => 'ID']);
            $zone->methods()->create([
                'type' => 'flat',
                'title' => ['id' => 'Pengiriman reguler (simulasi)'],
                'etd' => ['id' => '2–5 hari kerja'],
                'active' => true,
                'settings' => ['cost' => 20000],
            ]);
        }

        $settings = app(StoreSettings::class);
        if (! isset($settings->stored()['payments']['methods'])) {
            $settings->saveSection('payments', [
                'order' => ['cod'],
                'methods' => [
                    'cod' => [
                        'active' => true,
                        'title' => ['id' => 'Bayar di tempat (simulasi)'],
                        'description' => ['id' => 'Tidak perlu membayar.'],
                        'instructions' => ['id' => 'Pesanan demo. Tidak ada tagihan.'],
                    ],
                ],
            ]);
        }
    }

    private function offers(): void
    {
        if (! Voucher::query()->where('code', 'SELA10')->exists()) {
            $action = app(SaveVoucher::class);
            $voucher = $action->blank();
            $action->handle($voucher, [
                ...$action->values($voucher),
                'name' => 'Potongan 10% pesanan pertama',
                'code' => 'SELA10',
                'type' => 'percent',
                'percent' => 10,
                'audience' => 'first_order',
            ]);
        }
    }

    private function term(string $handle, string $slug, string $label, array $data = []): int
    {
        $taxonomy = Taxonomy::query()->where('handle', $handle)->firstOrFail();
        $existing = TermTranslation::query()->where('taxonomy_id', $taxonomy->id)->where('slug', $slug)->value('term_id');

        return (int) ($existing ?? app(CreateTerm::class)->handle($taxonomy, [
            'slug' => $slug, 'title' => $label, 'data' => $data,
        ], 'id')->id);
    }

    private function entry(string $handle, string $slug, string $title, array $data, ?string $template = null, array $terms = []): Entry
    {
        $collection = Collection::query()->where('handle', $handle)->firstOrFail();
        $existing = EntryTranslation::query()->where('collection_id', $collection->id)
            ->where(fn ($query) => $query->where('slug', $slug)->orWhere('draft_slug', $slug))->first();
        if ($existing !== null) {
            return $existing->entry;
        }

        $translation = app(CreateEntry::class)->handle($collection, [
            'title' => $title, 'slug' => $slug, 'data' => $data, 'terms' => $terms ?: null,
        ]);
        if ($template !== null) {
            app(SaveEntrySettings::class)->handle($translation->entry, ['template' => $template]);
        }
        app(PublishEntry::class)->handle($translation->fresh());

        return $translation->entry->refresh();
    }

    private function images(array $images): array
    {
        $folder = (int) (MediaFolder::query()->where('name', 'Sela Rajut')->whereNull('parent_id')->value('id')
            ?? app(SaveMediaFolder::class)->handle('Sela Rajut')->id);
        $ids = [];
        foreach ($images as $name => $alt) {
            $filename = "sela-$name.webp";
            $ids[$name] = (int) (Media::query()->where('folder_id', $folder)->where('filename', $filename)->value('id')
                ?? app(UploadMedia::class)->handle(
                    new UploadedFile(__DIR__."/../public/photos/$name.webp", $filename, 'image/webp', null, true),
                    ['folder_id' => $folder, 'alt' => $alt, 'title' => $alt],
                )->id);
        }

        return $ids;
    }
}
