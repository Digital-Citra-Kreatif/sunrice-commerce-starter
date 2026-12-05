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

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))

    <section class="fs-home-hero relative w-full flex flex-col justify-end overflow-hidden bg-ink" aria-labelledby="fs-home-title">
        <img
            src="{{ $heroImage instanceof \Sunrice\Admin\Media\Media ? $heroImage->url() : asset('vendor/furnishop/images/living-room.webp') }}"
            srcset="{{ $heroImage instanceof \Sunrice\Admin\Media\Media ? $heroImage->srcset() : asset('vendor/furnishop/images/living-room-800.webp').' 800w, '.asset('vendor/furnishop/images/living-room.webp').' 1376w' }}"
            sizes="100vw"
            alt="{{ $heroImage instanceof \Sunrice\Admin\Media\Media ? ($heroImage->altIn() ?? '') : 'Linen sofa and travertine coffee table in a sunlit living room' }}"
            width="1376" height="768" fetchpriority="high"
            class="absolute inset-0 w-full h-full object-cover"
        >
        <div class="fs-home-hero__shade absolute inset-0" aria-hidden="true"></div>

        <div class="fs-home-hero__content relative z-10">
            <h1 id="fs-home-title">{{ $heroTitle }}</h1>
            @if (filled($values['hero_text'] ?? null))
                <p>{{ app(\Furnishop\Storefront\FreeDelivery::class)->fill($values['hero_text']) }}</p>
            @endif
            <a href="{{ $heroLink }}" class="fs-home-button fs-home-button--light">
                {{ filled($values['hero_button'] ?? null) ? $values['hero_button'] : 'Shop all furniture' }}
            </a>
        </div>
    </section>

    <ul class="fs-home-facts" aria-label="Delivery, returns and warranty">
        @if (filled($freeDeliveryMinimum = app(\Furnishop\Storefront\FreeDelivery::class)->formattedMinimum()))
            <li><strong>Free delivery over {{ $freeDeliveryMinimum }}</strong><span>Two-person delivery and placement in Java and Bali</span></li>
        @endif
        <li><strong>Ships in 2–4 working days</strong><span>For in-stock pieces, from our Bandung warehouse</span></li>
        <li><strong>14-day returns</strong><span>On in-stock pieces, unused and in original condition</span></li>
        <li><strong>5-year frame warranty</strong><span>On every solid wood frame and joint</span></li>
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
