@extends(\Sunrice\Account\View\Layout::site())
@include(\Sunrice\Account\View\Layout::view('partials.push-styles'))

@section('content')
    @if (($tab ?? 'login') === 'register')
        <section class="account-auth">
            <h1 class="account-auth__title">{{ __('account::auth.register.title') }}</h1>
            @include(\Sunrice\Account\View\Layout::view('partials.messages'))
            @include(\Sunrice\Account\View\Layout::view('auth.register-form'), ['bag' => 'default', 'active' => true])
            <p class="account-auth__alt">
                <a href="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.login') }}">{{ __('account::auth.login.title') }}</a>
            </p>
        </section>
    @else
        <section class="account-auth sela-login">
            <h1 class="account-auth__title">{{ __('account::auth.login.title') }}</h1>
            @include(\Sunrice\Account\View\Layout::view('partials.messages'))

            <form method="POST" action="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.login.attempt') }}" class="account-form">
                @csrf
                <label class="account-field"><span>{{ __('account::auth.fields.email') }}</span>
                    <input type="email" name="email" @include(\Sunrice\Account\View\Layout::view('partials.aria'), ['name' => 'email']) value="{{ old('email') }}" required autocomplete="email" autofocus>
                    @include(\Sunrice\Account\View\Layout::view('partials.field-error'), ['name' => 'email'])
                    @if ($adminLogin && $errors->first('email') === __('account::auth.login.staff'))
                        <a href="{{ $adminLogin }}">{{ __('account::auth.login.admin') }}</a>
                    @endif
                </label>
                <label class="account-field"><span>{{ __('account::auth.fields.password') }}</span>
                    <input type="password" name="password" @include(\Sunrice\Account\View\Layout::view('partials.aria'), ['name' => 'password']) required autocomplete="current-password">
                    @include(\Sunrice\Account\View\Layout::view('partials.field-error'), ['name' => 'password'])
                </label>
                <label class="account-check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> {{ __('account::auth.login.remember') }}</label>
                {{ $captcha }}
                <button type="submit" class="account-button account-button--primary">{{ __('account::auth.login.submit') }}</button>
                @if ($codes)
                    <button type="submit" class="account-link sela-login__code" formaction="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.code.send') }}" formnovalidate>{{ __('account::auth.login.with_code') }}</button>
                @endif
            </form>
            <div class="sela-login__help">
                <a href="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.password.request') }}">{{ __('account::auth.login.forgot') }}</a>
                @if ($verifyEmail)
                    <a href="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.verification.notice') }}">{{ __('account::auth.login.no_link') }}</a>
                @endif
                @if ($google)
                    <a href="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.google') }}">{{ __('account::auth.login.with_google') }}</a>
                @endif
            </div>
            @if ($registration)
                <p class="account-auth__alt">
                    <a href="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.register') }}">{{ __('account::auth.register.title') }}</a>
                </p>
            @endif
        </section>
    @endif
@endsection
