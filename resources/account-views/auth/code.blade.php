@extends(\Sunrice\Account\View\Layout::site())
@include(\Sunrice\Account\View\Layout::view('partials.push-styles'))

@section('content')
    <section class="account-auth sela-code">
        <h1 class="account-auth__title">{{ __('account::auth.code.title') }}</h1>
        <p id="sela-code-note" class="sela-code__note" @if (session('account.status')) role="status" @endif>
            {{ session('account.status') ?: __(($open ?? false) ? 'account::auth.code.where_open' : 'account::auth.code.where', ['email' => $email]) }}
        </p>
        @if (session('account.error'))
            <p class="account-message account-message--error" role="alert">{{ session('account.error') }}</p>
        @endif
        @error('captcha')
            <p class="account-message account-message--error" role="alert">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.code.consume') }}" class="account-form">
            @csrf
            <label class="account-field"><span>{{ __('account::auth.code.label') }}</span>
                <input type="text" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="20"
                    aria-describedby="sela-code-note{{ $errors->has('code') ? ' account-error-code' : '' }}"
                    @error('code') aria-invalid="true" @enderror autofocus>
                @error('code')
                    <span role="alert">
                        @include(\Sunrice\Account\View\Layout::view('partials.field-error'), ['name' => 'code'])
                    </span>
                @enderror
            </label>
            <label class="account-check"><input type="checkbox" name="remember" value="1" @checked(old('remember', $remember))> {{ __('account::auth.login.remember') }}</label>
            <button type="submit" class="account-button account-button--primary">{{ __('account::auth.code.submit') }}</button>
        </form>

        <div class="sela-code__actions">
            <form method="POST" action="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.code.send') }}">
                @csrf
                <input type="hidden" name="email" value="{{ $email }}">
                @if ($remember)
                    <input type="hidden" name="remember" value="1">
                @endif
                <button type="submit" class="account-link" @error('email') aria-describedby="account-error-email" @enderror>{{ __('account::auth.code.resend') }}</button>
            </form>
            <a href="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.login') }}">{{ __('account::auth.reset.back') }}</a>
        </div>
        @error('email')
            <div role="alert">
                @include(\Sunrice\Account\View\Layout::view('partials.field-error'), ['name' => 'email'])
            </div>
        @enderror
    </section>
@endsection
