{{--
    The cart page. $cart: CartView (<x-commerce::cart>).
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    <section class="commerce-cart-page fs-flow-page" data-plinth-cart>
        <x-furnishop::page-head page="cart">
            <x-slot:title>{{ __('Your cart') }}</x-slot:title>
            @unless ($cart->isEmpty())
                <x-slot:aside><span class="plinth-count">{{ trans_choice('commerce::storefront.cart.items', $cart->count(), ['count' => $cart->count()]) }}</span></x-slot:aside>
            @endunless
        </x-furnishop::page-head>
        <x-commerce::cart :cart="$cart" />
    </section>
@endsection
