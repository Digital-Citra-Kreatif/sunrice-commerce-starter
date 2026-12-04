{{--
    <x-commerce::products>: $products (paginator of entries), $paginate, $filters, $query.
    A paginated grid carries its total for the filter drawer's "Show N products" button.
    Furnishop: the count sits in the listing toolbar (partials.listing-toolbar), and every grid is
    the catalogue grid (fs-catalog-grid).
--}}
@php($L = \Sunrice\Commerce\Storefront\Layout::class)
<div class="commerce-products" @if ($paginate) data-commerce-total="{{ $products->total() }}" data-commerce-show-label="{{ trans_choice('commerce::storefront.listing.show_products', $products->total(), ['count' => $products->total()]) }}" @endif>
    @if ($filters)
        <x-commerce::product-filter :query="$query" />
    @endif
    @if ($products->isEmpty())
        @include($L::view('partials.empty'), [
            'title' => __('commerce::storefront.listing.empty'),
            'text' => $paginate && count(request()->except(['page', 'view'])) > 0 ? __('commerce::storefront.theme.empty_filters') : null,
            'action' => $paginate && count(request()->except(['page', 'view'])) > 0 ? ['url' => url()->query(url()->current(), request()->only('view')), 'label' => __('commerce::storefront.listing.reset')] : null,
            'icon' => 'search',
        ])
    @else
        @if ($table)
            @include($L::view('partials.product-table'))
        @else
            <div class="fs-catalog-grid">
                @foreach ($products as $entry)
                    @include($L::view('partials.product-card'), ['entry' => $entry])
                @endforeach
            </div>
        @endif
        @if ($paginate && $products->hasPages())
            <nav class="commerce-pagination" aria-label="{{ __('commerce::storefront.listing.pages') }}">
                {{ $products->onEachSide(1)->links($L::view('partials.pagination')) }}
            </nav>
        @endif
    @endif
</div>
