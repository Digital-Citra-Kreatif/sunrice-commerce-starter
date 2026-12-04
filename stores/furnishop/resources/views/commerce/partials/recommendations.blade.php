<section @class(['fs-pdp-related', 'commerce-related', 'commerce-related--'.$kind])>
    @php($relatedHeading = cms_global('storefront_pages')['product']['heading'] ?? null)
    <h2 class="fs-section__title">{{ $kind === 'related_products' ? (filled($relatedHeading) ? $relatedHeading : 'Pairs Well With') : $heading }}</h2>
    <div class="fs-pdp-related__grid">
        @foreach ($items->take(4) as $item)
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.product-card'), ['entry' => $item])
        @endforeach
    </div>
</section>
