{{--
    Furnishop's My Account menu (replaces account::partials.navigation). On phones one row of tabs
    that scrolls sideways when there are more than fit (no wrapping pills), the current one
    underlined; on wide screens a list in the side column. Sign out is the quiet last item of the
    side column on wide screens; on phones it sits at the end of the Profile page (the account layout).
    $items: key, label, url, route, icon.
--}}
<nav class="account-nav fs-account-nav" aria-label="{{ __('account::account.navigation') }}">
    <ul class="account-nav__list fs-account-nav__list" data-fs-account-tabs>
        @foreach ($items as $item)
            @php($active = request()->routeIs($item['route'], $item['route'].'.*') || ($item['key'] === 'overview' && request()->routeIs('sunrice.account.dashboard', 'sunrice.account.dashboard.*')))
            <li class="account-nav__item account-nav__item--{{ $item['key'] }}">
                <a href="{{ $item['url'] }}" class="account-nav__link{{ $active ? ' is-active' : '' }}" @if ($active) aria-current="page" @endif>{{ $item['label'] }}</a>
            </li>
        @endforeach
    </ul>
    <form method="POST" action="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.logout') }}" class="account-nav__signout fs-account-nav__signout">
        @csrf
        <button type="submit" class="fs-account-signout">{{ __('account::auth.logout') }}</button>
    </form>
</nav>
