{{--
    One flash sale with its products and countdown. $sale: FlashSale, $products: the product entries,
    $ended (Commerce 0.6.37): the sale ended in the last 30 days (products at their prices now).
    Before it starts: "Starts in …" and "Remind me". The countdowns reload the page at zero.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    @php($saleEnded = $ended ?? $sale->ends_at->isPast())
    @php($saleDates = \Sunrice\Commerce\Promotions\FlashSales\FlashSaleDates::class)
    <section @class(['commerce-flash-sale-page fs-flow-page', 'commerce-flash-sale-page--ended' => $saleEnded])>
        <header class="fs-catalog__head commerce-flash-sale__banner">
            <p class="fs-eyebrow">{{ __('commerce::storefront.flash.title') }}</p>
            <h1 class="fs-catalog__title">{{ $sale->name }}</h1>
            @if (filled($description = $sale->descriptionFor()))
                <p class="fs-catalog__intro">{{ $description }}</p>
            @endif
            @if ($saleEnded)
                <p class="commerce-flash-sale__timer commerce-flash-sale__timer--ended">{{ __('commerce::storefront.flash.ended') }} · {{ $saleDates::label($sale->ends_at) }}</p>
            @elseif ($sale->starts_at->isFuture())
                <p class="commerce-flash-sale__timer">@include(\Sunrice\Commerce\Storefront\Layout::view('partials.countdown'), ['until' => $sale->starts_at->toIso8601String(), 'mode' => 'starts'])</p>
                @include(\Sunrice\Commerce\Storefront\Layout::view('partials.flash-remind'), ['saleId' => $sale->id])
            @elseif ($sale->show_countdown)
                <p class="commerce-flash-sale__timer">@include(\Sunrice\Commerce\Storefront\Layout::view('partials.countdown'), ['until' => $sale->ends_at->toIso8601String()])</p>
            @else
                <p class="commerce-flash-sale__timer">{{ __('commerce::storefront.flash.ends_at', ['date' => $saleDates::label($sale->ends_at)]) }}</p>
            @endif
        </header>
        <div class="fs-catalog-grid">
            @foreach ($products as $entry)
                @include(\Sunrice\Commerce\Storefront\Layout::view('partials.product-card'), ['entry' => $entry])
            @endforeach
        </div>
    </section>
@endsection
