{{--
    One flash sale with its products and countdown. $sale: FlashSale, $products: the product entries.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    <section class="commerce-flash-sale-page fs-flow-page">
        <header class="fs-catalog__head commerce-flash-sale__banner">
            <p class="fs-eyebrow">{{ __('commerce::storefront.flash.title') }}</p>
            <h1 class="fs-catalog__title">{{ $sale->name }}</h1>
            @if (filled($description = $sale->descriptionFor()))
                <p class="fs-catalog__intro">{{ $description }}</p>
            @endif
            @if ($sale->starts_at->isFuture())
                <p class="commerce-flash-sale__timer">{{ __('commerce::storefront.flash.starts_in') }} @include(\Sunrice\Commerce\Storefront\Layout::view('partials.countdown'), ['until' => $sale->starts_at->toIso8601String()])</p>
            @elseif ($sale->show_countdown)
                <p class="commerce-flash-sale__timer">{{ __('commerce::storefront.flash.ends_in') }} @include(\Sunrice\Commerce\Storefront\Layout::view('partials.countdown'), ['until' => $sale->ends_at->toIso8601String()])</p>
            @endif
        </header>
        <div class="fs-catalog-grid">
            @foreach ($products as $entry)
                @include(\Sunrice\Commerce\Storefront\Layout::view('partials.product-card'), ['entry' => $entry])
            @endforeach
        </div>
    </section>
@endsection
