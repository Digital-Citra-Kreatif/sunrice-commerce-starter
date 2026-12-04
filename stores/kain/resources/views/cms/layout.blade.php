{{--
    The KAIN layout: every page of the site, the CMS's and the store's, in
    the same clean look. Served as `cms.layout`, the site layout the CMS's
    templates extend (@extends('cms.layout')) and Commerce's and Account's
    default layout (commerce.storefront.layout, sunrice-account.layout), when
    KAIN_STOREFRONT=true. An app view at resources/views/cms/layout.blade.php
    still wins.

    Child templates fill @section('content') and may pass `seoTitle`. It
    reads the page shown from cms_page() (null on the store's own pages),
    never from $entry or $term. The header and footer are partials:
    cms/partials/store-header and store-footer.

    Styles and scripts: Commerce's commerce.css and commerce.js
    (partials.assets), then public/vendor/kain/kain.css (the site shell:
    header, menu, footer, home, content and search pages) and kain.js (the
    menu drawer). KAIN_BOTTOM_NAV=true adds Commerce's mobile bottom
    navigation after the footer. The font is Plus Jakarta Sans from Google Fonts; delete
    the three <link>s below to use the system font, or change
    --commerce-font.
--}}
@extends('starter::shell', ['seoTitle' => $seoTitle ?? null, 'skipLabel' => __('kain::theme.skip')])

@section('starter.fonts')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
@endsection

@section('starter.head')
    @if (is_file($kainCss = public_path('vendor/kain/kain.css')))
        <link rel="stylesheet" href="{{ asset('vendor/kain/kain.css') }}?v={{ filemtime($kainCss) }}">
    @endif
@endsection

@section('starter.header')
    @include('cms.partials.store-header')
@endsection

@section('starter.main')
    @yield('content')
@endsection

@section('starter.footer')
    @include('cms.partials.store-footer')
    @if (config('kain.bottom_nav'))
        <x-commerce::bottom-nav />
    @endif
@endsection

@section('starter.scripts')
    @if (is_file($kainJs = public_path('vendor/kain/kain.js')))
        <script src="{{ asset('vendor/kain/kain.js') }}?v={{ filemtime($kainJs) }}" defer></script>
    @endif
@endsection
