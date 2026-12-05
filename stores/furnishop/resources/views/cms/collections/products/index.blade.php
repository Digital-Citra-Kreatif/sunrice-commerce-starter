@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @php
        $structure = app(\Sunrice\Commerce\Catalog\StorefrontStructure::class);
        $catTax = $structure->taxonomy((string) config('commerce.catalog.category_taxonomy', 'product_categories'));
        $shopCollection = $collection ?? \Sunrice\Cms\Models\Collection::query()
            ->where('handle', (string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'))
            ->first();
        $shopUrl = $shopCollection?->listingUrl() ?? url('/products');
        $search = is_string(request('q')) ? trim(request('q')) : '';
        $copy = cms_global('storefront_pages')['catalog'] ?? [];
        $pageTitle = $search !== ''
            ? e(__('commerce::storefront.theme.results_for', ['query' => $search]))
            : e(filled($copy['heading'] ?? null) ? $copy['heading'] : 'All Furniture');
        // The browser tab and history name the search too, not just "Products".
        $seoTitle = $search !== '' ? __('commerce::storefront.theme.results_for', ['query' => $search]) : null;

        $categories = $catTax === null ? collect() : \Sunrice\Cms\Models\Term::query()
            ->where('taxonomy_id', $catTax->id)
            ->whereNotNull('parent_id')
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $categories->each(fn ($c) => $c->setRelation('taxonomy', $catTax));

        $query = \Sunrice\Commerce\Catalog\ProductQuery::fromRequest(request());
    @endphp
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))

    @include('cms.partials.catalog', [
        'query' => $query,
        'pageTitle' => $pageTitle,
        'eyebrow' => 'Catalog',
        'intro' => filled($copy['intro'] ?? null) ? $copy['intro'] : null,
        'categories' => $categories,
        'shopUrl' => $shopUrl,
    ])
@endsection
