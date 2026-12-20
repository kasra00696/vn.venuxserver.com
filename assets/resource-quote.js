document.querySelectorAll('[data-resource-quote]').forEach(form => {
    const prices = form.querySelectorAll('[data-quote-price]');
    const status = form.querySelector('[data-quote-status]');
    const retry = form.querySelector('[data-quote-retry]');
    const adjustments = form.querySelector('[data-quote-adjustments]');
    const submits = form.querySelectorAll('button[type="submit"]');
    const mobileBar = form.querySelector('[data-quote-mobile]');
    const period = form.querySelector('[data-quote-period]');
    const cycle = form.elements.billing_cycle;
    const key = form.elements.checkout_key;
    const os = form.elements.os_template;
    const osField = form.querySelector('[data-os-field]');
    const payment = form.querySelector('[data-quote-payment]');
    const discount = form.querySelector('[data-quote-discount]');
    const optionSummaries = form.querySelectorAll('[data-summary-option]');
    let timer;
    let version = 0;
    let submitting = false;
    let pendingAdjustment = '';
    const number = new Intl.NumberFormat('fa-IR');
    const labels = {cpu: 'پردازنده', ram_gb: 'رم', disk_gb: 'دیسک'};
    const stepButtons = [...form.querySelectorAll('[data-resource-step]')];
    const sliders = [...form.querySelectorAll('[data-resource-slider]')].map(slider => {
        const name = slider.dataset.resourceSlider;
        return {
            slider,
            input: form.elements[name],
            scale: form.querySelector('[data-resource-scale="' + name + '"]'),
            summary: form.querySelector('[data-summary-resource="' + name + '"]'),
        };
    });

    function updateResources() {
        for (const {slider, input, scale, summary} of sliders) {
            const {min, max, step, value} = input;
            Object.assign(slider, {min, max, step});
            const valid = input.validity.valid;
            if (valid) slider.value = value;
            slider.hidden = scale.hidden = min === max;
            scale.firstElementChild.textContent = number.format(min);
            scale.lastElementChild.textContent = number.format(max);
            summary.textContent = valid ? number.format(value) + ' ' + summary.dataset.unit : '—';
        }
        for (const summary of optionSummaries) {
            summary.textContent = form.elements[summary.dataset.summaryOption].selectedOptions[0].textContent.trim();
        }
        updateStepButtons();
    }

    function setQuote(text, ready = false) {
        for (const price of prices) price.textContent = text;
        for (const submit of submits) submit.disabled = !ready;
    }

    function showStatus(message) {
        status.textContent = message;
        status.hidden = !message;
    }

    function updateStepButtons() {
        for (const button of stepButtons) {
            const input = button.parentElement.querySelector('input');
            const bound = button.dataset.resourceStep === '1' ? input.max : input.min;
            button.disabled = input.value === '' || Number(input.value) === Number(bound);
        }
    }

    for (const button of stepButtons) {
        const input = button.parentElement.querySelector('input');
        button.hidden = false;
        button.addEventListener('click', () => {
            if (button.dataset.resourceStep === '1') input.stepUp();
            else input.stepDown();
            input.dispatchEvent(new Event('input', {bubbles: true}));
        });
    }

    function calculate(adjustResource) {
        if (adjustResource) pendingAdjustment = adjustResource;
        const resource = pendingAdjustment;
        const request = ++version;
        clearTimeout(timer);
        key.value = '';
        payment.hidden = true;
        discount.hidden = true;
        setQuote('—');
        retry.hidden = true;
        adjustments.hidden = true;
        adjustments.textContent = '';
        period.textContent = cycle.selectedOptions[0].textContent.trim();
        updateResources();
        if (sliders.some(({input}) => !input.validity.valid)) {
            showStatus('مقدار منابع را در بازهٔ مجاز وارد کنید.');
            return;
        }
        showStatus('در حال استعلام قیمت…');
        timer = setTimeout(async () => {
            try {
                const selection = Object.fromEntries(
                    ['product_id', 'custom_server_id', 'cpu', 'ram_gb', 'disk_gb', 'ips', 'billing_cycle', 'coupon_code', 'os_template']
                        .map(name => [name, form.elements[name].value])
                );
                if (resource) selection.adjust_resource = resource;
                const response = await fetch('/order/custom-quote', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-Token': form.elements.csrf.value},
                    body: JSON.stringify(selection),
                    signal: AbortSignal.timeout(10000)
                });
                const data = await response.json();
                if (!response.ok || !data.success || !data.checkout_key) {
                    throw new Error(data.message || 'استعلام قیمت در دسترس نیست.');
                }
                if (request !== version) return;
                const disk = form.querySelector('[data-summary-disk]');
                if (disk) disk.textContent = ({ssd: 'SSD', nvme: 'NVMe'})[data.hardware.disk_type] ?? '—';
                for (const field of form.querySelectorAll('[data-hardware]')) {
                    field.textContent = data.hardware[field.dataset.hardware] ?? '—';
                }
                const ports = form.querySelector('[data-port-count]');
                if (ports && data.port_count != null) {
                    ports.value = number.format(data.port_count);
                    form.querySelector('[data-summary-ports]').textContent = ports.value;
                }
                os.replaceChildren(...data.operating_systems.map(option => new Option(option.name, option.slug)));
                os.value = data.selected_os;
                os.disabled = osField.hidden = os.options.length === 0;
                os.required = !os.disabled;
                if (resource) {
                    const changed = [];
                    for (const [key, label] of Object.entries(labels)) {
                        const input = form.elements[key];
                        const value = data.specs[key];
                        if (Number(input.value) !== value) {
                            input.value = value;
                            changed.push(label + ' ' + number.format(value));
                        }
                    }
                    if (changed.length) {
                        adjustments.textContent = 'منابع مرتبط به‌روز شد. ' + changed.join('، ');
                        adjustments.hidden = false;
                    }
                }
                pendingAdjustment = '';
                showStatus('');
                updateResources();
                key.value = data.checkout_key;
                payment.textContent = data.is_free ? 'سفارش بدون پرداخت ثبت می‌شود.' : 'پرداخت از درگاه بانکی';
                payment.hidden = false;
                if (data.coupon_discount_irr > 0) {
                    discount.textContent = 'تخفیف: ' + number.format(data.coupon_discount_irr / 10) + ' تومان';
                    discount.hidden = false;
                }
                setQuote(number.format(data.total_toman) + ' تومان', true);
            } catch (error) {
                if (request !== version) return;
                showStatus(error instanceof TypeError || error instanceof SyntaxError || error.name === 'TimeoutError'
                    ? 'استعلام قیمت دریافت نشد. دوباره تلاش کنید.'
                    : error.message);
                retry.hidden = false;
            }
        }, 180);
    }

    form.addEventListener('input', event => {
        if (event.target.hasAttribute('data-resource-slider')) return;
        const name = event.target.name;
        if (name === 'server_name' || name === 'hostname') return;
        calculate(name in labels ? name : '');
    });
    for (const {slider, input} of sliders) {
        slider.addEventListener('input', () => {
            input.value = slider.value;
            input.dispatchEvent(new Event('input', {bubbles: true}));
        });
    }
    retry.addEventListener('click', () => calculate());
    form.addEventListener('submit', event => {
        if (!key.value || submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        for (const submit of submits) submit.disabled = true;
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        submitting = false;
        calculate();
    });
    mobileBar.hidden = false;
    calculate();
});
