(() => {
    'use strict';
    const bar = document.querySelector('[data-scroll-nav]');
    if (!bar) return;

    const backTop = document.querySelector('[data-back-top]');
    const footerBase = document.querySelector('.vn-footer-base');
    const centeredFooter = window.matchMedia('(max-width: 700px)');
    const progress = document.querySelector('[data-scroll-progress]');
    const scrollRoot = document.scrollingElement;
    const externalDrawer = bar.dataset.scrollDrawer ? document.querySelector(bar.dataset.scrollDrawer) : null;
    let previousScroll = Math.max(0, window.scrollY);

    function syncProgress() {
        const distance = scrollRoot.scrollHeight - scrollRoot.clientHeight;
        const ratio = distance > 0 ? Math.min(1, Math.max(0, scrollRoot.scrollTop) / distance) : 0;
        progress.style.setProperty('--vn-scroll-progress', ratio);
    }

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
        if (backTop) {
            const footerBadgeNearButton = footerBase && !centeredFooter.matches &&
                footerBase.getBoundingClientRect().top < window.innerHeight;
            backTop.hidden = currentScroll < Math.max(420, window.innerHeight * .7) || footerBadgeNearButton;
        }
        if (progress) syncProgress();
    }

    window.addEventListener('scroll', syncScroll, {passive: true});
    window.addEventListener('pageshow', syncScroll);
    window.addEventListener('resize', syncScroll);
    if (progress) {
        if ('ResizeObserver' in window) new ResizeObserver(syncProgress).observe(document.body);
    }
    syncScroll();
})();
