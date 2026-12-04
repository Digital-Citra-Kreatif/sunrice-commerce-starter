{{-- The product.buy_bar slot: a cart link beside the add button in Commerce's sticky buy bar. --}}
@if (commerce_feature('cart'))
    <a class="sela-pdp-cart" href="{{ commerce_url('commerce.cart') }}">@include(\Sunrice\Commerce\Storefront\Layout::view('partials.icon'), ['name' => 'bag']) <span>Keranjang</span></a>
@endif
