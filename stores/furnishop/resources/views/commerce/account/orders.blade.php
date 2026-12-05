{{--
    My Account → Orders. $orders (paginated, items loaded), $thumbnails, $hasOrders, $type: order.
    Furnishop: a compact title, the filters folded under "Filter orders" (only once there is an order),
    Commerce's order cards (account.order-list), and an empty state with a way to the shop.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::view('account.layout'))

@section('commerce-account')
    @php($L = \Sunrice\Commerce\Storefront\Layout::class)
    <h1 class="fs-account-title">{{ $type === 'quote' ? __('commerce::account.orders.quotes') : __('commerce::account.orders.title') }}</h1>
    <x-commerce::slot name="account.overview" :customer="$customer" />
    @if (isset($orderFilters) && ($hasOrders ?? true))
        <details class="fs-account-filters" @if (($filtersActive ?? false) || $orderFilterErrors->any()) open @endif>
            <summary>{{ __('commerce::account.orders.filters.title') }}</summary>
            @include($L::view('account.order-filters'))
        </details>
    @endif
    @if ($orders->isEmpty())
        @php($empty = ($filtersActive ?? false) || $orders->total() > 0 ? 'filters.empty' : ($type === 'quote' ? 'no_quotes' : 'empty'))
        @include($L::view('partials.empty'), [
            'title' => __('commerce::account.orders.'.$empty),
            'text' => $empty === 'empty' ? __('commerce::account.orders.empty_text') : null,
            'icon' => 'bag',
            'action' => $empty === 'empty' ? ['url' => app(\Sunrice\Commerce\Storefront\ShoppingDestination::class)->url(), 'label' => __('commerce::account.orders.start_shopping')] : null,
        ])
    @else
        @include($L::view('account.order-list'))
    @endif
    @if ($orders->hasPages())
        <nav class="commerce-pagination" aria-label="{{ __('commerce::storefront.listing.pages') }}">{{ $orders->onEachSide(1)->links($L::view('partials.pagination')) }}</nav>
    @endif
@endsection
