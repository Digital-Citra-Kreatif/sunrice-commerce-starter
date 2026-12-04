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

    // Commerce's gallery counter is visual only, and Sela hides the thumbnails on phones, so announce the photo there.
    const gallery = page.querySelector('.commerce-product__gallery[data-commerce-gallery]');
    const mobile = matchMedia('(max-width: 820px)');
    if (gallery?.querySelector('[data-commerce-gallery-counter]')) {
        const status = document.createElement('span');
        status.className = 'commerce-visually-hidden';
        status.setAttribute('role', 'status');
        gallery.append(status);
        const announce = (index, count) => {
            status.textContent = mobile.matches && count > 1 ? `Foto ${index + 1} dari ${count}` : '';
        };
        gallery.addEventListener('commerce:gallery', ({ detail }) => announce(detail.index, detail.count));
        // The first event can come before this script runs: start from the counter.
        const counter = (name) => Number(gallery.querySelector(`[data-commerce-gallery-${name}]`)?.textContent);
        announce(counter('current') - 1, counter('total'));
    }

    // The buy bar hides its quantity copy on phones. Commerce validates the form's own field, so focus it when it is invalid.
    const floating = page.querySelector('.commerce-buy-bar');
    const quantity = page.querySelector('.commerce-product__summary [data-commerce-add] input[name="quantity"]');
    if (floating && quantity) {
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
