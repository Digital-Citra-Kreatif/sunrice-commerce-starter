{{-- Furnishop's thank-you under the order page's heading (first view after checkout only, Commerce ≥ 0.6.110): the CMS's
     "Storefront pages → Order" heading and intro when set, else Commerce's line. $order. --}}
@php($copy = cms_global('storefront_pages')['order'] ?? [])
@if (filled($copy['heading'] ?? null))<p class="commerce-order__thanks">{{ $copy['heading'] }}</p>@endif
<p @class(['commerce-order__thanks' => blank($copy['heading'] ?? null), 'commerce-order__intro' => filled($copy['heading'] ?? null)])>{{ filled($copy['intro'] ?? null) ? $copy['intro'] : __('commerce::checkout.order.thanks') }}</p>
