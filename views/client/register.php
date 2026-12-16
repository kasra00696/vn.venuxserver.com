<?php

$standaloneTitle = 'ثبت‌نام';
$action = '/auth/register';
require __DIR__ . '/partials/auth-form-start.php';
?>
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
    <label>رمز عبور
      <input class="panel-field" name="password" type="password" required minlength="6" maxlength="72" autocomplete="new-password" dir="ltr">
    </label>
    <label>تکرار رمز عبور
      <input class="panel-field" name="password_confirmation" type="password" required minlength="6" maxlength="72" autocomplete="new-password" dir="ltr">
    </label>
    <button class="panel-button account-submit" type="submit">ساخت حساب</button>
    <?php require __DIR__ . '/partials/auth-captcha.php'; ?>
  </form>
  <nav class="account-links" aria-label="گزینه‌های حساب">
    <a class="login-back" href="<?= htmlspecialchars('/auth/login' . $query) ?>">ورود به حساب</a>
  </nav>
</main>
</body>
</html>
