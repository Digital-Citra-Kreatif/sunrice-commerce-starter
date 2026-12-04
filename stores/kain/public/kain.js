/*
 * KAIN's header menu, published to public/vendor/kain/kain.js: a drawer
 * from the left on small screens (opened by [data-kain-nav-toggle]); on
 * wide screens Escape closes an open mega panel. Without JavaScript the
 * menu is a plain list. Copied from Commerce 0.5.0's commerce.js, with
 * KAIN's own data-kain-nav hooks so the two scripts never both bind it.
 */
(function () {
    'use strict';

    // A panel that slides in (the menu, the filters): opens with its button, closes with Escape,
    // its close button or the backdrop, keeps focus inside while open and gives it back after.
    function panel(el, opener, backdropClass) {
        var backdrop = null;
        var last = null;
        function focusables() {
            return Array.prototype.filter.call(el.querySelectorAll('a[href], button:not([disabled]), input:not([type=hidden]), select, textarea, summary'), function (n) { return n.offsetParent !== null; });
        }
        function open() {
            last = document.activeElement;
            el.classList.add('is-open');
            document.documentElement.style.overflow = 'hidden';
            if (opener) opener.setAttribute('aria-expanded', 'true');
            backdrop = document.createElement('div');
            backdrop.className = backdropClass;
            backdrop.addEventListener('click', close);
            el.parentNode.appendChild(backdrop);
            var first = focusables()[0];
            if (first) first.focus();
        }
        function close() {
            if (!el.classList.contains('is-open')) return;
            el.classList.remove('is-open');
            document.documentElement.style.overflow = '';
            if (opener) opener.setAttribute('aria-expanded', 'false');
            if (backdrop) backdrop.remove();
            if (last && last.focus) last.focus();
        }
        el.addEventListener('keydown', function (event) {
            if (!el.classList.contains('is-open')) return;
            if (event.key === 'Escape') { close(); return; }
            if (event.key !== 'Tab') return;
            var items = focusables();
            if (!items.length) return;
            if (event.shiftKey && document.activeElement === items[0]) { event.preventDefault(); items[items.length - 1].focus(); }
            else if (!event.shiftKey && document.activeElement === items[items.length - 1]) { event.preventDefault(); items[0].focus(); }
        });
        return { open: open, close: close };
    }

    // The header menu: a drawer on small screens; on wide screens Escape closes an open mega panel.
    var nav = document.querySelector('[data-kain-nav]');
    var navToggle = document.querySelector('[data-kain-nav-toggle]');
    if (nav && navToggle) {
        var navPanel = panel(nav, navToggle, 'commerce-nav__backdrop');
        navToggle.addEventListener('click', navPanel.open);
        nav.querySelectorAll('[data-kain-nav-close]').forEach(function (b) { b.addEventListener('click', navPanel.close); });
        nav.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            var item = event.target.closest('.commerce-nav__item--parent');
            var mega = item && item.querySelector('.commerce-nav__panel');
            if (!mega || window.getComputedStyle(mega).position !== 'absolute') return;
            mega.classList.add('is-closed');
            item.querySelector('.commerce-nav__link').focus();
        });
        nav.addEventListener('mouseover', function (event) {
            var item = event.target.closest('.commerce-nav__item--parent');
            if (item) item.querySelectorAll('.is-closed').forEach(function (m) { m.classList.remove('is-closed'); });
        });
        nav.addEventListener('focusout', function (event) {
            var item = event.target.closest('.commerce-nav__item--parent');
            if (item && !item.contains(event.relatedTarget)) item.querySelectorAll('.is-closed').forEach(function (m) { m.classList.remove('is-closed'); });
        });
    }

})();
