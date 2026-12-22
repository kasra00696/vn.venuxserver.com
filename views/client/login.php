<?php

$standaloneTitle = 'ورود به حساب کاربری';
$action = '/auth/login';
require __DIR__ . '/partials/auth-form-start.php';
?>
    <label>نام کاربری، شماره موبایل یا ایمیل
      <input class="panel-field" name="identifier" value="<?= htmlspecialchars($fields['identifier'] ?? '') ?>" required maxlength="191" autocomplete="username" autocapitalize="none" spellcheck="false" dir="auto">
    </label>
    <label>رمز عبور
      <input class="panel-field" name="password" type="password" required autocomplete="current-password" dir="ltr">
    </label>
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
</body>
</html>
