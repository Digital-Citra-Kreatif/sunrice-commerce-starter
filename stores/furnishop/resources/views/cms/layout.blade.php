{{--
    The Furnishop layout: every page of the site, the CMS's and the store's.
    Served as `cms.layout`, the site layout the CMS's templates extend and
    Commerce's and Account's default layout name, when
    FURNISHOP_STOREFRONT=true. An app view at resources/views/cms/layout.blade.php
    still wins.

    Child templates fill @section('content') and may pass `seoTitle`. The
    header and footer are <x-furnishop::site-header /> and
    <x-furnishop::site-footer />.

    Styles and scripts: Commerce's commerce.css and commerce.js
    (partials.assets), then public/vendor/furnishop/furnishop.css (built
    with Tailwind from resources/css/furnishop.css: `npm run build:furnishop`)
    and furnishop.js (search drawer, card swatches, catalog toolbar). Inter
    and Material Symbols are self-hosted in public/fonts.
--}}
@extends('starter::shell', [
    'seoTitle' => $seoTitle ?? null,
    'viewport' => 'width=device-width, initial-scale=1, viewport-fit=cover',
    'skipLabel' => __('furnishop::theme.skip'),
    'bodyClasses' => array_merge(commerce_body_classes(), cms_page()?->home ? ['fs-is-home'] : []),
])

@section('starter.fonts')
    {{-- The phone's browser bar matches the page (it was picking up a pink tint). --}}
    <meta name="theme-color" content="#ffffff">
    {{-- Self-hosted (public/fonts, see its README): no Google Fonts round trip before the first paint.
         ?v= is the file's mtime, so a regenerated icon subset is not served from a month-old browser cache. --}}
    @php
        $fsFont = fn (string $file): string => asset('vendor/furnishop/fonts/'.$file).'?v='.(@filemtime(public_path('vendor/furnishop/fonts/'.$file)) ?: '1');
    @endphp
    <link rel="preload" href="{{ $fsFont('inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ $fsFont('material-symbols-outlined.woff2') }}" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: 'Inter'; font-style: normal; font-weight: 400 700; font-display: swap; src: url('{{ $fsFont('inter-latin.woff2') }}') format('woff2'); unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD; }
        @font-face { font-family: 'Inter'; font-style: normal; font-weight: 400 700; font-display: swap; src: url('{{ $fsFont('inter-latin-ext.woff2') }}') format('woff2'); unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C4, U+2113, U+2C60-2C7F, U+A720-A7FF; }
        @font-face { font-family: 'Material Symbols Outlined'; font-style: normal; font-weight: 100 700; font-display: block; src: url('{{ $fsFont('material-symbols-outlined.woff2') }}') format('woff2'); }
        .material-symbols-outlined { font-family: 'Material Symbols Outlined'; font-weight: normal; font-style: normal; font-size: 24px; letter-spacing: normal; text-transform: none; word-wrap: normal; -webkit-font-feature-settings: 'liga'; font-feature-settings: 'liga'; -webkit-font-smoothing: antialiased; display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }
    </style>
@endsection

@section('starter.head')
    @if (is_file($furnishopCss = public_path('vendor/furnishop/furnishop.css')))
        <link rel="stylesheet" href="{{ asset('vendor/furnishop/furnishop.css') }}?v={{ filemtime($furnishopCss) }}">
    @endif
    @if (is_file($furnishopJs = public_path('vendor/furnishop/furnishop.js')))
        <script src="{{ asset('vendor/furnishop/furnishop.js') }}?v={{ filemtime($furnishopJs) }}" defer></script>
    @endif
@endsection

@section('starter.header')
    <x-furnishop::site-header />
@endsection

@section('starter.main')
    @yield('content')
@endsection

@section('starter.footer')
    <x-furnishop::site-footer />
@endsection
