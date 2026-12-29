<?php

$standaloneTitle = 'ثبت‌نام';
$authIntro = 'برای ساخت حساب ونوکس سرور، اطلاعات زیر را وارد کنید.';
$action = '/auth/register';
require __DIR__ . '/partials/auth-form-start.php';
?>
    <div class="auth-pair">
      <div class="auth-field">
        <label for="register-username">نام کاربری</label>
        <input class="panel-field" id="register-username" name="username" value="<?= htmlspecialchars($fields['username'] ?? '') ?>"
               required maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" dir="ltr" <?= $fieldAttributes('username') ?>>
        <?php $fieldMessage('username'); ?>
      </div>
      <div class="auth-field">
        <label for="register-display-name">نام نمایشی <span class="auth-optional">(اختیاری)</span></label>
        <input class="panel-field" id="register-display-name" name="display_name" value="<?= htmlspecialchars($fields['display_name'] ?? '') ?>"
               maxlength="100" autocomplete="name" dir="auto" <?= $fieldAttributes('display_name') ?>>
        <?php $fieldMessage('display_name'); ?>
      </div>
    </div>
    <fieldset class="auth-section" data-contact-fields>
      <legend>راه ارتباطی</legend>
      <small class="auth-hint" id="auth-contact-help">حداقل یکی از ایمیل یا شماره موبایل را وارد کنید.</small>
      <div class="auth-pair">
        <div class="auth-field">
          <label for="register-phone">شماره موبایل</label>
          <input class="panel-field" id="register-phone" name="phone" type="tel" value="<?= htmlspecialchars($fields['phone'] ?? '') ?>"
                 maxlength="20" autocomplete="tel" dir="ltr" <?= $fieldAttributes('phone', 'auth-contact-help') ?>>
          <?php $fieldMessage('phone'); ?>
        </div>
        <div class="auth-field">
          <label for="register-email">ایمیل</label>
          <input class="panel-field" id="register-email" name="email" type="email" value="<?= htmlspecialchars($fields['email'] ?? '') ?>"
                 maxlength="191" autocomplete="email" dir="ltr" <?= $fieldAttributes('email', 'auth-contact-help') ?>>
          <?php $fieldMessage('email'); ?>
        </div>
      </div>
    </fieldset>
    <div class="auth-pair">
      <?php
      $passwordField = [
          'name' => 'password',
          'id' => 'register-password',
          'label' => 'رمز عبور',
          'autocomplete' => 'new-password',
          'help' => 'register-password-help',
          'hint' => 'رمز عبور حداقل ۶ کاراکتر داشته باشد.',
      ];
      require __DIR__ . '/partials/auth-password.php';
      $passwordField = [
          'name' => 'password_confirmation',
          'id' => 'register-confirmation',
          'label' => 'تکرار رمز عبور',
          'autocomplete' => 'new-password',
      ];
      require __DIR__ . '/partials/auth-password.php';
      ?>
    </div>
    <?php require __DIR__ . '/partials/auth-captcha.php'; ?>
    <button class="panel-button auth-primary" type="submit">ساخت حساب</button>
  </form>
  <p class="auth-footer">حساب دارید؟ <a href="<?= htmlspecialchars('/auth/login' . $query) ?>">ورود به حساب</a></p>
</main>
</body>
</html>
