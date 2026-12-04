@extends('sela::layout')

@php
    $fields = $entry->values();
    $image = $fields['image'] ?? null;
@endphp

@section('content')
    <article class="sela-editorial">
        <header>
            <h1>{{ $entry->title }}</h1>
            <p>{{ $fields['intro'] ?? '' }}</p>
        </header>
        @if (is_object($image))
            <img src="{{ $image->url() }}" alt="{{ $image->altIn() ?? '' }}" width="764" height="764" fetchpriority="high">
        @endif
        <div class="sela-editorial__body">{!! $fields['body'] ?? '' !!}</div>
    </article>
@endsection
