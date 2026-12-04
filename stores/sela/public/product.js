(() => {
    const page = document.querySelector('.sela-product-page');
    if (!page) return;

    const back = page.querySelector('[data-sela-product-back]');
    if (back && document.referrer) {
        const referrer = new URL(document.referrer);
        const previous = window.navigation?.entries()[(window.navigation.currentEntry?.index ?? 0) - 1];
        const canReturn = referrer.origin === location.origin && referrer.pathname !== location.pathname
            && (window.navigation ? previous?.url === referrer.href : history.length > 1);
        if (canReturn) {
            back.setAttribute('aria-label', 'Kembali');
            back.addEventListener('click', (event) => {
                if (event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
                event.preventDefault();
                history.back();
            });
        }
    }

    const stage = page.querySelector('.commerce-product__gallery .commerce-gallery__stage');
    const thumbnails = page.querySelector('.commerce-product__gallery .commerce-gallery__thumbs');
    const images = stage?.querySelectorAll('[data-commerce-gallery-image]');
    if (images?.length > 1 && thumbnails) {
        const indicator = document.createElement('span');
        indicator.className = 'sela-gallery-index';
        indicator.setAttribute('role', 'status');
        indicator.setAttribute('aria-atomic', 'true');
        stage.append(indicator);
        const updateIndicator = () => {
            const current = Number(thumbnails.querySelector('[aria-current]')?.dataset.commerceThumb ?? 0) + 1;
            const label = `Foto ${current} dari ${images.length}`;
            if (indicator.textContent !== label) indicator.textContent = label;
        };
        new MutationObserver(updateIndicator).observe(thumbnails, {
            subtree: true, attributes: true, attributeFilter: ['aria-current'],
        });
        updateIndicator();
    }

    const floating = page.querySelector('.commerce-buy-bar__controls');
    const cart = page.querySelector('[data-sela-product-cart]');
    const quantity = page.querySelector('.commerce-product__summary [data-commerce-add] input[name="quantity"]');
    const mobile = matchMedia('(max-width: 820px)');
    if (floating && cart && quantity) {
        floating.prepend(cart.content.cloneNode(true));
        floating.classList.add('sela-pdp-buy');
        // Commerce submits and validates its original form. Focus that field if its mobile copy is hidden.
        floating.addEventListener('click', (event) => {
            if (!mobile.matches || !event.target.closest('.commerce-add__button') || quantity.validity.valid) return;
            event.stopPropagation();
            quantity.focus();
            quantity.reportValidity();
        }, true);
    }

    // Commerce handles popup links. Keep the mobile shortcut for inline guides.
    const sizeGuide = page.querySelector('details#size-guide');
    const sizeLink = page.querySelector('.sela-size-guide a[href="#size-guide"]');
    if (sizeGuide && sizeLink) {
        sizeLink.addEventListener('click', (event) => {
            if (!mobile.matches || event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            sizeGuide.open = true;
            sizeGuide.querySelector('summary')?.focus({ preventScroll: true });
            sizeGuide.scrollIntoView({ block: 'start' });
        });
    }
})();
