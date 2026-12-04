@php
    use Sunrice\Account\Facades\Account;
    use Sunrice\Account\Routing\AccountRoutes;
    use Sunrice\Cms\Site\Page;
    use Sela\Storefront\CatalogLink;

    $storeName = config('sela.name');
    $catalog = CatalogLink::url();
    $account = AccountRoutes::url('sunrice.account.overview');
    $editorial = config('sela.demo') ? ['Kisah' => '/kisah', 'Jurnal' => '/jurnal', 'Ruang Sela' => '/toko'] : [];
    $links = ['Koleksi' => $catalog] + array_map(fn (string $path) => url($path), config('sela.editorial_links') + $editorial);
    $page = cms_page();
    $productCollection = in_array($page?->collection?->handle, config('commerce.catalog.collections', ['products']), true);
    $productPage = $productCollection && $page?->type === Page::ENTRY;
    $accountArea = request()->routeIs('sunrice.account.*', 'commerce.account.*');
    $showDemoMail = config('sela.demo') && $accountArea && (
        request()->routeIs('sunrice.account.verification.notice*', 'sunrice.account.password.request*')
        || in_array(session('account.status'), [__('account::auth.register.check_email'), __('account::auth.verify.sent'), __('account::auth.reset.sent')], true)
    );
    // Commerce's bottom navigation, left off the checkout and order pages and the sign-in pages.
    // On a product page Commerce swaps it for the buy bar, one sticky bar at a time. Koleksi is
    // the catalog link (sela.catalog_path); Commerce marks it current on the pages below it.
    $hasDock = ! request()->routeIs('commerce.checkout*', 'commerce.order*', 'commerce.confirm-payment*', 'commerce.quote*')
        && (! $accountArea || Account::user() !== null);
    $dockItems = ['home', ['key' => 'shop', 'label' => 'Koleksi', 'url' => $catalog, 'icon' => 'grid'], 'cart', 'account'];
@endphp
@extends('starter::shell', [
    'htmlClass' => 'sela-site',
    'viewport' => 'width=device-width, initial-scale=1, viewport-fit=cover',
    'seoTitle' => $seoTitle ?? $storeName,
    'bodyClasses' => [...commerce_body_classes(), ...($hasDock ? ['sela-has-dock'] : []), ...($productPage ? ['sela-product-page'] : [])],
    'mainClass' => 'commerce-main commerce sela-main',
    'skipLabel' => 'Lewati ke isi',
])

@section('starter.head')
    <link rel="stylesheet" href="{{ asset('vendor/sela/storefront.css') }}">
@endsection

@section('starter.header')
    <header class="sela-header">
        <div class="sela-top">Rajut ringan dari Bandung @if (config('sela.demo'))<span aria-hidden="true">/</span> Toko demo @endif</div>
        <div class="sela-header__inner">
            <details class="sela-menu">
                <summary aria-label="Menu"><x-starter::icon name="menu" /></summary>
                <nav aria-label="Menu utama">
                    @foreach ($links as $label => $href)
                        <a href="{{ $href }}">{{ $label }}</a>
                    @endforeach
                    @if (commerce_feature('wishlist'))<a href="{{ commerce_url('commerce.wishlist') }}">Favorit</a>@endif
                </nav>
            </details>
            <a class="sela-wordmark" href="{{ url('/') }}">{{ $storeName }}</a>
            <nav aria-label="Menu utama" class="sela-nav">
                @foreach ($links as $label => $href)
                    <a href="{{ $href }}" @if (url()->current() === $href) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <nav aria-label="Belanja dan akun" class="sela-actions">
                <a href="{{ $catalog }}#commerce-shop-q" aria-label="Cari produk"><x-starter::icon name="search" /></a>
                @if (commerce_feature('wishlist'))
                    <a class="sela-actions__wishlist" href="{{ commerce_url('commerce.wishlist') }}" aria-label="Favorit"><x-starter::icon name="heart" /></a>
                @endif
                <a class="sela-actions__dock-link" href="{{ $account }}" aria-label="Akun"><x-starter::icon name="user" /></a>
                @if (commerce_feature('cart'))
                    <a class="sela-actions__dock-link" href="{{ commerce_url('commerce.cart') }}" aria-label="Keranjang"><x-starter::icon name="bag" /></a>
                @endif
            </nav>
        </div>
    </header>
@endsection

@section('starter.main')
        @if ($productPage)
            @include('sela::product-navigation')
        @endif
        @yield('content')
        @if ($showDemoMail)
            <p class="sela-auth-note">Toko demo. Lihat tautan di log email.</p>
        @endif
@endsection

@section('starter.footer')
    <footer class="sela-footer">
        <div class="sela-footer__inner">
            <div><a href="{{ url('/') }}" class="sela-wordmark">{{ $storeName }}</a><p>Lapisan ringan untuk hari-hari di Indonesia.</p></div>
            <nav aria-label="Tentang Sela">
                @foreach ($links as $label => $href)
                    <a href="{{ $href }}">{{ $label }}</a>
                @endforeach
            </nav>
            <nav aria-label="Bantuan">
                @if (config('sela.demo'))
                    <a href="{{ url('/panduan') }}">Panduan ukuran</a>
                    <a href="{{ url('/bantuan') }}">Bantuan belanja</a>
                @endif
                @if (commerce_feature('accounts') && commerce_feature('orders'))
                    <a href="{{ commerce_url('commerce.account.orders') }}">Pesanan saya</a>
                @endif
            </nav>
        </div>
        <p class="sela-footer__note">© {{ now()->year }} {{ $storeName }} @if (config('sela.demo')) · Demo Sunrice Commerce @endif</p>
    </footer>
    @if ($hasDock)
        <x-commerce::bottom-nav :items="$dockItems" />
    @endif
@endsection

@section('starter.scripts')
    @if ($productPage && is_file($productScript = public_path('vendor/sela/product.js')))
        <script src="{{ asset('vendor/sela/product.js') }}?v={{ filemtime($productScript) }}" defer></script>
    @endif
@endsection
