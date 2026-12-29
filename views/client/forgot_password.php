<?php
$standaloneTitle = 'بازیابی رمز عبور';
$action = '/auth/forgot-password';
$authProgress = ['دریافت کد', 'تأیید کد', 'رمز جدید'];
$currentStep = match ($step) {
    'request_otp' => 0,
    'verify_otp' => 1,
    default => 2,
};
$authIntro = match ($step) {
    'request_otp' => 'برای بازیابی، یکی از اطلاعات حساب خود را وارد کنید.',
    'verify_otp' => 'اگر بازیابی برای این حساب ممکن باشد، کد شش‌رقمی را از راه تماس حساب دریافت می‌کنید.',
    default => 'رمز تازه‌ای انتخاب کنید تا با آن وارد حساب شوید.',
};
require __DIR__ . '/partials/auth-form-start.php';
?>
    <input type="hidden" name="action" value="<?= htmlspecialchars($step) ?>">
    <?php if ($step === 'request_otp'): ?>
      <div class="auth-field">
        <label for="reset-identifier">نام کاربری، شماره موبایل یا ایمیل</label>
        <input class="panel-field" id="reset-identifier" name="identifier" value="<?= htmlspecialchars($identifier ?? '') ?>"
               required maxlength="191" autocomplete="username" autocapitalize="none" spellcheck="false" dir="auto"
               <?= $fieldAttributes('identifier', 'reset-identifier-help') ?>>
        <small class="auth-hint" id="reset-identifier-help">برای پیامک از شمارهٔ ثبت‌شده و برای ایمیل از نشانی تأییدشدهٔ حساب استفاده کنید.</small>
        <?php $fieldMessage('identifier'); ?>
      </div>
      <button class="panel-button auth-primary" type="submit">ارسال کد بازیابی</button>
    <?php elseif ($step === 'verify_otp'): ?>
      <div class="auth-field">
        <label for="reset-code">کد بازیابی</label>
        <input class="panel-field auth-code" id="reset-code" name="code" required minlength="6" maxlength="6"
               inputmode="numeric" autocomplete="one-time-code" dir="ltr" <?= $fieldAttributes('code') ?>>
        <?php $fieldMessage('code'); ?>
      </div>
      <button class="panel-button auth-primary" type="submit">تأیید کد</button>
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
      <button class="panel-button auth-primary" type="submit">ثبت رمز جدید</button>
    <?php endif; ?>
  </form>
  <div class="auth-footer">
    <?php if ($step !== 'request_otp'): ?>
      <?php if ($step === 'verify_otp'): ?>
        <small class="auth-hint">اگر پیامک نرسید، می‌توانید با ایمیل تأییدشدهٔ حساب دوباره درخواست کد بدهید.</small>
      <?php endif; ?>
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
