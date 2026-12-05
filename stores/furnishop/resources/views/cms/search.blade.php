{{--
    Site search (/search?q=…) in the starter look: matching products as
    cards first, then the other pages. $query, $results (a paginator of
    EntryTranslations, their entries and collections loaded), $title,
    $locale. The header's search box goes to the product listing instead,
    with its filters.
--}}
@extends('cms.layout', ['seoTitle' => $title])

@php
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $productCollections = (array) config('commerce.catalog.collections', ['products']);
    [$products, $others] = $results->getCollection()->partition(fn ($result) => in_array($result->entry?->collection?->handle, $productCollections, true));
@endphp

@section('content')
    @include($L::view('partials.assets'))
    <section class="commerce-search-page fs-flow-page" data-plinth-search>
        <header class="plinth-page-head flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <h1 class="plinth-page-title">
                    {{ $query === '' ? __('sunrice-cms::site.search.title') : __('commerce::storefront.theme.results_for', ['query' => $query]) }}
                </h1>
            </div>
            <form class="plinth-search-bar flex items-center gap-2" method="GET" action="{{ url()->current() }}" role="search">
                <label class="commerce-visually-hidden" for="commerce-search-q">{{ __('sunrice-cms::site.search.label') }}</label>
                <input id="commerce-search-q" type="search" name="q" value="{{ $query }}" placeholder="Search furniture, materials, or care guides…" maxlength="100">
                <button type="submit" class="commerce-button commerce-button--primary">{{ __('commerce::storefront.theme.search') }}</button>
            </form>
        </header>

        @if ($query === '')
            <div class="fs-search-hints">
                <p class="fs-catalog__intro">{{ __('furnishop::theme.search_hint') }}</p>
                <div class="fs-cat-pills" style="margin-top:20px;">
                    @foreach (['Teak', 'Linen', 'Sofa', 'Dining', 'Showroom', 'Warranty'] as $term)
                        <a class="fs-cat-pill" href="{{ url()->current().'?q='.urlencode($term) }}">{{ $term }}</a>
                    @endforeach
                </div>
            </div>
        @elseif ($results->isEmpty())
            {{-- The page search matches whole words as typed; the shop's own search (Commerce 0.6.8) also knows
                 plurals, synonyms ("kursi" → chair), categories and typos: offer its products or its correction. --}}
            @php
                $shopUrl = \Furnishop\Storefront\StarterServiceProvider::productsListingUrl();
                $productCount = class_exists(\Sunrice\Commerce\Catalog\ProductSearch::class) ? \Sunrice\Commerce\Catalog\ProductQuery::make()->search($query)->count() : 0;
                $suggested = $productCount === 0 && class_exists(\Sunrice\Commerce\Catalog\ProductSearch::class) ? app(\Sunrice\Commerce\Catalog\ProductSearch::class)->suggest($query) : null;
            @endphp
            @include($L::view('partials.empty'), [
                'title' => __('furnishop::theme.search_nothing', ['query' => $query]),
                'text' => __('furnishop::theme.search_tips'),
                'suggestion' => $productCount > 0
                    ? ['url' => $shopUrl.'?'.http_build_query(['q' => $query]), 'label' => trans_choice('furnishop::theme.search_products_instead', $productCount, ['count' => $productCount, 'query' => $query])]
                    : ($suggested === null ? null : ['url' => url()->current().'?'.http_build_query(['q' => $suggested]), 'label' => __('commerce::storefront.theme.search_did_you_mean', ['query' => $suggested])]),
                'action' => ['url' => app(\Sunrice\Commerce\Storefront\ShoppingDestination::class)->url(), 'label' => __('Browse furniture')],
            ])
        @else
            <p class="fs-search-count" role="status">{{ trans_choice('sunrice-cms::site.search.results', $results->total(), ['count' => $results->total(), 'query' => $query]) }}</p>
            @if ($products->isNotEmpty())
                <h2 class="fs-search-section-title">{{ __('Furniture') }}</h2>
                <div class="fs-catalog-grid">
                    @foreach ($products as $product)
                        @include($L::view('partials.product-card'), ['entry' => $product])
                    @endforeach
                </div>
            @endif
            @if ($others->isNotEmpty())
                <section @class(['fs-search-guide-results', 'fs-search-guide-results--after-products' => $products->isNotEmpty()]) aria-labelledby="search-guides-title">
                    <h2 class="fs-search-section-title" id="search-guides-title">{{ __('Pages and guides') }}</h2>
                    <ul class="fs-search-editorial">
                        @foreach ($others as $result)
                            @php($fields = commerce_values($result))
                            <li class="fs-search-editorial__item">
                                <a href="{{ $result->url() }}" class="fs-search-editorial__link">
                                    <h3 class="fs-search-editorial__title">{{ $result->title }}</h3>
                                    @if (filled($excerpt = ($fields['excerpt'] ?? null) ?: ($fields['intro'] ?? null)))
                                        <p>{{ \Illuminate\Support\Str::limit(strip_tags((string) app(\Furnishop\Storefront\FreeDelivery::class)->fill((string) $excerpt)), 180) }}</p>
                                    @endif
                                    <span class="fs-search-editorial__arrow" aria-hidden="true">&rarr;</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if ($results->hasPages())
                <nav class="commerce-pagination fs-search-pagination" aria-label="{{ __('commerce::storefront.listing.pages') }}">{{ $results->onEachSide(1)->links($L::view('partials.pagination')) }}</nav>
            @endif
        @endif
    </section>
@endsection
