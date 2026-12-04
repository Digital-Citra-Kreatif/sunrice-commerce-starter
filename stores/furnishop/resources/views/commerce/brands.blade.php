{{-- The brands index (/brands). $brands: terms of the brand taxonomy with live products. --}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    <section class="commerce-brands fs-flow-page">
        <header class="fs-catalog__head">
            <h1 class="fs-catalog__title">{{ __('commerce::storefront.listing.brands') }}</h1>
            <p class="fs-catalog__intro">Most of our furniture is made in our own Jepara workshop. Stone pieces and lighting are made with Studio Batu in Yogyakarta.</p>
        </header>
        @if ($brands === [])
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.empty'), [
                'title' => __('No brands to show yet'),
                'action' => ['url' => app(\Sunrice\Commerce\Storefront\ShoppingDestination::class)->url(), 'label' => __('Browse furniture')],
            ])
        @else
            <ul class="fs-brands-grid">
                @foreach ($brands as $brand)
                    <li>
                        <a class="fs-brand-card" href="{{ $brand['url'] }}">
                            @if ($brand['logo'])<img src="{{ $brand['logo'] }}" alt="" loading="lazy">@endif
                            <span class="fs-eyebrow">{{ trans_choice('commerce::storefront.theme.products_count', $brand['count'], ['count' => $brand['count']]) }}</span>
                            <span class="fs-brand-card__name">{{ $brand['name'] }}</span>
                            <span class="fs-underline-link" style="align-self:flex-start;margin-top:auto;">View pieces &rarr;</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
