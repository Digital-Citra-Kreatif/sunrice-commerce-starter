{{--
    $wishlist, $products, $shareUrl, $readOnly and $ownerName for a shared account wishlist.
    Each product is the catalog's own card (its heart removes it), with no extra buttons:
    the wishlist looks like the product grid. Signed in, it sits in the My Account frame
    (<x-furnishop::account-side>: greeting and tabs), so it reads as the account's Wishlist tab.
    Above the grid, the catalog toolbar's look: the count ("6 saved items") and Commerce's
    wishlist sort ($sort, $sorts; a GET form, data-commerce-wishlist-sort, submitted on change).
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
        {{-- Furnishop: the flow pages' page head, with Commerce's share action beside the title. --}}
        <x-furnishop::page-head :page="$readOnly ? null : 'wishlist'">
            <x-slot:title>{{ $readOnly && filled($ownerName ?? null)
                ? __('commerce::storefront.wishlist.owner_title', ['name' => $ownerName])
                : __('commerce::storefront.wishlist.title') }}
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
            @php
                $keep = [];
                foreach (explode('&', http_build_query(\Illuminate\Support\Arr::except(request()->query(), ['sort', 'page']))) as $pair) {
                    if ($pair !== '') {
                        [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
                        $keep[] = [urldecode($name), urldecode($value)];
                    }
                }
                $canSort = $products->count() > 1 && isset($sort, $sorts);
            @endphp
            <form method="GET" action="{{ url()->current() }}" class="fs-catalog-toolbar fs-wishlist-toolbar" @if ($canSort) data-commerce-wishlist-sort @endif>
                <p class="fs-catalog-toolbar__count fs-wishlist-toolbar__count tabular-nums">{{ trans_choice('commerce::storefront.wishlist.saved_count', $products->count(), ['count' => $products->count()]) }}</p>
                @if ($canSort)
                    @foreach ($keep as [$name, $value])
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <div class="fs-catalog-toolbar__sort fs-wishlist-toolbar__sort">
                        <label for="fs-wishlist-sort" class="fs-catalog-toolbar__label">{{ __('commerce::storefront.listing.sort') }}</label>
                        <select id="fs-wishlist-sort" name="sort" class="plinth-sort fs-catalog-toolbar__select" data-commerce-sort>
                            @foreach ($sorts as $option)
                                <option value="{{ $option }}" @selected($sort === $option)>{{ __('commerce::storefront.wishlist.sorts.'.$option) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="fs-catalog-toolbar__sort-submit" data-commerce-sort-apply>{{ __('commerce::storefront.listing.apply') }}</button>
                    </div>
                @endif
            </form>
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
