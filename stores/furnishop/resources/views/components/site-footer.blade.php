{{--
    Site footer: store name and contact details, footer menu columns, legal row.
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
    $paymentManager = app(\Sunrice\Commerce\Payments\PaymentManager::class);
    $payments = commerce_feature('payments')
        ? collect($paymentManager->all())->filter(fn ($m) => $paymentManager->isActive($m))->map(fn ($m) => $paymentManager::titleOf($m))->filter()->unique()->values()
        : collect();
    $store = app(\Sunrice\Commerce\Settings\StoreSettings::class)->section('general');
    $storeEmail = (string) ($store['email'] ?? '');
    $storePhone = (string) ($store['phone'] ?? '');
@endphp

<footer class="fs-footer border-t border-outline-variant/70 bg-bone-surface">
    <div class="fs-footer__container">
        <div @class(['fs-footer__main', 'fs-footer__main--with-menu' => $footerMenu !== []])>
            <div class="fs-footer__identity">
                <span class="font-serif text-[22px] font-semibold text-obsidian-ink">{{ $storeName }}</span>
                @if (filled($footer['text'] ?? null))
                    <div class="fs-footer__sub text-[13px] text-on-surface-variant">{!! $footer['text'] !!}</div>
                @endif
                <address class="fs-footer__contact">
                    <span>Jl. Ir. H. Juanda No. 108, Dago, Bandung 40135</span>
                    <span>Showroom open daily, 09:00–19:00 WIB</span>
                    @if ($storePhone !== '')
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $storePhone) }}">{{ $storePhone }}</a>
                    @endif
                    @if ($storeEmail !== '')
                        <a href="mailto:{{ $storeEmail }}">{{ $storeEmail }}</a>
                    @endif
                </address>
                <button type="button" class="fs-icon-btn self-start" data-fs-top aria-label="{{ __('Back to top') }}">
                    <span class="material-symbols-outlined text-[18px]">arrow_upward</span>
                </button>
            </div>

            @if ($footerMenu !== [])
                <nav class="fs-footer__cols" aria-label="{{ __('furnishop::theme.footer_menu') }}">
                    @foreach ($footerMenu as $col)
                        <div class="fs-footer__col flex flex-col gap-2.5">
                            <h2 class="fs-footer__col-title">{{ $col['label'] }}</h2>
                            @if ($col['children'] !== [])
                                <ul class="flex flex-col gap-2">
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

        <div class="fs-footer__bottom">
            <div class="fs-footer__legal">
                <span>&copy; {{ now()->year }} {{ $storeName }}</span>
                <a href="{{ url($localePrefix.'/privacy-policy') }}">{{ __('Privacy Policy') }}</a>
                <a href="{{ url($localePrefix.'/terms-and-conditions') }}">{{ __('Terms & Conditions') }}</a>
            </div>
            @if ($payments->isNotEmpty())
                <ul class="fs-footer__payments" aria-label="{{ __('furnishop::theme.we_accept') }}">
                    @foreach ($payments as $title)
                        <li>{{ $title }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($social->isNotEmpty())
                <nav class="fs-footer__social" aria-label="{{ __('Social media') }}">
                    @foreach ($social as $link)
                        <a href="{{ $link['url'] }}" rel="noopener" target="_blank">{{ $link['label'] ?? $link['url'] }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </div>
</footer>
