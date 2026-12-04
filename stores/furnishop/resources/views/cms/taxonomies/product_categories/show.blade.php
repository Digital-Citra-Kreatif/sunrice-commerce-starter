@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @php
        $locale = app()->getLocale();
        $structure = app(\Sunrice\Commerce\Catalog\StorefrontStructure::class);
        $catTax = $structure->taxonomy((string) config('commerce.catalog.category_taxonomy', 'product_categories'));
        $shop = $structure->collection((string) (config('commerce.catalog.collections', ['products'])[0] ?? 'products'));
        $shopUrl = $shop?->listingUrl() ?? url('/products');

        $categories = $catTax === null ? collect() : \Sunrice\Cms\Models\Term::query()
            ->where('taxonomy_id', $catTax->id)
            ->whereNotNull('parent_id')
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $categories->each(fn ($c) => $c->setRelation('taxonomy', $catTax));

        $description = filled($d = (commerce_values($term)['description'] ?? null)) ? $d : null;
        $pageTitle = e($term->title);
        $intro = $description ? trim(strip_tags($description)) : null;

        $query = \Sunrice\Commerce\Catalog\ProductQuery::fromRequest(request())->category($term->term_id);
    @endphp
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))

    @include('cms.partials.catalog', [
        'query' => $query,
        'pageTitle' => $pageTitle,
        'intro' => $intro,
        'eyebrow' => 'Catalog',
        'categories' => $categories,
        'activeCategoryId' => (int) $term->term_id,
        'shopUrl' => $shopUrl,
    ])
@endsection
