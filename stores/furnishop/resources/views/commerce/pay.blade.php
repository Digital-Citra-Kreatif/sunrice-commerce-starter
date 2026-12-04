{{--
    Pay an unpaid order, or choose another method. $order, $methods.
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    @php($L = \Sunrice\Commerce\Storefront\Layout::class)
    @php($money = app(\Sunrice\Commerce\Support\MoneyFormatter::class))
    <section class="commerce-pay-page fs-flow-page fs-narrow-flow">
        <header class="fs-flow-head">
            <div class="fs-eyebrow">Payment</div>
            <h1 class="fs-flow-title">{{ __('commerce::payments.pay_title', ['number' => $order->displayNumber()]) }}</h1>
        </header>
        @include($L::view('partials.messages'))
        <p class="fs-flow-lead">{{ __('commerce::checkout.order.amount_due', ['amount' => $money->format($order->isPartiallyPaid() ? $order->balanceDue() : $order->total)]) }}</p>
        <form method="POST" action="{{ commerce_url('commerce.order.pay.submit', ['key' => $order->order_key]) }}" class="commerce-form fs-surface-card">
            @csrf
            @php($data = new \Sunrice\Commerce\Checkout\CheckoutData(['payment_method' => $order->payment_method]))
            @include($L::view('partials.payment-methods'), ['paymentMethods' => $methods, 'data' => $data])
            <button type="submit" class="commerce-button commerce-button--primary">{{ __('commerce::payments.pay') }}</button>
        </form>
        <p style="margin-top:20px;"><a class="fs-underline-link" href="{{ $order->url() }}">{{ __('commerce::payments.back_to_order') }}</a></p>
    </section>
@endsection
