@extends(\Sunrice\Commerce\Storefront\Layout::name())

{{--
    Stitch Product Detail — Editorial, with live gallery, variations and recommendations.
--}}
@php
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $product = commerce_product($entry);
    $projectedProduct = $product && ! \Sunrice\Commerce\Catalog\LiveEntries::previewing($product->entry) ? $product->product : null;
    $gallery = collect((commerce_values($entry)['gallery'] ?? null) ?? [])->filter(fn ($image) => is_object($image))->values();
    $imagesById = $gallery->keyBy('id');
    $variantsWithImages = collect($product?->variants ?? [])->filter(fn ($variant) => $variant['image']);
    $extraImageIds = $variantsWithImages->pluck('image')->unique()->diff($imagesById->keys());
    if ($extraImageIds->isNotEmpty()) {
        $imagesById = $imagesById->union(\Sunrice\Admin\Media\Media::query()->whereKey($extraImageIds->all())->get()->keyBy('id'));
    }
    $photoIds = $gallery->pluck('id')->concat($variantsWithImages->pluck('image'))->unique()->values();
    $gallery = $photoIds->map(fn ($id) => $imagesById->get($id))->filter()->values();
    $photoIndexes = $gallery->pluck('id')->flip();
    $variantImages = $variantsWithImages->filter(fn ($variant) => $photoIndexes->has($variant['image']))
        ->mapWithKeys(fn ($variant) => [$variant['id'] => $photoIndexes->get($variant['image'])])->all();

    $content = app(\Sunrice\Commerce\Catalog\ProductContent::class)->forEntry($entry);
    $terms = $entry->terms;
    $locale = app()->getLocale();
    $category = $terms->first(fn ($t) => $t->taxonomy?->handle === config('commerce.catalog.category_taxonomy'));
    $brand = $terms->first(fn ($t) => $t->taxonomy?->handle === config('commerce.catalog.brand_taxonomy'));
    $categoryUrl = $category?->url($locale);
    $brandUrl = $brand?->url($locale);
    $shopCollection = \Sunrice\Cms\Models\Collection::query()
        ->where('handle', (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'))
        ->first();
    $shopUrl = $shopCollection?->listingUrl() ?? url('/products');
    $excerpt = commerce_values($entry)['excerpt'] ?? null;
    $hasInformation = filled(commerce_values($entry)['description'] ?? null) || filled($content['information']) || filled($content['faq']);
    $hasSpecifications = filled($content['specifications']);
    $hasMedia = $gallery->isNotEmpty() || filled($content['video']);
    $productCopy = cms_global('storefront_pages')['product'] ?? [];
    $ratingCount = $product && commerce_feature('reviews') ? (int) $product->product->rating_count : 0;
    $ratingLabel = $ratingCount > 0 ? number_format((float) $product->product->rating_average, 1, $locale === 'id' ? ',' : '.', '') : null;
    $wishlistProductId = $projectedProduct?->id ?? ($product ? $product->product->id : null);
    $showWishlist = $wishlistProductId !== null && commerce_feature('wishlist');
@endphp

@push('head')
    @if ($product)
        @include($L::view('partials.structured-data'))
    @endif
@endpush

@section('content')
    @include($L::view('partials.assets'))

    @include($L::view('partials.messages'), ['showSuccess' => ! in_array(session('commerce.success'), [
        __('commerce::storefront.reviews.thanks'), __('commerce::storefront.reviews.published'),
    ], true)])

    <article class="commerce-product" data-plinth-pdp>
        <nav class="fs-pdp-breadcrumb" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ $shopUrl }}">
                <span aria-hidden="true">&larr;</span>
                <span>{{ __('Back to catalog') }}</span>
            </a>
            @if ($categoryUrl)
                <span aria-hidden="true">/</span>
                <a href="{{ $categoryUrl }}">{{ $category->title($locale) }}</a>
            @endif
        </nav>

        <section @class(['fs-pdp-layout', 'fs-pdp-layout--with-media' => $hasMedia]) aria-labelledby="product-title">
            <header class="fs-pdp-heading">
                <div class="fs-pdp-heading__row">
                    {{-- The category above the title (the brand only when the product has no category). --}}
                    @if ($categoryUrl)
                        <a class="fs-pdp-brand fs-pdp-category" href="{{ $categoryUrl }}">{{ $category->title($locale) }}</a>
                    @elseif ($category)
                        <p class="fs-pdp-brand fs-pdp-category">{{ $category->title($locale) }}</p>
                    @elseif ($brandUrl)
                        <a class="fs-pdp-brand" href="{{ $brandUrl }}">{{ $brand->title($locale) }}</a>
                    @elseif ($brand)
                        <p class="fs-pdp-brand">{{ $brand->title($locale) }}</p>
                    @endif
                    @if ($ratingLabel !== null)
                        {{-- Phones: the short rating beside the category (the full one stays in the buying block on wide screens). --}}
                        <a class="fs-pdp-heading__rating" href="#reviews">
                            <span class="fs-pdp-heading__star" aria-hidden="true">★</span>
                            <span class="commerce-visually-hidden">{{ __('commerce::storefront.reviews.average', ['rating' => $ratingLabel, 'count' => $ratingCount]) }}</span>
                            <span aria-hidden="true"><strong>{{ $ratingLabel }}</strong> ({{ $ratingCount }})</span>
                        </a>
                    @endif
                </div>
                <h1 class="fs-pdp-title" id="product-title">{{ $entry->title }}</h1>
            </header>
            @if ($hasMedia)
                <div class="fs-pdp-media">
                    @include($L::view('partials.product-gallery'))
                    {{-- Phones: share and save float over the photo (the site header is hidden there; its menu button floats on the left). --}}
                    <div class="fs-pdp-media__actions">
                        <button type="button" class="fs-pdp-float" data-fs-share data-share-title="{{ $entry->title }}" data-share-url="{{ url()->current() }}" data-copied-label="{{ __('furnishop::theme.link_copied') }}" aria-label="{{ __('furnishop::theme.share') }}">
                            <span class="material-symbols-outlined" aria-hidden="true">share</span>
                        </button>
                        @if ($showWishlist)
                            <div class="fs-pdp-float fs-pdp-float--wishlist">
                                @include($L::view('partials.wishlist-button'), [
                                    'productId' => $wishlistProductId,
                                    'saved' => app(\Sunrice\Commerce\Wishlist\WishlistManager::class)->has($wishlistProductId),
                                    'compact' => true,
                                ])
                            </div>
                        @endif
                        <p class="commerce-visually-hidden" role="status" data-fs-share-status></p>
                    </div>
                </div>
            @endif

            <div class="fs-pdp-summary">
                @if ($product)
                    <div class="fs-pdp-purchase">
                        <x-commerce::product :entry="$entry">
                            @if (filled($excerpt))
                                <p class="fs-pdp-intro">{{ $excerpt }}</p>
                            @endif
                            @if (filled($content['size_guide']))
                                <x-slot:sizeGuide>@include($L::view('product.size-guide'))</x-slot:sizeGuide>
                            @endif
                        </x-commerce::product>
                    </div>
                    @if (commerce_feature('wishlist') || commerce_feature('compare'))
                        @include($L::view('product.actions'))
                    @endif
                    {{-- The sets this piece is part of: "Buy it as a set and save" (Commerce >= 0.6.46). --}}
                    @include($L::view('product.bundles'))
                @else
                    @if (filled($excerpt))
                        <p class="fs-pdp-intro">{{ $excerpt }}</p>
                    @endif
                    @include($L::view('product.size-guide'))
                @endif

                @if (filled($productCopy['intro'] ?? null))
                    <p class="fs-pdp-intro">{{ $productCopy['intro'] }}</p>
                @endif
            </div>
        </section>

        @if ($hasInformation || $hasSpecifications)
            <section @class(['fs-pdp-details', 'fs-pdp-details--split' => $hasInformation && $hasSpecifications]) aria-label="{{ __('Product details') }}">
                @if ($hasInformation)
                    <div class="fs-pdp-information">
                        <h2>{{ __('Product details') }}</h2>
                        @include($L::view('product.description'))
                        @include($L::view('product.information'))
                        @include($L::view('product.questions'))
                    </div>
                @endif
                @if ($hasSpecifications)
                    <div class="fs-pdp-specification-panel">
                        <h2>{{ __('commerce::storefront.product.specifications') }}</h2>
                        <dl>
                            @foreach ($content['specifications'] as $row)
                                <div><dt>{{ data_get($row, 'label') }}</dt><dd>{{ data_get($row, 'value') }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </section>
        @endif

        {{-- Far below the fold: left out of the first HTML and loaded as the shopper scrolls near
             (<x-commerce::deferred>, Commerce >= 0.6.35), so the page fits the first round trip (docs/performance.md). --}}
        <x-commerce::deferred name="reviews" id="reviews"><x-commerce::reviews :entry="$entry" :projected-product="$projectedProduct" /></x-commerce::deferred>

        @if ($product && $product->cta['type'] === 'inquiry' && \Sunrice\Cms\Models\Form::query()->where('handle', config('commerce.catalog.inquiry_form'))->exists())
            <section class="commerce-inquiry" id="inquiry" style="margin-top:48px;">
                <h2>{{ __('commerce::storefront.product.inquiry') }}</h2>
                @include($L::view('partials.inquiry-form'))
            </section>
        @endif

        <x-commerce::deferred name="recommendations">
            @include($L::view('product.related'))
            @include($L::view('product.upsells'))
        </x-commerce::deferred>
    </article>
@endsection
