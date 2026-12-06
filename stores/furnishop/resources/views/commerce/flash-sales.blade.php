{{--
    All running and upcoming flash sales. $running, $upcoming: FlashSale[].
    Upcoming ones show when they start and "Remind me" (Commerce 0.6.37).
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    <section class="commerce-flash-sales fs-flow-page">
        <header class="fs-catalog__head">
            <h1 class="fs-catalog__title">{{ __('commerce::storefront.flash.title') }}</h1>
        </header>
        @forelse ($running as $sale)
            <x-commerce::flash-sale :slug="$sale->slug" :limit="24" />
        @empty
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.empty'), [
                'title' => __('commerce::storefront.flash.none'),
                'action' => $upcoming->isEmpty() ? ['url' => app(\Sunrice\Commerce\Storefront\ShoppingDestination::class)->url(), 'label' => __('Browse furniture')] : null,
            ])
        @endforelse
        @if ($upcoming->isNotEmpty())
            <h2 class="commerce-flash-sales__title">{{ __('commerce::storefront.flash.upcoming') }}</h2>
            <ul class="commerce-flash-sales__upcoming">
                @foreach ($upcoming as $sale)
                    <li>
                        <a class="commerce-flash-sales__name" href="{{ commerce_url('commerce.flash-sale.show', ['sale' => $sale->slug]) }}">{{ $sale->name }}</a>
                        <span class="commerce-flash-sales__when">@include(\Sunrice\Commerce\Storefront\Layout::view('partials.countdown'), ['until' => $sale->starts_at->toIso8601String(), 'mode' => 'starts'])</span>
                        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.flash-remind'), ['saleId' => $sale->id])
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
