@php
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $homeUrl = url(\Sunrice\Cms\Support\Locales::prefix($locale) ?: '/');
    $specs = $content['specifications'] ?? [];
@endphp

<div class="commerce-product__summary fs-pdp-summary">
    <div class="fs-pdp-summary__top">
        <nav class="fs-pdp-crumbs" aria-label="Breadcrumb">
            <a href="{{ $homeUrl }}">Home</a>
            @if ($category)
                <span aria-hidden="true">/</span>
                <a href="{{ $category->url() }}">{{ $category->title($locale) }}</a>
            @endif
        </nav>

        <div style="display:flex;align-items:center;gap:8px;">
            <x-commerce::wishlist-button :entry="$entry" :projected-product="$projectedProduct" :compact="true" />
            <x-commerce::compare-button :entry="$entry" :projected-product="$projectedProduct" />
        </div>
    </div>

    <h1 class="fs-pdp-title">{{ $entry->title }}</h1>

    @if ($brand)
        <p style="margin:6px 0 0;font-size:12.5px;color:#8c857c;">
            By <a href="{{ $brand->url() }}" style="color:#161412;text-decoration:none;font-weight:500;">{{ $brand->title($locale) }}</a>
        </p>
    @endif

    @if ($product && commerce_feature('reviews') && $product->product->rating_count > 0)
        <p class="commerce-rating" style="margin:10px 0 0;font-size:13.5px;">
            <a href="#reviews" style="text-decoration:none;display:inline-flex;align-items:center;gap:6px;color:#1a1714;">
                <span style="color:#c9a86a;" aria-hidden="true">★★★★★</span>
                <strong style="font-weight:600;">{{ number_format((float) $product->product->rating_average, 1) }}</strong>
                <span style="color:#8c857c;">&middot; {{ $product->product->rating_count }} {{ $product->product->rating_count === 1 ? 'review' : 'reviews' }}</span>
            </a>
        </p>
    @endif

    @if (filled(commerce_values($entry)['excerpt'] ?? null))
        <p style="margin:12px 0 0;font-size:14.5px;line-height:1.65;color:#5b5954;">{{ commerce_values($entry)['excerpt'] }}</p>
    @endif

    @if (filled($freeDeliveryMinimum = app(\Furnishop\Storefront\FreeDelivery::class)->formattedMinimum()))
        <div class="fs-pdp-promo">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#161412" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="flex:none;" aria-hidden="true">
                <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                <path d="M15 18H9"/>
                <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                <circle cx="17" cy="18" r="2"/>
                <circle cx="7" cy="18" r="2"/>
            </svg>
            <div>
                <strong>Free delivery and placement</strong>
                <span>in Java &amp; Bali on orders over {{ $freeDeliveryMinimum }}</span>
            </div>
        </div>
    @endif

    <x-commerce::slot name="product.after_summary" :entry="$entry" />
    @if (filled($content['size_guide'] ?? null))
        <p style="margin:14px 0 0;">
            <a href="#size-guide" data-commerce-dialog-open="size-guide-dialog" style="font-size:12.5px;font-weight:500;color:#161412;text-decoration:underline;text-underline-offset:3px;">
                View all sizes and dimensions
            </a>
        </p>
    @endif

    <x-commerce::slot name="product.before_add_to_cart" :entry="$entry" />
    <x-commerce::product :entry="$entry" />
    <x-commerce::slot name="product.after_add_to_cart" :entry="$entry" />

    @if ($product)
        @include($L::view('partials.product-extras'))
    @endif

    <div class="fs-pdp-trust">
        <div class="fs-pdp-trust__item">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6D6059" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 6 9 17l-5-5"/>
            </svg>
            <span>Handcrafted in Bandung &amp; Jepara, Indonesia</span>
        </div>
        <div class="fs-pdp-trust__item">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#6D6059" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 6 9 17l-5-5"/>
            </svg>
            <span>5-year structural timber warranty &amp; 14-day home trial</span>
        </div>
    </div>

    @if (filled($specs))
        <div class="fs-pdp-specs">
            <div class="fs-pdp-specs__heading">Specifications</div>
            <dl>
                @foreach ($specs as $row)
                    <div>
                        <dt>{{ data_get($row, 'label') }}</dt>
                        <dd>{{ data_get($row, 'value') }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif
</div>
