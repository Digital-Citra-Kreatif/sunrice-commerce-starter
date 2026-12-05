{{--
    My Account → Addresses (replaces Commerce's account.addresses). $addresses, $editing, $showAddressForm.
    Furnishop: a compact title with a small Add button, the form when adding or editing, the addresses as
    open cards (two columns on wide screens), and an empty state with the Add button (all in account.address-list,
    which Commerce's address popup swaps in after a save). With JavaScript, Add and Edit open the address popup
    (Commerce ≥ 0.6.13, account.address-dialog), the same as checkout's.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::view('account.layout'))

@section('commerce-account')
    @php($L = \Sunrice\Commerce\Storefront\Layout::class)
    <div class="fs-address-book" data-commerce-address-book>
        <div data-commerce-address-list>
            @include($L::view('account.address-list'))
        </div>
        @include($L::view('account.address-dialog'))
    </div>
@endsection
