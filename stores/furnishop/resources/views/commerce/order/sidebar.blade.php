{{-- $order, $invoiceUrl, $canCancel. --}}
@php($S = \Sunrice\Commerce\Orders\OrderStatus::class)
<aside class="commerce-order__side">
    <dl class="commerce-order__states">
        <div><dt>{{ __('commerce::checkout.order.status') }}</dt><dd><span class="commerce-status commerce-status--{{ $S::shopperStatus($order) }}">{{ $S::shopperLabel($order) }}</span>@if ($cancelledText = $S::shopperCancellationText($order))<small class="commerce-order__cancelled">{{ $cancelledText }}</small>@endif</dd></div>
        @unless ($order->isQuote())
            <div><dt>{{ __('commerce::checkout.order.payment') }}</dt><dd>{{ $S::shopperPayment($order) }}</dd></div>
            @if ($delivery = $S::shopperFulfillment($order))<div class="commerce-order__delivery commerce-order__delivery--{{ $delivery['state'] }}"><dt>{{ $delivery['label'] }}</dt><dd>{{ $delivery['text'] }}</dd></div>@endif
        @endunless
        <div><dt>{{ __('commerce::checkout.order.date') }}</dt><dd>{{ commerce_time($order->placed_at, 'j F Y, H:i') }}</dd></div>
    </dl>

    @if ($order->shipping_address)
        <div class="commerce-order__address">
            <h2>{{ __('commerce::checkout.sections.shipping') }}</h2>
            <address>{!! nl2br(e($order->shippingAddress()->format($order->locale))) !!}</address>
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.pin-thumbnail'), ['address' => $order->shipping_address])
            @if ($order->shipping_method)<p>{{ $order->shipping_method['label'] ?? '' }}@if (! empty($order->shipping_method['eta'])) · {{ $order->shipping_method['eta'] }}@endif</p>@endif
        </div>
    @elseif ($order->meta('pickup'))
        <div class="commerce-order__address">
            <h2>{{ __('commerce::checkout.order.pickup') }}</h2>
            <p>{{ $order->meta('pickup.name') }}<br>{{ $order->meta('pickup.address') }}</p>
            @if ($order->meta('pickup.instructions'))<p>{{ $order->meta('pickup.instructions') }}</p>@endif
        </div>
    @endif

    @if ($order->billing_address && $order->billing_address !== $order->shipping_address)
        <div class="commerce-order__address">
            <h2>{{ __('commerce::checkout.sections.billing') }}</h2>
            <address>{!! nl2br(e($order->billingAddress()->format($order->locale))) !!}</address>
        </div>
    @endif

    @foreach ($order->isPickup() ? [] : $order->shipments as $shipment)
        <div class="commerce-order__shipment">
            <h3>{{ __('commerce::checkout.order.shipment', ['courier' => $shipment->courier_name ?? $shipment->courier]) }}</h3>
            @if ($shipment->tracking_number)
                <p>{{ __('commerce::checkout.order.tracking') }}:
                    @if ($shipment->tracking_url)<a href="{{ $shipment->tracking_url }}" target="_blank" rel="noopener">{{ $shipment->tracking_number }}</a>@else{{ $shipment->tracking_number }}@endif
                </p>
            @endif
        </div>
    @endforeach

    <div class="commerce-order__actions">
        @if ($invoiceUrl ?? null)
            <a href="{{ $invoiceUrl }}" target="_blank" rel="noopener" class="commerce-button commerce-button--secondary">{{ __('commerce::documents.download') }}</a>
        @endif
        @if ($canCancel ?? false)
            @include(\Sunrice\Commerce\Storefront\Layout::view('partials.order-cancel'), ['cancelUrl' => commerce_url('commerce.order.cancel', ['key' => $order->order_key])])
        @endif
    </div>
</aside>
