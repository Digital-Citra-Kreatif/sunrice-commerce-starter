@extends('sela::layout')

@php
    use Sela\Storefront\CatalogLink;
    use Sunrice\Account\Facades\Account;
    use Sunrice\Account\Routing\AccountRoutes;
    use Sunrice\Cms\Models\Term;
    use Sunrice\Commerce\Catalog\ProductQuery;
    use Sunrice\Commerce\Catalog\StorefrontStructure;
    use Sunrice\Commerce\Storefront\Layout;

    $fields = $entry->values();
    $hero = $fields['image'] ?? null;
    $catalog = CatalogLink::url();
    $featured = commerce_feature('catalog') ? ProductQuery::make()->featured()->get(3) : collect();
    $taxonomy = app(StorefrontStructure::class)->taxonomy(config('commerce.catalog.category_taxonomy'));
    $categories = $taxonomy === null ? collect() : Term::query()->where('taxonomy_id', $taxonomy->id)
        ->whereNull('parent_id')->with('translations')->orderBy('sort_order')->orderBy('id')->limit(8)->get();
@endphp

@section('content')
    <section class="sela-hero" aria-labelledby="sela-title">
        <div class="sela-hero__content">
            <h1 id="sela-title">{{ $entry->title }}</h1>
            <p>{{ $fields['intro'] ?? '' }}</p>
            <a class="sela-cta" href="{{ $catalog }}">Jelajahi koleksi @include(Layout::view('partials.icon'), ['name' => 'arrow'])</a>
        </div>
        @if (is_object($hero))
            <img src="{{ $hero->url() }}" alt="{{ $hero->altIn() ?? '' }}" width="1500" height="1000" fetchpriority="high">
        @endif
    </section>
    @if ($featured->isNotEmpty())
        <section class="sela-section" aria-labelledby="sela-collection">
            <div class="sela-section__heading">
                <div>
                    <h2 id="sela-collection">Rajut pilihan</h2>
                    {!! $fields['body'] ?? '' !!}
                </div>
                <a class="sela-underlink" href="{{ $catalog }}">Lihat semua koleksi</a>
            </div>
            <div class="sela-featured">
                @foreach ($featured as $productEntry)
                    @include(Layout::view('partials.product-card'), ['entry' => $productEntry])
                @endforeach
            </div>
            @if ($categories->isNotEmpty())
                <nav class="sela-categories" aria-label="Kategori rajut">
                    @foreach ($categories as $category)
                        <a href="{{ $category->setRelation('taxonomy', $taxonomy)->url() }}">{{ $category->title() }}</a>
                    @endforeach
                </nav>
            @endif
        </section>
    @endif
    <section class="sela-section sela-material" aria-labelledby="sela-material-title">
        <img src="{{ asset('vendor/sela/photos/worktable.webp') }}" alt="Tekstur rajut, benang, dan gunting di meja kerja." width="764" height="764" loading="lazy">
        <div>
            <h2 id="sela-material-title">Rajut katun</h2>
            <p>Katun yang ringan dan lentur, nyaman dipakai berlapis.</p>
            <a class="sela-underlink" href="{{ url('/kisah') }}">Baca kisah Sela</a>
        </div>
    </section>
    <section class="sela-section sela-studio" aria-labelledby="sela-studio-title">
        <div>
            <h2 id="sela-studio-title">Ruang Sela</h2>
            <p>Kenali studio rajut kami di Bandung.</p>
            <a class="sela-underlink" href="{{ url('/toko') }}">Lihat studio</a>
        </div>
        <div>
            <h2>Akun Sela</h2>
            @if (config('sela.demo') && commerce_feature('vouchers'))
                <p>Pakai kode <strong>SELA10</strong> untuk potongan 10% pada pesanan pertama.</p>
            @endif
            @if (Account::user())
                <a class="sela-underlink" href="{{ AccountRoutes::url('sunrice.account.overview') }}">Akun saya</a>
            @else
                <a class="sela-underlink" href="{{ Account::signInUrl(portal: is_array(config('sunrice-account.portals.store')) ? 'store' : null) }}">Masuk</a>
            @endif
        </div>
    </section>
@endsection
