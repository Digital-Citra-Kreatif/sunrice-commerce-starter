{{-- <x-starter::icon name="bag" />: Commerce's storefront icon (partials.icon), so every store uses the same set and a published override. --}}
@props(['name'])
@include(\Sunrice\Commerce\Storefront\Layout::view('partials.icon'), ['name' => $name])
