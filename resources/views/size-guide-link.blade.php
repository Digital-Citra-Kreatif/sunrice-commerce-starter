@if (filled(app(\Sunrice\Commerce\Catalog\ProductContent::class)->forEntry($entry)['size_guide']))
    <p class="sela-size-guide"><a class="sela-underlink" href="#size-guide" data-commerce-dialog-open="size-guide-dialog">Lihat panduan ukuran</a></p>
@endif
