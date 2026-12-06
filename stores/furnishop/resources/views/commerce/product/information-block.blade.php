{{-- $id, $title, $html (hydrated CMS rich text), $presentation and optional $class. The popup is Commerce's compact
     card sized to its content, on phones too (.commerce-dialog--compact, Commerce >= 0.6.35). --}}
@if ($presentation === 'popup')
    <div id="{{ $id }}" @class(['commerce-information', $class ?? null])>
        <button type="button" class="commerce-link commerce-link--action commerce-information__trigger" data-commerce-dialog-open="{{ $id }}-dialog" hidden>
            @if (($class ?? null) === 'commerce-size-guide')
                <span class="material-symbols-outlined" aria-hidden="true">straighten</span>
            @endif
            {{ $title }}
        </button>
        <details class="commerce-accordion" data-commerce-dialog-fallback="{{ $id }}-dialog">
            <summary>{{ $title }}</summary>
            <div class="commerce-prose commerce-information__content" data-commerce-dialog-content>{!! app(\Furnishop\Storefront\FreeDelivery::class)->fill($html) !!}</div>
        </details>
        <x-commerce::dialog :id="$id.'-dialog'" :title="$title" :class="($class ?? null) === 'commerce-size-guide' ? 'commerce-dialog--compact commerce-size-guide__dialog' : 'commerce-dialog--compact'" />
    </div>
@else
    <details id="{{ $id }}" @class(['commerce-accordion', $class ?? null])>
        <summary>{{ $title }}</summary>
        <div class="commerce-prose commerce-information__content">{!! app(\Furnishop\Storefront\FreeDelivery::class)->fill($html) !!}</div>
    </details>
@endif
