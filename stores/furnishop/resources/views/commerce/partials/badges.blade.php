{{--
    Sale, new and stock badges. $product: ProductView. The featured flag only
    picks home-page products, so it is not shown to shoppers.
--}}
@php($visibleBadges = array_values(array_diff($product->badges, ['featured'])))
@if ($visibleBadges !== [])
    <ul class="commerce-badges">
        @foreach ($visibleBadges as $badge)
            <li class="commerce-badge commerce-badge--{{ $badge }}">
                {{ in_array($badge, ['out_of_stock', 'backorder'], true) ? __('commerce::storefront.stock.'.$badge) : __('commerce::storefront.price.'.$badge) }}
            </li>
        @endforeach
    </ul>
@endif
