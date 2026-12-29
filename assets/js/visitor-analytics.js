(() => {
    if (navigator.globalPrivacyControl || navigator.doNotTrack === '1') return;

    const path = '/' + location.pathname.replace(/^\/+|\/+$/g, '');
    const endpoint = '/api/landing/analytics';
    const key = 'venux-analytics-v1';
    let visitor = null;
    try {
        const now = Date.now();
        let record = JSON.parse(localStorage.getItem(key) || 'null');
        if (!record || record.expires <= now || !/^[0-9a-f]{32}$/.test(record.id)) {
            const bytes = crypto.getRandomValues(new Uint8Array(16));
            const id = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
            record = { id, expires: now + 90 * 86400000 };
            localStorage.setItem(key, JSON.stringify(record));
        }
        visitor = record.id;
    } catch {
        // Browsers that block storage still contribute to aggregate page views.
    }

    let events = {};
    let timer;
    const flush = () => {
        clearTimeout(timer);
        timer = undefined;
        if (!Object.keys(events).length) return;
        const body = JSON.stringify({ path, events, visitor: events.view ? visitor : null });
        events = {};
        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body,
            credentials: 'omit',
            referrerPolicy: 'no-referrer',
            keepalive: true,
            priority: 'low'
        }).catch(() => {});
    };

    const queue = (kind) => {
        events[kind] = (events[kind] || 0) + 1;
        if (events[kind] === 20) flush();
        else if (timer === undefined) timer = setTimeout(flush, 1500);
    };

    const activate = () => {
        queue('view');
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') flush();
        });
        window.addEventListener('pagehide', flush);
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) queue('view');
        });
        const captureClick = (event) => {
            if (!event.isTrusted || !(event.target instanceof Element)) return;
            const target = event.target.closest('a[href], button, [role="button"], summary');
            if (!target || target.matches(':disabled, [aria-disabled="true"]')) return;
            const href = target.getAttribute('href');
            let kind = 'button';
            if (href !== null) {
                let url;
                try {
                    url = new URL(href, location.href);
                } catch {
                    return;
                }
                if (target.matches('.store-buy') || (url.origin === location.origin && /^\/(?:order|client\/store)(?:\/|$)/.test(url.pathname))) {
                    kind = 'buy';
                } else if (['tel:', 'mailto:'].includes(url.protocol) || (url.origin === location.origin && /^\/client\/tickets(?:\/|$)/.test(url.pathname))) {
                    kind = 'support';
                } else if (url.protocol === 'https:' || url.protocol === 'http:') {
                    kind = url.origin === location.origin ? 'internal' : 'external';
                } else {
                    return;
                }
            }
            queue(kind);
        };
        document.addEventListener('click', captureClick, true);
        document.addEventListener('auxclick', (event) => {
            if (event.button === 1 && event.target instanceof Element && event.target.closest('a[href]')) {
                captureClick(event);
            }
        }, true);
    };
    if (document.prerendering) document.addEventListener('prerenderingchange', activate, { once: true });
    else activate();
})();
