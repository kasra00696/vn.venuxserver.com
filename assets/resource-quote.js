document.querySelectorAll('[data-resource-quote]').forEach(form => {
    const price = form.querySelector('[data-quote-price]');
    const retry = form.querySelector('[data-quote-retry]');
    const adjustments = form.querySelector('[data-quote-adjustments]');
    const submit = form.querySelector('button[type="submit"]');
    let timer;
    let version = 0;
    let checkoutUrl = null;
    let pendingAdjustment = '';

    function calculate(adjustResource) {
        if (adjustResource) pendingAdjustment = adjustResource;
        const resource = pendingAdjustment;
        const request = ++version;
        clearTimeout(timer);
        checkoutUrl = null;
        submit.disabled = true;
        retry.hidden = true;
        adjustments.textContent = '';
        if (!form.checkValidity()) {
            price.textContent = 'مقدار منابع را در بازهٔ مجاز وارد کنید.';
            return;
        }
        price.textContent = 'در حال استعلام قیمت…';
        timer = setTimeout(async () => {
            try {
                const selection = Object.fromEntries(new FormData(form));
                if (resource) selection.adjust_resource = resource;
                const response = await fetch('/api/pricing/calculate', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(selection),
                    signal: AbortSignal.timeout(10000)
                });
                const data = await response.json();
                if (!response.ok || !data.success || !data.checkout_url) {
                    throw new Error(data.message || 'استعلام قیمت در دسترس نیست.');
                }
                if (request !== version) return;
                const url = new URL(data.checkout_url, location.origin);
                if (url.origin !== location.origin || url.pathname !== '/order/checkout') {
                    throw new Error('آدرس پیش‌فاکتور معتبر نیست.');
                }
                checkoutUrl = url.href;
                if (resource) {
                    const labels = {cpu: 'پردازنده', ram_gb: 'رم', disk_gb: 'دیسک'};
                    const changed = [];
                    for (const [key, label] of Object.entries(labels)) {
                        const input = form.elements[key];
                        const value = data.specs[key];
                        if (Number(input.value) !== value) {
                            input.value = value;
                            changed.push(label + ' ' + Number(value).toLocaleString('fa-IR'));
                        }
                    }
                    if (changed.length) adjustments.textContent = 'منابع با نسبت‌های این سرور هماهنگ شد. ' + changed.join('، ');
                }
                pendingAdjustment = '';
                price.textContent = Number(data.total_toman).toLocaleString('fa-IR') + ' تومان';
                submit.disabled = false;
            } catch (error) {
                if (request !== version) return;
                price.textContent = error instanceof TypeError || error instanceof SyntaxError || error.name === 'TimeoutError'
                    ? 'استعلام قیمت دریافت نشد. دوباره تلاش کنید.'
                    : error.message;
                retry.hidden = false;
            }
        }, 180);
    }

    const diskType = form.elements.disk_type;
    const diskOptions = JSON.parse(diskType.dataset.diskOptions);
    diskType.addEventListener('input', () => {
        for (const [name, {min, max, step, value}] of Object.entries(diskOptions[diskType.value])) {
            const input = form.elements[name];
            Object.assign(input, {min, max, step});
            if (!input.checkValidity()) input.value = value;
        }
    });
    form.addEventListener('input', event => {
        const name = event.target.name;
        calculate(['cpu', 'ram_gb', 'disk_gb', 'disk_type'].includes(name) ? name : '');
    });
    retry.addEventListener('click', () => calculate());
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (checkoutUrl) location.assign(checkoutUrl);
    });
    calculate();
});
