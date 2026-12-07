{{--
    Above the sign-in page's forms (Sunrice Account ≥ 0.3.4 includes auth.intro there): on the way to
    checkout, why it asks to sign in. Plain text, flush with the tabs and fields.
--}}
@if (str_contains((string) \Sunrice\Account\Http\Controllers\Auth\Redirects::intended(request()), '/checkout'))
    <p class="fs-auth-checkout-note">{{ __('furnishop::theme.checkout_sign_in_note') }}</p>
@endif
