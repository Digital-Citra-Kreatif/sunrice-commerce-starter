{{--
    "I have paid": the confirmation form for $order (the signed-in account's) and its pending $payment.
    $accounts (bank accounts paid into), $proofRequired, $captcha (widget data or null).
--}}
@extends(\Sunrice\Commerce\Storefront\Layout::name())

@section('content')
    @include(\Sunrice\Commerce\Storefront\Layout::view('partials.assets'))
    @php($L = \Sunrice\Commerce\Storefront\Layout::class)
    @php($money = app(\Sunrice\Commerce\Support\MoneyFormatter::class))
    <section class="commerce-confirm-page fs-flow-page fs-narrow-flow">
        <header class="fs-flow-head">
            <div class="fs-eyebrow">Payment Verification</div>
            <h1 class="fs-flow-title">{{ __('commerce::payments.confirm.title') }}</h1>
        </header>
        @include($L::view('partials.messages'))
        @error('order')<p class="commerce-message commerce-message--error" role="alert">{{ $message }}</p>@enderror

        @if (! $payment)
            <div class="fs-surface-card">
                <p>{{ __('commerce::payments.confirm.not_open') }}</p>
                <p style="margin-top:16px;"><a class="fs-underline-link" href="{{ $order->url() }}">{{ __('commerce::payments.back_to_order') }}</a></p>
            </div>
        @else
            <p class="fs-flow-lead">{{ __('commerce::checkout.order.title', ['number' => $order->displayNumber()]) }} &middot; {{ __('commerce::checkout.order.amount_due', ['amount' => $money->format($payment->amount)]) }}</p>
            <form method="POST" action="{{ commerce_url('commerce.confirm-payment.submit') }}" enctype="multipart/form-data" class="commerce-form fs-surface-card">
                @csrf <x-honeypot />
                <input type="hidden" name="order" value="{{ $order->order_key }}">
                <label class="commerce-field"><span>{{ __('commerce::payments.confirm.sender_name') }} *</span>
                    <input type="text" name="sender_name" value="{{ old('sender_name', $order->customer_name) }}" required {{ commerce_field_error_attributes('sender_name') }}>
                    @include($L::view('partials.field-error'), ['name' => 'sender_name'])</label>
                <label class="commerce-field"><span>{{ __('commerce::payments.confirm.sender_bank') }}</span>
                    <input type="text" name="sender_bank" value="{{ old('sender_bank') }}" {{ commerce_field_error_attributes('sender_bank') }}>
                    @include($L::view('partials.field-error'), ['name' => 'sender_bank'])</label>
                <label class="commerce-field"><span>{{ __('commerce::payments.confirm.amount') }} *</span>
                    <input type="number" name="amount" value="{{ old('amount', $payment->amount) }}" min="1" required inputmode="numeric" {{ commerce_field_error_attributes('amount') }}>
                    @include($L::view('partials.field-error'), ['name' => 'amount'])</label>
                <label class="commerce-field"><span>{{ __('commerce::payments.confirm.date') }} *</span>
                    <input type="date" name="transferred_at" value="{{ old('transferred_at', \Sunrice\Commerce\Support\StoreTime::today()) }}" max="{{ \Sunrice\Commerce\Support\StoreTime::today() }}" required {{ commerce_field_error_attributes('transferred_at') }}>
                    @include($L::view('partials.field-error'), ['name' => 'transferred_at'])</label>
                @if ($accounts)
                    <label class="commerce-field"><span>{{ __('commerce::payments.confirm.account') }} *</span>
                        <select name="account" required {{ commerce_field_error_attributes('account') }}>
                            @foreach ($accounts as $i => $account)
                                <option value="{{ $i }}" @selected((string) old('account') === (string) $i)>{{ $account['bank'] }} · {{ $account['number'] }} · {{ $account['holder'] }}</option>
                            @endforeach
                        </select>
                        @include($L::view('partials.field-error'), ['name' => 'account'])</label>
                @endif
                <label class="commerce-field"><span>{{ __('commerce::payments.confirm.proof') }} @if ($proofRequired)*@endif</span>
                    <input type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" @required($proofRequired) {{ commerce_field_error_attributes('proof', 'confirm-proof-help') }}>
                    <small id="confirm-proof-help">{{ __('commerce::payments.confirm.proof_help') }}</small>
                    @include($L::view('partials.field-error'), ['name' => 'proof'])</label>
                <label class="commerce-field"><span>{{ __('commerce::payments.confirm.note') }}</span>
                    <textarea name="note" rows="2" maxlength="500" {{ commerce_field_error_attributes('note') }}>{{ old('note') }}</textarea>
                    @include($L::view('partials.field-error'), ['name' => 'note'])</label>
                @if (filled((string) ($captcha ?? '')))
                    {{ $captcha }}
                    @include($L::view('partials.field-error'), ['name' => 'captcha'])
                @endif
                <button type="submit" class="commerce-button commerce-button--primary">{{ __('commerce::payments.confirm.submit') }}</button>
            </form>
        @endif
    </section>
@endsection
