{{--
    Site search (/search?q=…) in the starter look. A shop first: the
    matching products as normal cards (the shop search, Commerce's
    ProductQuery::search(): word by word, plurals, synonyms, categories;
    up to 8, then "See all N products" to the product listing), then
    pages and guides only when some match (the CMS search, without the
    product collections), and "Nothing found" only when neither does,
    with a "Did you mean" correction when there is one.
    $query, $results (the CMS's paginator, unused: products and pages are
    searched separately below), $title, $locale.
--}}
@extends('cms.layout', ['seoTitle' => $title])

@php
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $productCollections = (array) config('commerce.catalog.collections', ['products']);
    $shopUrl = \Furnishop\Storefront\StarterServiceProvider::productsListingUrl();
    $productLimit = 8;
    $productQuery = $query === '' ? null : \Sunrice\Commerce\Catalog\ProductQuery::make()->search($query);
    $productCount = $productQuery?->count() ?? 0;
    // Products only on the first page of results; later pages are pages and guides.
    $onFirstPage = \Illuminate\Pagination\Paginator::resolveCurrentPage() === 1;
    $products = $productCount > 0 && $onFirstPage ? $productQuery->get($productLimit) : collect();
    $pageHandles = \Sunrice\Cms\Models\Collection::query()->whereNotNull('route')->whereNotIn('handle', $productCollections)->pluck('handle')->all();
    $pages = $query === '' || $pageHandles === [] ? null : app(\Sunrice\Cms\Site\Search::class)->entries($query, $pageHandles, perPage: 10, locale: $locale);
    $pageCount = $pages?->total() ?? 0;
    // A later page with no pages and guides on it (products are on page 1 only): not a page.
    abort_if($query !== '' && ! $onFirstPage && ($pages === null || $pages->isEmpty()), 404);
    $suggested = $query !== '' && $productCount === 0 && $pageCount === 0 && class_exists(\Sunrice\Commerce\Catalog\ProductSearch::class)
        ? app(\Sunrice\Commerce\Catalog\ProductSearch::class)->suggest($query) : null;
    $popular = __('furnishop::theme.popular_search_terms');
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
                <input id="commerce-search-q" type="search" name="q" value="{{ $query }}" placeholder="{{ __('furnishop::theme.search_placeholder') }}" maxlength="100" enterkeyhint="search">
                <button type="submit" class="commerce-button commerce-button--primary">{{ __('commerce::storefront.theme.search') }}</button>
            </form>
        </header>

        @if ($query === '')
            <div class="fs-search-hints">
                <p class="fs-catalog__intro">{{ __('furnishop::theme.search_hint') }}</p>
                @if (is_array($popular) && $popular !== [])
                    <div class="fs-cat-pills" style="margin-top:20px;">
                        @foreach ($popular as $term)
                            <a class="fs-cat-pill" href="{{ url()->current().'?'.http_build_query(['q' => $term]) }}">{{ $term }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        @elseif ($productCount === 0 && $pageCount === 0)
            @include($L::view('partials.empty'), [
                'title' => __('furnishop::theme.search_nothing', ['query' => $query]),
                'text' => __('furnishop::theme.search_tips'),
                'suggestion' => $suggested === null ? null : ['url' => url()->current().'?'.http_build_query(['q' => $suggested]), 'label' => __('commerce::storefront.theme.search_did_you_mean', ['query' => $suggested])],
                'action' => ['url' => app(\Sunrice\Commerce\Storefront\ShoppingDestination::class)->url(), 'label' => __('Browse furniture')],
            ])
        @else
            <p class="fs-search-count" role="status">{{ implode(' · ', array_filter([
                $productCount > 0 ? trans_choice('commerce::storefront.theme.products_count', $productCount, ['count' => $productCount]) : null,
                $pageCount > 0 ? trans_choice('furnishop::theme.search_pages_count', $pageCount, ['count' => $pageCount]) : null,
            ])) }}</p>
            @if ($products->isNotEmpty())
                <section class="fs-search-products" aria-labelledby="search-products-title">
                    <h2 class="fs-search-section-title" id="search-products-title">{{ __('Furniture') }}</h2>
                    <div class="fs-catalog-grid">
                        @foreach ($products as $product)
                            @include($L::view('partials.product-card'), ['entry' => $product])
                        @endforeach
                    </div>
                    @if ($productCount > $products->count())
                        <p class="fs-search-products__all">
                            <a class="commerce-button commerce-button--secondary" href="{{ $shopUrl.'?'.http_build_query(['q' => $query]) }}">{{ trans_choice('furnishop::theme.search_see_all_products', $productCount, ['count' => $productCount]) }}</a>
                        </p>
                    @endif
                </section>
            @endif
            @if ($pageCount > 0 && $pages->isNotEmpty())
                <section @class(['fs-search-guide-results', 'fs-search-guide-results--after-products' => $products->isNotEmpty()]) aria-labelledby="search-guides-title">
                    <h2 class="fs-search-section-title" id="search-guides-title">{{ __('Pages and guides') }}</h2>
                    <ul class="fs-search-editorial">
                        @foreach ($pages as $result)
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
                @if ($pages->hasPages())
                    <nav class="commerce-pagination fs-search-pagination" aria-label="{{ __('commerce::storefront.listing.pages') }}">{{ $pages->onEachSide(1)->links($L::view('partials.pagination')) }}</nav>
                @endif
            @endif
        @endif
    </section>
@endsection
