@extends(\Sunrice\Account\View\Layout::site())
@include(\Sunrice\Account\View\Layout::view('partials.push-styles'))

@php
    $accountLayout = \Sunrice\Account\View\Layout::class;
    $accountNavigation = app(\Sunrice\Account\MyAccount\Navigation::class)->items();
    $accountAnnouncement = app(\Sunrice\Account\MyAccount\Announcement::class);
    $accountAnnouncementPosition = $accountAnnouncement->position();
@endphp

@section('content')
    <section class="account fs-editorial-account">
        <aside class="fs-editorial-account__sidebar">
            @if ($customer = commerce_customer())
                <p class="fs-editorial-account__name">{{ $customer->getAttribute('name') }}</p>
            @endif
            @include($accountLayout::view('partials.navigation'), ['items' => $accountNavigation])
        </aside>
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
