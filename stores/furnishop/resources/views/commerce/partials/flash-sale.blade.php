{{--
    <x-commerce::flash-sale> in Furnishop's home-section style (Commerce 0.6.37): $sale, $products.
    The eyebrow says "Flash sale" with the sale's badge; the heading is the sale's name with its
    countdown ("Ends in 6 days 23:59:59", "Starts in …" for an announced one, which also offers
    "Remind me"); "See the sale" is the quiet text link of the other home sections. At zero only the
    words change ("Sale ended" / "On now"); the kept page itself expires that second.
--}}
@php($saleUpcoming = $sale->starts_at->isFuture())
<section @class(['fs-home-section fs-flash-section', 'fs-flash-section--upcoming' => $saleUpcoming]) data-commerce-flash-sale="{{ $sale->id }}" aria-labelledby="flash-sale-{{ $sale->id }}">
    <div class="fs-home-section__head fs-flash-section__head">
        <div class="fs-flash-section__title">
            <p class="fs-eyebrow">{{ __('commerce::storefront.flash.title') }}@if (filled($sale->badge) && mb_strtolower($sale->badge) !== mb_strtolower(__('commerce::storefront.flash.title'))) · {{ $sale->badge }}@endif</p>
            <h2 id="flash-sale-{{ $sale->id }}">{{ $sale->name }}</h2>
            @if ($saleUpcoming)
                <p class="fs-flash-section__timer">@include(\Sunrice\Commerce\Storefront\Layout::view('partials.countdown'), ['until' => $sale->starts_at->toIso8601String(), 'mode' => 'starts', 'zero' => 'ended'])</p>
            @elseif ($sale->show_countdown)
                <p class="fs-flash-section__timer">@include(\Sunrice\Commerce\Storefront\Layout::view('partials.countdown'), ['until' => $sale->ends_at->toIso8601String(), 'zero' => 'ended'])</p>
            @endif
        </div>
        @if (\Illuminate\Support\Facades\Route::has('commerce.flash-sale.show'))
            <a class="fs-home-link" href="{{ commerce_url('commerce.flash-sale.show', ['sale' => $sale->slug]) }}">{{ __('commerce::storefront.flash.view') }}</a>
        @endif
    </div>
    @if ($saleUpcoming)
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.flash-remind'), ['saleId' => $sale->id])
    @endif
    <div class="fs-home-products">
        @foreach ($products as $entry)
            <x-furnishop::product-card :entry="$entry" />
        @endforeach
    </div>
</section>
