(() => {
    const frame = document.getElementById('game-panel');
    if (!frame) return;
    const notice = document.getElementById('game-notice');
    const {id, token, endpoint} = frame.dataset;
    const warn = text => {
        notice.hidden = false;
        notice.textContent = text;
    };
    const timeout = setTimeout(() => warn('پنل بارگذاری نشد. صفحه را دوباره باز کنید.'), 20000);
    window.addEventListener('message', function connect(event) {
        if (event.source !== frame.contentWindow || event.origin !== 'null'
            || event.data !== 'pterodactyl-ready' || !event.ports[0]) return;
        window.removeEventListener('message', connect);
        const port = event.ports[0];
        port.onmessage = async ({data, ports}) => {
            const reply = ports[0];
            if (!reply) return;
            try {
                const {path, method, query, body} = data;
                const response = await fetch(endpoint, {
                    method: 'POST', headers: {'X-CSRF-Token': token, Accept: 'application/json'},
                    body: new URLSearchParams({path, method, query: query || '', body: body || ''}),
                    signal: AbortSignal.timeout(18000)
                });
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (path === '') {
                    clearTimeout(timeout);
                    notice.hidden = true;
                }
                if (result.needsClient) warn('برای دسترسی به کنسول و فایل‌ها، مدیر باید کلید Client API را در تنظیمات این سرور ثبت کند.');
                else if (result.status >= 400) {
                    if (path === 'console') warn('ارتباط با کنسول Wings برقرار نشد. آدرس و دسترسی نود را بررسی کنید.');
                    else if (!path) warn('دسترسی به سرور تأیید نشد. کلید و مجوزهای پنل را بررسی کنید.');
                    else warn('درخواست پنل انجام نشد. کد خطا ' + result.status);
                }
                reply.postMessage(result);
            } catch {
                warn('اتصال به پنل قطع شد. دوباره تلاش کنید.');
                reply.postMessage({status: 503});
            } finally { reply.close(); }
        };
    });
    frame.src = '/assets/pterodactyl-frame.html#/server/' + encodeURIComponent(id);
})();
