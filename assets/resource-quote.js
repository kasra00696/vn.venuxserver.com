document.querySelectorAll('[data-resource-quote]').forEach(form => {
    const price = form.querySelector('[data-quote-price]');
    const retry = form.querySelector('[data-quote-retry]');
    const submit = form.querySelector('button[type="submit"]');
    let timer;
    let version = 0;
    let checkoutUrl = null;

    function calculate() {
        const request = ++version;
        clearTimeout(timer);
        checkoutUrl = null;
        submit.disabled = true;
        retry.hidden = true;
        if (!form.checkValidity()) {
            price.textContent = 'مقدار منابع را در بازهٔ مجاز وارد کنید.';
            return;
        }
        price.textContent = 'در حال استعلام قیمت…';
        timer = setTimeout(async () => {
            try {
                const response = await fetch('/api/pricing/calculate', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(Object.fromEntries(new FormData(form))),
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
    const diskSize = form.elements.disk_gb;
    const diskOptions = JSON.parse(diskType.dataset.diskOptions);
    diskType.addEventListener('input', () => {
        const {min, max, step, value} = diskOptions[diskType.value];
        Object.assign(diskSize, {min, max, step});
        if (!diskSize.checkValidity()) diskSize.value = value;
    });
    form.addEventListener('input', calculate);
    retry.addEventListener('click', calculate);
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (checkoutUrl) location.assign(checkoutUrl);
    });
    calculate();
});
