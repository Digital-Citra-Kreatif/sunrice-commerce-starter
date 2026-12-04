{{--
    A content page of the `pages` collection (About, Materials, Showroom,
    Care and the policy pages). Fields: `intro` (textarea), `image`
    (media), `body` (rich text). $entry (an EntryTranslation), $values,
    $collection, $locale.
--}}
@extends('cms.layout')

@php
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $slug = (string) $entry->slug;
    $localePrefix = \Sunrice\Cms\Support\Locales::prefix(app()->getLocale());
    $homeUrl = url($localePrefix ?: '/');
    $shopCollection = \Sunrice\Cms\Models\Collection::query()
        ->where('handle', (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'))
        ->first();
    $shopUrl = $shopCollection?->listingUrl() ?? url('/products');
    $isPolicy = in_array($slug, ['shipping-policy', 'returns-and-refunds', 'terms-and-conditions', 'privacy-policy'], true);
    $eyebrow = $isPolicy || $slug === 'care-warranty' ? 'Help' : 'Furnishop';
    $image = $values['image'] ?? null;
    $customSections = (bool) ($values['use_custom_sections'] ?? false);

    $store = app(\Sunrice\Commerce\Settings\StoreSettings::class)->section('general');
    $storeEmail = (string) ($store['email'] ?? '');
    $storePhone = (string) ($store['phone'] ?? '');

    $finishes = collect();
    if ($slug === 'materials-craft' && ! $customSections) {
        $finishTaxonomy = \Sunrice\Cms\Models\Taxonomy::query()->where('handle', 'colors')->first();
        $finishes = $finishTaxonomy === null ? collect() : \Sunrice\Cms\Models\Term::query()
            ->where('taxonomy_id', $finishTaxonomy->id)
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->each(fn ($term) => $term->setRelation('taxonomy', $finishTaxonomy));
    }
@endphp

@section('content')
    @include($L::view('partials.assets'))
    <article class="commerce-page fs-editorial-page"{!! cms_page()?->langAttribute() !!}>
        <header class="fs-editorial-head">
            <nav class="fs-eyebrow" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ $homeUrl }}" class="fs-editorial-crumb">Home</a>
                <span aria-hidden="true">&nbsp;/&nbsp;</span>{{ $eyebrow }}
            </nav>
            <h1 class="fs-editorial-title">{{ $title ?? $entry->title }}</h1>
            @if (filled($values['intro'] ?? null))
                <p class="fs-editorial-intro">{{ app(\Furnishop\Storefront\FreeDelivery::class)->fill($values['intro']) }}</p>
            @endif
        </header>

        @if (is_object($image))
            <div class="fs-editorial-hero">
                <img src="{{ $image->url() }}" alt="{{ $image->altIn() ?? $entry->title }}" width="1376" height="768">
            </div>
        @endif

        @if (filled($body = $values['body'] ?? null))
            <div class="fs-editorial-prose commerce-prose">{!! app(\Furnishop\Storefront\FreeDelivery::class)->fill($body) !!}</div>
        @endif

        @if ($customSections)
            <div class="fs-editorial-sections">
                @include('cms.partials.editorial-sections', ['sections' => $values['editorial_sections'] ?? []])
            </div>
        @endif

        @if ($slug === 'about' && ! $customSections)
            <div class="fs-editorial-cta-band">
                <h2>See the furniture in person, or browse the full range online.</h2>
                <div class="fs-editorial-cta-band__actions">
                    <a class="commerce-button commerce-button--primary" href="{{ $shopUrl }}">Shop all furniture</a>
                    <a class="commerce-button commerce-button--secondary" href="{{ url($localePrefix.'/showroom') }}">Visit the showroom</a>
                </div>
            </div>
        @elseif ($slug === 'materials-craft' && ! $customSections)
            @if ($finishes->isNotEmpty())
                <section class="fs-finishes" aria-labelledby="fs-finishes-heading">
                    <h2 id="fs-finishes-heading">Our finishes</h2>
                    <ul class="fs-finishes__list">
                        @foreach ($finishes as $finish)
                            @php($swatch = (string) (commerce_values($finish)['swatch'] ?? ''))
                            <li>
                                <span class="fs-finishes__chip" @if (preg_match('/^#[0-9A-Fa-f]{6}$/', $swatch)) style="background: {{ $swatch }}" @endif aria-hidden="true"></span>
                                {{ $finish->title() }}
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
            <div class="fs-editorial-cta-band">
                <h2>We post up to five fabric and wood samples free, anywhere in Indonesia.</h2>
                <div class="fs-editorial-cta-band__actions">
                    <a class="commerce-button commerce-button--primary" href="{{ url($localePrefix.'/showroom') }}#contact">Request samples</a>
                    <a class="commerce-button commerce-button--secondary" href="{{ url($localePrefix.'/care-warranty') }}">Care and warranty</a>
                </div>
            </div>
        @elseif ($slug === 'showroom')
            <section id="contact" class="fs-showroom-contact" aria-labelledby="fs-contact-heading">
                <div class="fs-surface-card fs-showroom-contact__info">
                    <h2 class="fs-showroom-contact__title">Furnishop Dago</h2>
                    <dl class="fs-showroom-contact__details">
                        <div><dt>Address</dt><dd>Jl. Ir. H. Juanda No. 108, Dago, Bandung 40135, West Java</dd></div>
                        <div><dt>Opening hours</dt><dd>Daily, 09:00–19:00 WIB. Closed on national holidays.</dd></div>
                        @if ($storePhone !== '')
                            <div><dt>Phone and WhatsApp</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $storePhone) }}">{{ $storePhone }}</a></dd></div>
                        @endif
                        @if ($storeEmail !== '')
                            <div><dt>Email</dt><dd><a href="mailto:{{ $storeEmail }}">{{ $storeEmail }}</a></dd></div>
                        @endif
                        <div><dt>Parking</dt><dd>Free, in front of the building</dd></div>
                    </dl>
                </div>

                <div class="fs-surface-card fs-showroom-contact__form">
                    <h2 id="fs-contact-heading" class="fs-showroom-contact__title">Send us a message</h2>
                    <p class="fs-showroom-contact__note">Book a visit, ask for samples, or ask about an order. We reply within one working day, Monday to Saturday.</p>
                    @if (\Sunrice\Cms\Models\Form::query()->where('handle', 'contact')->exists())
                        <x-sunrice-cms::form handle="contact" class="fs-cms-form" />
                    @elseif ($storeEmail !== '')
                        <p class="commerce-muted">Email <a href="mailto:{{ $storeEmail }}">{{ $storeEmail }}</a> or call {{ $storePhone }}.</p>
                    @endif
                </div>
            </section>
        @elseif ($slug === 'care-warranty' && ! $customSections)
            <section class="fs-faq-section" aria-labelledby="fs-faq-heading">
                <h2 class="fs-faq-section__title" id="fs-faq-heading">Common questions</h2>
                <div class="fs-pdp-accordions fs-faq-list">
                    <details>
                        <summary>How do I make a warranty claim?</summary>
                        <p>Email {{ $storeEmail !== '' ? $storeEmail : 'us' }} with your order number, a short description and a few photos. We reply within one working day and, if it is a manufacturing fault, arrange a repair at home or collect the piece at no cost.</p>
                    </details>
                    <details>
                        <summary>Can I buy replacement covers?</summary>
                        <p>Yes. Covers for the Senja sofa and Bumi armchair are sold separately in every linen colour. Ask us for a price with your order number.</p>
                    </details>
                    <details>
                        <summary>Where do I get more hardwax oil?</summary>
                        <p>Every wooden piece comes with a care kit. Refills are Rp120.000 and can be collected at the showroom or added to your next order.</p>
                    </details>
                    <details>
                        <summary>My teak has a white ring from a glass. Can I fix it?</summary>
                        <p>Usually. Let it dry fully, rub lightly along the grain with the pad from your care kit, then apply a thin coat of oil. If it stays, send us a photo.</p>
                    </details>
                </div>
            </section>
        @elseif ($isPolicy)
            <nav class="fs-policy-links" aria-label="Help pages">
                @foreach (['shipping-policy' => 'Delivery', 'returns-and-refunds' => 'Returns', 'care-warranty' => 'Care and warranty', 'terms-and-conditions' => 'Terms', 'privacy-policy' => 'Privacy'] as $policySlug => $policyLabel)
                    <a @class(['fs-cat-pill', 'is-active' => $policySlug === $slug]) href="{{ url($localePrefix.'/'.$policySlug) }}" @if ($policySlug === $slug) aria-current="page" @endif>{{ $policyLabel }}</a>
                @endforeach
            </nav>
        @endif
    </article>
@endsection
