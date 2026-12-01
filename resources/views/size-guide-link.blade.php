@if (filled(app(\Sunrice\Commerce\Catalog\ProductContent::class)->forEntry($entry)['size_guide']))
    <p class="sela-size-guide"><a class="sela-underlink" href="#size-guide">Lihat panduan ukuran</a></p>
@endif
