{{--
    The toolbar above a product listing: the result count ("Showing 1–12 of
    14 products"), the filter button on small screens, the sort and the
    grid/list switch. $query (Catalog\ProductQuery), $perPage (the listing's
    page size), $filterButton ('drawer': opens commerce.js' filter drawer).
    The sort joins the filter form (form="commerce-filters", data-commerce-sort),
    so it applies in place and the address stays the clean one Commerce's
    FilterUrls writes; the view links come from FilterUrls too.
--}}
@php
    $L = \Sunrice\Commerce\Storefront\Layout::class;
    $filterUrls = app(\Sunrice\Commerce\Catalog\FilterUrls::class);
    $filterState = $filterUrls->current()->withoutOther(['page', 'view']);
    $table = request('view') === 'table';
    $totalCount = $totalCount ?? $query->count();
    $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage();
    $firstItem = ($currentPage - 1) * $perPage + 1;
    $lastItem = min($currentPage * $perPage, $totalCount);
    $range = $firstItem === $lastItem ? $firstItem : $firstItem.'–'.$lastItem;
    $pricesVisible = app(\Sunrice\Commerce\Catalog\PriceVisibility::class)->visible();
    $currentSort = $filterState->sort ?? 'featured';
    $activeFilterCount = $filterState->count();
@endphp

<div class="fs-catalog-toolbar" data-fs-catalog-toolbar>
    @if ($totalCount > 0 && $firstItem <= $totalCount)
        <p class="fs-catalog-toolbar__count commerce-products__count tabular-nums">{{ trans_choice('commerce::storefront.listing.showing', $totalCount, ['range' => $range, 'count' => $totalCount]) }}</p>
    @endif

    <div class="fs-catalog-toolbar__controls">
        @if (($filterButton ?? null) === 'drawer')
            <button type="button" class="fs-catalog-toolbar__filter commerce-listing__filter-button" data-commerce-filters-open aria-controls="commerce-filters" aria-expanded="false" hidden>
                @include($L::view('partials.icon'), ['name' => 'filter'])
                <span>{{ __('Filters') }}</span>
                <span class="fs-catalog-filters__count" data-commerce-filters-count data-label="{{ __('commerce::storefront.listing.active_count') }}" @if ($activeFilterCount === 0) hidden @endif>{{ $activeFilterCount ?: '' }}</span>
            </button>
        @endif

        <div class="fs-catalog-toolbar__sort">
            <label for="fs-catalog-sort" class="fs-catalog-toolbar__label">{{ __('commerce::storefront.listing.sort') }}</label>
            <select id="fs-catalog-sort" name="{{ $filterUrls->param('sort') }}" form="commerce-filters" class="plinth-sort fs-catalog-toolbar__select" data-commerce-sort>
                @foreach (\Sunrice\Commerce\Catalog\ProductQuery::SORTS as $sort)
                    @continue(! $pricesVisible && str_contains($sort, 'price'))
                    <option value="{{ $sort }}" @selected($currentSort === $sort)>{{ __('commerce::storefront.listing.sorts.'.$sort) }}</option>
                @endforeach
            </select>
            <button type="submit" form="commerce-filters" class="fs-catalog-toolbar__sort-submit" data-commerce-sort-apply>{{ __('commerce::storefront.listing.apply') }}</button>
        </div>

        <nav class="fs-catalog-toolbar__views" aria-label="{{ __('commerce::storefront.listing.view') }}">
            <a href="{{ $filterUrls->url($filterState) }}" aria-label="{{ __('commerce::storefront.listing.grid') }}"
                title="{{ __('commerce::storefront.listing.grid') }}" @unless ($table) aria-current="true" @endunless>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">
                    <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>
                </svg>
            </a>
            <a href="{{ $filterUrls->url($filterState, extra: ['view' => 'table']) }}" aria-label="{{ __('commerce::storefront.listing.table') }}"
                title="{{ __('commerce::storefront.listing.table') }}" @if ($table) aria-current="true" @endif>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">
                    <path d="M4 5h4v4H4zM11 7h9M4 15h4v4H4zM11 17h9"/>
                </svg>
            </a>
        </nav>
    </div>
</div>
