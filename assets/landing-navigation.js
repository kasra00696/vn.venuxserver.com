'use strict';

const header = document.querySelector('.vn-nav');
const headerMenus = [...header.querySelectorAll('details')];
const accountMenus = [...document.querySelectorAll('.vn-account-menu')];
const menus = [...new Set([...headerMenus, ...accountMenus])];
const drawer = header.querySelector('.vn-drawer');
const mobileToggle = header.querySelector('.vn-mobile-toggle');
const mobileViewport = matchMedia('(max-width: 920px)');

if (typeof drawer.showModal === 'function') {
    mobileToggle.hidden = false;
    header.classList.add('vn-drawer-ready');
    const closeAnimationMs = 280;
    let closeTimer;
    const closeDrawer = (animate = true) => {
        if (!drawer.open || drawer.classList.contains('is-closing')) return;
        if (!animate || matchMedia('(prefers-reduced-motion: reduce)').matches) {
            drawer.close();
            return;
        }
        drawer.classList.add('is-closing');
        closeTimer = window.setTimeout(() => drawer.close(), closeAnimationMs);
    };

    mobileToggle.addEventListener('click', () => {
        window.clearTimeout(closeTimer);
        drawer.classList.remove('is-closing');
        drawer.showModal();
        mobileToggle.setAttribute('aria-expanded', 'true');
    });
    drawer.addEventListener('submit', event => {
        if (!event.target.matches('form[method="dialog"]')) return;
        event.preventDefault();
        closeDrawer();
    });
    drawer.addEventListener('cancel', event => {
        event.preventDefault();
        closeDrawer();
    });
    drawer.addEventListener('close', () => {
        window.clearTimeout(closeTimer);
        drawer.classList.remove('is-closing');
        mobileToggle.setAttribute('aria-expanded', 'false');
        for (const menu of drawer.querySelectorAll('details[open]')) menu.open = false;
    });
    drawer.addEventListener('click', event => {
        if (event.target !== drawer) return;
        const bounds = drawer.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) closeDrawer();
    });
    mobileViewport.addEventListener('change', event => {
        if (!event.matches && drawer.open) closeDrawer(false);
    });
    window.addEventListener('pagehide', () => {
        if (drawer.open) closeDrawer(false);
    });
}

for (const menu of menus) {
    menu.addEventListener('toggle', () => {
        if (!menu.open) return;
        for (const other of menus) {
            if (other !== menu && (other.parentElement === menu.parentElement || accountMenus.includes(other) || accountMenus.includes(menu))) {
                other.open = false;
            }
        }
    });
}

document.addEventListener('click', event => {
    for (const menu of accountMenus) {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    }
    if (!header.contains(event.target)) {
        for (const menu of headerMenus) menu.open = false;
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
    animateThemeChange(theme, () => {
        const dark = document.documentElement.dataset.theme !== 'navy';
        setTheme(dark);
        try { localStorage.setItem('venux_theme', dark ? 'navy' : 'cream'); } catch {}
    });
});
window.addEventListener('storage', event => {
    if (event.key === 'venux_theme' && ['navy', 'cream'].includes(event.newValue)) {
        setTheme(event.newValue === 'navy');
    }
});

const heroStage = document.querySelector('[data-hero-stage]');
const heroToggle = heroStage?.querySelector('[data-hero-interact]');
if (heroToggle) {
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let pointerFrame = 0;
    let pointerX;
    let pointerY;

    const positionSpotlight = () => {
        pointerFrame = 0;
        const bounds = heroStage.getBoundingClientRect();
        if (!bounds.width || !bounds.height) return;
        const percent = (position, start, size) =>
            Math.min(100, Math.max(0, (position - start) / size * 100)).toFixed(1) + '%';
        heroStage.style.setProperty('--hero-pointer-x', percent(pointerX, bounds.left, bounds.width));
        heroStage.style.setProperty('--hero-pointer-y', percent(pointerY, bounds.top, bounds.height));
        heroStage.setAttribute('data-pointing', '');
    };

    const clearSpotlight = () => {
        if (pointerFrame) cancelAnimationFrame(pointerFrame);
        pointerFrame = 0;
        heroStage.removeAttribute('data-pointing');
    };

    heroStage.addEventListener('pointermove', event => {
        if (reducedMotion.matches || event.pointerType === 'touch' || event.buttons) return;
        pointerX = event.clientX;
        pointerY = event.clientY;
        if (!pointerFrame) pointerFrame = requestAnimationFrame(positionSpotlight);
    }, { passive: true });
    heroStage.addEventListener('pointerleave', clearSpotlight);
    heroStage.addEventListener('pointercancel', clearSpotlight);
    reducedMotion.addEventListener('change', clearSpotlight);

    heroToggle.addEventListener('click', () => {
        const active = heroStage.toggleAttribute('data-active');
        heroToggle.setAttribute('aria-pressed', String(active));
    });
    heroToggle.hidden = false;
}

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
