(() => {
  const input = document.getElementById('login-password');
  const button = document.querySelector('.login-password-toggle');
  if (!input || !button) return;

  button.hidden = false;
  button.addEventListener('click', () => {
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.textContent = visible ? 'پنهان' : 'نمایش';
    button.setAttribute('aria-label', visible ? 'پنهان کردن رمز عبور' : 'نمایش رمز عبور');
    button.setAttribute('aria-pressed', String(visible));
  });
})();
