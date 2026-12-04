{{--
    The shared page shell every store layout extends:

        @extends('starter::shell', ['htmlClass' => 'sela-site', 'bodyClasses' => [...], 'seoTitle' => ...])

    It keeps the parts Commerce, Account and the CMS rely on in every
    layout: the `js` class, the CMS's SEO tags and site code, Commerce's
    asset include (commerce.css and commerce.js), the `head` and `scripts`
    stacks, Commerce's `head` slot, the skip link and `<main id="content">`.
    A store fills these sections, all optional:

      starter.fonts    before Commerce's stylesheet (font preconnects)
      starter.head     after the `head` stack (the store's stylesheet)
      starter.header   the site header
      starter.main     the page, usually @yield('content')
      starter.footer   the site footer
      starter.scripts  after the `scripts` stack

    and may pass `htmlClass`, `bodyClasses`, `mainClass`, `viewport`,
    `skipLabel` and `seoTitle`.
--}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ cms_dir() }}" class="{{ trim('commerce-site '.($htmlClass ?? '')) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="{{ $viewport ?? 'width=device-width, initial-scale=1' }}">
    <script nonce="{{ cms_nonce() }}">document.documentElement.classList.add('js');</script>
    <x-sunrice-cms::seo :default-title="$seoTitle ?? null" :noindex="(bool) (request()->attributes->get('commerce.noindex') || request()->attributes->get('sunrice.account.noindex'))" />
    @yield('starter.fonts')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    @stack('head')
    @if (is_file($starterTokens = public_path('vendor/sunrice-starter/tokens.css')))
        <link rel="stylesheet" href="{{ asset('vendor/sunrice-starter/tokens.css') }}?v={{ filemtime($starterTokens) }}">
    @endif
    @yield('starter.head')
    <x-commerce::slot name="head" />
    <x-sunrice-cms::code place="head" />
</head>
<body @bodyClass($bodyClasses ?? commerce_body_classes())>
    <x-sunrice-cms::code place="body-start" />
    <a class="commerce-skip" href="#content">{{ $skipLabel ?? 'Skip to content' }}</a>
    @yield('starter.header')
    <main id="content" class="{{ $mainClass ?? 'commerce-main commerce' }}" tabindex="-1">
        @yield('starter.main')
    </main>
    @yield('starter.footer')
    @stack('scripts')
    @yield('starter.scripts')
    <x-sunrice-cms::code place="body-end" />
</body>
</html>
