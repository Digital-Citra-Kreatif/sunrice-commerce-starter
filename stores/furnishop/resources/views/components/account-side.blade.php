{{--
    Furnishop's My Account side: a greeting with the customer's real name (or "Welcome back" and the
    email when the account only has the email's first part as its name, Customer::realName()), then
    the account menu. Used by the account layout and by the wishlist page while signed in, so the
    wishlist reads as one of the account's tabs.
--}}
@php
    $accountUser = commerce_customer();
    $accountCustomer = \Sunrice\Commerce\Facades\Commerce::customer();
    $accountEmail = (string) ($accountCustomer?->email ?: $accountUser?->getAttribute('email'));
    $accountName = $accountCustomer?->realName();
    $accountFirstName = $accountName !== null ? \Illuminate\Support\Str::before($accountName, ' ') : null;
    $accountInitial = mb_strtoupper(mb_substr($accountName ?? $accountEmail, 0, 1));
@endphp
<aside class="fs-account__side">
    @if ($accountUser)
        <div class="fs-account__hello">
            <span class="fs-account__avatar" aria-hidden="true">{{ $accountInitial }}</span>
            <p class="fs-account__who">
                <span class="fs-account__greeting">{{ $accountFirstName !== null ? __('furnishop::theme.account_hello', ['name' => $accountFirstName]) : __('furnishop::theme.account_welcome') }}</span>
                @if ($accountEmail !== '')<span class="fs-account__email">{{ $accountEmail }}</span>@endif
            </p>
            {{-- Sign out, on every account tab: an icon button beside the greeting. With JS it asks first in a
                 small sheet (no signing out by a stray tap); without JS the button signs out straight away. --}}
            <form method="POST" action="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.logout') }}" class="fs-account__signout" data-fs-signout>
                @csrf
                <button type="submit" class="fs-account__signout-button">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5"/><path d="M5 12h11"/></svg>
                    <span>{{ __('account::auth.logout') }}</span>
                </button>
            </form>
            <dialog class="fs-signout-dialog" data-fs-signout-dialog aria-labelledby="fs-signout-title">
                <p class="fs-signout-dialog__title" id="fs-signout-title">{{ __('furnishop::theme.account_signout_title') }}</p>
                <p class="fs-signout-dialog__text">{{ __('furnishop::theme.account_signout_text') }}</p>
                <div class="fs-signout-dialog__actions">
                    <button type="button" class="fs-signout-dialog__cancel" data-fs-signout-cancel>{{ __('furnishop::theme.account_signout_cancel') }}</button>
                    <button type="button" class="fs-signout-dialog__confirm" data-fs-signout-confirm>{{ __('account::auth.logout') }}</button>
                </div>
            </dialog>
        </div>
    @endif
    @include(\Sunrice\Account\View\Layout::view('partials.navigation'), ['items' => app(\Sunrice\Account\MyAccount\Navigation::class)->items()])
</aside>
