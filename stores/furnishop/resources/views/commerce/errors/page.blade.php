{{--
    Furnishop's body for Commerce's error pages in the layout (403, 404, 419,
    429; overrides commerce::storefront.errors.page, Commerce >= 0.6.29).
    $error: Storefront\ErrorPages::data(). The 404 gets the hero's living
    room beside the text (above it on phones), the site's pill search bar and
    the menu's categories as chips; the others are a calm centred note.
--}}
@php($status = (int) $error['status'])
@php($withMedia = $status === 404)
<section class="fs-error fs-error--{{ $status }} {{ $withMedia ? 'fs-error--media' : '' }}" data-commerce-error="{{ $status }}" aria-labelledby="fs-error-title">
    @if ($withMedia)
        <figure class="fs-error__media">
            <img src="{{ asset('vendor/furnishop/images/living-room.webp') }}"
                srcset="{{ asset('vendor/furnishop/images/living-room-800.webp') }} 800w, {{ asset('vendor/furnishop/images/living-room.webp') }} 1376w"
                sizes="(min-width: 64rem) 46vw, 100vw" width="1376" height="768" fetchpriority="high"
                alt="{{ __('furnishop::theme.error_image_alt') }}">
        </figure>
    @endif
    <div class="fs-error__body">
        <p class="fs-error__code">{{ __('commerce::storefront.errors.code', ['status' => $status]) }}</p>
        <h1 class="fs-error__title" id="fs-error-title">{{ $error['title'] }}</h1>
        <p class="fs-error__text">{{ $error['message'] }}</p>
        @if ($status === 429 && $error['retry_after'] !== null)
            <p class="fs-error__text fs-error__wait" data-commerce-retry-after="{{ $error['retry_after'] }}">{{ trans_choice('commerce::storefront.errors.retry_after', $error['retry_after'], ['seconds' => $error['retry_after']]) }}</p>
        @endif

        @if ($status === 404 && $error['search_url'] !== null)
            <form class="fs-search-bar fs-error__search" method="GET" action="{{ $error['search_url'] }}" role="search">
                <label class="commerce-visually-hidden" for="fs-error-q">{{ __('commerce::storefront.errors.search_label') }}</label>
                <input id="fs-error-q" type="search" name="q" placeholder="{{ __('furnishop::theme.search_placeholder') }}" maxlength="100" enterkeyhint="search" autocomplete="off" autocapitalize="off" spellcheck="false">
                <button type="submit" class="commerce-button commerce-button--primary">{{ __('commerce::storefront.errors.search') }}</button>
            </form>
        @endif

        <div class="fs-error__actions">
            @if (in_array($status, [419, 429], true))
                <a class="commerce-button commerce-button--primary" href="{{ $error['back_url'] ?? $error['home_url'] }}">{{ $error['back_url'] !== null ? __('commerce::storefront.errors.try_again') : __('commerce::storefront.errors.home') }}</a>
                @if ($error['back_url'] !== null)
                    <a class="commerce-button commerce-button--secondary" href="{{ $error['home_url'] }}">{{ __('commerce::storefront.errors.home') }}</a>
                @endif
            @else
                @if ($error['shop_url'] !== null)
                    <a class="commerce-button commerce-button--primary" href="{{ $error['shop_url'] }}">{{ __('commerce::storefront.errors.shop_all') }}</a>
                @endif
                <a class="commerce-button commerce-button--secondary" href="{{ $error['home_url'] }}">{{ __('commerce::storefront.errors.home') }}</a>
                @if ($status === 403 && $error['back_url'] !== null)
                    <a class="commerce-button commerce-button--secondary" href="{{ $error['back_url'] }}">{{ __('commerce::storefront.errors.back') }}</a>
                @endif
            @endif
        </div>

        @if ($error['categories'] !== [])
            <nav class="fs-error__categories" aria-labelledby="fs-error-categories">
                <p class="fs-error__label" id="fs-error-categories">{{ __('commerce::storefront.errors.categories') }}</p>
                <ul class="fs-search-drawer__chips">
                    @foreach ($error['categories'] as $category)
                        <li><a class="fs-search-drawer__chip" href="{{ $category['url'] }}">{{ $category['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
</section>
