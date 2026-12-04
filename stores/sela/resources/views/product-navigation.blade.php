@php($L = \Sunrice\Commerce\Storefront\Layout::class)
<nav class="sela-pdp-nav" aria-label="Navigasi produk">
    <a href="{{ $catalog }}" aria-label="Kembali ke koleksi" data-sela-product-back>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" focusable="false">
            <path d="M20 12H4m0 0 7 7m-7-7 7-7" />
        </svg>
    </a>
    @if (commerce_feature('wishlist'))
        <a class="sela-pdp-nav__favorites" href="{{ commerce_url('commerce.wishlist') }}" aria-label="Buka favorit">
            @include($L::view('partials.icon'), ['name' => 'heart'])
        </a>
    @endif
</nav>
@if (commerce_feature('cart'))
    <template data-sela-product-cart>
        <a class="sela-pdp-cart" href="{{ commerce_url('commerce.cart') }}">@include($L::view('partials.icon'), ['name' => 'bag']) <span>Keranjang</span></a>
    </template>
@endif
