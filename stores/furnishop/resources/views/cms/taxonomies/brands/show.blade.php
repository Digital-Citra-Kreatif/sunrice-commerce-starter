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
        $query = \Sunrice\Commerce\Catalog\ProductQuery::fromRequest(request())->brand($term->term_id);
        $pageTitle = e($term->title);
        $intro = filled($d = (commerce_values($term)['description'] ?? null)) ? trim(strip_tags($d)) : null;
    @endphp

    @include('cms.partials.catalog', [
        'query' => $query,
        'pageTitle' => $pageTitle,
        'intro' => $intro,
        'eyebrow' => 'Brands',
        'shopUrl' => $shopUrl,
        // The page's own brand/tag is the listing itself, not a filter: no ticked box, chip or count.
        'without' => 'brand',
    ])
@endsection
