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
        </div>
    @endif
    @include(\Sunrice\Account\View\Layout::view('partials.navigation'), ['items' => app(\Sunrice\Account\MyAccount\Navigation::class)->items()])
</aside>
