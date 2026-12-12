<?php
$standaloneTitle = $register ? 'ثبت‌نام' : 'ورود به حساب کاربری';
$query = '?' . http_build_query(['next' => $next]);
$action = $register ? '/auth/register' : '/auth/login';
require __DIR__ . '/../layout/standalone.php';
?>
<main class="login-card">
  <a href="/" aria-label="صفحهٔ اصلی ونوکس سرور">
    <img src="/assets/images/logo.png" width="56" height="56" alt="">
  </a>
  <h1><?= $standaloneTitle ?></h1>
  <?php if ($notice !== ''): ?>
    <p class="setup-success" role="status"><?= htmlspecialchars($notice) ?></p>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="login-error" role="alert"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <form method="post" action="<?= htmlspecialchars($action . $query) ?>">
    <?= \VnServer\Core\Csrf::field() ?>
    <?php if ($register): ?>
      <label>نام کاربری
        <input class="panel-field" name="username" value="<?= htmlspecialchars($fields['username'] ?? '') ?>" required maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" dir="ltr">
      </label>
      <label>نام نمایشی (اختیاری)
        <input class="panel-field" name="display_name" value="<?= htmlspecialchars($fields['display_name'] ?? '') ?>" maxlength="100" autocomplete="name" dir="auto">
      </label>
      <div class="account-contacts" aria-describedby="contact-help">
        <label>شماره موبایل
          <input class="panel-field" name="phone" type="tel" value="<?= htmlspecialchars($fields['phone'] ?? '') ?>" maxlength="20" autocomplete="tel" dir="ltr">
        </label>
        <label>ایمیل
          <input class="panel-field" name="email" type="email" value="<?= htmlspecialchars($fields['email'] ?? '') ?>" maxlength="191" autocomplete="email" dir="ltr">
        </label>
      </div>
      <small id="contact-help">شماره موبایل یا ایمیل را وارد کنید.</small>
    <?php else: ?>
      <label>نام کاربری، شماره موبایل یا ایمیل
        <input class="panel-field" name="identifier" value="<?= htmlspecialchars($fields['identifier'] ?? '') ?>" required maxlength="191" autocomplete="username" autocapitalize="none" spellcheck="false" dir="auto">
      </label>
    <?php endif; ?>
    <label>رمز عبور
      <input class="panel-field" name="password" type="password" required <?= $register ? 'minlength="6" maxlength="72"' : '' ?> autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" dir="ltr">
    </label>
    <?php if ($register): ?>
      <label>تکرار رمز عبور
        <input class="panel-field" name="password_confirmation" type="password" required minlength="6" maxlength="72" autocomplete="new-password" dir="ltr">
      </label>
    <?php endif; ?>
    <button class="panel-button account-submit" type="submit"><?= $register ? 'ساخت حساب' : 'ورود' ?></button>
    <input type="hidden" name="captcha_id" value="<?= htmlspecialchars($captcha['id']) ?>">
    <label for="captcha-answer">کد امنیتی شش رقمی</label>
    <div class="captcha-controls">
      <img src="<?= htmlspecialchars($captcha['image']) ?>" width="184" height="54" alt="تصویر کد امنیتی شش رقمی">
      <button class="panel-button captcha-refresh" type="submit" name="refresh_captcha" value="1" formnovalidate>
        <span aria-hidden="true">↻</span>
        تصویر جدید
      </button>
    </div>
    <input class="panel-field" id="captcha-answer" name="captcha_answer" type="text"
           required maxlength="6" inputmode="numeric" autocomplete="off" dir="ltr">
  </form>
  <nav class="account-links" aria-label="گزینه‌های حساب">
    <?php if ($register): ?>
      <a class="login-back" href="<?= htmlspecialchars('/auth/login' . $query) ?>">ورود به حساب</a>
    <?php else: ?>
      <a class="login-back" href="<?= htmlspecialchars('/auth/forgot-password' . $query) ?>">رمزم را فراموش کرده‌ام</a>
      <a class="login-back" href="<?= htmlspecialchars('/auth/register' . $query) ?>">ساخت حساب</a>
    <?php endif; ?>
  </nav>
</main>
</body>
</html>
