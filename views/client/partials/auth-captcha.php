    <?php if (!empty($captcha)): ?>
    <!-- Keep Enter bound to the main form action even though refresh comes first visually. -->
    <button type="submit" hidden>ارسال فرم</button>
    <input type="hidden" name="captcha_id" value="<?= htmlspecialchars($captcha['id']) ?>">
    <div class="auth-field auth-captcha">
      <label for="captcha-answer">کد امنیتی شش‌رقمی</label>
      <div class="captcha-controls">
        <img src="<?= htmlspecialchars($captcha['image']) ?>" width="184" height="54" alt="تصویر کد امنیتی شش‌رقمی">
        <button class="panel-button captcha-refresh" type="submit" name="refresh_captcha" value="1" formnovalidate aria-label="تصویر جدید">
          <span aria-hidden="true">↻</span>
          <span class="auth-refresh-label">تصویر جدید</span>
        </button>
      </div>
      <input class="panel-field" id="captcha-answer" name="captcha_answer" type="text"
             required maxlength="6" inputmode="numeric" autocomplete="off" dir="ltr" <?= $fieldAttributes('captcha_answer') ?>>
      <?php $fieldMessage('captcha_answer'); ?>
    </div>
    <?php endif; ?>
