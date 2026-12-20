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
        // Use the site's existing forms for changes that also update stored
        // credentials, hostname or installation records.
        for (const id of ['settings', 'oscell']) {
            const button = document.getElementById(id);
            button.onclick = () => channel.port1.postMessage({ settings: true });
        }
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
