{{--
    The listing's list view (?view=table): one row per product with its
    thumbnail, name, price and an add-to-cart button (simple products) or a
    link to the product page. $products: the current page of product entries.
--}}
<ul class="fs-product-list" aria-label="{{ __('commerce::storefront.listing.table') }}">
    @foreach ($products as $entry)
        @php
            $L = \Sunrice\Commerce\Storefront\Layout::class;
            $view = commerce_product($entry);
            $image = collect(commerce_values($entry)['gallery'] ?? [])->first(fn ($value) => is_object($value));
            $onSale = $view && filled($view->price['compareFormatted'] ?? null);
        @endphp
        <li class="fs-product-list__item">
            <a href="{{ $entry->url() }}" class="fs-product-list__media" tabindex="-1" aria-hidden="true">
                @if ($image)
                    <img src="{{ $image->url('thumb') ?: $image->url() }}" alt="" width="96" height="96" loading="lazy">
                @endif
            </a>
            <div class="fs-product-list__body">
                <a href="{{ $entry->url() }}" class="fs-product-list__title">{{ $entry->title }}</a>
                @if ($view && ! $view->price['hidden'])
                    <span class="fs-product-list__price fs-card__price tabular-nums">
                        {{ $view->price['formatted'] }}
                        @if ($onSale)<del class="fs-card__compare">{{ $view->price['compareFormatted'] }}</del>@endif
                    </span>
                @endif
            </div>
            <div class="fs-product-list__action">
                @if ($view?->canAddToCart() && ! $view->isVariable() && commerce_feature('cart') && Route::has('commerce.cart.add'))
                    <form method="POST" action="{{ commerce_url('commerce.cart.add') }}" data-commerce-add data-commerce-cart-api="{{ Route::has('commerce.api.cart.add') ? commerce_url('commerce.api.cart.add') : '' }}">
                        @csrf <x-honeypot />
                        <input type="hidden" name="variant" value="{{ $view->defaultVariant()?->id }}">
                        <input type="hidden" name="quantity" value="{{ $view->defaultVariant()?->minOrderQuantity() ?? 1 }}">
                        <button type="submit" class="commerce-button commerce-button--primary">{{ $view->cta['label'] }}</button>
                        @include($L::view('partials.add-recovery'))
                    </form>
                @elseif ($view?->purchasable && $view->isVariable())
                    <a class="commerce-button commerce-button--secondary" href="{{ $entry->url() }}">{{ __('commerce::storefront.theme.choose_options') }}</a>
                @else
                    <a class="commerce-button commerce-button--secondary" href="{{ $entry->url() }}">{{ __('View') }}<span class="commerce-visually-hidden">: {{ $entry->title }}</span></a>
                @endif
            </div>
        </li>
    @endforeach
</ul>
