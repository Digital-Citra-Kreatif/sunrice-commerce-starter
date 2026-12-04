@foreach ($sections as $section)
    @php
        $image = $section['image'] ?? null;
        $action = $section['action'] ?? null;
    @endphp
    <section @class(['fs-cms-section', 'fs-cms-section--illustrated' => $image instanceof \Sunrice\Admin\Media\Media])>
        @if ($image instanceof \Sunrice\Admin\Media\Media)
            <img class="fs-cms-section__image" src="{{ $image->url() }}" alt="{{ $image->altIn() ?? '' }}" loading="lazy">
        @endif
        <div class="fs-cms-section__content">
            <h2>{{ $section['heading'] }}</h2>
            @if (filled($section['copy'] ?? null))
                <div class="commerce-prose">{!! $section['copy'] !!}</div>
            @endif
            @if (filled($action['url'] ?? null) && filled($action['label'] ?? $action['title'] ?? null))
                <a class="commerce-button commerce-button--secondary" href="{{ $action['url'] }}" @if ($action['new_tab'] ?? false) target="_blank" @endif @if (filled($action['rel'] ?? null)) rel="{{ $action['rel'] }}" @endif>
                    {{ $action['label'] ?? $action['title'] }}
                </a>
            @endif
        </div>
    </section>
@endforeach
