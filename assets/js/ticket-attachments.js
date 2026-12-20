(() => {
    'use strict';
    const input = document.getElementById('ticket-attachments');
    if (!input?.form) return;

    const countField = input.form.elements.namedItem('attachment_count');
    const maxFiles = Number(input.dataset.maxFiles);
    const maxBytes = Number(input.dataset.maxBytes);
    const serverFiles = Number(input.dataset.serverFiles);
    const serverPostBytes = Number(input.dataset.serverPostBytes);
    const limit = maxFiles > 0 ? Math.min(maxFiles, serverFiles) : serverFiles;

    function validationError(files) {
        const totalBytes = files.reduce((total, file) => total + file.size, 0);
        if (maxFiles > 0 && files.length > maxFiles) {
            return 'برای هر پیام حداکثر ۳ فایل می‌توانید پیوست کنید.';
        }
        if (files.length > serverFiles) {
            return 'تعداد فایل‌ها از سقف بارگذاری سرور بیشتر است.';
        }
        if (maxBytes > 0 && files.some(file => file.size > maxBytes)) {
            return 'حجم یکی از فایل‌ها از سقف مجاز هر پیوست بیشتر است.';
        }
        if (serverPostBytes > 0 && totalBytes >= serverPostBytes) {
            return 'حجم مجموع فایل‌ها از سقف بارگذاری سرور بیشتر است.';
        }
        return '';
    }

    function validate() {
        const files = Array.from(input.files);
        countField.value = String(files.length);
        input.setCustomValidity(validationError(files));
    }

    const controls = document.getElementById('ticket-attachment-controls');
    let transfer;
    try {
        transfer = new DataTransfer();
    } catch {
        // Keep the native multi-file input available where DataTransfer cannot be created.
    }
    if (!controls || !transfer) {
        input.addEventListener('change', () => {
            validate();
            input.reportValidity();
        });
        window.addEventListener('pageshow', validate);
        validate();
        return;
    }

    const add = document.getElementById('ticket-attachment-add');
    const list = document.getElementById('ticket-attachment-files');
    const status = document.getElementById('ticket-attachment-status');
    const picker = document.createElement('input');
    picker.id = 'ticket-attachment-picker';
    picker.type = 'file';
    picker.multiple = true;
    picker.accept = input.accept;
    picker.hidden = true;
    controls.append(picker);
    input.labels[0].htmlFor = picker.id;

    function render() {
        const files = Array.from(input.files);
        list.replaceChildren(...files.map((file, index) => {
            const item = document.createElement('li');
            item.className = 'flex items-center justify-between gap-3 px-3 py-1.5 rounded-xl border border-[var(--border-subtle)] text-[var(--text-secondary)]';
            const name = document.createElement('bdi');
            name.className = 'min-w-0 break-all';
            name.textContent = file.name;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'shrink-0 underline cursor-pointer';
            remove.textContent = 'حذف';
            remove.setAttribute('aria-label', 'حذف فایل ' + file.name);
            remove.addEventListener('click', () => {
                files.splice(index, 1);
                updateFiles(files);
                const next = list.children[Math.min(index, files.length - 1)];
                (next?.querySelector('button') ?? add).focus();
            });
            item.append(name, remove);
            return item;
        }));
        add.disabled = files.length >= limit;
        picker.disabled = add.disabled;
        status.textContent = limit > 0 && add.disabled ? 'به سقف تعداد پیوست‌ها رسیدید.' : '';
        validate();
    }

    function updateFiles(files) {
        const selection = new DataTransfer();
        files.forEach(file => selection.items.add(file));
        input.files = selection.files;
        render();
    }

    add.addEventListener('click', () => picker.click());
    picker.addEventListener('change', () => {
        const chosen = Array.from(picker.files);
        picker.value = '';
        if (!chosen.length) return;
        const files = [...input.files, ...chosen];
        const error = validationError(files);
        if (error) {
            status.textContent = error;
            return;
        }
        updateFiles(files);
    });
    input.hidden = true;
    controls.hidden = false;
    window.addEventListener('pageshow', render);
    render();
})();
