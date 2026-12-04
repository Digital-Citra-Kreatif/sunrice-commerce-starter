{{--
    Page not found, in the starter layout: a search box and links back to
    the shop. Laravel renders resources/views/errors/404.blade.php for any
    404, the CMS's included (cms_page() is null here).
--}}
@extends('cms.layout', ['seoTitle' => __('furnishop::theme.not_found_title')])

@php
    $locale = app()->getLocale();
    $shop = \Sunrice\Cms\Models\Collection::query()->where('handle', (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'))->first();
    $shopUrl = $shop?->listingUrl($locale) ?? url('/products');
    $homeUrl = url(\Sunrice\Cms\Support\Locales::prefix($locale) ?: '/');
@endphp

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    <section class="fs-not-found">
        <div class="fs-not-found__code">404</div>
        <h1 class="fs-not-found__title">{{ __('furnishop::theme.not_found_title') }}</h1>
        <p class="fs-not-found__text">{{ __('furnishop::theme.not_found_text') }}</p>
        <form class="fs-search-bar fs-not-found__search" method="GET" action="{{ $shopUrl }}" role="search">
            <label class="commerce-visually-hidden" for="commerce-404-q">{{ __('commerce::storefront.listing.search') }}</label>
            <input id="commerce-404-q" type="search" name="q" placeholder="Search sofas, dining tables, teak chairs…" maxlength="100">
            <button type="submit" class="commerce-button commerce-button--primary">{{ __('commerce::storefront.theme.search') }}</button>
        </form>
        <div class="fs-not-found__actions">
            <a class="commerce-button commerce-button--secondary" href="{{ $homeUrl }}">{{ __('furnishop::theme.back_home') }}</a>
            <a class="commerce-button commerce-button--primary" href="{{ $shopUrl }}">{{ __('furnishop::theme.shop_now') }}</a>
        </div>
    </section>
@endsection
