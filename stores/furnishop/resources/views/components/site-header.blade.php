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
    // Phone menu extras: the footer menu's pages that aren't shop, account or legal links (those are the
    // categories above, the bottom bar and the footer's legal row), grouped as in the footer; the store's
    // phone (Settings → Store) and WhatsApp number (Settings → Site); languages only with more than one.
    $localePrefix = \Sunrice\Cms\Support\Locales::prefix(app()->getLocale());
    $menuGroups = $minimal ? [] : collect(cms_menu('footer'))
        ->map(fn ($col) => [
            'label' => (string) ($col['label'] ?? ''),
            'links' => collect($col['children'] ?? [])->filter(function ($link) use ($localePrefix) {
                $path = trim((string) parse_url((string) ($link['url'] ?? ''), PHP_URL_PATH), '/');
                $path = $localePrefix !== '' ? preg_replace('#^'.preg_quote(trim($localePrefix, '/'), '#').'(/|$)#', '', $path) : $path;

                return filled($link['url'] ?? null) && preg_match('#^(products|account|cart|wishlist|compare|brands|search|privacy-policy|terms-and-conditions)(/|$)#', (string) $path) !== 1;
            })->values()->all(),
        ])
        ->filter(fn ($group) => $group['links'] !== [])->values()->all();
    $storePhone = (string) (app(\Sunrice\Commerce\Settings\StoreSettings::class)->section('general')['phone'] ?? '');
    $whatsappNumber = app(\Sunrice\Cms\Site\WhatsApp::class)->number();
    $hasLanguages = count(\Sunrice\Cms\Support\Locales::all()) > 1;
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
            {{-- Phones: the drawer opens on the wordmark (Furnishop's commerce.partials.mega-menu.menu adds the
                 `brand` slot) and ends with the footer menu's useful pages and the showroom's contact line. --}}
            <x-commerce::mega-menu source="menu" menu="main" :depth="2" :images="true" :columns="3" class="fs-mega" id="fs-mega" :label="__('furnishop::theme.menu')">
                <x-slot name="brand">
                    <a class="fs-mega__brand font-serif text-[22px] font-semibold tracking-[-0.02em] text-obsidian-ink" href="{{ $home }}" aria-label="{{ $storeName }} Home">
                        @if ($storeLogo instanceof \Sunrice\Admin\Media\Media)
                            <img class="fs-logo__image" src="{{ $storeLogo->url() }}" alt="" width="120" height="40">
                        @else
                            {{ $storeName }}
                        @endif
                    </a>
                </x-slot>
                @if ($menuGroups !== [] || $storePhone !== '' || $whatsappNumber !== null || $hasLanguages)
                    <x-slot name="after">
                        <div class="fs-mega__extra">
                            @if ($menuGroups !== [])
                                <nav class="fs-mega__more" aria-label="{{ __('furnishop::theme.footer_menu') }}">
                                    @foreach ($menuGroups as $group)
                                        <div class="fs-mega__group">
                                            <h2 class="fs-mega__group-title">{{ $group['label'] }}</h2>
                                            <ul class="fs-mega__group-links">
                                                @foreach ($group['links'] as $link)
                                                    <li><a href="{{ $link['url'] }}" @if ($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a></li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endforeach
                                </nav>
                            @endif
                            @if ($storePhone !== '' || $whatsappNumber !== null)
                                <div class="fs-mega__contact">
                                    <p class="fs-mega__contact-text">{{ __('furnishop::theme.showroom_hours') }}@if ($storePhone !== '')<br>{{ $storePhone }}@endif</p>
                                    <div class="fs-mega__contact-actions">
                                        @if ($storePhone !== '')
                                            <a class="fs-mega__contact-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $storePhone) }}" aria-label="{{ __('furnishop::theme.call_us') }} {{ $storePhone }}">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>
                                                <span>{{ __('furnishop::theme.call_us') }}</span>
                                            </a>
                                        @endif
                                        @if ($whatsappNumber !== null)
                                            <a class="fs-mega__contact-link" href="{{ \Sunrice\Cms\Site\WhatsApp::link($whatsappNumber) }}" target="_blank" rel="noopener">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 18.8z"/><path d="M9.5 9.5c.3 1.6 1.9 3.6 4 4.5l1.2-1.1 1.8.8c-.2 1-1 1.6-2 1.6-3 0-6.4-3.4-6.4-6.4 0-1 .6-1.8 1.6-2l.8 1.8z"/></svg>
                                                <span>WhatsApp</span>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            @if ($hasLanguages)
                                <x-sunrice-cms::language-switcher class="fs-mega__languages" />
                            @endif
                        </div>
                    </x-slot>
                @endif
            </x-commerce::mega-menu>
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
    {{-- WhatsApp (Settings → Site → WhatsApp). On a product page furnishop.js points it at the
         product-aware link (product, finish and quantity filled in). Saved items stay in the header
         on desktop and under Account → Wishlist. --}}
    @if ($whatsappNumber !== null)
        <a href="{{ \Sunrice\Cms\Site\WhatsApp::link($whatsappNumber) }}" class="fs-mobile-bar__item fs-mobile-bar__item--whatsapp" target="_blank" rel="noopener" data-fs-bar-whatsapp>
            <span class="fs-mobile-bar__pill">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21c5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2Zm0 18.15a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.23 8.23 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24 4.54 0 8.24 3.7 8.24 8.24 0 4.55-3.7 8.24-8.25 8.24Zm4.52-6.16c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.38-1.72-.15-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.13-.15.17-.25.25-.42.08-.17.04-.31-.02-.43-.06-.13-.56-1.35-.76-1.85-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.14-1.18-.06-.1-.22-.16-.47-.29Z"/></svg>
            </span>
            <span>WhatsApp</span>
        </a>
    @endif
</nav>
@endunless
