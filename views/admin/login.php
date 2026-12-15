<?php
$standaloneTitle = 'ورود به مدیریت';
require __DIR__ . '/../layout/standalone.php';
?>
  <main class="login-card">
    <img src="/assets/images/logo.png" width="56" height="56" alt="ونوکس سرور">
    <h1>ورود به پنل مدیریت</h1>
    <p>با حساب مدیر وارد شوید.</p>
    <?php if ($error): ?>
      <div class="login-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" action="/admin/login">
      <?= \VnServer\Core\Csrf::field() ?>
      <label>نام کاربری
        <input class="panel-field" name="username" required maxlength="64" autocomplete="username" autocapitalize="none" spellcheck="false" dir="ltr">
      </label>
      <label>رمز عبور
        <input class="panel-field" name="password" type="password" required autocomplete="current-password" dir="ltr">
      </label>
      <label>کد دومرحله‌ای (در صورت فعال بودن)
        <input class="panel-field" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" dir="ltr">
      </label>
      <button class="panel-button" type="submit">ورود به مدیریت</button>
    </form>
    <a class="login-back" href="/">بازگشت به سایت</a>
  </main>
</body>
</html>
