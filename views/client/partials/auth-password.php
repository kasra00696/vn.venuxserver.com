<?php
$passwordName = $passwordField['name'];
$passwordId = $passwordField['id'];
$offersPasswordTools = $passwordField['autocomplete'] === 'new-password' && $passwordName !== 'password_confirmation';
?>
<div class="auth-field"<?= $offersPasswordTools ? ' data-password-tools' : '' ?>>
  <div class="auth-password-header">
    <label for="<?= $passwordId ?>"><?= htmlspecialchars($passwordField['label']) ?></label>
    <?php if ($offersPasswordTools): ?>
      <button class="auth-password-generate" type="button" aria-label="ساخت رمز قوی" data-generate-password hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="m4 20 11-11 3 3L7 23l-3-3ZM12 12l3 3M5 4v4M3 6h4m12-3v4m-2-2h4M7 10v2m-1-1h2"/>
        </svg>
        ساخت رمز
      </button>
    <?php endif; ?>
  </div>
  <div class="auth-password">
    <input class="panel-field" id="<?= $passwordId ?>" name="<?= $passwordName ?>" type="password"
           required autocomplete="<?= $passwordField['autocomplete'] ?>" dir="ltr"
           <?php if ($passwordField['autocomplete'] === 'new-password'): ?>minlength="6" maxlength="72"<?php endif; ?>
           <?= $fieldAttributes($passwordName, $passwordField['help'] ?? '') ?>>
    <button class="auth-password-toggle" type="button" aria-controls="<?= $passwordId ?>" aria-pressed="false"
            aria-label="نمایش <?= htmlspecialchars($passwordField['label']) ?>" data-password-label="<?= htmlspecialchars($passwordField['label']) ?>" hidden>
      <svg class="auth-password-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/>
        <circle cx="12" cy="12" r="2.5"/>
      </svg>
      <svg class="auth-password-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="m3 3 18 18M10 6.2c.6-.1 1.3-.2 2-.2 6.5 0 10 6 10 6a17 17 0 0 1-3.1 3.5M6.1 8.3A17 17 0 0 0 2 12s3.5 6 10 6c1.2 0 2.3-.2 3.3-.6"/>
      </svg>
    </button>
  </div>
  <?php $fieldMessage($passwordName); ?>
  <?php if ($offersPasswordTools): ?>
    <div class="auth-password-feedback">
      <small class="auth-hint" id="<?= htmlspecialchars($passwordField['help']) ?>" aria-live="polite">
        <span data-password-strength-text><?= htmlspecialchars($passwordField['hint']) ?></span>
      </small>
      <div class="auth-strength" role="meter" aria-label="قدرت تقریبی رمز عبور" aria-valuemin="0" aria-valuemax="3"
           aria-valuenow="0" aria-valuetext="رمز وارد نشده" data-level="0" hidden>
        <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
      </div>
    </div>
    <div class="auth-password-toast" role="status" aria-atomic="true"><span data-password-notice></span></div>
  <?php elseif (isset($passwordField['hint'])): ?>
    <small class="auth-hint" id="<?= htmlspecialchars($passwordField['help']) ?>"><?= htmlspecialchars($passwordField['hint']) ?></small>
  <?php endif; ?>
  <?php if (isset($passwordField['helpLink'])): ?>
    <a class="auth-help-link" href="<?= htmlspecialchars($passwordField['helpLink']) ?>">رمزم را فراموش کرده‌ام</a>
  <?php endif; ?>
</div>
