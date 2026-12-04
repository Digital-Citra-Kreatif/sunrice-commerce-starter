{{--
    The starter home page. The seeded "Home" page uses it (its template is
    `cms.home`; Settings → Site → Homepage points / at it). $entry is the
    page (an EntryTranslation), its fields read with commerce_values(). Sections:
      - the hero: fields hero_title, hero_text, hero_image, hero_button,
        hero_link (blueprint `home`), full width;
      - departments and their categories as tiles (the category taxonomy's
        top terms and their children, with each term's `image`);
      - the running flash sale with its countdown (<x-commerce::flash-sale>);
      - new arrivals and best sellers (<x-commerce::products>);
      - the brands, and the page's `body` text.
    Each section is skipped when it has nothing to show.
--}}
@extends('cms.layout')

@php
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $values = commerce_values($entry);
    $heroImage = $values['hero_image'] ?? null;
    $structure = app(\Sunrice\Commerce\Catalog\StorefrontStructure::class);
    $categoryTaxonomy = $structure->taxonomy((string) config('commerce.catalog.category_taxonomy', 'product_categories'));
    $departments = $categoryTaxonomy === null ? collect() : \Sunrice\Cms\Models\Term::query()->where('taxonomy_id', $categoryTaxonomy->id)->whereNull('parent_id')
        ->with(['translations', 'children.translations'])->orderBy('sort_order')->orderBy('id')->get();
    $categories = $departments->flatMap(fn ($department) => $department->children->sortBy('sort_order'))->take(12);
    $brandTaxonomy = commerce_feature('brands') ? $structure->taxonomy((string) config('commerce.catalog.brand_taxonomy', 'brands')) : null;
    $brands = $brandTaxonomy === null ? collect() : \Sunrice\Cms\Models\Term::query()->where('taxonomy_id', $brandTaxonomy->id)->with('translations')->orderBy('sort_order')->orderBy('id')->limit(12)->get();
    foreach ($departments as $department) {
        $department->setRelation('taxonomy', $categoryTaxonomy);
        foreach ($department->children as $child) {
            $child->setRelation('taxonomy', $categoryTaxonomy)->setRelation('parent', $department);
        }
    }
    $brands->each(fn ($brand) => $brand->setRelation('taxonomy', $brandTaxonomy));
    $tiles = $departments->take(4)->concat($categories)->concat($brands);
    $termContext = new \Sunrice\Cms\Fields\HydrationContext(app()->getLocale());
    $termContext->preloadMedia($tiles->flatMap(fn ($term) => $term->translations
        ->flatMap(fn ($translation) => [$translation->data['image'] ?? null, $translation->data['banner'] ?? null, $translation->data['logo'] ?? null]))
        ->filter(fn ($id) => is_int($id))->unique()->values()->all());
    $tileValues = $tiles->mapWithKeys(fn ($term) => [
        $term->id => $term->translation()?->setRelation('term', $term)->values($termContext) ?? [],
    ]);
    $shop = $structure->collection((string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'));
    $shopUrl = $shop?->listingUrl() ?? url('/products');
@endphp

@section('content')
    @include($L::view('partials.assets'))

    <section class="commerce-hero commerce-bleed" aria-labelledby="commerce-hero-title">
        @if (is_object($heroImage))
            <img class="commerce-hero__image" src="{{ $heroImage->url() }}" alt="{{ $heroImage->altIn() ?? '' }}" width="1600" height="700" fetchpriority="high">
        @endif
        <div class="commerce-hero__content">
            <p class="commerce-eyebrow">{{ commerce_store_name() }}</p>
            <h1 class="commerce-hero__title" id="commerce-hero-title">{{ filled($values['hero_title'] ?? null) ? $values['hero_title'] : $entry->title }}</h1>
            @if (filled($values['hero_text'] ?? null))
                <p class="commerce-hero__text">{{ $values['hero_text'] }}</p>
            @endif
            <a class="commerce-button commerce-button--accent" href="{{ filled($values['hero_link'] ?? null) ? $values['hero_link'] : $shopUrl }}">{{ filled($values['hero_button'] ?? null) ? $values['hero_button'] : __('kain::theme.shop_now') }}</a>
        </div>
    </section>

    @if ($departments->isNotEmpty())
        <section class="commerce-section" aria-labelledby="commerce-departments">
            <h2 class="commerce-section__title" id="commerce-departments">{{ __('kain::theme.departments') }}</h2>
            <ul class="commerce-tiles commerce-tiles--large">
                @foreach ($departments->take(4) as $department)
                    @php($image = ($tileValues[$department->id]['image'] ?? null))
                    <li class="commerce-tile">
                        <a href="{{ $department->url() }}">
                            @if (is_object($image))<img src="{{ $image->url() }}" alt="" loading="lazy" width="600" height="600">@endif
                            <span class="commerce-tile__label">{{ $department->title() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($categories->isNotEmpty())
        <section class="commerce-section" aria-labelledby="commerce-categories">
            <div class="commerce-section__head">
                <h2 class="commerce-section__title" id="commerce-categories">{{ __('kain::theme.categories') }}</h2>
            </div>
            <ul class="commerce-tiles commerce-tiles--small">
                @foreach ($categories as $category)
                    @php($image = ($tileValues[$category->id]['image'] ?? null))
                    <li class="commerce-tile">
                        <a href="{{ $category->url() }}">
                            @if (is_object($image))<img src="{{ $image->url() }}" alt="" loading="lazy" width="600" height="600">@endif
                            <span class="commerce-tile__label">{{ $category->parent?->title() }} · {{ $category->title() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (commerce_feature('flash_sales'))
        <div class="commerce-section commerce-section--flash">
            <x-commerce::flash-sale :limit="5" />
        </div>
    @endif

    <section class="commerce-section" aria-labelledby="commerce-new">
        <div class="commerce-section__head">
            <h2 class="commerce-section__title" id="commerce-new">{{ __('kain::theme.new_arrivals') }}</h2>
            <a class="commerce-section__more" href="{{ $shopUrl }}?sort=newest">{{ __('kain::theme.view_all') }}</a>
        </div>
        <x-commerce::products sort="newest" :limit="10" :paginate="false" />
    </section>

    <section class="commerce-section" aria-labelledby="commerce-best">
        <div class="commerce-section__head">
            <h2 class="commerce-section__title" id="commerce-best">{{ __('kain::theme.best_sellers') }}</h2>
            <a class="commerce-section__more" href="{{ $shopUrl }}?sort=best_selling">{{ __('kain::theme.view_all') }}</a>
        </div>
        <x-commerce::products sort="best_selling" :limit="5" :paginate="false" />
    </section>

    @if ($brands->isNotEmpty())
        <section class="commerce-section" aria-labelledby="commerce-brands">
            <div class="commerce-section__head">
                <h2 class="commerce-section__title" id="commerce-brands">{{ __('commerce::storefront.listing.brands') }}</h2>
                @if (Route::has('commerce.brands'))
                    <a class="commerce-section__more" href="{{ commerce_url('commerce.brands') }}">{{ __('kain::theme.view_all') }}</a>
                @endif
            </div>
            <ul class="commerce-logos">
                @foreach ($brands as $brand)
                    @php($logo = ($tileValues[$brand->id]['logo'] ?? null))
                    <li>
                        <a href="{{ $brand->url() }}">
                            @if (is_object($logo))<img src="{{ $logo->url() }}" alt="" loading="lazy" width="200" height="100">@endif
                            <span>{{ $brand->title() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (filled($body = $values['body'] ?? null))
        <section class="commerce-section commerce-prose">{!! $body !!}</section>
    @endif

    <ul class="commerce-promises" aria-label="{{ __('kain::theme.promises') }}">
        <li>@include($L::view('partials.icon'), ['name' => 'truck']) <span>{{ __('kain::theme.promise_shipping') }}</span></li>
        <li>@include($L::view('partials.icon'), ['name' => 'check']) <span>{{ __('kain::theme.promise_exchange') }}</span></li>
        <li>@include($L::view('partials.icon'), ['name' => 'store']) <span>{{ __('kain::theme.promise_pickup') }}</span></li>
    </ul>
@endsection
