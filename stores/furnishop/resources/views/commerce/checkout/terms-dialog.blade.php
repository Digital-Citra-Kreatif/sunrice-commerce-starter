{{--
    Furnishop override of Commerce's checkout terms popup: the same shell as the address popup
    (title with × on the right, the text scrolling in between, the button fixed at the bottom; full
    screen on phones). Both close buttons are dialog-form buttons, so no script is needed.
    $termsContent contains the published CMS title, locale, intro and sanitized body.
--}}
@php($lang = str_replace('_', '-', $termsContent['locale']))
<dialog id="checkout-terms-dialog" class="commerce-checkout-address-dialog commerce-checkout-terms-dialog fs-terms-dialog" data-commerce-terms-dialog aria-labelledby="checkout-terms-title">
    <header class="commerce-address-dialog__header">
        <h2 id="checkout-terms-title" tabindex="-1" autofocus lang="{{ $lang }}">{{ $termsContent['title'] ?: __('commerce::checkout.terms_link') }}</h2>
        <form method="dialog">
            <button type="submit" class="commerce-dialog__close commerce-address-dialog__close" aria-label="{{ __('commerce::storefront.dialog.close') }}">@include(\Sunrice\Commerce\Storefront\Layout::view('partials.icon'), ['name' => 'close'])</button>
        </form>
    </header>
    <div class="commerce-checkout-address-dialog__body commerce-prose fs-terms-dialog__body" role="region" aria-labelledby="checkout-terms-title"
        tabindex="0" lang="{{ $lang }}" dir="auto">
        @if (filled($termsContent['intro']))
            <p class="fs-terms-dialog__intro">{{ $termsContent['intro'] }}</p>
        @endif
        {!! $termsContent['body'] !!}
    </div>
    <footer class="fs-terms-dialog__footer">
        <form method="dialog">
            <button type="submit" class="commerce-button commerce-button--primary">{{ __('commerce::checkout.close_terms') }}</button>
        </form>
    </footer>
</dialog>
