{{--
    Furnishop's address book body (replaces Commerce's account.address-list): the title with a small Add button,
    the page's form for ?add=1 / ?edit=N (no JavaScript), the cards or the empty state. Commerce's address popup
    swaps this in after a save ($showAddressForm false). $addresses, $editing, $showAddressForm.
--}}
@php($L = \Sunrice\Commerce\Storefront\Layout::class)
@php($addUrl = commerce_url('commerce.account.addresses', ['add' => 1]).'#address-form')
<header class="commerce-address-book__header fs-account-head">
    <h1 class="fs-account-title">{{ __('commerce::account.addresses.title') }}</h1>
    @if (! ($showAddressForm ?? false) && $addresses->isNotEmpty())
        <a href="{{ $addUrl }}" class="fs-pill-button" {{ commerce_address_dialog_attributes() }}>+ {{ __('commerce::account.addresses.add') }}</a>
    @endif
</header>

@if ($showAddressForm ?? false)
    @include($L::view('account.address-form'))
@endif

@if ($addresses->isNotEmpty())
    <div class="commerce-address-cards fs-address-cards">
        @foreach ($addresses as $address)
            @include($L::view('account.address-card'))
        @endforeach
    </div>
@elseif (! ($showAddressForm ?? false))
    @include($L::view('partials.empty'), [
        'title' => __('commerce::account.addresses.empty'),
        'text' => __('furnishop::theme.addresses_empty_text'),
        'icon' => 'home',
        'action' => ['url' => $addUrl, 'label' => __('commerce::account.addresses.add'), 'attributes' => commerce_address_dialog_attributes()],
    ])
@endif
