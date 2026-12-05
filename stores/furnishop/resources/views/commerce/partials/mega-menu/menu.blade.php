{{--
    Furnishop's copy of Commerce's partials.mega-menu.menu (0.6.32: no `hidden` on the menu button). One change: a `brand` slot
    replaces the drawer's text title, so the phone drawer opens on the store's wordmark (as in the
    header) rather than "Main menu". Without the slot it shows $menuLabel like Commerce's.
    Keep the rest in step with Commerce on upgrades (git diff vOLD vNEW -- resources/views/storefront/partials/mega-menu/).
--}}
@php($L = \Sunrice\Commerce\Storefront\Layout::class)
@php($slots = $__laravel_slots ?? [])
@include($L::view('partials.assets'))
<nav {{ $attributes->class(['commerce-mega', 'commerce-mega--'.$layout])->merge(['id' => $menuId, 'aria-label' => $menuLabel])->style(['--commerce-mega-columns: '.$columns]) }} data-commerce-mega="{{ $interactive ? 'on' : 'off' }}">
    <button type="button" class="commerce-mega__toggle" data-commerce-mega-toggle aria-expanded="false" aria-controls="{{ $menuId }}-drawer">
        @include($L::view('partials.icon'), ['name' => 'menu'])
        <span class="commerce-mega__toggle-label">{{ __('commerce::storefront.mega_menu.open') }}</span>
    </button>
    <div class="commerce-mega__drawer" id="{{ $menuId }}-drawer" data-commerce-mega-drawer data-label="{{ $menuLabel }}">
        <div class="commerce-mega__drawer-head">
            @if (isset($brand) && $brand->isNotEmpty())
                {{ $brand }}
            @else
                <span class="commerce-mega__drawer-title">{{ $menuLabel }}</span>
            @endif
            <button type="button" class="commerce-mega__close" data-commerce-mega-close hidden>
                @include($L::view('partials.icon'), ['name' => 'close'])
                <span class="commerce-visually-hidden">{{ __('commerce::storefront.mega_menu.close') }}</span>
            </button>
        </div>
        {{ $before ?? '' }}
        <ul class="commerce-mega__list">
            @foreach ($items as $item)
                @include($L::view('partials.mega-menu.item'), ['item' => $item, 'menuId' => $menuId, 'slots' => $slots])
            @endforeach
            {{ $links ?? '' }}
        </ul>
        {{ $after ?? '' }}
    </div>
</nav>
