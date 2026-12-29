<?php
$standaloneTitle = 'بازیابی رمز عبور';
$action = '/auth/forgot-password';
$formAction = $url;
$byPhone = ($recoveryMethod ?? 'phone') === 'phone';
$authProgress = ['دریافت کد', 'تأیید کد', 'رمز جدید'];
$currentStep = match ($step) {
    'request_otp' => 0,
    'verify_otp' => 1,
    default => 2,
};
$authIntro = match ($step) {
    'request_otp' => '',
    'verify_otp' => 'اگر بازیابی برای حساب ممکن باشد، کد شش‌رقمی را دریافت می‌کنید.',
    default => 'رمز تازه‌ای انتخاب کنید تا با آن وارد حساب شوید.',
};
require __DIR__ . '/partials/auth-form-start.php';
?>
    <input type="hidden" name="action" value="<?= htmlspecialchars($step) ?>">
    <?php if ($step === 'request_otp'): ?>
      <input type="hidden" name="recovery_method" value="<?= $byPhone ? 'phone' : 'account' ?>">
      <div class="auth-field">
        <label for="reset-identifier"><?= $byPhone ? 'شماره موبایل ثبت‌شده' : 'ایمیل تأییدشده یا نام کاربری' ?></label>
        <input class="panel-field" id="reset-identifier" name="identifier" value="<?= htmlspecialchars($identifier ?? '') ?>"
               <?= $byPhone ? 'type="tel" maxlength="32" autocomplete="tel" dir="ltr"' : 'maxlength="191" autocomplete="username" dir="auto"' ?>
               required autocapitalize="none" spellcheck="false" <?= $fieldAttributes('identifier') ?>>
        <?php $fieldMessage('identifier'); ?>
      </div>
    <?php elseif ($step === 'verify_otp'): ?>
      <?php
      $codeId = 'reset-code';
      $codeLabel = 'کد شش‌رقمی بازیابی';
      $codeFromSms = !empty($mobileCode);
      $submitOtp = $codeFromSms;
      require __DIR__ . '/partials/auth-code.php';
      ?>
    <?php else: ?>
      <?php
      $passwordField = [
          'name' => 'new_password',
          'id' => 'reset-password',
          'label' => 'رمز عبور جدید',
          'autocomplete' => 'new-password',
          'help' => 'reset-password-help',
          'hint' => 'رمز عبور حداقل ۶ کاراکتر داشته باشد.',
      ];
      require __DIR__ . '/partials/auth-password.php';
      $passwordField = [
          'name' => 'password_confirmation',
          'id' => 'reset-confirmation',
          'label' => 'تکرار رمز عبور جدید',
          'autocomplete' => 'new-password',
      ];
      require __DIR__ . '/partials/auth-password.php';
      ?>
    <?php endif; ?>
    <?php require __DIR__ . '/partials/auth-captcha.php'; ?>
    <button class="panel-button auth-primary" type="submit"><?= ['ارسال کد بازیابی', 'تأیید کد', 'ثبت رمز جدید'][$currentStep] ?></button>
  </form>
  <div class="auth-footer">
    <?php if ($step === 'request_otp'): ?>
      <a href="<?= htmlspecialchars($action . $query . ($byPhone ? '&method=account' : '')) ?>"><?= $byPhone ? 'بازیابی با ایمیل یا نام کاربری' : 'بازیابی با شماره موبایل' ?></a>
    <?php else: ?>
      <form class="auth-restart" method="post" action="<?= htmlspecialchars($url) ?>">
        <?= \VnServer\Core\Csrf::field() ?>
        <button class="auth-link-button" type="submit" name="action" value="restart"><?= $step === 'verify_otp' ? 'تغییر روش بازیابی' : 'شروع دوباره' ?></button>
      </form>
    <?php endif; ?>
    <a href="<?= htmlspecialchars('/auth/login' . $query) ?>">بازگشت به ورود</a>
  </div>
  <?php if ($trace !== '' && ($error !== '' || $step === 'verify_otp')): ?>
    <p class="auth-trace">شناسهٔ پیگیری درخواست <bdi><?= htmlspecialchars($trace) ?></bdi></p>
  <?php endif; ?>
</main>
</body>
</html>
