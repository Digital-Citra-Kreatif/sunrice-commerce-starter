{{--
    <x-commerce::products>: $products (paginator of entries), $paginate, $filters, $query.
    A paginated grid carries its total for the filter drawer's "Show N products" button.
    Furnishop: the count sits in the listing toolbar (partials.listing-toolbar), and every grid is
    the catalogue grid (fs-catalog-grid). Past page 1: Commerce's partials.listing-pager ($pagination).
--}}
@php($L = \Sunrice\Commerce\Storefront\Layout::class)
<div class="commerce-products" @if ($paginate) data-commerce-total="{{ $products->total() }}" data-commerce-show-label="{{ trans_choice('commerce::storefront.listing.show_products', $products->total(), ['count' => $products->total()]) }}" @endif>
    @if ($filters)
        <x-commerce::product-filter :query="$query" />
    @endif
    @if ($products->isEmpty() && $paginate && is_string($searched = request()->query('q')) && trim($searched) !== '' && class_exists(\Sunrice\Commerce\Catalog\ProductSearch::class))
        {{-- A search that found nothing (Commerce 0.6.8's partials.products): say so, offer a corrected search and a way out. --}}
        @php($searched = trim($searched))
        @php($filtered = count(request()->except(['page', 'view', 'q'])) > 0)
        @php($suggested = $filtered ? null : app(\Sunrice\Commerce\Catalog\ProductSearch::class)->suggest($searched))
        @include($L::view('partials.empty'), [
            'title' => __('commerce::storefront.theme.search_no_match', ['query' => $searched]),
            'text' => $filtered ? __('commerce::storefront.theme.empty_filters') : __('furnishop::theme.search_tips'),
            'suggestion' => $suggested === null ? null : ['url' => url()->query(url()->current(), [...request()->only('view'), 'q' => $suggested]), 'label' => __('commerce::storefront.theme.search_did_you_mean', ['query' => $suggested])],
            'action' => $filtered
                ? ['url' => url()->query(url()->current(), request()->only(['view', 'q'])), 'label' => __('commerce::storefront.listing.reset')]
                : ['url' => url()->query(url()->current(), request()->only('view')), 'label' => __('commerce::storefront.theme.search_clear')],
            'icon' => 'search',
        ])
    @elseif ($products->isEmpty())
        @include($L::view('partials.empty'), [
            'title' => __('commerce::storefront.listing.empty'),
            'text' => $paginate && count(request()->except(['page', 'view'])) > 0 ? __('commerce::storefront.theme.empty_filters') : null,
            'action' => $paginate && count(request()->except(['page', 'view'])) > 0 ? ['url' => url()->query(url()->current(), request()->only('view')), 'label' => __('commerce::storefront.listing.reset')] : null,
            'icon' => 'search',
        ])
    @else
        {{-- Commerce's listing pagination (0.6.24): infinite scroll by default, Load more, or numbered pages
             (docs/listing-pagination.md). The pager partial wraps the grid; the toolbar count follows. --}}
        @if ($paginate)
            @include($L::view('partials.listing-pager'), ['position' => 'start'])
        @endif
        @if ($table)
            @include($L::view('partials.product-table'))
        @else
            <div class="fs-catalog-grid" @if ($paginate) data-commerce-products-grid @endif>
                @foreach ($products as $entry)
                    @include($L::view('partials.product-card'), ['entry' => $entry])
                @endforeach
            </div>
        @endif
        @if ($paginate)
            @include($L::view('partials.listing-pager'), ['position' => 'end'])
        @endif
    @endif
</div>
