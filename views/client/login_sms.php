<?php

$standaloneTitle = 'ورود به حساب کاربری';
$authIntro = $sending ? 'شماره موبایل ثبت‌شده در حساب ونوکس را وارد کنید.' : 'کد شش‌رقمی پیامک را وارد کنید.';
$loginMethod = 'sms';
$action = $sending ? '/auth/login/sms/request' : '/auth/login/sms/verify';
require __DIR__ . '/partials/auth-form-start.php';
$smsUrl = '/auth/login/sms' . $query;
$requestUrl = $smsUrl . '&resend=1';
$retrySeconds = max(0, ($sms['retry'] ?? 0) - time());
?>
    <?php if ($sending): ?>
      <div class="auth-field">
        <label for="sms-phone">شماره موبایل</label>
        <input class="panel-field" id="sms-phone" name="phone" type="tel" value="<?= htmlspecialchars($phone) ?>"
               required maxlength="32" autocomplete="tel" dir="ltr" <?= $fieldAttributes('phone', 'sms-phone-help') ?>>
        <small class="auth-hint" id="sms-phone-help">شماره را با ۰۹ یا <bdi dir="ltr">+۹۸</bdi> وارد کنید.</small>
        <?php $fieldMessage('phone'); ?>
      </div>
    <?php else: ?>
      <div class="auth-destination">
        <span>شماره موبایل <bdi dir="ltr"><?= htmlspecialchars(substr($phone, 0, 2) . '•• ••• ' . substr($phone, -4)) ?></bdi></span>
        <a href="<?= htmlspecialchars($requestUrl) ?>">ویرایش شماره</a>
      </div>
      <div class="auth-field">
        <label for="sms-code">کد پیامک</label>
        <input class="panel-field auth-code" id="sms-code" name="code" required minlength="6" maxlength="6" inputmode="numeric"
               autocomplete="one-time-code" dir="ltr" data-sms-code <?= $fieldAttributes('code') ?>>
        <?php $fieldMessage('code'); ?>
      </div>
      <?php if (!empty($sms['mfa'])): ?>
        <?php $otpRequired = true; ?>
        <?php require __DIR__ . '/partials/auth-otp.php'; ?>
      <?php endif; ?>
    <?php endif; ?>
    <?php require __DIR__ . '/partials/auth-captcha.php'; ?>
    <button class="panel-button auth-primary" type="submit"><?= $sending ? 'دریافت کد' : 'تأیید کد و ورود' ?></button>
  </form>
  <div class="auth-footer">
    <?php if (!$sending): ?>
      <span>کد نرسیده؟ <a href="<?= htmlspecialchars($requestUrl) ?>">درخواست کد تازه</a></span>
    <?php elseif ($active): ?>
      <a href="<?= htmlspecialchars($smsUrl) ?>">وارد کردن کد فعلی</a>
    <?php else: ?>
      <span>حساب ندارید؟ <a href="<?= htmlspecialchars('/auth/register' . $query) ?>">ساخت حساب</a></span>
    <?php endif; ?>
    <?php if ($retrySeconds > 0): ?>
      <small class="auth-hint" data-sms-wait="<?= $retrySeconds ?>">درخواست کد تازه تا <span><?= $retrySeconds ?></span> ثانیهٔ دیگر</small>
    <?php endif; ?>
  </div>
  <?php if ($trace !== '' && ($error !== '' || !$sending)): ?>
    <p class="auth-trace">شناسهٔ پیگیری درخواست <bdi><?= htmlspecialchars($trace) ?></bdi></p>
  <?php endif; ?>
</main>
</body>
</html>
