{{--
    Sale, new and stock badges. $product: ProductView. The featured flag only
    picks home-page products, so it is not shown to shoppers.
    Commerce 0.6.37: the sale badge says how much is off ("-20%", ProductView::percentOff(), for the
    variant shown when $variantPrice is given); commerce.js updates it when another finish is chosen.
--}}
@php($visibleBadges = array_values(array_diff($product->badges, ['featured'])))
@if ($visibleBadges !== [])
    <ul class="commerce-badges">
        @foreach ($visibleBadges as $badge)
            @if ($badge === 'sale')
                @php($percentOff = $product->percentOff($variantPrice ?? null))
                <li class="commerce-badge commerce-badge--sale" data-commerce-percent data-sale="{{ __('commerce::storefront.price.sale') }}">{{ $percentOff !== null ? __('commerce::storefront.price.percent_off', ['percent' => $percentOff]) : __('commerce::storefront.price.sale') }}</li>
            @else
                <li class="commerce-badge commerce-badge--{{ $badge }}">
                    {{ in_array($badge, ['out_of_stock', 'backorder'], true) ? __('commerce::storefront.stock.'.$badge) : __('commerce::storefront.price.'.$badge) }}
                </li>
            @endif
        @endforeach
    </ul>
@endif
