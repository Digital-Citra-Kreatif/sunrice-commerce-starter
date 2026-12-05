{{--
    My Account → Addresses (replaces Commerce's account.addresses). $addresses, $editing, $showAddressForm.
    Furnishop: a compact title with a small Add button, the form when adding or editing, the addresses as
    open cards (two columns on wide screens), and an empty state with the Add button.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::view('account.layout'))

@section('commerce-account')
    @php($L = \Sunrice\Commerce\Storefront\Layout::class)
    @php($addUrl = commerce_url('commerce.account.addresses', ['add' => 1]).'#address-form')
    <header class="commerce-address-book__header fs-account-head">
        <h1 class="fs-account-title">{{ __('commerce::account.addresses.title') }}</h1>
        @if (! $showAddressForm && $addresses->isNotEmpty())
            <a href="{{ $addUrl }}" class="fs-pill-button">+ {{ __('commerce::account.addresses.add') }}</a>
        @endif
    </header>

    @if ($showAddressForm)
        @include($L::view('account.address-form'))
    @endif

    @if ($addresses->isNotEmpty())
        <div class="commerce-address-cards fs-address-cards">
            @foreach ($addresses as $address)
                @include($L::view('account.address-card'))
            @endforeach
        </div>
    @elseif (! $showAddressForm)
        @include($L::view('partials.empty'), [
            'title' => __('commerce::account.addresses.empty'),
            'text' => __('furnishop::theme.addresses_empty_text'),
            'icon' => 'home',
            'action' => ['url' => $addUrl, 'label' => __('commerce::account.addresses.add')],
        ])
    @endif
@endsection
