{{--
    Furnishop's self-contained error page (500, 503 and the fallback when the
    layout fails; overrides commerce::storefront.errors.minimal, Commerce >=
    0.6.29). Plain HTML and inline style: no layout, theme CSS, database,
    session or view composers. Only static files from public/vendor/furnishop
    (the Inter font, the showroom photo for maintenance). Store details come
    from $error['store'] (Commerce's cached copy).
--}}
@php($status = (int) $error['status'])
@php($store = $error['store'])
@php($nonce = \Sunrice\Commerce\Storefront\ErrorPages::nonce())
@php($withMedia = $status === 503)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#ffffff">
    @if ($status === 503)
        <meta http-equiv="refresh" content="{{ max(15, min(300, (int) ($error['retry_after'] ?? $retryAfter ?? 60))) }}">
    @endif
    <title>{{ $error['title'] }} | {{ $store['name'] }}</title>
    <link rel="preload" href="{{ asset('vendor/furnishop/fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <style @if ($nonce !== '') nonce="{{ $nonce }}" @endif>
        @font-face{font-family:Inter;font-style:normal;font-weight:100 900;font-display:swap;src:url("{{ asset('vendor/furnishop/fonts/inter-latin.woff2') }}") format("woff2")}
        *,*::before,*::after{box-sizing:border-box}
        html{-webkit-text-size-adjust:100%}
        body{margin:0;min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;background:#fff;color:#111;font:16px/1.55 Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
        .fs-err__top{display:flex;justify-content:center;padding:22px 24px;border-bottom:1px solid #e5e5e3}
        .fs-err__brand{color:#111;font-size:22px;font-weight:600;letter-spacing:-.02em;text-decoration:none}
        .fs-err{flex:1;display:grid;align-items:center;gap:32px;width:100%;max-width:1280px;margin:0 auto;padding:clamp(40px,8vw,96px) clamp(24px,5vw,48px)}
        .fs-err--media{grid-template-columns:minmax(0,1fr)}
        .fs-err__body{max-width:560px;margin:0 auto;text-align:center;animation:fs-err-in .45s ease-out both}
        .fs-err--media .fs-err__body{text-align:left;margin:0}
        .fs-err__code{margin:0 0 14px;color:#6b6b6b;font-size:12px;font-weight:500;letter-spacing:.16em;text-transform:uppercase}
        .fs-err__title{margin:0;font-size:clamp(36px,5vw,64px);font-weight:500;line-height:1.02;letter-spacing:-.04em;text-wrap:balance}
        .fs-err__text{margin:18px 0 0;color:#6b6b6b;font-size:17px}
        .fs-err__actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:30px;justify-content:center}
        .fs-err--media .fs-err__actions,.fs-err--media .fs-err__contact ul{justify-content:flex-start}
        .fs-err__button{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 22px;border:1px solid #111;border-radius:999px;background:#111;color:#fff;font-size:14px;font-weight:500;text-decoration:none}
        .fs-err__button--quiet{background:transparent;color:#111;border-color:#e5e5e3}
        .fs-err__contact{margin-top:40px;padding-top:24px;border-top:1px solid #e5e5e3;color:#6b6b6b;font-size:14px}
        .fs-err__contact p{margin:0 0 12px}
        .fs-err__contact ul{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:0;padding:0;list-style:none}
        .fs-err__contact a{display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:0 16px;border:1px solid #e5e5e3;border-radius:999px;color:#111;font-weight:500;text-decoration:none}
        .fs-err__contact svg{width:18px;height:18px;flex:none}
        .fs-err__hint{margin:20px 0 0;color:#9a9a97;font-size:13px}
        .fs-err__media{margin:0;border-radius:16px;overflow:hidden;background:#f4f4f3;aspect-ratio:16/10}
        .fs-err__media img{display:block;width:100%;height:100%;object-fit:cover;object-position:70% 60%}
        a:focus-visible{outline:2px solid #111;outline-offset:3px}
        @media (hover:hover){.fs-err__button:hover{background:#333;border-color:#333}.fs-err__button--quiet:hover,.fs-err__contact a:hover{background:#f4f4f3;border-color:#d6d6d3}}
        @media (min-width:64rem){.fs-err--media{grid-template-columns:minmax(0,5fr) minmax(0,6fr);gap:72px}.fs-err__media{aspect-ratio:4/5;max-height:640px}}
        @media (max-width:63.98rem){.fs-err--media .fs-err__media{order:-1;aspect-ratio:16/9}}
        @keyframes fs-err-in{from{opacity:0;transform:translateY(8px)}}
        @media (prefers-reduced-motion:reduce){.fs-err__body{animation:none}}
    </style>
</head>
<body>
    <header class="fs-err__top">
        <a class="fs-err__brand" href="{{ $error['home_url'] }}">{{ $store['name'] }}</a>
    </header>
    <main class="fs-err {{ $withMedia ? 'fs-err--media' : '' }}" data-commerce-error="{{ $status }}">
        <div class="fs-err__body">
            <p class="fs-err__code">{{ __('commerce::storefront.errors.code', ['status' => $status]) }}</p>
            <h1 class="fs-err__title">{{ $error['title'] }}</h1>
            <p class="fs-err__text">{{ $error['message'] }}</p>
            @if ($status !== 503)
                <div class="fs-err__actions">
                    <a class="fs-err__button" href="{{ $error['home_url'] }}">{{ __('commerce::storefront.errors.home') }}</a>
                </div>
            @endif
            @if ($store['email'] !== null || $store['phone'] !== null || $store['whatsapp'] !== null)
                <div class="fs-err__contact">
                    <p>{{ __('commerce::storefront.errors.contact') }}</p>
                    <ul>
                        @if ($store['whatsapp'] !== null)
                            <li><a href="{{ $store['whatsapp'] }}" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#25D366" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.8 14.1c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1a17 17 0 0 1-1.8-.7 13.8 13.8 0 0 1-5.3-4.7c-.4-.6-1-1.6-1-3s.7-2.2 1-2.5c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.3.5-.4.5c-.2.2-.3.3-.1.6.2.3.8 1.4 1.8 2.2 1.2 1.1 2.3 1.4 2.6 1.6.3.1.5.1.7-.1l1-1.2c.2-.3.4-.3.7-.2l2 1c.3.1.5.2.6.3.1.2.1.8-.1 1.5Z"/></svg>{{ __('commerce::storefront.errors.whatsapp') }}</a></li>
                        @endif
                        @if ($store['phone'] !== null)
                            <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $store['phone']) }}">{{ $store['phone'] }}</a></li>
                        @endif
                        @if ($store['email'] !== null)
                            <li><a href="mailto:{{ $store['email'] }}">{{ $store['email'] }}</a></li>
                        @endif
                    </ul>
                </div>
            @endif
            @if ($status === 503)
                <p class="fs-err__hint">{{ __('commerce::storefront.errors.refresh_hint') }}</p>
            @endif
        </div>
        @if ($withMedia)
            <figure class="fs-err__media">
                <img src="{{ asset('vendor/furnishop/images/showroom.webp') }}" srcset="{{ asset('vendor/furnishop/images/showroom-800.webp') }} 800w, {{ asset('vendor/furnishop/images/showroom.webp') }} 1376w" sizes="(min-width: 64rem) 54vw, 100vw" width="1376" height="768" alt="">
            </figure>
        @endif
    </main>
</body>
</html>
