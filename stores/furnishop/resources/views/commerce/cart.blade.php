{{--
    The cart page. $cart: CartView (<x-commerce::cart>). data-commerce-cart-items: Commerce 0.6.2 updates
    the "N items" count in place after a quantity change or a removal.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    <section class="commerce-cart-page fs-flow-page" data-plinth-cart>
        <x-furnishop::page-head page="cart">
            <x-slot:title>{{ __('Your cart') }}</x-slot:title>
            @unless ($cart->isEmpty())
                <x-slot:aside><span class="plinth-count" data-commerce-cart-items>{{ trans_choice('commerce::storefront.cart.items', $cart->count(), ['count' => $cart->count()]) }}</span></x-slot:aside>
            @endunless
        </x-furnishop::page-head>
        <x-commerce::cart :cart="$cart" />
        @unless ($cart->isEmpty())
            {{-- Phones: a floating bar with the estimated total and Checkout, so the next step is always in reach.
                 furnishop.js copies the total from the order summary (also after Commerce swaps it in place),
                 shows the bar only when the summary has a Checkout button, and hides it while that button is on screen. --}}
            <div class="fs-cart-bar" data-fs-cart-bar hidden>
                <p class="fs-cart-bar__total">
                    <span class="fs-cart-bar__label" data-fs-cart-bar-label>{{ __('commerce::storefront.cart.total') }}</span>
                    <strong data-fs-cart-bar-total></strong>
                </p>
                <a class="fs-cart-bar__checkout" href="{{ commerce_url('commerce.checkout') }}" data-fs-cart-bar-checkout>{{ __('commerce::storefront.cart.checkout') }}</a>
            </div>
        @endunless
    </section>
@endsection
