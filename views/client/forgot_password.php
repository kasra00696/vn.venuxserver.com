<?php
$standaloneTitle = 'بازیابی رمز عبور';
require __DIR__ . '/../layout/standalone.php';
?>
<main class="login-card">
  <a href="/" aria-label="صفحهٔ اصلی ونوکس سرور">
    <img src="/assets/images/logo.png" width="56" height="56" alt="">
  </a>
  <h1><?= $standaloneTitle ?></h1>
  <?php if ($error !== ''): ?>
    <div class="login-error" role="alert"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($step === 'verify_otp'): ?>
    <p>اگر بازیابی برای این حساب ممکن باشد، کد ۶ رقمی را از راه تماس تأییدشدهٔ حساب دریافت می‌کنید.</p>
    <p>اگر پیامک نرسید، از «شروع دوباره» برای درخواست کد با ایمیل تأییدشدهٔ حساب استفاده کنید.</p>
  <?php endif; ?>
  <?php if ($trace !== '' && ($error !== '' || $step === 'verify_otp')): ?>
    <p>شناسهٔ پیگیری درخواست <bdi><?= htmlspecialchars($trace) ?></bdi></p>
  <?php endif; ?>
  <form method="post" action="<?= htmlspecialchars($url) ?>">
    <?= \VnServer\Core\Csrf::field() ?>
    <input type="hidden" name="action" value="<?= $step ?>">
    <?php if ($step === 'request_otp'): ?>
      <label>نام کاربری، شماره موبایل یا ایمیل
        <input class="panel-field" name="identifier" required maxlength="191" autocomplete="username" autocapitalize="none" dir="auto">
      </label>
      <p>برای دریافت پیامک، شمارهٔ تأییدشدهٔ حساب ونوکس را وارد کنید. برای بازیابی با ایمیل، از ایمیل تأییدشده استفاده کنید.</p>
      <button class="panel-button" type="submit">ارسال کد</button>
    <?php elseif ($step === 'verify_otp'): ?>
      <label>کد تأیید
        <input class="panel-field" name="code" required minlength="6" maxlength="6" inputmode="numeric" autocomplete="one-time-code" dir="ltr">
      </label>
      <button class="panel-button" type="submit">تأیید کد</button>
    <?php else: ?>
      <label>رمز عبور جدید
        <input class="panel-field" name="new_password" type="password" required minlength="6" maxlength="72" autocomplete="new-password" dir="ltr">
      </label>
      <label>تکرار رمز عبور جدید
        <input class="panel-field" name="password_confirmation" type="password" required minlength="6" maxlength="72" autocomplete="new-password" dir="ltr">
      </label>
      <button class="panel-button" type="submit">ثبت رمز جدید</button>
    <?php endif; ?>
  </form>
  <div class="account-links">
    <a class="login-back" href="<?= htmlspecialchars('/auth/login' . $query) ?>">بازگشت به ورود</a>
    <?php if ($step !== 'request_otp'): ?>
      <form method="post" action="<?= htmlspecialchars($url) ?>">
        <?= \VnServer\Core\Csrf::field() ?>
        <button class="login-back account-link-button" name="action" value="restart">شروع دوباره</button>
      </form>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
