{{--
    The buying block (<x-commerce::product>). $product: ProductView.
    Furnishop: the price with its badges on one line, then the rating (links to #reviews) and the
    component's slot; $sizeGuide (a slot) sits under the variant picker. The stock line ("Only 2 left")
    sits right above the quantity and Add to cart: one low-stock message, where the shopper decides
    (Commerce 0.6.21 drops the limit line's repeat of it). A sold-out finish shows Commerce's sold-out
    block (partials.sold-out, with the back-in-stock form) in their place.
    A bundle (Commerce >= 0.6.37): the saving under the price row, then the set's pieces with their
    finish choices right above the quantity and Add to cart.
--}}
@php($default = $product->defaultVariant())
@if ($product->isVariable() && isset($errors) && $errors->hasAny(['variant', 'email']))
    @php($default = $product->product->variants->first(fn ($variant) => $variant->active && $variant->id === (int) old('variant')) ?? $default)
@endif
@php($variantPrice = $product->isVariable() && ! $product->price['hidden'] && $default ? collect($product->variants)->firstWhere('id', $default->id) : null)
@if ($product->price['isRange'] && ! request()->filled('variant') && ! old('variant'))
    @php($variantPrice = null)
@endif
@php($bundleOffer = $product->isBundle() ? app(\Sunrice\Commerce\Catalog\BundleOffers::class)->for($product, is_array($bundleChoices = old('bundle', request()->query('bundle'))) ? $bundleChoices : null) : null)
@if (($bundleOffer['price'] ?? null) !== null && ! $product->price['hidden'])
    @php($variantPrice = ['price_formatted' => app(\Sunrice\Commerce\Support\MoneyFormatter::class)->format($bundleOffer['price']), 'compare_at' => $product->price['compareFormatted']])
@endif
<div @class(['commerce-buy', 'commerce-buy--sold-out' => $product->cta['type'] === 'cart' && $product->variantSoldOut($default)]) data-commerce-product="{{ $product->id() }}">
    {{-- Price with its badges (Sale) on one line, above the fold. --}}
    <div class="fs-pdp-price-row">
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.price'), ['variantPrice' => $variantPrice, 'updateVariantPrice' => $product->isVariable() || ($bundleOffer['selectable'] ?? false)])
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.badges'), ['variantPrice' => $variantPrice])
    </div>
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.bundle-savings'))
    @if (commerce_feature('reviews') && $product->product->rating_count > 0)
        {{-- The rating the reviews section (partials.reviews) summarises; links down to it. --}}
        @php($ratingAverage = (float) $product->product->rating_average)
        @php($ratingLabel = number_format($ratingAverage, 1, app()->getLocale() === 'id' ? ',' : '.', ''))
        <a class="fs-pdp-rating" href="#reviews">
            <span class="fs-pdp-rating__stars" aria-hidden="true" style="--rating: {{ round($ratingAverage / 5 * 100, 1) }}%"></span>
            <span class="commerce-visually-hidden">{{ __('commerce::storefront.reviews.average', ['rating' => $ratingLabel, 'count' => $product->product->rating_count]) }}</span>
            <span class="fs-pdp-rating__value" aria-hidden="true">{{ $ratingLabel }}</span>
            <span class="fs-pdp-rating__count" aria-hidden="true">{{ trans_choice('commerce::storefront.reviews.count', $product->product->rating_count) }}</span>
        </a>
    @endif
    {{-- "Earn 1.095 points" (Commerce 0.6.42, loyalty module): quiet, under the price and rating. --}}
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.points-earn'))
    {{ $slot }}
    {{-- Commerce 0.6.43: the running or upcoming flash sale (countdown, sold · left, limit, Remind me). --}}
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.flash-block'))

    <x-commerce::slot name="product.after_price" :entry="$product->entry" :product="$product" />

    {{-- Commerce 0.6.37: the quantity ladder of the chosen variant (also for a product whose first variant has none). --}}
    @if ($product->hasBulkPrices())
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.bulk-pricing'), ['tiers' => $product->tiers])
    @endif

    @if ($product->cta['type'] === 'cart')
        @php($action = Route::has('commerce.cart.add') ? commerce_url('commerce.cart.add') : null)
        <form class="commerce-add" method="POST" action="{{ $action }}" data-commerce-add data-commerce-cart-api="{{ Route::has('commerce.api.cart.add') ? commerce_url('commerce.api.cart.add') : '' }}">
            @csrf
            <x-honeypot />
            <input type="hidden" name="variant" value="{{ $default?->id }}" data-commerce-variant>
            @if ($product->isVariable())
                @include(\Sunrice\Commerce\Storefront\Layout::view('partials.variant-picker'))
            @endif
            {{ $sizeGuide ?? '' }}
            @if ($product->product->gift_card && commerce_feature('loyalty'))
                {{-- A gift card can go straight to someone: their email gets the code once the order is paid. --}}
                <fieldset class="commerce-gift-card">
                    <legend>{{ __('commerce::storefront.gift_card.title') }}</legend>
                    <p class="commerce-muted">{{ __('commerce::storefront.gift_card.intro') }}</p>
                    <label class="commerce-field"><span>{{ __('commerce::storefront.gift_card.name') }}</span>
                        <input type="text" name="gift_card[name]" value="{{ old('gift_card.name') }}" maxlength="120" autocomplete="off" {{ commerce_field_error_attributes('gift_card.name') }}>
                        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.field-error'), ['name' => 'gift_card.name'])</label>
                    <label class="commerce-field"><span>{{ __('commerce::storefront.gift_card.email') }}</span>
                        <input type="email" name="gift_card[email]" value="{{ old('gift_card.email') }}" maxlength="190" autocomplete="off" {{ commerce_field_error_attributes('gift_card.email') }}>
                        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.field-error'), ['name' => 'gift_card.email'])</label>
                    <label class="commerce-field"><span>{{ __('commerce::storefront.gift_card.message') }}</span>
                        <textarea name="gift_card[message]" rows="3" maxlength="{{ \Sunrice\Commerce\Loyalty\GiftCardRecipient::MESSAGE_MAX }}" {{ commerce_field_error_attributes('gift_card.message') }}>{{ old('gift_card.message') }}</textarea>
                        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.field-error'), ['name' => 'gift_card.message'])</label>
                </fieldset>
            @endif
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.bundle-items'), ['choose' => true])
            {{-- "Only 2 left" (or "Available on backorder") right above the quantity and Add to cart. --}}
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.stock'))
            @include(\Sunrice\Commerce\Storefront\Layout::view('product.buy-controls'))
            {{-- The sticky buy bar's product summary (thumbnail, title, variant, price): commerce.js copies it into the bar. --}}
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.buy-bar'))
            @if (app(\Sunrice\Commerce\Storefront\Slots::class)->views('product.buy_bar') !== [])
                {{-- Added to the sticky buy bar by commerce.js (the product.buy_bar slot). --}}
                <template data-commerce-buy-bar-extra><x-commerce::slot name="product.buy_bar" :entry="$product->entry" :product="$product" /></template>
            @endif
            @if (Route::has('commerce.cart'))
                @include(\Sunrice\Commerce\Storefront\Layout::view('partials.add-recovery'))
            @endif
        </form>
        {{-- Sold out: "Sold out", the note and "Email me when it's back" in the quantity's and Add to cart's place. --}}
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.sold-out'), [
            'soldOutNote' => __('furnishop::theme.sold_out_piece'),
            'soldOutVariantNote' => __('furnishop::theme.sold_out_finish'),
        ])
        {{-- A question before buying: WhatsApp with the product, chosen finish and quantity filled in
             (Commerce's product-aware button; nothing when the store has no WhatsApp number). --}}
        <x-commerce::whatsapp :entry="$product->entry" variant="plain" class="fs-pdp-whatsapp" :label="__('furnishop::theme.whatsapp_ask')" />
    @else
        @if ($product->isVariable())
            <div class="commerce-add">@include(\Sunrice\Commerce\Storefront\Layout::view('partials.variant-picker'))</div>
        @endif
        {{ $sizeGuide ?? '' }}
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.bundle-items'), ['choose' => false])
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.stock'))
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.cta'))
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.stock-alert'))
    @endif

    @if (! $product->isVariable() && $default?->sku)
        <p class="commerce-sku">{{ __('commerce::storefront.product.sku') }}: <span data-commerce-sku>{{ $default->sku }}</span></p>
    @endif
</div>
