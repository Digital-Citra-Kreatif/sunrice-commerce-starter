{{--
    Furnishop's saved address (replaces Commerce's account.address-card, an accordion): always open as a
    card, its label (or recipient) with a "Default" badge (one for both defaults), the address, and Edit / Delete. Delete asks first
    with Commerce's confirm dialog (partials.confirm-dialog); Edit opens Commerce's address popup. $address, $addresses and $showAddressForm.
--}}
<article class="commerce-address-card fs-address-card">
    <header class="fs-address-card__head">
        <strong class="fs-address-card__label">{{ $address->label ?: $address->name }}</strong>
        @if ($address->default_shipping || $address->default_billing)
            <span class="fs-address-card__badges">
                @if ($address->default_shipping && $address->default_billing)
                    <span class="fs-badge" title="{{ __('commerce::account.addresses.default_shipping') }} · {{ __('commerce::account.addresses.default_billing') }}">{{ __('furnishop::theme.address_default') }}</span>
                @elseif ($address->default_shipping)
                    <span class="fs-badge">{{ __('commerce::account.addresses.default_shipping') }}</span>
                @else
                    <span class="fs-badge">{{ __('commerce::account.addresses.default_billing') }}</span>
                @endif
            </span>
        @endif
    </header>
    <address class="fs-address-card__text">{!! nl2br(e(\Sunrice\Commerce\Support\Address::fromArray($address->toAddress())->format())) !!}</address>
    <div class="fs-address-card__actions">
        <a class="fs-pill-button" href="{{ commerce_url('commerce.account.addresses', ['edit' => $address->id]) }}#address-form" {{ commerce_address_dialog_attributes($address) }}>{{ __('commerce::account.addresses.edit') }}</a>
        <form method="POST" action="{{ commerce_url('commerce.account.addresses.delete', ['address' => $address->id]) }}" data-commerce-confirm>
            @csrf
            @method('DELETE')
            <button type="submit" class="fs-pill-button fs-pill-button--quiet" data-commerce-confirm-open aria-haspopup="dialog">{{ __('commerce::account.addresses.delete') }}</button>
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.confirm-dialog'), ['id' => 'address-'.$address->id, 'title' => __('commerce::account.addresses.delete_confirm'), 'text' => __('commerce::account.addresses.delete_text'), 'confirm' => __('commerce::account.addresses.delete_button')])
        </form>
    </div>
</article>
