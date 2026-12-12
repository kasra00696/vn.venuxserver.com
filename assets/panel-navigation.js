const drawer = document.getElementById('sideDrawer');
const drawerToggle = document.querySelector('[data-drawer-toggle]');
const drawerClose = document.querySelector('[data-drawer-close]');
const backdrop = document.getElementById('drawerBackdrop');

function setDrawer(open, restoreFocus = true) {
    drawerToggle.setAttribute('aria-expanded', String(open));
    drawer.inert = !open;
    drawer.classList.toggle('translate-x-full', !open);
    backdrop.classList.toggle('hidden', !open);
    backdrop.classList.toggle('opacity-0', !open);
    if (open) drawerClose.focus();
    else if (restoreFocus) drawerToggle.focus();
}

if (drawer && drawerToggle && drawerClose && backdrop) {
    drawerToggle.addEventListener('click', () => setDrawer(drawer.inert));
    drawerClose.addEventListener('click', () => setDrawer(false));
    backdrop.addEventListener('click', () => setDrawer(false));
    matchMedia('(min-width: 1024px)').addEventListener('change', event => {
        if (event.matches && !drawer.inert) setDrawer(false, false);
    });
}

const disclosures = [...document.querySelectorAll('[data-accordion-chevron]')];
function setDisclosure(button, open) {
    button.setAttribute('aria-expanded', String(open));
    document.getElementById(button.getAttribute('aria-controls')).classList.toggle('hidden', !open);
    document.getElementById(button.dataset.accordionChevron)?.classList.toggle('rotate-180', open);
}

disclosures.forEach(button => {
    button.addEventListener('click', () => setDisclosure(button, button.getAttribute('aria-expanded') !== 'true'));
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        const disclosure = disclosures.findLast(button => button.getAttribute('aria-expanded') === 'true'
            && (button === event.target || document.getElementById(button.getAttribute('aria-controls')).contains(event.target)));
        if (disclosure) {
            event.preventDefault();
            setDisclosure(disclosure, false);
            disclosure.focus();
        } else if (drawerToggle?.getAttribute('aria-expanded') === 'true') {
            event.preventDefault();
            setDrawer(false);
        }
    } else if (event.key === 'Tab' && drawerToggle?.getAttribute('aria-expanded') === 'true') {
        const focusable = [...drawer.querySelectorAll('a[href], button:not([disabled])')]
            .filter(element => element.getClientRects().length > 0);
        const first = focusable[0];
        const last = focusable.at(-1);
        if (!drawer.contains(document.activeElement) || (event.shiftKey ? document.activeElement === first : document.activeElement === last)) {
            event.preventDefault();
            (event.shiftKey ? last : first)?.focus();
        }
    }
});
