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
      button.textContent = show ? 'پنهان' : 'نمایش';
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
  const validateContact = () => {
    if (phone.value.trim() || email.value.trim()) return true;
    setFieldError(phone, 'شماره موبایل یا ایمیل را وارد کنید.');
    phone.focus();
    return false;
  };

  form.addEventListener('invalid', (event) => {
    const field = event.target;
    if (contact?.contains(field) && contact.hidden) showSignupAccount(false);
    const disclosure = field.closest('details');
    if (disclosure) disclosure.open = true;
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

  if (account) {
    const next = form.querySelector('[data-signup-next]');
    const back = form.querySelector('[data-signup-back]');
    next.hidden = back.hidden = false;
    showSignupAccount(account.hasAttribute('data-signup-review'));
    next.addEventListener('click', () => form.requestSubmit());
    back.addEventListener('click', () => {
      showSignupAccount(false);
      (email.value ? email : phone).focus();
    });
  }

  form.addEventListener('input', ({ target }) => {
    setFieldError(target, '');
    if (contact?.contains(target)) setFieldError(form.elements.phone, '');
    if (target === password && confirmation) setFieldError(confirmation, '');
  });

  form.addEventListener('submit', (event) => {
    if (event.submitter?.formNoValidate) return;
    if (account && !contact.hidden) {
      event.preventDefault();
      if (validateContact() && email.reportValidity()) {
        showSignupAccount(true);
        form.elements.username.focus();
      }
    } else if (account && !phone.value.trim() && !email.value.trim()) {
      event.preventDefault();
      showSignupAccount(false);
      validateContact();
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
