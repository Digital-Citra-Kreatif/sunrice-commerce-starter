{{--
    Homepage: hero, service facts, shop by room, best sellers, materials,
    workshop and showroom. Rooms come from the top-level product categories,
    products from the featured flag, and contact details from store settings.
--}}
@extends('cms.layout')

@php
    $values = commerce_values($entry);
    $heroTitle = filled($values['hero_title'] ?? null) ? $values['hero_title'] : 'Solid teak furniture, made in Java.';
    $heroImage = $values['hero_image'] ?? null;
    $heroLink = trim((string) ($values['hero_link'] ?? ''));
    $heroLink = $heroLink !== '' && \Sunrice\Cms\Support\SafeUrl::isSafe($heroLink) ? $heroLink : '#rooms';
    $heroSecondaryLink = trim((string) ($values['hero_secondary_link'] ?? ''));
    $heroSecondaryLink = $heroSecondaryLink !== '' && \Sunrice\Cms\Support\SafeUrl::isSafe($heroSecondaryLink) ? $heroSecondaryLink : null;
    $heroSecondaryButton = trim((string) ($values['hero_secondary_button'] ?? ''));
    $freeDelivery = app(\Furnishop\Storefront\FreeDelivery::class);
    // Hero photo: the CMS image (srcset of its 800/1600 copies and the 1920×1080 original), else the bundled
    // public/images/living-room (1920×1080 and an 800 copy, AVIF + WebP). It is the page's LCP: preloaded in <head>
    // with the same srcset/sizes, fetchpriority high, never lazy, width/height for no shift.
    $heroMedia = $heroImage instanceof \Sunrice\Admin\Media\Media ? $heroImage : null;
    $heroWidth = (int) ($heroMedia?->width ?: 1920);
    $heroHeight = (int) ($heroMedia?->height ?: 1080);
    $fsImage = fn (string $file): string => asset('vendor/furnishop/images/'.$file).'?v='.(@filemtime(public_path('vendor/furnishop/images/'.$file)) ?: '1');
    $heroAvifSet = $fsImage('living-room-800.avif').' 800w, '.$fsImage('living-room.avif').' 1920w';
    $heroWebpSet = $fsImage('living-room-800.webp').' 800w, '.$fsImage('living-room.webp').' 1920w';

    $structure = app(\Sunrice\Commerce\Catalog\StorefrontStructure::class);
    $catTax = $structure->taxonomy((string) config('commerce.catalog.category_taxonomy', 'product_categories'));
    $shop = $structure->collection((string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'));
    $shopUrl = $shop?->listingUrl() ?? url('/products');
    $localePrefix = \Sunrice\Cms\Support\Locales::prefix(app()->getLocale());

    $departments = $catTax === null ? collect() : \Sunrice\Cms\Models\Term::query()
        ->where('taxonomy_id', $catTax->id)
        ->whereNull('parent_id')
        ->with('translations')
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get()
        ->each(fn ($department) => $department->setRelation('taxonomy', $catTax));

    $featuredProducts = (new \Sunrice\Commerce\Catalog\ProductQuery())->featured(true)->get(4);
    if ($featuredProducts->isEmpty()) {
        $featuredProducts = (new \Sunrice\Commerce\Catalog\ProductQuery())->sort('newest')->get(4);
    }

    $store = app(\Sunrice\Commerce\Settings\StoreSettings::class)->section('general');
    $storeEmail = (string) ($store['email'] ?? '');
    $storePhone = (string) ($store['phone'] ?? '');
@endphp

@push('head')
    @if ($heroMedia !== null)
        <link rel="preload" as="image" href="{{ $heroMedia->url() }}" imagesrcset="{{ $heroMedia->srcset() }}" imagesizes="100vw" fetchpriority="high">
    @else
        <link rel="preload" as="image" type="image/avif" href="{{ $fsImage('living-room.avif') }}" imagesrcset="{{ $heroAvifSet }}" imagesizes="100vw" fetchpriority="high">
    @endif
@endpush

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))

    <section class="fs-home-hero relative w-full flex flex-col justify-end overflow-hidden bg-ink" aria-labelledby="fs-home-title">
        @if ($heroMedia !== null)
            <img
                src="{{ $heroMedia->url() }}"
                srcset="{{ $heroMedia->srcset() }}"
                sizes="100vw"
                alt="{{ $heroMedia->altIn() ?? '' }}"
                width="{{ $heroWidth }}" height="{{ $heroHeight }}" fetchpriority="high"
                class="fs-home-hero__image absolute inset-0 w-full h-full object-cover"
            >
        @else
            <picture>
                <source type="image/avif" srcset="{{ $heroAvifSet }}" sizes="100vw">
                <img
                    src="{{ $fsImage('living-room.webp') }}"
                    srcset="{{ $heroWebpSet }}"
                    sizes="100vw"
                    alt="Linen sofa on a teak frame and a travertine coffee table in a sunlit living room"
                    width="1920" height="1080" fetchpriority="high"
                    class="fs-home-hero__image absolute inset-0 w-full h-full object-cover"
                >
            </picture>
        @endif
        <div class="fs-home-hero__shade absolute inset-0" aria-hidden="true"></div>

        <div class="fs-home-hero__content relative z-10">
            @if (filled($values['hero_eyebrow'] ?? null))
                <p class="fs-home-hero__eyebrow">{{ $values['hero_eyebrow'] }}</p>
            @endif
            <h1 id="fs-home-title" class="fs-home-hero__title">{{ $heroTitle }}</h1>
            @if (filled($values['hero_text'] ?? null))
                <p class="fs-home-hero__text">{{ $freeDelivery->fill($values['hero_text']) }}</p>
            @endif
            <div class="fs-home-hero__actions">
                <a href="{{ $heroLink }}" class="fs-home-button fs-home-button--light">
                    {{ filled($values['hero_button'] ?? null) ? $values['hero_button'] : 'Shop all furniture' }}
                </a>
                @if ($heroSecondaryLink !== null && $heroSecondaryButton !== '')
                    <a href="{{ $heroSecondaryLink }}" class="fs-home-button fs-home-button--ghost">{{ $heroSecondaryButton }}</a>
                @endif
            </div>
        </div>
    </section>

    {{-- Service facts: icon + heading only. Icons are decorative (aria-hidden). --}}
    <ul class="fs-home-facts" aria-label="{{ __('furnishop::theme.facts_label') }}">
        @if (filled($freeDeliveryMinimum = $freeDelivery->formattedMinimum()))
            <li class="fs-home-facts__item">
                <svg class="fs-home-facts__icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.5 6.5h11v10h-11z"/><path d="M13.5 9.5h4l3 3.5v3.5h-7"/><circle cx="6.5" cy="17.5" r="1.75"/><circle cx="17" cy="17.5" r="1.75"/></svg>
                <span class="fs-home-facts__title">{{ __('furnishop::theme.facts_free_delivery', ['amount' => $freeDeliveryMinimum]) }}</span>
            </li>
        @endif
        <li class="fs-home-facts__item">
            <svg class="fs-home-facts__icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.5 12.5V7.6L12 3 3.5 7.6v8.8L12 21"/><path d="M3.5 7.6 12 12l8.5-4.4M12 12v9"/><circle cx="18" cy="18" r="3.5"/><path d="M18 16.5V18l1 .75"/></svg>
            <span class="fs-home-facts__title">{{ __('furnishop::theme.facts_ships') }}</span>
        </li>
        <li class="fs-home-facts__item">
            <svg class="fs-home-facts__icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
            <span class="fs-home-facts__title">{{ __('furnishop::theme.facts_returns') }}</span>
        </li>
        <li class="fs-home-facts__item">
            <svg class="fs-home-facts__icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3 4.5 6v5.5c0 4.5 3.2 8.2 7.5 9.5 4.3-1.3 7.5-5 7.5-9.5V6z"/><path d="m8.75 12 2.25 2.25 4.25-4.5"/></svg>
            <span class="fs-home-facts__title">{{ __('furnishop::theme.facts_warranty') }}</span>
        </li>
    </ul>

    <div class="fs-home">
        @if ($departments->isNotEmpty())
            <section id="rooms" class="fs-home-section" aria-labelledby="rooms-title">
                <div class="fs-home-section__head">
                    <h2 id="rooms-title">Shop by room</h2>
                    <a href="{{ $shopUrl }}" class="fs-home-link">All furniture</a>
                </div>
                <div class="fs-home-rooms">
                    @foreach ($departments as $department)
                        @php
                            $departmentValues = commerce_values($department);
                            $departmentImage = $departmentValues['image'] ?? null;
                        @endphp
                        <a href="{{ $department->url() }}" class="fs-home-room">
                            @if ($departmentImage instanceof \Sunrice\Admin\Media\Media)
                                <img src="{{ $departmentImage->url() }}" srcset="{{ $departmentImage->srcset() }}" sizes="(min-width: 64rem) 25vw, 50vw" alt="" loading="lazy" width="1376" height="768">
                            @endif
                            <span class="fs-home-room__label">
                                <span class="fs-home-room__title">{{ $department->title() }}</span>
                                @if (filled($departmentValues['description'] ?? null))
                                    <span class="fs-home-room__copy">{{ strip_tags((string) $departmentValues['description']) }}</span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($featuredProducts->isNotEmpty())
            <section id="best-sellers" class="fs-home-section" aria-labelledby="best-sellers-title">
                <div class="fs-home-section__head">
                    <h2 id="best-sellers-title">Best sellers</h2>
                    <a href="{{ $shopUrl }}" class="fs-home-link">Shop all furniture</a>
                </div>
                <div class="fs-home-products">
                    @foreach ($featuredProducts as $productEntry)
                        <x-furnishop::product-card :entry="$productEntry" />
                    @endforeach
                </div>
            </section>
        @endif

        @if (filled($values['body'] ?? null))
            <div class="commerce-prose fs-editorial-prose">{!! app(\Furnishop\Storefront\FreeDelivery::class)->fill($values['body']) !!}</div>
        @endif

        @if ($values['use_custom_sections'] ?? false)
            @include('cms.partials.editorial-sections', ['sections' => $values['editorial_sections'] ?? []])
        @else
            <section class="fs-home-split" aria-labelledby="materials-title">
                <img src="{{ asset('vendor/furnishop/images/materials.webp') }}" srcset="{{ asset('vendor/furnishop/images/materials-800.webp') }} 800w, {{ asset('vendor/furnishop/images/materials.webp') }} 1376w" sizes="(min-width: 64rem) 58vw, 100vw" alt="Teak, linen, bouclé and travertine samples on a workbench" loading="lazy" width="1376" height="768">
                <div class="fs-home-split__text">
                    <h2 id="materials-title">Teak, linen, bouclé and travertine</h2>
                    <p>We use four materials and know them well. Solid SVLK-certified teak, kiln-dried for humid rooms. Prewashed linen covers that zip off for washing. Wool bouclé rated for daily family use. Travertine honed and sealed by Studio Batu in Yogyakarta.</p>
                    <p>We post up to five fabric and wood samples free anywhere in Indonesia.</p>
                    <div class="fs-home-split__actions">
                        <a href="{{ url($localePrefix.'/showroom') }}#contact" class="fs-home-button">Request free samples</a>
                        <a href="{{ url($localePrefix.'/materials-craft') }}" class="fs-home-link">About our materials</a>
                    </div>
                </div>
            </section>

            <section class="fs-home-split fs-home-split--reverse" aria-labelledby="workshop-title">
                <img src="{{ asset('vendor/furnishop/images/workshop.webp') }}" srcset="{{ asset('vendor/furnishop/images/workshop-800.webp') }} 800w, {{ asset('vendor/furnishop/images/workshop.webp') }} 1376w" sizes="(min-width: 64rem) 58vw, 100vw" alt="A woodworker planing a teak board in our Jepara workshop" loading="lazy" width="1376" height="768">
                <div class="fs-home-split__text">
                    <h2 id="workshop-title">Made in our own workshop</h2>
                    <p>Twelve woodworkers in Jepara build every frame, table and cabinet we sell, with mortise-and-tenon and dovetail joints. Sofas and chairs are upholstered at our studio in Bandung, upstairs from the showroom.</p>
                    <p>Because we make it ourselves, we can tell you exactly what is inside each piece, and repair it if it ever needs it.</p>
                    <div class="fs-home-split__actions">
                        <a href="{{ url($localePrefix.'/about') }}" class="fs-home-link">About Furnishop</a>
                    </div>
                </div>
            </section>

            <section class="fs-home-visit" aria-labelledby="visit-title">
                <img src="{{ asset('vendor/furnishop/images/showroom.webp') }}" srcset="{{ asset('vendor/furnishop/images/showroom-800.webp') }} 800w, {{ asset('vendor/furnishop/images/showroom.webp') }} 1376w" sizes="(min-width: 64rem) 58vw, 100vw" alt="The Furnishop showroom in Dago, Bandung" loading="lazy" width="1376" height="768">
                <div class="fs-home-visit__text">
                    <h2 id="visit-title">Visit the showroom</h2>
                    <p>Every piece in the catalogue is on the floor at our showroom in Dago, Bandung, with fabric and wood samples to take home.</p>
                    <dl class="fs-home-visit__details">
                        <div><dt>Address</dt><dd>Jl. Ir. H. Juanda No. 108, Dago, Bandung 40135</dd></div>
                        <div><dt>Open</dt><dd>Daily, 09:00–19:00 WIB</dd></div>
                        @if ($storePhone !== '')
                            <div><dt>Phone and WhatsApp</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $storePhone) }}">{{ $storePhone }}</a></dd></div>
                        @endif
                        @if ($storeEmail !== '')
                            <div><dt>Email</dt><dd><a href="mailto:{{ $storeEmail }}">{{ $storeEmail }}</a></dd></div>
                        @endif
                    </dl>
                    <a href="{{ url($localePrefix.'/showroom') }}" class="fs-home-button">Plan your visit</a>
                </div>
            </section>
        @endif
    </div>
@endsection
