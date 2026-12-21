// Adapter for the pinned upstream React app. The sandbox never receives panel credentials.
(() => {
    const channel = new MessageChannel();
    parent.postMessage('pterodactyl-ready', '*', [channel.port2]);
    function request(path, method = 'GET', body = '', query = '') {
        return new Promise(resolve => {
            const reply = new MessageChannel();
            reply.port1.onmessage = ({data}) => { reply.port1.close(); resolve(data); };
            channel.port1.postMessage({path, method, query, body}, [reply.port2]);
        });
    }
    const id = location.hash.split('/')[2];
    window.SiteConfiguration = {name: 'Venux', locale: 'en', recaptcha: {enabled: false, siteKey: ''}};
    window.PterodactylUser = {username: 'Venux', uuid: id, email: '', language: 'en', root_admin: false, use_totp: false};
    for (const key of ['localStorage', 'sessionStorage']) {
        const cache = new Map();
        Object.defineProperty(window, key, {value: {
            getItem: name => cache.get(name) ?? null, setItem: (name, value) => cache.set(name, String(value)),
            removeItem: name => cache.delete(name), clear: () => cache.clear()
        }});
    }
    Object.defineProperty(document, 'cookie', {get: () => '', set: () => {}});
    window.fetch = async () => new Response('{"en":{}}', {headers: {'Content-Type': 'application/json'}});
    let preview = false;
    window.XMLHttpRequest = class extends EventTarget {
        upload = new EventTarget();
        readyState = 0;
        onloadend = null;
        open(method, url) {
            this.method = method.toUpperCase();
            this.url = url;
            this.targetUrl = new URL(url, location.href);
            this.readyState = 1;
        }
        setRequestHeader() {}
        getAllResponseHeaders() { return 'content-type: application/json\r\n'; }
        getResponseHeader() { return null; }
        abort() { this.cancelled = true; this.onabort?.(); }
        async send(body) {
            const match = this.targetUrl.pathname.match(/^\/api\/client\/servers\/[a-z0-9-]+(?:\/(.*))?$/i);
            const path = match?.[1] || '';
            let result = {status: 403};
            if (match && path === 'websocket') result = {status: 200, body: {data: {socket: 'local', token: 'local'}}};
            else if (match) result = await request(path, this.method, body || '', this.targetUrl.search.slice(1));
            if (this.cancelled) return;
            if (match && !path) preview = !!result.needsClient;
            this.status = result.status;
            this.statusText = this.status < 400 ? 'OK' : 'Error';
            this.responseURL = this.targetUrl.href;
            const data = this.status >= 400 ? {errors: [{detail: 'This panel operation is unavailable.'}]} : result.body;
            this.responseText = typeof data === 'string' ? data : JSON.stringify(data ?? '');
            this.response = this.responseType === 'json' ? data : this.responseText;
            this.readyState = 4;
            this.onreadystatechange?.();
            this.onload?.();
            this.onloadend?.();
        }
    };

    // Adapt short HTTP requests to the events consumed by Pterodactyl's console.
    window.WebSocket = class {
        static OPEN = 1;
        readyState = 0;
        lines = [];
        constructor() {
            setTimeout(() => { this.readyState = 1; this.onopen?.({}); }, 0);
        }
        emit(event, ...args) {
            if (this.readyState === 1) this.onmessage?.({data: JSON.stringify({event, args})});
        }
        close() { this.readyState = 3; clearTimeout(this.timer); }
        async send(message) {
            const {event, args} = JSON.parse(message);
            if (event === 'auth' && !preview) {
                this.emit('auth success');
                this.poll();
            } else if (event === 'set state' || event === 'send command') {
                const power = event === 'set state';
                const result = await request(power ? 'power' : 'command', 'POST',
                    JSON.stringify(power ? {signal: args[0]} : {command: args[0]}));
                if (result.status >= 400) this.emit('daemon error', 'Command failed.');
            } else if (event === 'send logs') {
                for (const line of this.lines) this.emit('console output', line);
            }
        }
        async poll() {
            if (this.readyState !== 1) return;
            if (!document.hidden) {
                const stats = await request('resources');
                const state = stats.body?.attributes;
                if (state) {
                    if (state.current_state !== this.state) this.emit('status', this.state = state.current_state);
                    const r = state.resources;
                    this.emit('stats', JSON.stringify({...r, network: {tx_bytes: r.network_tx_bytes, rx_bytes: r.network_rx_bytes}}));
                }
                if (/^#\/server\/[^/]+\/?$/.test(location.hash)) {
                    const logs = await request('console');
                    if (Array.isArray(logs.body)) {
                        const next = logs.body;
                        let overlap = Math.min(next.length, this.lines.length);
                        while (overlap && !next.slice(0, overlap).every((s, i) => s === this.lines[this.lines.length - overlap + i])) overlap--;
                        for (const line of next.slice(overlap)) this.emit('console output', line);
                        this.lines = next;
                    }
                }
            }
            if (this.readyState === 1) this.timer = setTimeout(() => this.poll(), 5000);
        }
    };
})();
