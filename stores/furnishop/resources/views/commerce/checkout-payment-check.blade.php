@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    <section class="commerce-pay-page fs-flow-page fs-narrow-flow">
        <header class="fs-flow-head">
            <div class="fs-eyebrow">Order Status</div>
            <h1 class="fs-flow-title">{{ __('commerce::checkout.title') }}</h1>
        </header>
        <div class="fs-surface-card">
            <p>{{ __('commerce::checkout.errors.payment_status') }}</p>
            <p style="margin-top:18px;"><a class="commerce-button commerce-button--primary" href="{{ commerce_url('commerce.checkout') }}">{{ __('commerce::checkout.retry_payment_status') }}</a></p>
        </div>
    </section>
@endsection
