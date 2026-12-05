{{--
    Site footer: store name and contact details, footer menu columns, legal row.
    No payment-method badges and no back-to-top button: checkout shows the
    payment methods, and the bottom navigation is always in reach on phones.
    Used by cms.layout via <x-furnishop::site-footer />.
--}}
@php
    $footer = cms_global('footer');
    $footerMenu = cms_menu('footer');
    $site = cms_global('site');
    $storeName = filled($site['name'] ?? null) ? (string) $site['name'] : 'Furnishop';
    $social = collect(is_iterable($footer['social'] ?? null) ? $footer['social'] : [])
        ->filter(fn ($link) => is_array($link) && is_string($link['url'] ?? null) && preg_match('#^(https?://|mailto:|/)#i', $link['url']) === 1);
    $localePrefix = \Sunrice\Cms\Support\Locales::prefix(app()->getLocale());
    $store = app(\Sunrice\Commerce\Settings\StoreSettings::class)->section('general');
    $storeEmail = (string) ($store['email'] ?? '');
    $storePhone = (string) ($store['phone'] ?? '');
    // Cart and checkout: only the legal row, like the minimal header.
    $minimal = request()->routeIs('commerce.cart', 'commerce.cart.*', 'commerce.checkout', 'commerce.checkout.*');
@endphp

<footer class="fs-footer border-t border-outline-variant/70 bg-bone-surface">
    <div class="fs-footer__container">
        @unless ($minimal)
        <div @class(['fs-footer__main', 'fs-footer__main--with-menu' => $footerMenu !== []])>
            <div class="fs-footer__identity">
                <span class="font-serif text-[22px] font-semibold text-obsidian-ink">{{ $storeName }}</span>
                @if (filled($footer['text'] ?? null))
                    <div class="fs-footer__sub text-[13px] text-on-surface-variant">{!! $footer['text'] !!}</div>
                @endif
                <address class="fs-footer__contact">
                    <span>Jl. Ir. H. Juanda No. 108, Dago, Bandung 40135</span>
                    <span>{{ __('furnishop::theme.showroom_hours') }}</span>
                    @if ($storePhone !== '')
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $storePhone) }}">{{ $storePhone }}</a>
                    @endif
                    @if ($storeEmail !== '')
                        <a href="mailto:{{ $storeEmail }}">{{ $storeEmail }}</a>
                    @endif
                </address>
            </div>

            @if ($footerMenu !== [])
                <nav class="fs-footer__cols" aria-label="{{ __('furnishop::theme.footer_menu') }}">
                    @foreach ($footerMenu as $col)
                        <div class="fs-footer__col">
                            <h2 class="fs-footer__col-title">{{ $col['label'] }}</h2>
                            @if ($col['children'] !== [])
                                <ul>
                                    @foreach ($col['children'] as $child)
                                        <li><a class="text-[13px] text-obsidian-ink hover:text-vermilion transition-colors duration-150" href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </nav>
            @endif
        </div>
        @endunless

        <div class="fs-footer__bottom">
            <div class="fs-footer__legal">
                <span>&copy; {{ now()->year }} {{ $storeName }}</span>
                <a href="{{ url($localePrefix.'/privacy-policy') }}">{{ __('Privacy Policy') }}</a>
                <a href="{{ url($localePrefix.'/terms-and-conditions') }}">{{ __('Terms & Conditions') }}</a>
            </div>
            @if (! $minimal && $social->isNotEmpty())
                <nav class="fs-footer__social" aria-label="{{ __('Social media') }}">
                    @foreach ($social as $link)
                        <a href="{{ $link['url'] }}" rel="noopener" target="_blank">{{ $link['label'] ?? $link['url'] }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </div>
</footer>
