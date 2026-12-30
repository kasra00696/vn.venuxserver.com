<?php

$standaloneTitle = 'ثبت‌نام';
$action = '/auth/register';
require __DIR__ . '/partials/auth-form-start.php';
?>
    <fieldset class="auth-section auth-signup-contact" data-contact-fields>
      <legend>شماره موبایل خود را وارد کنید</legend>
      <div class="auth-field">
        <label for="register-phone">شماره موبایل</label>
        <input class="panel-field" id="register-phone" name="phone" type="tel" value="<?= htmlspecialchars($fields['phone'] ?? '') ?>"
               required maxlength="20" autocomplete="tel" dir="ltr" <?= $fieldAttributes('phone') ?>>
        <?php $fieldMessage('phone'); ?>
      </div>
      <div class="auth-field">
        <label for="register-email">ایمیل</label>
        <input class="panel-field" id="register-email" name="email" type="email" value="<?= htmlspecialchars($fields['email'] ?? '') ?>"
               required maxlength="191" autocomplete="email" dir="ltr" <?= $fieldAttributes('email') ?>>
        <?php $fieldMessage('email'); ?>
      </div>
      <button class="panel-button auth-primary" type="button" data-signup-next hidden>ادامه</button>
    </fieldset>
    <div class="auth-signup-account" data-signup-account<?= !empty($fields['phone']) && !empty($fields['email']) && $errorField !== 'email' ? ' data-signup-review' : '' ?>>
      <div class="auth-field">
        <label for="register-username">نام کاربری</label>
        <input class="panel-field" id="register-username" name="username" value="<?= htmlspecialchars($fields['username'] ?? '') ?>"
               required maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" dir="ltr" <?= $fieldAttributes('username') ?>>
        <?php $fieldMessage('username'); ?>
      </div>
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
      <button class="auth-link-button auth-signup-back" type="button" data-signup-back hidden>ویرایش شماره موبایل و ایمیل</button>
    </div>
  </form>
  <p class="auth-footer">حساب دارید؟ <a href="<?= htmlspecialchars('/auth/login' . $query) ?>">ورود به حساب</a></p>
</main>
</body>
</html>
