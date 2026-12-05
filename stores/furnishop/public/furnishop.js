document.addEventListener('DOMContentLoaded', () => {
    // Header search drawer toggle
    const searchToggle = document.querySelector('[data-fs-search-toggle]');
    const searchDrawer = document.querySelector('[data-fs-search-drawer]');
    if (searchToggle && searchDrawer) {
        const setSearchOpen = (open) => {
            searchDrawer.hidden = !open;
            searchToggle.setAttribute('aria-expanded', String(open));
            if (open) {
                searchDrawer.querySelector('input[type="search"]')?.focus();
            }
        };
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
    // Lightbox: swipe left or right to change photo. The photo follows the finger, then
    // Commerce's own previous / next buttons in the lightbox change it (and the counter).
    document.querySelectorAll('[data-commerce-gallery-lightbox]').forEach((lightbox) => {
        const zoom = lightbox.querySelector('[data-commerce-gallery-zoom]');
        const step = (dir) => lightbox.querySelector(`[data-commerce-gallery-step="${dir}"]`);
        if (!zoom || !step(1)) return;
        let x0 = null;
        let y0 = 0;
        let horizontal = null;
        lightbox.addEventListener('touchstart', (event) => {
            if (event.touches.length !== 1) { x0 = null; return; }
            x0 = event.touches[0].clientX;
            y0 = event.touches[0].clientY;
            horizontal = null;
            zoom.classList.add('is-swiping');
        }, { passive: true });
        lightbox.addEventListener('touchmove', (event) => {
            if (x0 === null || event.touches.length !== 1) return;
            const dx = event.touches[0].clientX - x0;
            const dy = event.touches[0].clientY - y0;
            if (horizontal === null && (Math.abs(dx) > 8 || Math.abs(dy) > 8)) horizontal = Math.abs(dx) > Math.abs(dy);
            if (horizontal) zoom.style.transform = `translateX(${dx}px)`;
        }, { passive: true });
        lightbox.addEventListener('touchend', (event) => {
            if (x0 === null) return;
            const dx = event.changedTouches[0].clientX - x0;
            zoom.classList.remove('is-swiping');
            zoom.style.transform = '';
            if (horizontal && Math.abs(dx) > 40) {
                step(dx < 0 ? 1 : -1).click();
                zoom.animate?.([{ opacity: 0.4, transform: `translateX(${dx < 0 ? 40 : -40}px)` }, { opacity: 1, transform: 'none' }], { duration: 200, easing: 'ease-out' });
            }
            x0 = null;
        });
        lightbox.addEventListener('touchcancel', () => { x0 = null; zoom.classList.remove('is-swiping'); zoom.style.transform = ''; });
    });

    // A toast with an action opens it from anywhere in its box (the link's hit area is stretched in CSS;
    // this covers taps on the message text in browsers that place the text above it).
    document.addEventListener('click', (event) => {
        const box = event.target.closest('.commerce-toast--with-action');
        if (!box || event.target.closest('a, button')) return;
        box.querySelector('.commerce-toast__cart, .commerce-toast__action')?.click();
    });
    // Lightbox: the photo number ("2 / 4"), kept current from Commerce's commerce:gallery event.
    document.querySelectorAll('[data-commerce-gallery]').forEach((gallery) => {
        const lightbox = gallery.querySelector('[data-commerce-gallery-lightbox]');
        const total = gallery.querySelectorAll('[data-commerce-gallery-image]').length;
        if (!lightbox || total < 2) return;
        const counter = document.createElement('p');
        counter.className = 'fs-lightbox-counter';
        counter.setAttribute('aria-hidden', 'true');
        const set = (index) => { counter.textContent = `${index + 1} / ${total}`; };
        set(Math.max(0, Number(gallery.querySelector('[data-commerce-gallery-current]')?.textContent || 1) - 1));
        lightbox.append(counter);
        gallery.addEventListener('commerce:gallery', (event) => set(event.detail?.index ?? 0));
    });

    // Cart quantities on touch screens: the − / + buttons change them, so focusing the field (Commerce
    // focuses it after an update) must not open the keyboard. Tapping the number itself still does.
    if (window.matchMedia('(pointer: coarse)').matches) {
        const quiet = (root) => root.querySelectorAll?.('.commerce-cart__lines input[name=quantity], .commerce-drawer input[name=quantity]')
            .forEach((input) => { if (!input.dataset.fsTyped) input.setAttribute('inputmode', 'none'); });
        quiet(document);
        new MutationObserver((records) => records.forEach((r) => r.addedNodes.forEach((n) => n.nodeType === 1 && quiet(n))))
            .observe(document.body, { childList: true, subtree: true });
        document.addEventListener('pointerdown', (event) => {
            const input = event.target.closest?.('input[name=quantity][inputmode=none]');
            if (!input) return;
            input.dataset.fsTyped = '1';
            input.setAttribute('inputmode', 'numeric');
            if (document.activeElement === input) input.blur();
        });
    }
});
