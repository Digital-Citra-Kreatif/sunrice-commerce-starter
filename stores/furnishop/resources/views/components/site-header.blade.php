{{--
    FLINTH site header — sticky bone bar with backdrop blur, serif wordmark
    centered, left nav, icon actions (search / wishlist / account / bag pill).
    Keeps all commerce hooks (data-commerce-*, data-fs-*) for the JS bundles.
    Used by cms.layout via <x-furnishop::site-header />.
--}}
@php
    $site = cms_global('site');
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $home = url(\Sunrice\Cms\Support\Locales::prefix(app()->getLocale()) ?: '/');
    $productsCollection = \Sunrice\Cms\Models\Collection::query()
        ->where('handle', (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'))
        ->first();
    $searchUrl = $productsCollection?->listingUrl() ?? url('/products');
    $siteSearchUrl = url(\Sunrice\Cms\Support\Locales::prefix(app()->getLocale()).'/search');
    $storeName = filled($site['name'] ?? null) ? (string) $site['name'] : 'Furnishop';
    $storeLogo = $site['logo'] ?? null;
    $currentCart = commerce_feature('cart') ? app(\Sunrice\Commerce\Cart\CartManager::class)->current() : null;
    $cartCount = $currentCart === null || $currentCart->items()->doesntExist() ? 0 : \Sunrice\Commerce\Cart\CartView::for($currentCart)->count();
    $catalogPath = trim((string) parse_url($searchUrl, PHP_URL_PATH), '/');
    $isProducts = request()->is($catalogPath, $catalogPath.'/*');
    $isCart = request()->routeIs('commerce.cart', 'commerce.cart.*');
    $isWishlist = request()->routeIs('commerce.wishlist', 'commerce.wishlist.*');
    $isAccount = request()->routeIs('sunrice.account.*', 'commerce.account.*');
    $hasWishlist = commerce_feature('wishlist') && \Illuminate\Support\Facades\Route::has('commerce.wishlist');
    $isCheckout = request()->routeIs('commerce.checkout', 'commerce.checkout.*');
    // Cart and checkout get a distraction-free header (like Shopify's checkout): a way back to the
    // shop, the logo and, at checkout, a secure note. No announcement, menu, search, icons or bottom bar.
    $minimal = $isCart || $isCheckout;
@endphp

@if ($minimal)
<header class="fs-header fs-header--minimal commerce-header sticky top-0 z-40 w-full border-b border-outline-variant/70 bg-bone-surface/95 backdrop-blur-md" data-commerce-header>
    <div class="fs-header__bar fs-header__bar--minimal">
        <a class="fs-header__back" href="{{ $isCheckout && \Illuminate\Support\Facades\Route::has('commerce.cart') ? commerce_url('commerce.cart') : $searchUrl }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5m0 0 6 6m-6-6 6-6"/></svg>
            <span>{{ $isCheckout ? __('furnishop::theme.back_to_cart') : __('furnishop::theme.continue_shopping') }}</span>
        </a>
        <a class="fs-logo justify-self-center font-serif text-[22px] md:text-[24px] font-semibold tracking-[-0.02em] text-obsidian-ink" href="{{ $home }}" aria-label="{{ $storeName }} Home">
            @if ($storeLogo instanceof \Sunrice\Admin\Media\Media)
                <img class="fs-logo__image" src="{{ $storeLogo->url() }}" alt="" width="120" height="40">
            @else
                {{ $storeName }}
            @endif
        </a>
        <p class="fs-header__secure">
            @if ($isCheckout)
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <span>{{ __('furnishop::theme.secure_checkout') }}</span>
            @endif
        </p>
    </div>
</header>
@else

@if (! $minimal && filled($site['announcement'] ?? null))
    <p class="fs-announcement">{{ app(\Furnishop\Storefront\FreeDelivery::class)->fill($site['announcement']) }}</p>
@endif

<header class="fs-header commerce-header sticky top-0 z-40 w-full border-b border-outline-variant/70 bg-bone-surface/95 backdrop-blur-md" data-commerce-header>
    <div class="fs-header__bar grid w-full max-w-[1360px] mx-auto px-5 sm:px-8 lg:px-12 h-16 md:h-[72px] grid-cols-3 items-center">
        {{-- Left: Commerce's mega menu (the main menu with category photos; a drawer on phones). "Shop all" comes first (Furnishop\Storefront\StarterServiceProvider). --}}
        <div class="fs-header__left flex items-center gap-6">
            <x-commerce::mega-menu source="menu" menu="main" :depth="2" :images="true" :columns="3" class="fs-mega" id="fs-mega" :label="__('furnishop::theme.main_menu')" />
        </div>

        {{-- Centered wordmark --}}
        <a class="fs-logo justify-self-center font-serif text-[22px] md:text-[24px] font-semibold tracking-[-0.02em] text-obsidian-ink" href="{{ $home }}" aria-label="{{ $storeName }} Home" @if (cms_page()?->home) aria-current="page" @endif>
            @if ($storeLogo instanceof \Sunrice\Admin\Media\Media)
                <img class="fs-logo__image" src="{{ $storeLogo->url() }}" alt="" width="120" height="40">
            @else
                {{ $storeName }}
            @endif
        </a>

        {{-- Right icon actions --}}
        <div class="fs-header__right flex items-center justify-end gap-2 sm:gap-3">
            <a href="{{ $siteSearchUrl }}" class="fs-icon-btn" data-fs-search-toggle aria-expanded="false" aria-controls="fs-header-search" aria-label="{{ __('commerce::storefront.theme.search') }}">
                <span class="material-symbols-outlined text-[20px]">search</span>
            </a>

            @if ($hasWishlist)
                <a class="fs-icon-btn fs-desktop-only" href="{{ commerce_url('commerce.wishlist') }}" aria-label="{{ __('commerce::storefront.wishlist.title') }}">
                    <span class="material-symbols-outlined text-[20px]">favorite</span>
                </a>
            @endif

            @if (commerce_feature('accounts'))
                <a class="fs-icon-btn fs-desktop-only" href="{{ commerce_customer() ? \Sunrice\Account\Facades\Account::url('sunrice.account.dashboard') : \Sunrice\Account\Facades\Account::signInUrl(portal: \Sunrice\Commerce\Storefront\StoreAccount::portal()) }}" aria-label="{{ commerce_customer() ? __('commerce::account.overview.title') : __('commerce::account.login.title') }}">
                    <span class="material-symbols-outlined text-[20px]">person</span>
                </a>
            @endif

            {{-- Commerce's bag link and cart drawer (server-rendered lines, voucher totals, free-shipping progress). --}}
            <span class="fs-header__bag fs-desktop-only"><x-commerce::mini-cart /></span>
        </div>
    </div>

    <div class="fs-search-drawer" id="fs-header-search" data-fs-search-drawer hidden>
        <form class="fs-search-drawer__form" method="GET" action="{{ $searchUrl }}" role="search" data-commerce-product-search="{{ commerce_url('commerce.api.product-search.count') }}">
            <label class="commerce-visually-hidden" for="commerce-header-q">{{ __('commerce::storefront.listing.search') }}</label>
            <input id="commerce-header-q" type="search" name="q" value="{{ request()->url() === $searchUrl && is_string(request('q')) ? request('q') : '' }}" placeholder="{{ __('furnishop::theme.search_placeholder') }}" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" maxlength="100">
            <button type="submit" class="commerce-button commerce-button--primary">{{ __('commerce::storefront.theme.search') }}</button>
            @include($L::view('partials.product-search-feedback'))
        </form>
        {{-- Popular searches: one tap to a result list (the store's words, furnishop::theme.popular_search_terms). --}}
        @if (is_array($popular = __('furnishop::theme.popular_search_terms')) && $popular !== [])
            <nav class="fs-search-drawer__popular" aria-label="{{ __('furnishop::theme.popular_searches') }}">
                <span class="fs-search-drawer__popular-label">{{ __('furnishop::theme.popular_searches') }}</span>
                <ul class="fs-search-drawer__chips">
                    @foreach ($popular as $term)
                        <li><a class="fs-search-drawer__chip" href="{{ $searchUrl.'?'.http_build_query(['q' => $term]) }}">{{ $term }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
        <p class="fs-search-drawer__hint"><a href="{{ $siteSearchUrl }}">{{ __('Search all pages') }}</a></p>
    </div>
</header>

@endif

@unless ($minimal)
<nav aria-label="{{ __('Mobile navigation') }}" class="fs-mobile-bar">
    <a href="{{ $home }}" @class(['fs-mobile-bar__item', 'is-active' => cms_page()?->home]) @if (cms_page()?->home) aria-current="page" @endif>
        <span class="fs-mobile-bar__pill">
            <span class="material-symbols-outlined text-[20px]">home</span>
        </span>
        <span>Home</span>
    </a>
    <a href="{{ $searchUrl }}" @class(['fs-mobile-bar__item', 'is-active' => $isProducts]) @if ($isProducts) aria-current="{{ request()->url() === $searchUrl ? 'page' : 'location' }}" @endif>
        <span class="fs-mobile-bar__pill">
            <span class="material-symbols-outlined text-[20px]">grid_view</span>
        </span>
        <span>Shop</span>
    </a>
    @if ($hasWishlist)
        <a href="{{ commerce_url('commerce.wishlist') }}" @class(['fs-mobile-bar__item', 'is-active' => $isWishlist]) @if ($isWishlist) aria-current="page" @endif>
            <span class="fs-mobile-bar__pill">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">favorite</span>
            </span>
            <span>{{ __('Saved') }}</span>
        </a>
    @endif
    @if (commerce_feature('cart'))
        <a href="{{ commerce_url('commerce.cart') }}" @class(['fs-mobile-bar__item', 'is-active' => $isCart]) @if ($isCart) aria-current="page" @endif>
            <span class="fs-mobile-bar__pill">
                <span class="material-symbols-outlined text-[20px]">shopping_bag</span>
                <span class="fs-cart-count" data-commerce-cart-count @if ($cartCount === 0) hidden @endif>{{ $cartCount }}</span>
            </span>
            <span>Bag</span>
        </a>
    @endif
    @if (commerce_feature('accounts'))
        <a href="{{ commerce_customer() ? \Sunrice\Account\Facades\Account::url('sunrice.account.dashboard') : \Sunrice\Account\Facades\Account::signInUrl(portal: \Sunrice\Commerce\Storefront\StoreAccount::portal()) }}" @class(['fs-mobile-bar__item', 'is-active' => $isAccount]) @if ($isAccount) aria-current="location" @endif>
            <span class="fs-mobile-bar__pill">
                <span class="material-symbols-outlined text-[20px]">person</span>
            </span>
            <span>Account</span>
        </a>
    @endif
</nav>
@endunless
