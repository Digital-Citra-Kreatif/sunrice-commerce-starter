{{--
    Furnishop's My Account frame (replaces account::layout): the greeting and menu (<x-furnishop::account-side>)
    beside the page on wide screens, above it on phones; the messages and announcement; and, on the
    Profile page, Sign out at the end for phones (where the menu is a row of tabs without it).
--}}
@extends(\Sunrice\Account\View\Layout::site())
@include(\Sunrice\Account\View\Layout::view('partials.push-styles'))

@php
    $accountLayout = \Sunrice\Account\View\Layout::class;
    $accountAnnouncement = app(\Sunrice\Account\MyAccount\Announcement::class);
    $accountAnnouncementPosition = $accountAnnouncement->position();
@endphp

@section('content')
    <section class="account fs-account fs-editorial-account">
        <x-furnishop::account-side />
        <div class="account__page">
            @include($accountLayout::view('partials.messages'))
            @if ($accountAnnouncementPosition === 'above')
                @include($accountLayout::view('partials.announcement-banner'), ['announcement' => $accountAnnouncement])
            @endif
            @yield('account')
            @if ($accountAnnouncementPosition === 'below')
                @include($accountLayout::view('partials.announcement-banner'), ['announcement' => $accountAnnouncement])
            @endif
            @if (request()->routeIs('sunrice.account.profile', 'sunrice.account.profile.*'))
                <div class="fs-account-signout-block">
                    <form method="POST" action="{{ \Sunrice\Account\Routing\AccountRoutes::url('sunrice.account.logout') }}">
                        @csrf
                        <button type="submit" class="fs-account-signout-block__button">{{ __('account::auth.logout') }}</button>
                    </form>
                </div>
            @endif
        </div>
    </section>
@endsection
