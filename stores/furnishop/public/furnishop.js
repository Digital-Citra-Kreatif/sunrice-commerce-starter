// Variant picker (Commerce's partials.variant-picker script, which Furnishop's override printed inline): picks the
// variant from the chosen options, updates price, stock, quantity limits and the stock alert, and announces
// commerce:variant ({initial: true} first). furnishop.js is deferred in <head>, so this still runs after the page is
// parsed and before commerce.js (deferred, later in the page), like the inline script did; it moved here to keep the
// product page's HTML in one round trip. Keep it in step with Commerce's copy on upgrades.
document.querySelectorAll('[data-commerce-picker]').forEach(function (picker) {
    var data = JSON.parse(picker.dataset.commercePicker);
    var root = picker.closest('[data-commerce-product]');
    function chosen() {
        var out = {};
        data.options.forEach(function (o) {
            var checked = picker.querySelector('input[data-commerce-option="' + o.id + '"]:checked');
            out[o.id] = checked ? checked.value : '';
        });
        return out;
    }
    function update(initial) {
        var c = chosen();
        var match = data.variants.find(function (v) { return Object.keys(c).every(function (k) { return v.options[k] === c[k]; }); });
        var input = root.querySelector('[data-commerce-variant]');
        if (input) input.value = match ? match.id : '';
        var none = picker.querySelector('[data-commerce-unavailable]');
        none.hidden = !!match || Object.values(c).some(function (v) { return !v; });
        var amount = root.querySelector('[data-commerce-amount]');
        if (match && amount && match.price_formatted) amount.textContent = match.price_formatted;
        var compare = root.querySelector('[data-commerce-compare]');
        if (compare) compare.hidden = !(match && match.compare_at);
        if (match && compare && match.compare_at) compare.textContent = match.compare_at;
        var sku = root.querySelector('[data-commerce-sku]');
        if (sku && match) sku.textContent = match.sku || '';
        var alert = root.querySelector('[data-commerce-stock-alert]');
        var variantField = alert?.querySelector('[data-commerce-stock-alert-variant]');
        var alertSelect = variantField?.querySelector('select');
        var needsAlert = false;
        if (alertSelect) {
            alertSelect.value = match ? String(match.id) : '';
            needsAlert = alertSelect.value !== '';
            alert.hidden = !needsAlert;
            variantField.hidden = true;
        }
        var status = needsAlert ? 'out_of_stock' : match?.stock;
        var stock = root.querySelector('[data-commerce-stock]');
        if (stock?.dataset.inStock) {
            stock.hidden = !status;
            stock.classList.remove('commerce-stock--in_stock', 'commerce-stock--out_of_stock', 'commerce-stock--backorder', 'commerce-stock--low');
            if (status) stock.classList.add('commerce-stock--' + status);
            // The variant's own line ("Only 2 left"), worked out by the server as catalog.show_stock allows (Commerce 0.6.1).
            var own = match && status === match.stock && typeof match.stock_message === 'string';
            if (own && match.low_stock) stock.classList.add('commerce-stock--low');
            var text = own ? match.stock_message : ({ in_stock: stock.dataset.inStock, out_of_stock: stock.dataset.outOfStock, backorder: stock.dataset.backorder })[status] || '';
            if (stock.textContent !== text) stock.textContent = text;
        }
        var quantity = root.querySelector('input[name=quantity]');
        if (quantity && match) {
            // max: what one add can take (the per-order maximum, or the stock left without backorders).
            var max = 'max' in match ? match.max : match.max_qty;
            quantity.min = match.min_qty;
            quantity.step = match.qty_step;
            if (max == null) quantity.removeAttribute('max');
            else quantity.max = max;
            if (max != null && Number(quantity.value) > max) quantity.value = Math.max(max, match.min_qty);
            if (!quantity.value || !quantity.validity.valid) quantity.value = match.min_qty;
        }
        var button = root.querySelector('button.commerce-add__button');
        if (button) button.disabled = !match || status === 'out_of_stock';
        root.dispatchEvent(new CustomEvent('commerce:variant', { detail: match ? { ...match, initial: Boolean(initial) } : null, bubbles: true }));
    }
    picker.addEventListener('change', function (event) {
        var input = event.target;
        var chosen = input.closest('fieldset') && input.closest('fieldset').querySelector('[data-commerce-chosen]');
        if (chosen && input.dataset.label) chosen.textContent = input.dataset.label;
        update();
    });
    update(true);
});

document.addEventListener('DOMContentLoaded', () => {
    // Header search drawer toggle
    const searchToggle = document.querySelector('[data-fs-search-toggle]');
    const searchDrawer = document.querySelector('[data-fs-search-drawer]');
    if (searchToggle && searchDrawer) {
        const setSearchOpen = (open) => {
            searchDrawer.hidden = !open;
            searchToggle.setAttribute('aria-expanded', String(open));
            if (open) {
                const input = searchDrawer.querySelector('input[type="search"]');
                if (input) {
                    input.focus();
                    // The caret after the current search, so typing adds to it (it started before the text).
                    const end = input.value.length;
                    try { input.setSelectionRange(end, end); } catch (error) { /* not a text field */ }
                }
            }
        };
        // A tap outside the header (the page under the drawer) closes it.
        document.addEventListener('pointerdown', (event) => {
            if (searchDrawer.hidden || searchDrawer.contains(event.target) || searchToggle.contains(event.target)) return;
            if (event.target.closest?.('[data-commerce-header]')) return;
            setSearchOpen(false);
        });
        // Back to a page kept in memory (bfcache): start with the drawer closed.
        window.addEventListener('pageshow', (event) => {
            if (event.persisted && !searchDrawer.hidden) setSearchOpen(false);
        });
        searchToggle.setAttribute('role', 'button');
        searchToggle.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            setSearchOpen(searchDrawer.hidden);
        });
        searchToggle.addEventListener('keydown', (event) => {
            if (event.key !== ' ') return;
            event.preventDefault();
            setSearchOpen(searchDrawer.hidden);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || searchDrawer.hidden) return;
            if (!searchDrawer.contains(document.activeElement) && document.activeElement !== searchToggle) return;
            setSearchOpen(false);
            searchToggle.focus();
        });
    }

    // Product card finish swatches: show that variant's image and link the card to it.
    document.addEventListener('click', (event) => {
        const swatch = event.target.closest('[data-fs-card-swatch]');
        if (!swatch) return;
        const card = swatch.closest('[data-fs-card]');
        if (!card) return;
        card.querySelectorAll('[data-fs-card-swatch]').forEach((other) => other.setAttribute('aria-pressed', String(other === swatch)));
        const image = card.querySelector('[data-fs-card-image]');
        if (image && swatch.dataset.image) image.src = swatch.dataset.image;
        if (swatch.dataset.url) card.querySelectorAll('[data-fs-card-link]').forEach((link) => { link.href = swatch.dataset.url; });
    });

    // Homepage editorial collection showcase carousel
    const showcase = document.querySelector('[data-fs-showcase]');
    if (showcase) {
        const slides = Array.from(showcase.querySelectorAll('[data-fs-slide]'));
        const dots = Array.from(showcase.querySelectorAll('[data-fs-dot]'));
        let active = 0;

        const showSlide = (idx) => {
            active = (idx + slides.length) % slides.length;
            slides.forEach((s, i) => s.classList.toggle('is-active', i === active));
            dots.forEach((d, i) => d.classList.toggle('is-active', i === active));
        };

        showcase.querySelector('[data-fs-prev]')?.addEventListener('click', () => showSlide(active - 1));
        showcase.querySelector('[data-fs-next]')?.addEventListener('click', () => showSlide(active + 1));
        dots.forEach((dot, i) => dot.addEventListener('click', () => showSlide(i)));
    }

    // Plinth storefront (Stitch "Storefront — Editorial Reference"): tabs, swatches, bag drawer
    const storefront = document.querySelector('[data-plinth-storefront]');
    if (storefront) {
        const tabs = storefront.querySelectorAll('.tab-btn');
        const cards = storefront.querySelectorAll('.product-card');

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const filter = tab.getAttribute('data-filter');
                tabs.forEach((t) => {
                    t.setAttribute('aria-selected', 'false');
                    t.classList.remove('text-ink');
                    t.classList.add('text-ink-muted');
                });
                tab.setAttribute('aria-selected', 'true');
                tab.classList.add('text-ink');
                tab.classList.remove('text-ink-muted');

                cards.forEach((card) => {
                    const tags = card.getAttribute('data-tag') || '';
                    card.classList.toggle('hidden', filter !== 'all' && !tags.includes(filter));
                });
            });
        });

        storefront.querySelectorAll('.swatch-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                storefront.querySelectorAll('.swatch-btn').forEach((b) => b.classList.remove('ring-2', 'ring-ink'));
                btn.classList.add('ring-2', 'ring-ink');
            });
        });

        storefront.querySelectorAll('.fav-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const icon = btn.querySelector('.material-symbols-outlined');
                const active = btn.classList.toggle('is-faved');
                if (icon) {
                    icon.textContent = active ? 'favorite' : 'favorite_border';
                }
            });
        });

        const bagDrawer = storefront.querySelector('#bag-drawer');
        const openBagBtn = storefront.querySelector('#open-bag-btn');
        const closeBagBtn = storefront.querySelector('#close-bag-btn');
        const bagItemsList = storefront.querySelector('#bag-items');
        const bagCountEl = storefront.querySelector('#bag-count');
        const bagSubtotalEl = storefront.querySelector('#bag-subtotal');

        let count = Number(bagCountEl?.textContent || 0);
        let subtotal = Number((bagSubtotalEl?.textContent || '$0').replace(/[^0-9]/g, ''));

        const formatPrice = (value) => '$' + value.toLocaleString('en-US');

        openBagBtn?.addEventListener('click', () => bagDrawer.classList.remove('translate-x-full'));
        closeBagBtn?.addEventListener('click', () => bagDrawer.classList.add('translate-x-full'));

        storefront.querySelectorAll('[data-add-item]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const name = btn.getAttribute('data-add-item');
                const price = Number(btn.getAttribute('data-add-price'));
                count += 1;
                subtotal += price;
                if (bagCountEl) bagCountEl.textContent = String(count);
                if (bagSubtotalEl) bagSubtotalEl.textContent = formatPrice(subtotal);

                const li = document.createElement('li');
                li.className = 'py-4 flex items-center justify-between';
                li.innerHTML =
                    '<div><p class="text-body-md text-ink font-medium">' +
                    name +
                    '</p><span class="text-label-sm text-ink-muted">Standard Edition</span></div>' +
                    '<span class="text-label-lg text-ink tabular-nums">' +
                    formatPrice(price) +
                    '</span>';
                bagItemsList.appendChild(li);
                bagDrawer.classList.remove('translate-x-full');
            });
        });
    }
    // Product page share button: the system share sheet, else copy the link.
    document.querySelectorAll('[data-fs-share]').forEach((btn) => {
        const status = btn.parentElement?.querySelector('[data-fs-share-status]');
        btn.addEventListener('click', async () => {
            const data = { title: btn.dataset.shareTitle || document.title, url: btn.dataset.shareUrl || location.href };
            if (navigator.share) {
                try { await navigator.share(data); } catch (e) { /* closed */ }
                return;
            }
            try {
                await navigator.clipboard.writeText(data.url);
                if (status) {
                    status.textContent = btn.dataset.copiedLabel || 'Link copied';
                    setTimeout(() => { status.textContent = ''; }, 3000);
                }
                btn.classList.add('is-copied');
                setTimeout(() => btn.classList.remove('is-copied'), 1500);
            } catch (e) {
                window.prompt('', data.url);
            }
        });
    });
    // Cart (phones): the floating total and Checkout bar. The total is the order summary's, copied again
    // whenever Commerce swaps the summary in place; the bar shows only when the summary offers Checkout
    // and slides away while the summary's own Checkout button is on screen.
    const cartBar = document.querySelector('[data-fs-cart-bar]');
    if (cartBar) {
        const totalEl = cartBar.querySelector('[data-fs-cart-bar-total]');
        const labelEl = cartBar.querySelector('[data-fs-cart-bar-label]');
        let watched = null;
        const io = 'IntersectionObserver' in window
            // Away while the summary's Checkout is on screen or already scrolled past (the end of the page
            // then shows the summary itself, so no space is kept free for the bar).
            ? new IntersectionObserver((entries) => entries.forEach((e) => cartBar.classList.toggle('is-away', e.isIntersecting || e.boundingClientRect.top < 0)))
            : null;
        const sync = () => {
            const summary = document.querySelector('[data-commerce-summary]');
            const total = summary?.querySelector('.commerce-totals__total');
            const checkout = summary?.querySelector('.commerce-cart__checkout');
            if (!total || !checkout) { cartBar.hidden = true; return; }
            const value = total.querySelector('dd')?.textContent.trim() || '';
            if (totalEl.textContent !== value) totalEl.textContent = value;
            const label = total.querySelector('dt')?.textContent.trim();
            if (label && labelEl.textContent !== label) labelEl.textContent = label;
            const link = cartBar.querySelector('[data-fs-cart-bar-checkout]');
            if (link.href !== checkout.href) link.href = checkout.href;
            if (cartBar.hidden) cartBar.hidden = false;
            document.documentElement.style.setProperty('--fs-cart-bar-space', cartBar.offsetHeight + 12 + 'px');
            if (io && watched !== checkout) { if (watched) io.unobserve(watched); io.observe(checkout); watched = checkout; }
        };
        sync();
        document.addEventListener('commerce:cart-page', () => requestAnimationFrame(sync));
        // Commerce replaces the summary element itself; ignore the bar's own changes.
        new MutationObserver((records) => {
            if (records.some((r) => !cartBar.contains(r.target))) sync();
        }).observe(document.querySelector('.commerce-cart-page') || document.body, { childList: true, subtree: true });
    }
    // Cart: when "Your cart was updated." has faded, take it out of the layout for good (hidden), so the
    // line closes up on every browser, not only where the CSS fold-away animates height.
    document.addEventListener('animationend', (event) => {
        if (event.animationName !== 'commerce-line-notice-out') return;
        const el = event.target;
        if (!(el instanceof HTMLElement)) return;
        if (el.matches('.commerce-line-notice')) el.hidden = true;
        else if (el.matches('.commerce-line-notice__message--done')) el.remove();
    });
    // Phone menu: tapping a main category (Living, Dining…) opens its subcategories instead of leaving
    // the menu; each panel ends with "Shop all Living" for the category page itself.
    const megaPhone = window.matchMedia('(max-width: 1023.98px)');
    // On phones the menu's drawer is a modal panel named "Menu" (its head shows the wordmark, not a title);
    // on wide screens it is only the row of links, so the dialog role comes off.
    const megaDrawer = document.querySelector('.fs-mega [data-commerce-mega-drawer]');
    if (megaDrawer) {
        const dialogRole = () => {
            if (megaPhone.matches) {
                megaDrawer.setAttribute('role', 'dialog');
                megaDrawer.setAttribute('aria-modal', 'true');
                megaDrawer.setAttribute('aria-label', megaDrawer.dataset.label || 'Menu');
            } else {
                ['role', 'aria-modal', 'aria-label'].forEach((name) => megaDrawer.removeAttribute(name));
            }
        };
        dialogRole();
        megaPhone.addEventListener('change', dialogRole);
    }
    document.addEventListener('click', (event) => {
        if (!megaPhone.matches || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey) return;
        const link = event.target.closest?.('.fs-mega .commerce-mega__item--parent > .commerce-mega__link');
        const trigger = link?.parentElement.querySelector(':scope > [data-commerce-mega-trigger]');
        if (!trigger) return;
        event.preventDefault();
        trigger.click();
    });
    // Checkout (phones): the same floating bar as the cart, with the order total (after discounts and
    // shipping, copied from the summary whenever Commerce updates it) and Place order. Its button presses
    // the form's own Place order, so validation, terms and the busy state are the form's. It steps aside
    // once the real button is on screen or scrolled past.
    const placeOrder = document.querySelector('.commerce-checkout__submit');
    if (placeOrder && !document.querySelector('[data-fs-cart-bar]')) {
        const bar = document.createElement('div');
        bar.className = 'fs-cart-bar fs-cart-bar--checkout';
        bar.hidden = true;
        bar.innerHTML = '<p class="fs-cart-bar__total"><span class="fs-cart-bar__label"></span><strong></strong></p>'
            + '<button type="button" class="fs-cart-bar__checkout"></button>';
        document.body.appendChild(bar);
        const label = bar.querySelector('.fs-cart-bar__label');
        const amount = bar.querySelector('strong');
        const button = bar.querySelector('button');
        button.addEventListener('click', () => {
            const real = document.querySelector('.commerce-checkout__submit');
            if (!real || real.disabled) { real?.scrollIntoView({ block: 'center', behavior: 'smooth' }); return; }
            real.click();
        });
        let watched = null;
        const io = 'IntersectionObserver' in window
            ? new IntersectionObserver((entries) => entries.forEach((e) => bar.classList.toggle('is-away', e.isIntersecting || e.boundingClientRect.top < 0)))
            : null;
        const sync = () => {
            const total = document.querySelector('[data-commerce-summary] .commerce-totals__total');
            const real = document.querySelector('.commerce-checkout__submit');
            if (!total || !real) { bar.hidden = true; return; }
            const t = total.querySelector('dt')?.textContent.trim() || '';
            const v = total.querySelector('dd')?.textContent.trim() || '';
            const b = real.textContent.trim();
            if (label.textContent !== t) label.textContent = t;
            if (amount.textContent !== v) amount.textContent = v;
            if (button.textContent !== b) button.textContent = b;
            if (button.disabled !== real.disabled) button.disabled = real.disabled;
            if (bar.hidden) bar.hidden = false;
            if (io && watched !== real) { if (watched) io.unobserve(watched); io.observe(real); watched = real; }
        };
        sync();
        new MutationObserver((records) => {
            if (records.some((r) => !bar.contains(r.target))) sync();
        }).observe(document.querySelector('main') || document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['disabled', 'aria-busy'] });
    }
    // My Account tabs (phones): when they scroll sideways, the current tab starts in view.
    document.querySelectorAll('[data-fs-account-tabs]').forEach((tabs) => {
        const current = tabs.querySelector('[aria-current="page"]');
        if (!current || tabs.scrollWidth <= tabs.clientWidth) return;
        const item = current.parentElement;
        tabs.scrollLeft = Math.max(0, item.offsetLeft - (tabs.clientWidth - item.offsetWidth) / 2);
    });
    // Forms that ask before doing something final (deleting a saved address).
    document.addEventListener('submit', (event) => {
        const form = event.target.closest?.('form[data-fs-confirm]');
        if (form && !window.confirm(form.dataset.fsConfirm)) event.preventDefault();
    });
    // My Account: Sign out (beside the greeting on every tab) asks first in a small sheet.
    document.querySelectorAll('[data-fs-signout]').forEach((form) => {
        const dialog = form.parentElement.querySelector('[data-fs-signout-dialog]');
        if (!dialog || typeof dialog.showModal !== 'function') return;
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed) return;
            event.preventDefault();
            dialog.showModal();
        });
        dialog.querySelector('[data-fs-signout-cancel]').addEventListener('click', () => dialog.close());
        dialog.querySelector('[data-fs-signout-confirm]').addEventListener('click', () => {
            form.dataset.confirmed = '1';
            dialog.close();
            form.requestSubmit ? form.requestSubmit() : form.submit();
        });
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    });
});

/* Bottom bar WhatsApp: on a product page, follow the product-aware "Ask about this piece" link
   (product, chosen finish and quantity), kept in step as the shopper changes options. */
(() => {
    const bar = document.querySelector('[data-fs-bar-whatsapp]');
    const product = document.querySelector('.fs-pdp-whatsapp');
    if (!bar || !product) return;
    const sync = () => { if (product.href) bar.href = product.href; };
    sync();
    new MutationObserver(sync).observe(product, { attributes: true, attributeFilter: ['href'] });
})();

/* Listing pager: fill the thin progress line under "Showing 12 of 14 products" (CSS --fs-pager-done). */
(() => {
    const update = () => document.querySelectorAll('[data-commerce-pager-progress]').forEach((el) => {
        const m = (el.textContent || '').replace(/[.,](?=\d{3})/g, '').match(/(\d+)\D+(\d+)/);
        if (m && +m[2] > 0) el.style.setProperty('--fs-pager-done', Math.min(100, Math.round((+m[1] / +m[2]) * 100)) + '%');
    });
    update();
    document.addEventListener('commerce:listing-page-loaded', () => requestAnimationFrame(update));
})();

/* Home hero slideshow (cms.home prints [data-fs-hero] only with 2+ slides). Splide (public/splide, MIT) loads 2 s
   after the page has loaded, or at once on the first touch, focus or key in the hero, so it never competes
   with the first slide's photo. Crossfade with the settle zoom (CSS), 6 s autoplay that pauses on hover, focus,
   touch and while the tab is hidden, a pause/play button (WCAG 2.2.2), swipe, arrows on desktop, and no autoplay
   with prefers-reduced-motion (Splide's reducedMotion: the button starts it). */
(() => {
    const root = document.querySelector('[data-fs-hero]');
    if (!root) return;
    let started = false;
    const start = () => {
        if (started) return;
        started = true;
        if (window.Splide) { mount(); return; }
        const script = document.createElement('script');
        script.src = root.dataset.fsHero;
        script.onload = mount;
        document.head.appendChild(script);
    };
    const mount = () => {
        let i18n = {};
        try { i18n = JSON.parse(root.dataset.fsHeroI18n || '{}'); } catch (e) { /* keep Splide's English */ }
        const slider = new window.Splide(root, {
            type: 'fade',
            rewind: true,
            speed: 1400,
            interval: 6000,
            autoplay: true,
            pauseOnHover: true,
            pauseOnFocus: true,
            resetProgress: true,
            keyboard: 'focused',
            drag: false, // Splide's fade drag reads a slow or end-of-list swipe as "next": own swipe below
            arrows: true,
            pagination: true,
            i18n,
        });
        const progress = (rate) => {
            const page = root.querySelector('.fs-hero__pagination .is-active');
            root.querySelectorAll('.fs-hero__pagination button').forEach((b) => { if (b !== page) b.style.removeProperty('--fs-hero-progress'); });
            if (page) page.style.setProperty('--fs-hero-progress', String(rate));
        };
        // The outgoing slide keeps its zoom while it fades out underneath (CSS .is-leaving), then resets.
        slider.on('move', (index, prev) => {
            const leaving = slider.Components.Slides.getAt(prev);
            if (!leaving || prev === index) return;
            leaving.slide.classList.add('is-leaving');
            setTimeout(() => leaving.slide.classList.remove('is-leaving'), 1500);
        });
        slider.on('autoplay:playing', progress);
        slider.on('autoplay:pause', () => progress(1));
        slider.on('moved', () => { if (slider.Components.Autoplay.isPaused()) progress(1); });
        slider.on('mounted', () => progress(slider.Components.Autoplay.isPaused() ? 1 : 0));
        slider.mount();
        const autoplay = slider.Components.Autoplay;
        const toggle = root.querySelector('.splide__toggle');
        const running = () => toggle && toggle.classList.contains('is-active'); // not stopped by the visitor
        // Swipe (the track is touch-action: pan-y, so vertical scrolling stays the browser's), and touch holds the
        // autoplay while a finger is on the slideshow, then gives the slide a fresh 6 s.
        const track = root.querySelector('.splide__track');
        let touch = null;
        track.addEventListener('touchstart', (e) => {
            touch = e.touches.length === 1 ? { x: e.touches[0].clientX, y: e.touches[0].clientY } : null;
        }, { passive: true });
        track.addEventListener('touchend', (e) => {
            const end = e.changedTouches[0];
            if (!touch || !end) return;
            const dx = end.clientX - touch.x;
            const dy = end.clientY - touch.y;
            touch = null;
            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.2) slider.go(dx < 0 ? '>' : '<');
        }, { passive: true });
        root.addEventListener('touchstart', () => { if (running()) autoplay.pause(false); }, { passive: true });
        root.addEventListener('touchend', () => setTimeout(() => { if (running() && !document.hidden) autoplay.play(); }, 0), { passive: true });
        // A hidden tab doesn't advance; it continues when the visitor comes back (unless they paused it).
        document.addEventListener('visibilitychange', () => {
            if (!running()) return;
            if (document.hidden) autoplay.pause(false);
            else if (!root.matches(':hover') && !root.contains(document.activeElement)) autoplay.play();
        });
    };
    ['pointerdown', 'focusin', 'keydown', 'touchstart'].forEach((type) => root.addEventListener(type, start, { once: true, passive: true }));
    // 2 s after load: well after slide 1 has painted, so neither the script nor the other photos are fetched
    // before the LCP (Lighthouse counts every request that starts before it). The first change is 6 s later anyway.
    const idle = () => setTimeout(() => (window.requestIdleCallback ? requestIdleCallback(start, { timeout: 1000 }) : start()), 2000);
    if (document.readyState === 'complete') idle();
    else window.addEventListener('load', idle, { once: true });
})();
