{{--
    Shared catalog for collections and taxonomy listings, built on Commerce's
    listing: <x-commerce::product-filter> in the sticky sidebar (a drawer on
    small screens) and results that commerce.js swaps in place when filtering.
    Furnishop's category links lead the filter as its first section. Links keep the
    filters in use, written by Commerce's FilterUrls (?brand=a,b&color=oak&in_stock=1).
    $without: the page's own facet left out of the filter (default "category",
    since categories are links here).
--}}
@php
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $shopUrl = $shopUrl ?? url('/products');
    $categories = $categories ?? collect();
    $activeCategoryId = isset($activeCategoryId) ? (int) $activeCategoryId : null;
    $without = $without ?? 'category';
    $perPage = 12;
    $filterUrls = app(\Sunrice\Commerce\Catalog\FilterUrls::class);
    $filterState = $filterUrls->current();
    $categoryTaxonomy = (string) config('commerce.catalog.category_taxonomy', 'product_categories');
    $categoryContext = $filterState->without($categoryTaxonomy)->withoutOther(['page']);
    $totalCount = $query->count();
    $search = request()->query('q');

    /** @var array<int, array{label: string, url: string, active: bool}> $categoryLinks */
    $categoryLinks = $categories->isEmpty() ? [] : [
        ['label' => __('All furniture'), 'url' => $filterUrls->url($categoryContext, $shopUrl), 'active' => $activeCategoryId === null && $filterState->termIds($categoryTaxonomy) === []],
        ...$categories->map(fn ($category) => ($categoryUrl = $category->url())
            ? ['label' => $category->title(), 'url' => $filterUrls->url($categoryContext, $categoryUrl), 'active' => $activeCategoryId === (int) $category->id]
            : null)->filter()->values()->all(),
    ];
@endphp

<section class="commerce-shop" data-plinth-catalog>
    <header class="plinth-page-head flinth-catalog-head">
        <div>
            <h1 class="plinth-page-title">{!! $pageTitle !!}</h1>
            @if (filled($intro ?? null))
                <p class="plinth-page-head__intro">{{ $intro }}</p>
            @endif
        </div>
    </header>

    {{-- .commerce-listing--drawer: Commerce's filter drawer on small screens (the filter-drawer switch), from the left like the menu. --}}
    <div @class(['commerce-listing fs-listing', 'commerce-listing--drawer' => \Sunrice\Commerce\Storefront\Patterns::enabled('filter-drawer')]) data-commerce-listing data-commerce-filters-side="left">
        <span class="commerce-visually-hidden" role="status" data-commerce-listing-status
            data-loading="{{ __('commerce::storefront.listing.updating') }}"></span>
        <aside class="commerce-listing__filters" data-commerce-filter-panel>
            {{-- Furnishop's category links lead the filter as its first section (the component's slot); then one facet starts open. --}}
            <x-commerce::product-filter :query="$query" :without="$without" :sort="false" :open="1">
                @if ($categoryLinks !== [])
                    <details class="commerce-filters__group fs-filters__links" data-commerce-filter-section="category-links" open>
                        <summary>{{ __('Category') }}</summary>
                        <nav class="commerce-filters__options" aria-label="{{ __('Filter by category') }}">
                            @foreach ($categoryLinks as $link)
                                <a href="{{ $link['url'] }}" @class(['fs-filters__link', 'is-active' => $link['active']]) @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                            @endforeach
                        </nav>
                    </details>
                @endif
            </x-commerce::product-filter>
        </aside>

        <div class="commerce-listing__main" data-commerce-listing-results tabindex="-1">
            @if (filled($search))
                <a href="{{ $filterUrls->url($filterState->withoutOther(['q', 'page'])) }}" class="fs-catalog-filters__clear-search">{{ __('Clear search') }} <span aria-hidden="true">×</span></a>
            @endif
            @include($L::view('partials.listing-toolbar'), [
                'query' => $query,
                'perPage' => $perPage,
                'totalCount' => $totalCount,
                'filterButton' => 'drawer',
            ])
            @include($L::view('partials.active-filters'), ['query' => $query, 'without' => $without])
            <x-commerce::products :query="$query" :table="request('view') === 'table'" :limit="$perPage" />
        </div>
    </div>
</section>
