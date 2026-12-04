{{--
    Product comparison. $entries: the products side by side, $fields: the compared attributes, $specLabels.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    <section class="commerce-compare fs-flow-page">
        <header class="fs-flow-head">
            <h1 class="fs-flow-title">{{ __('commerce::storefront.compare.title') }}</h1>
        </header>
        @include(\Sunrice\Commerce\Storefront\Layout::view('partials.messages'))
        @if ($entries->isEmpty())
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.empty'), ['title' => __('commerce::storefront.compare.empty'), 'text' => 'Add two or more pieces from any product page to compare timber materials, finishes, and proportions.', 'icon' => 'compare',
                'action' => ['url' => app(\Sunrice\Commerce\Storefront\ShoppingDestination::class)->url(), 'label' => __('commerce::storefront.cart.continue')]])
        @else
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.compare-table'))
        @endif
    </section>
@endsection
