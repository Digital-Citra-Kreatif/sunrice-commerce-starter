@php
    use Sunrice\Commerce\Cart\CartView;
    use Sunrice\Commerce\Facades\Commerce;
    use Sunrice\Commerce\Storefront\Layout;

    $home = url('/');
    $cartEnabled = commerce_feature('cart');
    $cart = $cartEnabled ? Commerce::cart() : null;
    $count = $cart === null || $cart->items()->doesntExist() ? 0 : CartView::for($cart)->count();
    $destinations = [
        ['home', 'Beranda', $home, $page?->home || url()->current() === $home],
        ['collection', 'Koleksi', $catalog, $catalogArea || url()->current() === $catalog],
    ];
    if ($cartEnabled) {
        $destinations[] = ['bag', 'Keranjang', commerce_url('commerce.cart'), request()->routeIs('commerce.cart', 'commerce.cart.locale')];
    }
    $destinations[] = ['user', 'Akun', $account, $accountArea];
@endphp
<nav class="sela-dock" aria-label="Navigasi belanja">
    @foreach ($destinations as [$icon, $label, $href, $current])
        <a href="{{ $href }}" @if ($current) aria-current="{{ url()->current() === $href ? 'page' : 'location' }}" @endif>
            <span>{{ $label }}</span>
            <span class="sela-dock__icon">
                @if ($icon === 'home' || $icon === 'collection')
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        @if ($icon === 'home')
                            <path d="m3 10 9-7 9 7v10H3zM9 20v-6h6v6"/>
                        @else
                            <path d="M4 5h16v5H4zM4 14h7v5H4zM15 14h5v5h-5z"/>
                        @endif
                    </svg>
                @else
                    @include(Layout::view('partials.icon'), ['name' => $icon])
                @endif
                @if ($icon === 'bag')
                    <span class="sela-dock__count" data-commerce-cart-count @if ($count === 0) hidden @endif>{{ $count }}</span>
                @endif
            </span>
        </a>
    @endforeach
</nav>
