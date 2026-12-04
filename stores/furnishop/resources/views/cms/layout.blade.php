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
    and Material Symbols load from Google Fonts.
--}}
@extends('starter::shell', [
    'seoTitle' => $seoTitle ?? null,
    'viewport' => 'width=device-width, initial-scale=1, viewport-fit=cover',
    'skipLabel' => __('furnishop::theme.skip'),
    'bodyClasses' => array_merge(commerce_body_classes(), cms_page()?->home ? ['fs-is-home'] : []),
])

@section('starter.fonts')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <style>.material-symbols-outlined { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }</style>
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
