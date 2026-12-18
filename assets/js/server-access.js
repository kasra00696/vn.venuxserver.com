(() => {
    'use strict';
    const access = document.getElementById('server-access');
    if (!access) return;
    const status = access.querySelector('[role="status"]');
    const cancelDialog = document.getElementById('cancel-service');
    if (cancelDialog) {
        const opener = document.getElementById('open-cancel-service');
        opener.addEventListener('click', () => cancelDialog.showModal());
        document.getElementById('close-cancel-service').addEventListener('click', () => cancelDialog.close());
        cancelDialog.addEventListener('close', () => {
            cancelDialog.querySelector('form').reset();
            opener.focus();
        });
        if (cancelDialog.hasAttribute('data-open-on-load')) cancelDialog.showModal();
    }

    async function copy(text) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            const active = document.activeElement;
            const field = document.createElement('textarea');
            field.value = text;
            field.style.position = 'fixed';
            field.style.inset = '0 auto auto 0';
            field.style.opacity = '0';
            document.body.append(field);
            field.select();
            try {
                return document.execCommand('copy');
            } catch {
                return false;
            } finally {
                field.remove();
                active?.focus({preventScroll: true});
            }
        }
    }

    // The game panel also uses these controls for addresses and ports.
    window.copyToClipboard = async (text, label = '') => {
        if (!text) return;
        status.textContent = await copy(text)
            ? (label ? label + ' کپی شد.' : 'کپی شد.')
            : 'کپی انجام نشد. متن را انتخاب و دستی کپی کنید.';
    };

    access.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.hasAttribute('data-password-toggle')) {
            const value = document.getElementById(button.getAttribute('aria-controls'));
            const mask = access.querySelector('[data-password-mask]');
            const show = value.hidden;
            value.hidden = !show;
            mask.hidden = show;
            button.setAttribute('aria-expanded', String(show));
            button.textContent = show ? 'پنهان کردن رمز' : 'نمایش رمز';
        } else if (button.dataset.accessCopy) {
            const value = document.getElementById(button.dataset.accessCopy);
            void window.copyToClipboard(value?.textContent);
        }
    });
})();
