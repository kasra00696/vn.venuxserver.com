(() => {
    'use strict';
    const input = document.getElementById('ticket-attachments');
    if (!input?.form) return;

    const countField = input.form.elements.namedItem('attachment_count');
    const {maxFiles, maxBytes, serverFiles} = input.dataset;

    function uploadLimitBytes(value) {
        const match = /^(\d+)\s*([KMG]?)$/i.exec(value.trim());
        if (!match) return 0;
        const exponent = ['', 'K', 'M', 'G'].indexOf(match[2].toUpperCase());
        return Number(match[1]) * 1024 ** exponent;
    }

    const serverFileBytes = uploadLimitBytes(input.dataset.serverFileLimit ?? input.dataset.serverFileBytes ?? '');
    const serverPostBytes = uploadLimitBytes(input.dataset.serverPostLimit ?? input.dataset.serverPostBytes ?? '');

    function validate() {
        const files = Array.from(input.files);
        const totalBytes = files.reduce((total, file) => total + file.size, 0);
        countField.value = String(files.length);

        let error = '';
        if (Number(maxFiles) > 0 && files.length > Number(maxFiles)) {
            error = 'برای هر پیام حداکثر ۳ فایل می‌توانید پیوست کنید.';
        } else if (Number(maxBytes) > 0 && files.some(file => file.size > Number(maxBytes))) {
            error = 'حجم هر پیوست می‌تواند حداکثر ۵ مگابایت باشد.';
        } else if (files.length > Number(serverFiles)) {
            error = 'تعداد فایل‌ها از سقف بارگذاری سرور بیشتر است.';
        } else if ((serverFileBytes > 0 && files.some(file => file.size > serverFileBytes)) ||
                   (serverPostBytes > 0 && totalBytes >= serverPostBytes)) {
            error = 'حجم فایل‌ها از سقف بارگذاری سرور بیشتر است.';
        }
        input.setCustomValidity(error);
    }

    input.addEventListener('change', () => {
        validate();
        input.reportValidity();
    });
    window.addEventListener('pageshow', validate);
    validate();
})();
