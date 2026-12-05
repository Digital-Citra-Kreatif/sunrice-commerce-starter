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
    navigation after the footer. The font is Plus Jakarta Sans, self-hosted
    in public/fonts (see its README); delete the starter.fonts section below
    to use the system font, or change --commerce-font.
--}}
@extends('starter::shell', ['seoTitle' => $seoTitle ?? null, 'skipLabel' => __('kain::theme.skip')])

@section('starter.fonts')
    {{-- Self-hosted (public/fonts, see its README): no Google Fonts round trip before the first paint.
         One variable file per subset covers weights 400–800. ?v= is the file's mtime, so a replaced
         file is not served from a month-old browser cache. --}}
    @php
        $kainFont = fn (string $file): string => asset('vendor/kain/fonts/'.$file).'?v='.(@filemtime(public_path('vendor/kain/fonts/'.$file)) ?: '1');
    @endphp
    <link rel="preload" href="{{ $kainFont('plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: 'Plus Jakarta Sans'; font-style: normal; font-weight: 400 800; font-display: swap; src: url('{{ $kainFont('plus-jakarta-sans-latin.woff2') }}') format('woff2'); unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD; }
        @font-face { font-family: 'Plus Jakarta Sans'; font-style: normal; font-weight: 400 800; font-display: swap; src: url('{{ $kainFont('plus-jakarta-sans-latin-ext.woff2') }}') format('woff2'); unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C4, U+2113, U+2C60-2C7F, U+A720-A7FF; }
    </style>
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
