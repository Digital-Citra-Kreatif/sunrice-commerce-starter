{{--
    $wishlist, $products, $shareUrl, $readOnly and $ownerName for a shared account wishlist.
    Each product is the catalog's own card (its heart removes it), with no extra buttons:
    the wishlist looks like the product grid. Signed in, it sits in the My Account frame
    (<x-furnishop::account-side>: greeting and tabs), so it reads as the account's Wishlist tab.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @php($L = \Sunrice\Commerce\Storefront\Layout::class)
    @include($L::view('partials.assets'))
    @php($inAccount = ! $readOnly && commerce_customer() !== null)
    @if ($inAccount)
        <section class="account fs-account fs-editorial-account fs-account--wishlist">
            <x-furnishop::account-side />
            <div class="account__page">
    @endif
    <section @class(['commerce-wishlist', 'fs-flow-page' => ! $inAccount]) data-plinth-wishlist>
        @php($sharedNotice = __('commerce::storefront.wishlist.shared'))
        {{-- Furnishop: the flow pages' page head, with the count by the title and Commerce's share action beside it. --}}
        <x-furnishop::page-head :page="$readOnly ? null : 'wishlist'">
            <x-slot:title>{{ $readOnly && filled($ownerName ?? null)
                ? __('commerce::storefront.wishlist.owner_title', ['name' => $ownerName])
                : __('commerce::storefront.wishlist.title') }}@if ($products->isNotEmpty()) <span class="fs-wishlist-head__count">{{ trans_choice('commerce::storefront.theme.products_count', $products->count(), ['count' => $products->count()]) }}</span>@endif
            </x-slot:title>
            @if (! $readOnly && ($shareUrl || $products->isNotEmpty()))
                <x-slot:aside>
                    @php($sharesName = $wishlist?->customer_id !== null)
                    @include($L::view('partials.wishlist-share'), ['sharedNotice' => $sharesName ? __('commerce::storefront.wishlist.shared_with_name') : $sharedNotice])
                </x-slot:aside>
            @endif
        </x-furnishop::page-head>
        @include($L::view('partials.messages'), ['showSuccess' => ! $shareUrl || session('commerce.success') !== $sharedNotice])
        @if ($products->isEmpty())
            @include($L::view('partials.empty'), ['title' => __('commerce::storefront.wishlist.empty'), 'text' => __('commerce::storefront.theme.wishlist_empty_text'), 'icon' => 'heart',
                'action' => ['url' => app(\Sunrice\Commerce\Storefront\ShoppingDestination::class)->url(), 'label' => __('commerce::storefront.cart.continue')]])
        @else
            <div class="fs-catalog-grid">
                @foreach ($products as $entry)
                    <div class="commerce-wishlist__item">
                        @include($L::view('partials.product-card'), ['entry' => $entry])
                    </div>
                @endforeach
            </div>
        @endif
    </section>
    @if ($inAccount)
            </div>
        </section>
    @endif
@endsection
