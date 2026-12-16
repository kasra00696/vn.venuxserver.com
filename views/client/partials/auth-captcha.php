    <input type="hidden" name="captcha_id" value="<?= htmlspecialchars($captcha['id']) ?>">
    <label for="captcha-answer">کد امنیتی شش رقمی</label>
    <div class="captcha-controls">
      <img src="<?= htmlspecialchars($captcha['image']) ?>" width="184" height="54" alt="تصویر کد امنیتی شش رقمی">
      <button class="panel-button captcha-refresh" type="submit" name="refresh_captcha" value="1" formnovalidate>
        <span aria-hidden="true">↻</span>
        تصویر جدید
      </button>
    </div>
    <input class="panel-field" id="captcha-answer" name="captcha_answer" type="text"
           required maxlength="6" inputmode="numeric" autocomplete="off" dir="ltr">
