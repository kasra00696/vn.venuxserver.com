<div class="auth-field">
  <label for="<?= htmlspecialchars($codeId) ?>"><?= htmlspecialchars($codeLabel) ?></label>
  <div class="auth-code-entry" dir="ltr">
    <input class="panel-field auth-code" id="<?= htmlspecialchars($codeId) ?>" name="code"
           required minlength="6" maxlength="6" pattern="[0-9۰-۹٠-٩]{6}" inputmode="numeric" autocomplete="one-time-code"
           <?= $codeFromSms ? 'data-sms-code' : '' ?> <?= $submitOtp ? 'data-otp-submit' : '' ?> <?= $fieldAttributes('code') ?>>
    <div class="auth-code-slots" aria-hidden="true" hidden>
      <?php for ($index = 0; $index < 6; $index++): ?><span></span><?php endfor; ?>
    </div>
  </div>
  <?php $fieldMessage('code'); ?>
</div>
