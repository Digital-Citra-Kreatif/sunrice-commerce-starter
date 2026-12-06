{{--
    Reference product card — stitch.google.com/projects/17928708601499208564
    ("Catalog — Editorial"): square image, save heart, finish swatches, name and price.
    Swatches come from the first option whose terms have a `swatch` hex (as the
    package's own card and variant picker read them); choosing one shows that
    variant's image when it has one and links the card to it (?variant=<uid>).
    A variable product with different prices shows "From <lowest>". On sale: the old price struck
    through and "-20%" on the photo; a flash sale adds its countdown under the price (Commerce 0.6.43).
    Usage: <x-furnishop::product-card :entry="$entry" />
--}}
@props(['entry'])

@php
    $card = commerce_product($entry);
    $images = collect((commerce_values($entry)['gallery'] ?? null) ?? [])->filter(fn ($image) => is_object($image))->values();
    $onSale = $card && filled($card->price['compareFormatted'] ?? null);
    $priceLabel = $card === null ? '' : ($card->price['isRange'] && $card->price['from'] !== null
        ? __('commerce::storefront.price.from', ['price' => app(\Sunrice\Commerce\Support\MoneyFormatter::class)->format((int) $card->price['from'])])
        : $card->price['formatted']);
    $productUrl = $entry->url();
    $maxSwatches = 4;
    // "Sold out" only when no finish can be bought (every variant out of stock, none on backorder).
    $soldOut = $card?->soldOut() ?? false;
    // A set that saves against its pieces bought separately: "Set · Save 12%" (Commerce >= 0.6.37).
    $setSavings = $card?->bundleSavings();

    /** @var array<int, array{label: string, hex: string, url: string|null, image: string|null}> $swatches */
    $swatches = [];
    if ($card && $card->isVariable()) {
        $variants = collect($card->variants);
        foreach ($card->product->options as $option) {
            $values = $option->values
                ->map(fn ($value) => ['value' => $value, 'hex' => $value->term?->translations->first()?->data['swatch'] ?? null])
                ->filter(fn ($value) => is_string($value['hex']) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value['hex']));
            if ($values->isEmpty()) {
                continue;
            }
            $swatches = $values->map(function (array $value) use ($variants, $option, $images, $productUrl): array {
                $matching = $variants->filter(fn ($variant) => ($variant['options'][$option->uid] ?? null) === $value['value']->uid);
                $variant = $matching->firstWhere('stock', '!=', 'out_of_stock') ?? $matching->first();
                $image = $variant !== null && $variant['image'] !== null ? $images->first(fn ($media) => (int) $media->id === (int) $variant['image']) : null;

                return [
                    'label' => (string) ($value['value']->label ?? $value['value']->term?->title() ?? ''),
                    'hex' => $value['hex'],
                    'url' => $variant !== null && $productUrl !== null ? $productUrl.'?variant='.urlencode((string) $variant['uid']) : null,
                    'image' => $image ? ($image->url('medium') ?: $image->url()) : null,
                ];
            })->values()->all();
            break;
        }
    }
@endphp

<article @class(["fs-card group", "fs-card--sold-out" => $soldOut]) data-fs-card>
    <div class="fs-card__media-wrap relative aspect-square w-full rounded-[16px] bg-surface-card overflow-hidden">
        <a href="{{ $productUrl }}" class="fs-card__media-link block w-full h-full" aria-label="{{ $entry->title }}" data-fs-card-link>
            @if ($images->isNotEmpty())
                <img class="fs-card__img w-full h-full object-cover" src="{{ $images[0]->url('medium') ?: $images[0]->url() }}" alt="" loading="lazy" width="600" height="600" data-fs-card-image>
            @endif
        </a>
        @if ($soldOut)
            <span class="fs-card__badge fs-card__badge--sold-out">{{ __('furnishop::theme.sold_out_badge') }}</span>
        @elseif ($setSavings !== null)
            <span class="fs-card__badge fs-card__badge--set">{{ $setSavings['percent'] > 0 ? __('commerce::storefront.bundle.badge', ['percent' => $setSavings['percent']]) : __('commerce::storefront.bundle.badge_plain') }}</span>
        @elseif ($onSale && ($percentOff = $card->percentOff()) !== null)
            {{-- Commerce 0.6.43: how much is off, in the Sold out badge's spot and style. --}}
            <span class="fs-card__badge fs-card__badge--sale">{{ __('commerce::storefront.price.percent_off', ['percent' => $percentOff]) }}</span>
        @endif

        @if ($card && commerce_feature('wishlist') && \Illuminate\Support\Facades\Route::has('commerce.wishlist.add'))
            <div class="fs-card__wishlist absolute flex items-center justify-center">
                @include(\Sunrice\Commerce\Storefront\Layout::view('partials.wishlist-button'), [
                    'productId' => $card->id(),
                    'saved' => app(\Sunrice\Commerce\Wishlist\WishlistManager::class)->has($card->id()),
                    'compact' => true,
                ])
            </div>
        @endif
    </div>

    <div class="fs-card__bottom flex flex-col">
        @if ($swatches !== [])
            <div class="fs-card__finishes" role="group" aria-label="{{ trans_choice('commerce::storefront.theme.colors', count($swatches), ['count' => count($swatches)]) }}">
                @foreach (array_slice($swatches, 0, $maxSwatches) as $swatch)
                    <button type="button" class="fs-card__finish" style="--swatch: {{ $swatch['hex'] }}" title="{{ $swatch['label'] }}" aria-pressed="false"
                        data-fs-card-swatch @if ($swatch['url']) data-url="{{ $swatch['url'] }}" @endif @if ($swatch['image']) data-image="{{ $swatch['image'] }}" @endif>
                        <span class="commerce-visually-hidden">{{ $swatch['label'] }}</span>
                    </button>
                @endforeach
                @if (count($swatches) > $maxSwatches)
                    <a href="{{ $productUrl }}" class="fs-card__finish-more" data-fs-card-link>+{{ count($swatches) - $maxSwatches }}<span class="commerce-visually-hidden"> {{ $entry->title }}</span></a>
                @endif
            </div>
        @else
            <div class="fs-card__finishes" aria-hidden="true"></div>
        @endif
        <a href="{{ $productUrl }}" class="fs-card__title" data-fs-card-link>{{ $entry->title }}</a>
        @if ($card && ! $card->price['hidden'])
            <span class="fs-card__price tabular-nums">
                {{ $priceLabel }}
                @if ($onSale)<del class="fs-card__compare">{{ $card->price['compareFormatted'] }}</del>@endif
            </span>
            {{-- Commerce 0.6.43: a running flash sale's countdown, or when an announced one starts. --}}
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.flash-card'), ['product' => $card])
        @endif
        @if ($card)
            {{-- "Beli banyak hemat s.d. 10%" when bulk prices apply (Commerce 0.6.37, bulk-hint pattern). --}}
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.bulk-hint'), ['product' => $card])
        @endif
    </div>
</article>
