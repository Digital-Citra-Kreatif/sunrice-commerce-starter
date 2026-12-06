@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @php
        $L = \Sunrice\Commerce\Storefront\Layout::class;
    @endphp
    @include($L::view('partials.assets'))
    @php
        $shop = \Sunrice\Cms\Models\Collection::query()
            ->where('handle', (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'))
            ->first();
        $shopUrl = $shop?->listingUrl() ?? url('/products');
        $query = \Sunrice\Commerce\Catalog\ProductQuery::fromRequest(request())->tag($term->term_id);
        $pageTitle = e($term->title);
    @endphp

    @include('cms.partials.catalog', [
        'query' => $query,
        'pageTitle' => $pageTitle,
        'eyebrow' => 'Tags',
        'shopUrl' => $shopUrl,
        // The page's own brand/tag is the listing itself, not a filter: no ticked box, chip or count.
        'without' => 'tag',
    ])
@endsection
