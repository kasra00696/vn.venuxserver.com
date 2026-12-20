// The panel has an opaque origin. Keep its preferences in memory and relay
// only panel requests through a dedicated channel to the authenticated page.
(() => {
    const storage = {
        theme: new URLSearchParams(location.search).get('theme') || 'light',
        getItem(key) { return this[key] ?? null; },
        setItem(key, value) { this[key] = String(value); },
        removeItem(key) { delete this[key]; }
    };
    Object.defineProperty(window, 'localStorage', { value: storage });
    Object.defineProperty(document, 'cookie', { writable: true, value: '' });
    const channel = new MessageChannel();
    window.parent.postMessage('virtualizor-ready', location.origin, [channel.port2]);
    document.addEventListener('DOMContentLoaded', () => {
        const overview = document.getElementById('vpsmanage');
        const observer = new MutationObserver(() => {
            if (!overview.getClientRects().length || !document.getElementById('vps-desc-hostname').textContent) return;
            observer.disconnect();
            channel.port1.postMessage('rendered');
        });
        observer.observe(overview, { attributes: true, childList: true, subtree: true });
        window.jQuery.ajaxTransport('+*', options => {
            const url = new URL(options.url, location.href);
            if (url.pathname !== new URL('panel-api', location.href).pathname) return;
            const reply = new MessageChannel();
            return {
                send(headers, complete) {
                    reply.port1.onmessage = ({ data }) => {
                        reply.port1.close();
                        complete(data.status, data.status === 200 ? 'OK' : 'Error', { json: data.body });
                    };
                    channel.port1.postMessage(options.type === 'GET' ? url.search : '?act=unsupported', [reply.port2]);
                },
                abort() { reply.port1.close(); }
            };
        });
    });
})();
