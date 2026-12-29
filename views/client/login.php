<?php

$standaloneTitle = 'ورود به حساب کاربری';
$authIntro = 'برای دسترسی به حساب ونوکس سرور، روش ورود را انتخاب کنید.';
$loginMethod = 'password';
$action = '/auth/login';
require __DIR__ . '/partials/auth-form-start.php';
?>
    <div class="auth-field">
      <label for="login-identifier">نام کاربری، شماره موبایل یا ایمیل</label>
      <input class="panel-field" id="login-identifier" name="identifier" value="<?= htmlspecialchars($fields['identifier'] ?? '') ?>"
             required maxlength="191" autocomplete="username" autocapitalize="none" spellcheck="false" dir="auto" <?= $fieldAttributes('identifier') ?>>
      <?php $fieldMessage('identifier'); ?>
    </div>
    <?php
    $passwordField = [
        'name' => 'password',
        'id' => 'login-password',
        'label' => 'رمز عبور',
        'autocomplete' => 'current-password',
        'helpLink' => '/auth/forgot-password' . $query,
    ];
    require __DIR__ . '/partials/auth-password.php';
    ?>
    <?php if ($requiresOtp): ?>
      <?php require __DIR__ . '/partials/auth-otp.php'; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/partials/auth-captcha.php'; ?>
    <button class="panel-button auth-primary" type="submit">ورود به حساب</button>
  </form>
  <p class="auth-footer">حساب ندارید؟ <a href="<?= htmlspecialchars('/auth/register' . $query) ?>">ساخت حساب</a></p>
</main>
</body>
</html>
