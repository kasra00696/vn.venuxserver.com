(() => {
    'use strict';
    const log = document.querySelector('[data-ticket-chat]');
    if (!log) return;
    const marker = log.querySelector('[data-first-unread]');
    let pending = 0;
    let saved = 0;
    let sending = false;

    async function saveRead() {
        if (sending || pending <= saved || document.visibilityState !== 'visible') return;
        sending = true;
        const reply = pending;
        try {
            const response = await fetch(log.dataset.readUrl, {
                method: 'POST',
                body: new URLSearchParams({reply_id: String(reply), csrf: log.dataset.csrf}),
                keepalive: true,
            });
            if (response.status === 204) saved = reply;
        } catch {
            // Keep the cursor pending so a later visit can still show the unread marker.
        } finally {
            sending = false;
            if (pending > reply) void saveRead();
        }
    }

    requestAnimationFrame(() => {
        if (marker) {
            log.scrollTop += marker.getBoundingClientRect().top - log.getBoundingClientRect().top - 12;
        } else if (log.dataset.latest === '1') {
            log.scrollTop = log.scrollHeight;
        }

        if (!marker || !('IntersectionObserver' in window)) return;
        const unread = [...log.querySelectorAll('[data-unread-reply]')];
        const seen = new Set();
        let next = 0;
        const observer = new IntersectionObserver(entries => {
            for (const entry of entries) {
                if (entry.isIntersecting && entry.intersectionRect.height > 0) {
                    seen.add(entry.target);
                }
            }
            while (next < unread.length && seen.has(unread[next])) {
                pending = Number(unread[next].dataset.unreadReply);
                observer.unobserve(unread[next]);
                next++;
            }
            void saveRead();
        });
        for (const message of unread) observer.observe(message);
        document.addEventListener('visibilitychange', saveRead);
    });
})();
