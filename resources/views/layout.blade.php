@php
    use Sunrice\Account\Facades\Account;
    use Sunrice\Account\Routing\AccountRoutes;
    use Sunrice\Cms\Site\Page;
    use Sunrice\Commerce\Storefront\Layout;
    use Sela\Storefront\CatalogLink;

    $storeName = config('sela.name');
    $catalog = CatalogLink::url();
    $account = Account::user()
        ? AccountRoutes::url('sunrice.account.overview')
        : Account::signInUrl(portal: is_array(config('sunrice-account.portals.store')) ? 'store' : null);
    $editorial = config('sela.demo') ? ['Kisah' => '/kisah', 'Jurnal' => '/jurnal', 'Ruang Sela' => '/toko'] : [];
    $links = ['Koleksi' => $catalog] + array_map(fn (string $path) => url($path), config('sela.editorial_links') + $editorial);
    $page = cms_page();
    $productCollection = in_array($page?->collection?->handle, config('commerce.catalog.collections', ['products']), true);
    $productPage = $productCollection && $page?->type === Page::ENTRY;
    $taxonomyHandle = $page?->taxonomy?->handle ?? $page?->term?->term?->taxonomy?->handle;
    $catalogArea = $productCollection || ($taxonomyHandle !== null && in_array($taxonomyHandle, [
        config('commerce.catalog.category_taxonomy'), config('commerce.catalog.brand_taxonomy'), config('commerce.catalog.tag_taxonomy'),
    ], true));
    $accountArea = request()->routeIs('sunrice.account.*', 'commerce.account.*');
    $showDemoMail = config('sela.demo') && $accountArea && (
        request()->routeIs('sunrice.account.verification.notice*', 'sunrice.account.password.request*')
        || in_array(session('account.status'), [__('account::auth.register.check_email'), __('account::auth.verify.sent'), __('account::auth.reset.sent')], true)
    );
    $hasDock = ! $productPage
        && ! request()->routeIs('commerce.checkout*', 'commerce.order*', 'commerce.confirm-payment*', 'commerce.quote*')
        && (! $accountArea || Account::user() !== null);
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ cms_dir() }}" class="commerce-site sela-site">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <script nonce="{{ cms_nonce() }}">document.documentElement.classList.add('js');</script>
    <x-sunrice-cms::seo :default-title="$seoTitle ?? $storeName" :noindex="(bool) (request()->attributes->get('commerce.noindex') || request()->attributes->get('sunrice.account.noindex'))" />
    @include(Layout::view('partials.assets'))
    @stack('head')
    <link rel="stylesheet" href="{{ asset('vendor/sela/storefront.css') }}">
    <x-commerce::slot name="head" />
    <x-sunrice-cms::code place="head" />
</head>
<body @bodyClass([...commerce_body_classes(), ...($hasDock ? ['sela-has-dock'] : []), ...($productPage ? ['sela-product-page'] : [])])>
    <x-sunrice-cms::code place="body-start" />
    <a class="commerce-skip" href="#content">Lewati ke isi</a>
    <header class="sela-header">
        <div class="sela-top">Rajut ringan dari Bandung @if (config('sela.demo'))<span aria-hidden="true">/</span> Toko demo @endif</div>
        <div class="sela-header__inner">
            <details class="sela-menu">
                <summary aria-label="Menu">@include(Layout::view('partials.icon'), ['name' => 'menu'])</summary>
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
                <a href="{{ $catalog }}#commerce-shop-q" aria-label="Cari produk">@include(Layout::view('partials.icon'), ['name' => 'search'])</a>
                @if (commerce_feature('wishlist'))
                    <a class="sela-actions__wishlist" href="{{ commerce_url('commerce.wishlist') }}" aria-label="Favorit">@include(Layout::view('partials.icon'), ['name' => 'heart'])</a>
                @endif
                <a class="sela-actions__dock-link" href="{{ $account }}" aria-label="Akun">@include(Layout::view('partials.icon'), ['name' => 'user'])</a>
                @if (commerce_feature('cart'))
                    <a class="sela-actions__dock-link" href="{{ commerce_url('commerce.cart') }}" aria-label="Keranjang">@include(Layout::view('partials.icon'), ['name' => 'bag'])</a>
                @endif
            </nav>
        </div>
    </header>
    @if ($hasDock)
        @include('sela::shopping-navigation')
    @endif
    <main class="commerce-main commerce sela-main" id="content" tabindex="-1">
        @if ($productPage)
            @include('sela::product-navigation')
        @endif
        @yield('content')
        @if ($showDemoMail)
            <p class="sela-auth-note">Toko demo. Lihat tautan di log email.</p>
        @endif
    </main>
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
    @stack('scripts')
    @if ($productPage && is_file($productScript = public_path('vendor/sela/product.js')))
        <script src="{{ asset('vendor/sela/product.js') }}?v={{ filemtime($productScript) }}" defer></script>
    @endif
    <x-sunrice-cms::code place="body-end" />
</body>
</html>
