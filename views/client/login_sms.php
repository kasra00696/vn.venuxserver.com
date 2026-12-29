<?php

$standaloneTitle = 'ورود با پیامک';
$action = $sending ? '/auth/login/sms/request' : '/auth/login/sms/verify';
require __DIR__ . '/partials/auth-form-start.php';
?>
    <?php if ($trace !== '' && ($error !== '' || !$sending)): ?>
      <p>شناسهٔ پیگیری درخواست <bdi><?= htmlspecialchars($trace) ?></bdi></p>
    <?php endif; ?>
    <?php if ($sending): ?>
      <label>شماره موبایل ثبت‌شده در ونوکس
        <input class="panel-field" name="phone" type="tel" value="<?= htmlspecialchars($phone) ?>"
               required maxlength="32" autocomplete="tel" dir="ltr">
      </label>
    <?php else: ?>
      <p>اگر کد نرسیده، شمارهٔ ثبت‌شده در حسابتان را بررسی کنید یا با رمز عبور وارد شوید.</p>
      <label>کد پیامک
        <input class="panel-field" name="code" required maxlength="6" inputmode="numeric"
               autocomplete="<?= empty($sms['mfa']) ? 'one-time-code' : 'off' ?>" dir="ltr">
      </label>
      <?php if (!empty($sms['mfa'])): ?>
        <?php $otpRequired = true; ?>
        <?php require __DIR__ . '/partials/auth-otp.php'; ?>
      <?php endif; ?>
    <?php endif; ?>
    <button class="panel-button account-submit" type="submit"><?= $sending ? 'درخواست کد' : 'ورود' ?></button>
    <?php require __DIR__ . '/partials/auth-captcha.php'; ?>
  </form>
  <nav class="account-links" aria-label="گزینه‌های ورود">
    <?php if (!$sending): ?>
      <a class="login-back" href="<?= htmlspecialchars('/auth/login/sms' . $query . '&resend=1') ?>">درخواست کد تازه</a>
    <?php elseif ($active): ?>
      <a class="login-back" href="<?= htmlspecialchars('/auth/login/sms' . $query) ?>">وارد کردن کد فعلی</a>
    <?php endif; ?>
    <a class="login-back" href="<?= htmlspecialchars('/auth/login' . $query) ?>">ورود با رمز عبور</a>
  </nav>
</main>
</body>
</html>
