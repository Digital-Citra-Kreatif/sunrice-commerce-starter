{{--
    Variant picker: one radio group per option. Without JavaScript the
    chosen options are posted (options[<option id>] = <value id>) and the
    cart finds the variant; with it, the price, stock and button follow
    the choice, and values no variant can be bought with say "sold out".
    $product: ProductView.
--}}
@php($current = ($default ?? $product->defaultVariant())?->uid)
@php($defaultOptions = collect($product->variants)->firstWhere('uid', $current)['options'] ?? ($product->variants[0]['options'] ?? []))
<div class="commerce-picker" data-commerce-picker="{{ $product->variantsJson() }}">
    <input type="hidden" name="product" value="{{ $product->product->id }}">
    @foreach ($product->options as $option)
        @php($optionModel = $product->product->options->firstWhere('uid', $option['id']))
        @php($swatches = collect($option['values'])->mapWithKeys(fn ($value) => [$value['id'] => $optionModel?->values->firstWhere('uid', $value['id'])?->term?->translations->first()?->data['swatch'] ?? null])
            ->map(fn ($hex) => is_string($hex) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $hex) ? $hex : null))
        @php($isSwatch = $swatches->isNotEmpty() && $swatches->every(fn ($hex) => $hex !== null))
        <fieldset @class(['commerce-picker__option', 'commerce-picker__option--swatches' => $isSwatch])>
            <legend>{{ $option['name'] }}</legend>
            @if ($isSwatch)
                <span class="commerce-picker__chosen" data-commerce-chosen aria-hidden="true">{{ collect($option['values'])->firstWhere('id', $defaultOptions[$option['id']] ?? null)['label'] ?? '' }}</span>
            @endif
            @foreach ($option['values'] as $value)
                @php($buyable = collect($product->variants)->contains(fn ($v) => ($v['options'][$option['id']] ?? null) === $value['id'] && $v['stock'] !== 'out_of_stock'))
                @php($inputId = 'opt-'.$product->product->id.'-'.$option['id'].'-'.$value['id'])
                <span class="commerce-picker__value">
                    <input type="radio" id="{{ $inputId }}" name="options[{{ $option['id'] }}]" value="{{ $value['id'] }}" data-commerce-option="{{ $option['id'] }}" data-label="{{ $value['label'] }}"
                        @checked(($defaultOptions[$option['id']] ?? null) === $value['id']) @if (! $buyable) aria-describedby="{{ $inputId }}-soldout" @endif required>
                    @if ($isSwatch)
                        <label for="{{ $inputId }}" class="commerce-picker__swatch" style="--swatch: {{ $swatches[$value['id']] ?? 'transparent' }}" title="{{ $value['label'] }}"><span class="commerce-visually-hidden">{{ $value['label'] }}</span></label>
                        {{-- Furnishop: every swatch is named under its circle (a colour alone doesn't say "Smoked Teak"). --}}
                        <span class="fs-swatch-caption" aria-hidden="true">{{ $value['label'] }}</span>
                    @else
                        <label for="{{ $inputId }}">{{ $value['label'] }}</label>
                    @endif
                    @if (! $buyable)<span id="{{ $inputId }}-soldout" class="commerce-picker__soldout">{{ __('commerce::storefront.stock.out_of_stock') }}</span>@endif
                </span>
            @endforeach
        </fieldset>
    @endforeach
    <p class="commerce-picker__unavailable" data-commerce-unavailable role="status" aria-live="polite" hidden>{{ __('commerce::storefront.product.unavailable') }}</p>
</div>
{{-- The picker's script (Commerce's inline one, same code) lives at the top of furnishop.js: deferred, it still runs
     before commerce.js, and the product page's HTML stays ~1.3 KB (compressed) smaller. --}}
