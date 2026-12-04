@extends(\Sunrice\Account\View\Layout::view('layout'))

@section('account')
    <x-furnishop::page-head page="account">{{ __('account::account.dashboard.title') }}</x-furnishop::page-head>
    @if ($cards !== [])
        <div class="account-cards">
            @foreach ($cards as $card)
                <div class="account-card account-card--{{ $card['key'] }}">@include($card['view'], $card['data'])</div>
            @endforeach
        </div>
    @endif
@endsection
