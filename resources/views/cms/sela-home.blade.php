@extends('sela::layout')

@php
    use Sunrice\Account\Routing\AccountRoutes;
    use Sunrice\Cms\Models\Term;
    use Sunrice\Commerce\Catalog\ProductQuery;
    use Sunrice\Commerce\Catalog\StorefrontStructure;
    use Sunrice\Commerce\Storefront\Layout;

    $fields = $entry->values();
    $hero = $fields['image'] ?? null;
    $catalog = url(config('sela.catalog_path'));
    $featured = commerce_feature('catalog') ? ProductQuery::make()->featured()->get(3) : collect();
    $taxonomy = app(StorefrontStructure::class)->taxonomy(config('commerce.catalog.category_taxonomy'));
    $categories = $taxonomy === null ? collect() : Term::query()->where('taxonomy_id', $taxonomy->id)
        ->whereNull('parent_id')->with('translations')->orderBy('sort_order')->orderBy('id')->limit(8)->get();
@endphp

@section('content')
    <section class="sela-hero" aria-labelledby="sela-title">
        <div class="sela-hero__content">
            <span class="sela-edition">Koleksi perdana Sela</span>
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
                    <h2 id="sela-collection">Pilihan sehari-hari</h2>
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
            <h2 id="sela-material-title">Dekat dengan seratnya.</h2>
            <p>Katun memberi ruang untuk udara lewat di antara jerat. Kami memilih benang dan kerapatan yang membuat rajut tetap lentur saat dipakai berlapis.</p>
            <a class="sela-underlink" href="{{ url('/kisah') }}">Baca kisah Sela</a>
        </div>
    </section>
    <section class="sela-section sela-studio" aria-labelledby="sela-studio-title">
        <div>
            <h2 id="sela-studio-title">Ruang Sela</h2>
            <p>Kenali konsep studio kami, tempat melihat lebih dekat tekstur dan bentuk koleksi.</p>
            <a class="sela-underlink" href="{{ url('/toko') }}">Lihat konsep studio</a>
        </div>
        <div>
            <h2>Akun Sela</h2>
            <p>Masuk untuk melanjutkan belanja dan melihat riwayat pesanan Anda.</p>
            @if (config('sela.demo') && commerce_feature('vouchers'))
                <p>Coba kode <strong>SELA10</strong> untuk potongan 10% pada pesanan pertama.</p>
            @endif
            <a class="sela-underlink" href="{{ AccountRoutes::url('sunrice.account.overview') }}">Buka akun</a>
        </div>
    </section>
@endsection
