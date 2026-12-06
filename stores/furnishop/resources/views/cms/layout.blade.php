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
    {{-- Self-hosted (public/fonts, see its README): no Google Fonts round trip before the first paint. The faces
         are declared in furnishop.css (not an inline <style>: ~0.5 KB less HTML on every page), whose font URLs
         carry each file's content hash (bin/stamp-font-versions.mjs at build); the preloads use the same ?v=,
         so they're reused and a regenerated icon subset is never served from a month-old browser cache. --}}
    @php
        $fsFont = fn (string $file): string => asset('vendor/furnishop/fonts/'.$file).'?v='.substr((string) (@md5_file(public_path('vendor/furnishop/fonts/'.$file)) ?: '1'), 0, 10);
    @endphp
    <link rel="preload" href="{{ $fsFont('inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ $fsFont('material-symbols-outlined.woff2') }}" as="font" type="font/woff2" crossorigin>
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
