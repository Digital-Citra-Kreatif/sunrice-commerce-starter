{{-- $cart: the cart view used to resolve product recommendations. --}}
@php($L = \Sunrice\Commerce\Storefront\Layout::class)
@php($crossSells = collect($cart->lines)->flatMap(fn ($row) => collect(($row['entry'] ? (commerce_values($row['entry'])['cross_sells'] ?? null) : null) ?? []))->filter()->unique('id')
    ->reject(fn ($entry) => collect($cart->lines)->contains(fn ($row) => $row['entry']?->entry_id === $entry->entry_id))->take(4))
@if ($crossSells->isNotEmpty())
    <section class="commerce-cross-sells fs-pdp-related">
        <div class="fs-section__head" style="margin-bottom:28px;">
            <div class="fs-section__eyebrow-row">
                <span class="fs-eyebrow">Pair With</span>
                <span class="fs-slash">/</span>
                <h2 class="fs-section__title" style="font-size:clamp(22px,2.5vw,32px);">{{ __('commerce::storefront.cart.cross_sells') }}</h2>
            </div>
        </div>
        <div class="fs-pdp-related__grid">
            @foreach ($crossSells as $entry)
                @include($L::view('partials.product-card'), ['entry' => $entry])
            @endforeach
        </div>
    </section>
@endif
