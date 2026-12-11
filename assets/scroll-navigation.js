(() => {
    'use strict';
    const bar = document.querySelector('[data-scroll-nav]');
    if (!bar) return;

    const backTop = document.querySelector('[data-back-top]');
    const externalDrawer = bar.dataset.scrollDrawer ? document.querySelector(bar.dataset.scrollDrawer) : null;
    let previousScroll = Math.max(0, window.scrollY);

    function syncScroll() {
        const currentScroll = Math.max(0, window.scrollY);
        const delta = currentScroll - previousScroll;
        const menuOpen = bar.querySelector('details[open], dialog[open]') ||
            (externalDrawer && !externalDrawer.hidden && !externalDrawer.classList.contains('translate-x-full'));

        if (menuOpen || currentScroll < 80 || delta < -5) {
            bar.classList.remove('vn-nav-away');
        } else if (currentScroll > bar.offsetHeight && delta > 5 && !bar.querySelector(':focus-visible')) {
            bar.classList.add('vn-nav-away');
        }
        if (Math.abs(delta) > 5 || currentScroll === 0) previousScroll = currentScroll;
        if (backTop) backTop.hidden = currentScroll < Math.max(420, window.innerHeight * .7);
    }

    window.addEventListener('scroll', syncScroll, {passive: true});
    window.addEventListener('pageshow', syncScroll);
    syncScroll();
})();
