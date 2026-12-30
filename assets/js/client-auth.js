(() => {
  const card = document.querySelector('.client-auth');
  const form = card?.querySelector('.auth-form');
  if (!form) return;

  for (const button of form.querySelectorAll('.auth-password-toggle')) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const label = button.dataset.passwordLabel;
    button.hidden = false;
    button.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.setAttribute('aria-label', show ? `پنهان کردن ${label}` : `نمایش ${label}`);
      button.setAttribute('aria-pressed', String(show));
    });
  }

  const setFieldError = (field, message) => {
    const hint = document.getElementById(`auth-${field.name}-error`);
    if (!hint) return;
    hint.textContent = message;
    hint.hidden = !message;
    if (message) {
      field.setAttribute('aria-invalid', 'true');
    } else {
      field.removeAttribute('aria-invalid');
    }
  };
  const locale = new Intl.NumberFormat('fa-IR');
  let firstInvalid;
  const contact = form.querySelector('[data-contact-fields]');
  const account = form.querySelector('[data-signup-account]');
  const phone = form.elements.phone;
  const email = form.elements.email;
  const showSignupAccount = (show) => {
    contact.hidden = show;
    account.hidden = !show;
    form.noValidate = !show;
  };
  form.addEventListener('invalid', (event) => {
    const field = event.target;
    if (contact?.contains(field) && contact.hidden) showSignupAccount(false);
    const { validity } = field;
    const message = validity.valueMissing ? 'این فیلد را تکمیل کنید.'
      : validity.typeMismatch && field.type === 'email' ? 'یک نشانی ایمیل معتبر وارد کنید.'
      : field.name === 'code' ? 'کد شش‌رقمی را کامل وارد کنید.'
      : validity.tooShort ? `حداقل ${locale.format(field.minLength)} کاراکتر وارد کنید.`
      : field.validationMessage;
    event.preventDefault();
    setFieldError(field, message);
    if (!firstInvalid) {
      firstInvalid = field;
      requestAnimationFrame(() => {
        firstInvalid.focus();
        firstInvalid = null;
      });
    }
  }, true);

  const password = form.elements.new_password ?? form.elements.password;
  const confirmation = form.elements.password_confirmation;

  const passwordTools = form.querySelector('[data-password-tools]');
  if (passwordTools) {
    const meter = passwordTools.querySelector('[role="meter"]');
    const feedback = passwordTools.querySelector('[data-password-strength-text]');
    const notice = passwordTools.querySelector('[data-password-notice]');
    const minimumHint = feedback.textContent.trim();
    const generate = passwordTools.querySelector('[data-generate-password]');
    const username = form.elements.username;
    const characterGroups = [/[a-z]/, /[A-Z]/, /[0-9]/, /[^\p{L}\p{N}\s]/u];
    const levels = ['رمز وارد نشده', 'ضعیف', 'متوسط', 'قوی'];
    const strength = (value) => {
      if (!value) return 0;
      const lowered = value.toLowerCase();
      const accountName = username?.value.trim().toLowerCase();
      const unique = new Set(lowered).size;
      const common = /^(?:password|qwerty|admin|venuxserver|welcome|letmein|123456|654321)[\d!@._-]*$/i.test(value);
      if (value.length < 10 || unique < 5 || common || /^(.{1,5})\1+$/u.test(lowered)
          || (accountName?.length >= 3 && lowered.includes(accountName))) return 1;
      const variety = characterGroups.filter(group => group.test(value)).length;
      return (value.length >= 16 && variety >= 3) || (value.length >= 20 && unique >= 10) ? 3 : 2;
    };
    const updateStrength = () => {
      const level = strength(password.value);
      meter.dataset.level = level;
      meter.setAttribute('aria-valuenow', String(level));
      meter.setAttribute('aria-valuetext', levels[level]);
      const needsMoreCharacters = password.value.length < password.minLength;
      feedback.textContent = level === 0 ? minimumHint
        : needsMoreCharacters ? `${levels[level]} · ${minimumHint}`
        : `قدرت رمز: ${levels[level]}`;
    };

    meter.hidden = false;
    password.addEventListener('input', () => updateStrength());
    username?.addEventListener('input', () => updateStrength());
    window.addEventListener('pageshow', () => updateStrength());
    updateStrength();

    if (typeof globalThis.crypto?.getRandomValues === 'function') {
      let copyRequest = 0;
      let noticeTimer;
      const copyWithSelection = (value) => {
        const active = document.activeElement;
        const field = document.createElement('textarea');
        field.readOnly = true;
        field.tabIndex = -1;
        field.value = value;
        field.style.cssText = 'position:fixed;inset:0 auto auto 0;opacity:0;pointer-events:none';
        document.body.append(field);
        try {
          field.focus({preventScroll: true});
          field.select();
          field.setSelectionRange(0, value.length);
          return document.execCommand('copy');
        } catch {
          return false;
        } finally {
          field.remove();
          active?.focus({preventScroll: true});
        }
      };

      generate.hidden = false;
      generate.addEventListener('click', async () => {
        const request = ++copyRequest;
        clearTimeout(noticeTimer);
        notice.textContent = '';
        const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!-';
        const bytes = new Uint8Array(24);
        let value;
        // A 64-character alphabet maps each byte to a character without bias.
        do {
          crypto.getRandomValues(bytes);
          value = Array.from(bytes, (byte) => alphabet[byte % alphabet.length]).join('');
        } while (!characterGroups.every(group => group.test(value)) || strength(value) !== 3);

        password.value = confirmation.value = value;
        password.dispatchEvent(new Event('input', {bubbles: true}));
        confirmation.dispatchEvent(new Event('input', {bubbles: true}));

        let copied = false;
        try {
          await navigator.clipboard.writeText(value);
          copied = true;
        } catch {}
        if (request !== copyRequest) return;
        if (!copied) copied = copyWithSelection(value);
        notice.dataset.copied = String(copied);
        notice.textContent = copied ? 'رمز ساخته شد و در کلیپبورد شما ذخیره شد.'
          : 'رمز ساخته شد. برای کپی دستی، رمز را با آیکن چشم نمایش دهید.';
        noticeTimer = setTimeout(() => { notice.textContent = ''; }, 3000);
      });
    }
  }

  if (account) {
    const next = form.querySelector('[data-signup-next]');
    const back = form.querySelector('[data-signup-back]');
    next.hidden = back.hidden = false;
    showSignupAccount(account.hasAttribute('data-signup-review'));
    next.addEventListener('click', () => form.requestSubmit());
    back.addEventListener('click', () => {
      showSignupAccount(false);
      phone.focus();
    });
  }

  form.addEventListener('input', ({ target }) => {
    setFieldError(target, '');
    if (target === password && confirmation) setFieldError(confirmation, '');
  });

  form.addEventListener('submit', (event) => {
    if (event.submitter?.formNoValidate) return;
    if (account && !contact.hidden) {
      event.preventDefault();
      phone.value = phone.value.trim();
      if (phone.reportValidity() && email.reportValidity()) {
        showSignupAccount(true);
        form.elements.username.focus();
      }
    } else if (confirmation && password.value !== confirmation.value) {
      event.preventDefault();
      setFieldError(confirmation, 'رمز عبور و تکرار آن یکسان نیستند.');
      confirmation.focus();
    }
  });

  const codeEntry = form.querySelector('.auth-code-entry');
  if (codeEntry) {
    const input = codeEntry.querySelector('input');
    const slots = codeEntry.querySelector('.auth-code-slots');
    const digits = slots.querySelectorAll('span');
    const renderCode = () => {
      digits.forEach((slot, index) => {
        slot.textContent = input.value[index] ?? '';
      });
    };
    input.addEventListener('input', renderCode);
    window.addEventListener('pageshow', renderCode);
    renderCode();
    slots.hidden = false;
    codeEntry.classList.add('auth-code-enhanced');
  }

  const smsCode = form.querySelector('[data-sms-code]');
  if (smsCode) {
    const autoSubmit = smsCode.hasAttribute('data-otp-submit') && !form.elements.captcha_answer;
    const completeCode = (code) => /^[0-9۰-۹٠-٩]{6}$/.test(code);
    if (autoSubmit) {
      smsCode.addEventListener('input', (event) => {
        if (event.inputType === 'insertReplacementText' && completeCode(smsCode.value)) form.requestSubmit();
      });
    }

    if (window.isSecureContext && 'OTPCredential' in window) {
      const request = new AbortController();
      const timeout = setTimeout(() => request.abort(), 120000);
      const stop = () => request.abort();
      form.addEventListener('submit', stop, {once: true});
      window.addEventListener('pagehide', stop, {once: true});
      navigator.credentials.get({otp: {transport: ['sms']}, signal: request.signal})
        .then((credential) => {
          if (!credential || !completeCode(credential.code) || smsCode.value) return;
          smsCode.value = credential.code;
          smsCode.dispatchEvent(new Event('input', {bubbles: true}));
          setFieldError(smsCode, '');
          if (autoSubmit) form.requestSubmit();
        })
        .catch(() => {})
        .finally(() => clearTimeout(timeout));
    }
  }

  const wait = card.querySelector('[data-sms-wait]');
  if (!wait) return;
  const end = Date.now() + Number(wait.dataset.smsWait) * 1000;
  const seconds = wait.querySelector('span');
  const updateWait = () => {
    const remaining = Math.ceil((end - Date.now()) / 1000);
    if (remaining <= 0) {
      clearInterval(timer);
      wait.hidden = true;
    } else {
      seconds.textContent = locale.format(remaining);
    }
  };
  const timer = setInterval(updateWait, 1000);
  updateWait();
})();
