'use strict';

const offersSlot = document.querySelector('[data-landing-offers]');

if (offersSlot) {
    const status = offersSlot.querySelector('[data-landing-offers-status]');
    const message = status.querySelector('[role="status"]');
    const retry = offersSlot.querySelector('[data-landing-offers-retry]');
    const enamad = document.querySelector('[data-landing-enamad]');
    let started = false;

    async function loadOffers() {
        if (offersSlot.getAttribute('aria-busy') === 'true') return;
        offersSlot.setAttribute('aria-busy', 'true');
        started = true;
        retry.hidden = true;
        message.textContent = 'در حال دریافت پلن‌ها…';
        status.hidden = offersSlot.dataset.landingRequired !== '1';

        const request = new AbortController();
        const timeout = setTimeout(() => request.abort(), 6500);
        try {
            const response = await fetch(offersSlot.dataset.landingOffers, {
                signal: request.signal,
                credentials: 'omit',
                headers: {Accept: 'text/html'}
            });
            if (!response.ok) throw new Error('Offers unavailable');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fragment = page.querySelector('[data-landing-fragment]');
            if (!fragment) throw new Error('Invalid offers response');
            offersSlot.replaceChildren(fragment);
            const price = document.querySelector('[data-start-price]');
            if (price && fragment.dataset.startingPrice) {
                price.textContent = fragment.dataset.startingPrice;
            }
            if (enamad && fragment.dataset.enamadUrl) {
                enamad.href = fragment.dataset.enamadUrl;
                enamad.hidden = false;
            }
        } catch {
            status.hidden = false;
            message.textContent = 'دریافت پلن‌ها ممکن نشد. دوباره تلاش کنید یا به فروشگاه بروید.';
            retry.hidden = false;
        } finally {
            clearTimeout(timeout);
            offersSlot.removeAttribute('aria-busy');
        }
    }

    retry.addEventListener('click', loadOffers);
    // Product prices should load even when the visitor never scrolls to the plans.
    if (offersSlot.dataset.landingRequired === '1' || !('IntersectionObserver' in window)) {
        loadOffers();
    } else {
        const observer = new IntersectionObserver(entries => {
            if (!started && entries.some(entry => entry.isIntersecting)) {
                observer.disconnect();
                loadOffers();
            }
        }, {rootMargin: '350px'});
        observer.observe(offersSlot);
        const footer = enamad?.closest('footer');
        if (footer) observer.observe(footer);
    }
}
