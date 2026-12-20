(() => {
    'use strict';
    const input = document.getElementById('ticket-attachments');
    if (!input?.form) return;

    const countField = input.form.elements.namedItem('attachment_count');
    const {maxFiles, maxBytes, serverFiles, serverPostBytes} = input.dataset;

    function validate() {
        const files = Array.from(input.files);
        const totalBytes = files.reduce((total, file) => total + file.size, 0);
        countField.value = String(files.length);

        let error = '';
        if (Number(maxFiles) > 0 && files.length > Number(maxFiles)) {
            error = 'برای هر پیام حداکثر ۳ فایل می‌توانید پیوست کنید.';
        } else if (files.length > Number(serverFiles)) {
            error = 'تعداد فایل‌ها از سقف بارگذاری سرور بیشتر است.';
        } else if (Number(maxBytes) > 0 && files.some(file => file.size > Number(maxBytes))) {
            error = 'حجم یکی از فایل‌ها از سقف مجاز هر پیوست بیشتر است.';
        } else if (Number(serverPostBytes) > 0 && totalBytes >= Number(serverPostBytes)) {
            error = 'حجم مجموع فایل‌ها از سقف بارگذاری سرور بیشتر است.';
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
