<?php
$passwordName = $passwordField['name'];
$passwordId = $passwordField['id'];
?>
<div class="auth-field">
  <label for="<?= $passwordId ?>"><?= htmlspecialchars($passwordField['label']) ?></label>
  <div class="auth-password">
    <input class="panel-field" id="<?= $passwordId ?>" name="<?= $passwordName ?>" type="password"
           required autocomplete="<?= $passwordField['autocomplete'] ?>" dir="ltr"
           <?php if ($passwordField['autocomplete'] === 'new-password'): ?>minlength="6" maxlength="72"<?php endif; ?>
           <?= $fieldAttributes($passwordName, $passwordField['help'] ?? '') ?>>
    <button class="auth-password-toggle" type="button" aria-controls="<?= $passwordId ?>" aria-pressed="false"
            aria-label="نمایش <?= htmlspecialchars($passwordField['label']) ?>" data-password-label="<?= htmlspecialchars($passwordField['label']) ?>" hidden>نمایش</button>
  </div>
  <?php $fieldMessage($passwordName); ?>
  <?php if (isset($passwordField['hint'])): ?>
    <small class="auth-hint" id="<?= htmlspecialchars($passwordField['help']) ?>"><?= htmlspecialchars($passwordField['hint']) ?></small>
  <?php endif; ?>
  <?php if (isset($passwordField['helpLink'])): ?>
    <a class="auth-help-link" href="<?= htmlspecialchars($passwordField['helpLink']) ?>">رمزم را فراموش کرده‌ام</a>
  <?php endif; ?>
</div>
