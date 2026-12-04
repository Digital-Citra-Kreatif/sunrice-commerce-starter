{{--
    The starter store header: an announcement bar, then a sticky bar with
    the menu button (small screens), the logo, the department menu with its
    mega panels, the product search and the account, wishlist, comparison and cart
    icons (partials.header-links).

    Admin setup it reads (all optional):
      - Global `site`: `name`, `logo` (image), `announcement` (text)
      - Menu `main`: departments; their children fill the mega panel
    The search goes to the product listing (?q=), with its filters.
--}}
@php
    $site = cms_global('site');
    $mainMenu = cms_menu('main');
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $home = url(\Sunrice\Cms\Support\Locales::prefix(app()->getLocale()) ?: '/');
    $products = \Sunrice\Cms\Models\Collection::query()->where('handle', (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'))->first();
    $searchUrl = $products?->listingUrl() ?? url('/products');
    $storeName = filled($site['name'] ?? null) ? (string) $site['name'] : commerce_store_name();
    $logo = $site['logo'] ?? null;
@endphp

@if (filled($site['announcement'] ?? null))
    <p class="commerce-announcement">{{ $site['announcement'] }}</p>
@endif

<header class="commerce-header" data-commerce-header>
    <div class="commerce-header__bar">
        <button class="commerce-header__icon commerce-header__menu-button" type="button" aria-controls="commerce-nav" aria-expanded="false" data-kain-nav-toggle>
            <x-starter::icon name="menu" />
            <span class="commerce-visually-hidden">{{ __('kain::theme.menu') }}</span>
        </button>

        <a class="commerce-header__logo" href="{{ $home }}" @if (cms_page()?->home) aria-current="page" @endif>
            @if (is_object($logo))
                <img src="{{ $logo->url() }}" alt="{{ $storeName }}" width="120" height="40">
            @else
                <span>{{ $storeName }}</span>
            @endif
        </a>

        <nav class="commerce-nav" id="commerce-nav" aria-label="{{ __('kain::theme.main_menu') }}" data-kain-nav>
            <div class="commerce-nav__head">
                <span class="commerce-nav__title">{{ __('kain::theme.menu') }}</span>
                <button class="commerce-header__icon" type="button" data-kain-nav-close>
                    <x-starter::icon name="close" />
                    <span class="commerce-visually-hidden">{{ __('commerce::storefront.cart.close') }}</span>
                </button>
            </div>
            @if (commerce_feature('compare') && \Illuminate\Support\Facades\Route::has('commerce.compare'))
                <div class="commerce-nav__item commerce-nav__compare">
                    <a class="commerce-nav__link" href="{{ commerce_url('commerce.compare') }}">{{ __('commerce::storefront.compare.title') }}</a>
                </div>
            @endif
            @if ($mainMenu !== [])
                <ul class="commerce-nav__list">
                    @foreach ($mainMenu as $item)
                        <li @class(['commerce-nav__item', 'commerce-nav__item--parent' => $item['children'] !== [], 'is-active' => $item['active_trail']])>
                            <a class="commerce-nav__link" href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['new_tab']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                            @if ($item['children'] !== [])
                                <div class="commerce-nav__panel">
                                    <ul class="commerce-nav__sublist">
                                        @foreach ($item['children'] as $child)
                                            <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif @if ($child['new_tab']) target="_blank" rel="noopener" @endif>{{ $child['label'] }}</a></li>
                                        @endforeach
                                        <li class="commerce-nav__all"><a href="{{ $item['url'] }}">{{ __('kain::theme.view_all_in', ['name' => $item['label']]) }}</a></li>
                                    </ul>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            @include('cms.partials.store-languages')
        </nav>

        <form class="commerce-header__search" method="GET" action="{{ $searchUrl }}" role="search" data-commerce-product-search="{{ commerce_url('commerce.api.product-search.count') }}">
            <label class="commerce-visually-hidden" for="commerce-header-q">{{ __('commerce::storefront.listing.search') }}</label>
            <input id="commerce-header-q" type="search" name="q" value="{{ request()->url() === $searchUrl ? request('q') : '' }}"
                placeholder="{{ __('kain::theme.search_placeholder') }}" autocomplete="off" maxlength="100">
            <button type="submit" class="commerce-header__search-button">
                <x-starter::icon name="search" />
                <span class="commerce-visually-hidden">{{ __('kain::theme.search') }}</span>
            </button>
            @include($L::view('partials.product-search-feedback'))
        </form>

        @include($L::view('partials.header-links'))
    </div>
</header>
