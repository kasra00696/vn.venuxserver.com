'use strict';

const header = document.querySelector('.vn-nav');
const menus = [...header.querySelectorAll('details')];
const drawer = header.querySelector('.vn-drawer');
const mobileToggle = header.querySelector('.vn-mobile-toggle');
const mobileViewport = matchMedia('(max-width: 920px)');

if (typeof drawer.showModal === 'function') {
    mobileToggle.hidden = false;
    header.classList.add('vn-drawer-ready');
    mobileToggle.addEventListener('click', () => {
        drawer.showModal();
        mobileToggle.setAttribute('aria-expanded', 'true');
    });
    drawer.addEventListener('close', () => {
        mobileToggle.setAttribute('aria-expanded', 'false');
        for (const menu of drawer.querySelectorAll('details[open]')) menu.open = false;
    });
    drawer.addEventListener('click', event => {
        if (event.target !== drawer) return;
        const bounds = drawer.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) drawer.close();
    });
    mobileViewport.addEventListener('change', event => {
        if (!event.matches && drawer.open) drawer.close();
    });
    window.addEventListener('pagehide', () => {
        if (drawer.open) drawer.close();
    });
}

for (const menu of menus) {
    menu.addEventListener('toggle', () => {
        if (!menu.open) return;
        for (const other of menus) {
            if (other !== menu && other.parentElement === menu.parentElement) other.open = false;
        }
    });
}

document.addEventListener('click', event => {
    if (!header.contains(event.target)) {
        for (const menu of menus) menu.open = false;
    }
});

document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const active = document.activeElement?.closest('details[open]');
    if (drawer.open && (!active || !drawer.contains(active))) return;
    const menu = active && menus.includes(active) ? active : menus.find(item => item.open);
    if (!menu) return;
    event.preventDefault();
    menu.open = false;
    menu.querySelector('summary').focus();
});

const theme = header.querySelector('.vn-theme');
function setTheme(dark) {
    document.documentElement.dataset.theme = dark ? 'navy' : 'cream';
    theme.setAttribute('aria-pressed', String(dark));
}
setTheme(document.documentElement.dataset.theme === 'navy');
theme.hidden = false;
theme.addEventListener('click', () => {
    const dark = document.documentElement.dataset.theme !== 'navy';
    setTheme(dark);
    try { localStorage.setItem('venux_theme', dark ? 'navy' : 'cream'); } catch {}
});
window.addEventListener('storage', event => {
    if (event.key === 'venux_theme' && ['navy', 'cream'].includes(event.newValue)) {
        setTheme(event.newValue === 'navy');
    }
});

if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const reveal = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add('vn-entered');
            reveal.unobserve(entry.target);
        }
    }, { threshold: .12 });
    for (const item of document.querySelectorAll('.vn-guide-tile, .vn-service-card, .vn-plan, .vn-custom-build, .vn-faq')) {
        reveal.observe(item);
    }
}
