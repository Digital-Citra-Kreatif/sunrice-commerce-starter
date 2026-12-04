{{--
    Plinth editorial page heading — eyebrow, large title (with optional muted
    second line) and an aside slot (e.g. result count).
    Usage:
        <x-furnishop::page-head eyebrow="Catalog">
            <x-slot:title>All Furniture — <span class="plinth-page-title__muted">Edition</span></x-slot:title>
            <x-slot:aside><span>6 pieces</span></x-slot:aside>
        </x-furnishop::page-head>
--}}
@props(['eyebrow' => null, 'page' => null])

@php($copy = $page === null ? [] : (cms_global('storefront_pages')[$page] ?? []))

<header class="plinth-page-head">
    <div class="plinth-page-head__main">
        @if ($eyebrow !== null)
            <div class="plinth-eyebrow">{{ $eyebrow }}</div>
        @endif
        <h1 class="plinth-page-title">
            @if (filled($copy['heading'] ?? null))
                {{ $copy['heading'] }}
            @elseif (isset($title))
                {!! $title !!}
            @else
                {{ $slot }}
            @endif
        </h1>
        @if (filled($copy['intro'] ?? null))
            <p class="plinth-page-head__intro">{{ $copy['intro'] }}</p>
        @endif
    </div>
    @isset($aside)
        <div class="plinth-page-head__aside">{{ $aside }}</div>
    @endisset
</header>
