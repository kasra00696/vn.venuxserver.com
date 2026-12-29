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

  form.addEventListener('invalid', (event) => {
    const field = event.target;
    const { validity } = field;
    const message = validity.valueMissing ? 'این فیلد را تکمیل کنید.'
      : validity.typeMismatch && field.type === 'email' ? 'یک نشانی ایمیل معتبر وارد کنید.'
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

  const contact = form.querySelector('[data-contact-fields]');
  const password = form.elements.new_password ?? form.elements.password;
  const confirmation = form.elements.password_confirmation;

  form.addEventListener('input', ({ target }) => {
    setFieldError(target, '');
    if (contact?.contains(target)) setFieldError(form.elements.phone, '');
    if (target === password && confirmation) setFieldError(confirmation, '');
  });

  form.addEventListener('submit', (event) => {
    if (event.submitter?.formNoValidate) return;
    const phone = form.elements.phone;
    const email = form.elements.email;
    if (contact && !phone.value.trim() && !email.value.trim()) {
      event.preventDefault();
      setFieldError(phone, 'حداقل یکی از ایمیل یا شماره موبایل را وارد کنید.');
      phone.focus();
    } else if (confirmation && password.value !== confirmation.value) {
      event.preventDefault();
      setFieldError(confirmation, 'رمز عبور و تکرار آن یکسان نیستند.');
      confirmation.focus();
    }
  });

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
