{{--
    Furnishop's My Account frame (replaces account::layout): the greeting and menu (<x-furnishop::account-side>)
    beside the page on wide screens, above it on phones; the messages and announcement. Sign out sits beside the greeting on every tab.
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
        </div>
    </section>
@endsection
