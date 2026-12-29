<?php

$standaloneTitle = 'ورود به حساب کاربری';
$action = '/auth/login';
require __DIR__ . '/partials/auth-form-start.php';
?>
    <label>نام کاربری، شماره موبایل یا ایمیل
      <input class="panel-field" name="identifier" value="<?= htmlspecialchars($fields['identifier'] ?? '') ?>" required maxlength="191" autocomplete="username" autocapitalize="none" spellcheck="false" dir="auto">
    </label>
    <label for="login-password">رمز عبور</label>
    <div class="login-password-field">
      <input class="panel-field" id="login-password" name="password" type="password" required autocomplete="current-password" dir="ltr">
      <button class="login-password-toggle" type="button" aria-controls="login-password" aria-label="نمایش رمز عبور" aria-pressed="false" hidden>نمایش</button>
    </div>
    <?php if ($requiresOtp): ?>
      <?php require __DIR__ . '/partials/auth-otp.php'; ?>
    <?php endif; ?>
    <button class="panel-button account-submit" type="submit">ورود</button>
    <?php require __DIR__ . '/partials/auth-captcha.php'; ?>
  </form>
  <nav class="account-links" aria-label="گزینه‌های حساب">
    <a class="login-back" href="<?= htmlspecialchars('/auth/login/sms' . $query) ?>">ورود با پیامک</a>
    <a class="login-back" href="<?= htmlspecialchars('/auth/forgot-password' . $query) ?>">رمزم را فراموش کرده‌ام</a>
    <a class="login-back" href="<?= htmlspecialchars('/auth/register' . $query) ?>">ساخت حساب</a>
  </nav>
</main>
<link rel="stylesheet" href="/assets/login-password.css?v=1">
<script src="/assets/js/login-password.js?v=1" defer></script>
</body>
</html>
