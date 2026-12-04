{{--
    My Account → Orders. $orders (paginated), $type: order.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::view('account.layout'))

@section('commerce-account')
    <x-furnishop::page-head :page="$type === 'quote' ? null : 'account'">
        {{ $type === 'quote' ? __('commerce::account.orders.quotes') : __('commerce::account.orders.title') }}
    </x-furnishop::page-head>
    <x-commerce::slot name="account.overview" :customer="$customer" />
    @isset($orderFilters)
        <details class="fs-account-filters" @if (($filtersActive ?? false) || $orderFilterErrors->any()) open @endif>
            <summary>{{ __('Filter orders') }}</summary>
            @include(\Sunrice\Commerce\Storefront\Layout::view('account.order-filters'))
        </details>
    @endisset
    @if ($orders->isEmpty())
        @php($empty = ($filtersActive ?? false) || $orders->total() > 0 ? 'filters.empty' : ($type === 'quote' ? 'no_quotes' : 'empty'))
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.empty'), [
            'title' => __('commerce::account.orders.'.$empty),
            'icon' => 'bag',
            'action' => $empty === 'empty' ? ['url' => app(\Sunrice\Commerce\Storefront\ShoppingDestination::class)->url(), 'label' => __('Browse furniture')] : null,
        ])
    @else
        @include(\Sunrice\Commerce\Storefront\Layout::view('account.order-table'))
    @endif
    @if ($orders->hasPages())
        <nav class="commerce-pagination" aria-label="{{ __('commerce::storefront.listing.pages') }}">{{ $orders->onEachSide(1)->links(\Sunrice\Commerce\Storefront\Layout::view('partials.pagination')) }}</nav>
    @endif
@endsection
