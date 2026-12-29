<div class="auth-field">
  <label for="auth-otp">کد دومرحله‌ای یا کد بازیابی</label>
  <input class="panel-field" id="auth-otp" name="otp" <?= !empty($otpRequired) ? 'required' : '' ?> maxlength="20"
         autocomplete="<?= ($loginMethod ?? '') === 'sms' ? 'off' : 'one-time-code' ?>"
         autocapitalize="none" spellcheck="false" dir="ltr" <?= $fieldAttributes('otp') ?>>
  <?php $fieldMessage('otp'); ?>
</div>
