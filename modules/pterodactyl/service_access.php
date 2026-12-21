            <!-- Game Port (Primary) -->
            <?php if (!empty($moduleData['port'])): ?>
              <div class="vn-access-row">
                <span class="vn-access-label">پورت اصلی گیم‌سرور:</span>
                <code class="vn-access-value font-mono" dir="ltr"><?= htmlspecialchars($moduleData['port']) ?></code>
                <div class="vn-access-actions">
                  <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($moduleData['port']) ?>', 'پورت اصلی')" aria-label="کپی پورت اصلی">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                  </button>
                </div>
              </div>
            <?php endif; ?>

            <!-- Extra Ports (Port 2, 3...) -->
            <?php if (!empty($moduleData['extra_ports'])): ?>
              <div class="vn-access-row">
                <span class="vn-access-label">پورت‌های کمکی / جانبی (وویس، وب، مپ):</span>
                <div class="vn-access-value flex flex-wrap gap-2">
                  <?php foreach ((array)$moduleData['extra_ports'] as $ep): ?>
                    <span class="flex items-center gap-1 font-mono text-xs font-bold">
                      <span><?= htmlspecialchars($ep) ?></span>
                      <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($ep) ?>', 'پورت کمکی')" class="vn-ptero-button" aria-label="کپی پورت <?= htmlspecialchars($ep) ?>">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                      </button>
                    </span>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <!-- Full Connection Address -->
            <?php if (!empty($moduleData['connection_address'])): ?>
              <div class="vn-access-row">
                <span class="vn-access-label">آدرس کامل اتصال به بازی:</span>
                <code class="vn-access-value font-mono" dir="ltr"><?= htmlspecialchars($moduleData['connection_address']) ?></code>
                <div class="vn-access-actions">
                  <button type="button" class="inline-flex items-center gap-1" onclick="copyToClipboard('<?= htmlspecialchars($moduleData['connection_address']) ?>', 'آدرس کامل بازی')">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                    <span>کپی آدرس</span>
                  </button>
                </div>
              </div>
            <?php endif; ?>

            <section aria-labelledby="ptero-account-title" class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 sm:p-5 space-y-4 text-sm text-[var(--text-secondary)]">
              <h4 id="ptero-account-title" class="text-sm font-bold text-[var(--text-primary)]">ورود به پنل اختصاصی</h4>
              <?php $panelUsername = $moduleData['ptero_username'] ?? $service['user_email'] ?? ''; ?>
              <?php if (!empty($moduleData['panel_login_only'])): ?>
                <p class="vn-ptero-notice">ایمیل شما قبلاً در پنل ثبت شده است. برای این سرویس با نام کاربری زیر وارد شوید و رمز را همین‌جا تنظیم کنید. بازیابی ایمیلی برای این حساب جداگانه فعال نیست.</p>
              <?php endif; ?>
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-3">
                <div class="min-w-0 space-y-1">
                  <span class="block text-[var(--text-secondary)]">ایمیل یا نام کاربری</span>
                  <bdi id="ptero-user-val" class="block break-all font-mono text-sm font-bold text-[var(--text-primary)]"><?= htmlspecialchars($panelUsername ?: 'در دسترس نیست', ENT_QUOTES) ?></bdi>
                </div>
                <?php if ($panelUsername !== ''): ?>
                  <button type="button" onclick="copyToClipboard(document.getElementById('ptero-user-val').textContent, 'نام کاربری')" class="vn-ptero-button">کپی نام کاربری</button>
                <?php endif; ?>
              </div>
              <?php if ($generatedPassword !== null): ?>
                <p class="rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-3 text-[var(--text-primary)]">رمز تصادفی جدید، فقط در همین نمایش
                  <code dir="ltr" class="block select-all break-all"><?= htmlspecialchars($generatedPassword, ENT_QUOTES) ?></code>
                </p>
              <?php endif; ?>
              <?php if ($isPterodactyl && $service['status'] === 'active'): ?>
                <h5 class="border-t border-[var(--border-subtle)] pt-4 text-sm font-bold text-[var(--text-primary)]">تغییر رمز</h5>
                <p class="text-[var(--text-secondary)]">تغییر رمز روی همهٔ سرورهای همین حساب پنل اختصاصی اعمال می‌شود.</p>
                <?php if (!$panelUrl): ?>
                  <p id="ptero-password-transport" class="vn-ptero-notice">آدرس پنل برای ارسال رمز این سرویس در دسترس نیست.</p>
                <?php endif; ?>
                <form method="post" action="/client/services/<?= (int)$service['id'] ?>/action/panel-password">
                  <?= \VnServer\Core\Csrf::field() ?>
                  <button class="vn-ptero-button disabled:cursor-not-allowed disabled:opacity-50" type="submit"
                    name="password_mode" value="random" <?= !$panelUrl ? 'disabled aria-describedby="ptero-password-transport"' : '' ?>>تنظیم رمز تصادفی</button>
                </form>
                <form method="post" action="/client/services/<?= (int)$service['id'] ?>/action/panel-password" class="space-y-3">
                  <?= \VnServer\Core\Csrf::field() ?>
                  <fieldset class="grid gap-3 sm:grid-cols-2 disabled:opacity-60" <?= !$panelUrl ? 'disabled aria-describedby="ptero-password-transport"' : '' ?>>
                  <label class="block sm:col-start-1 sm:row-start-1">رمز جدید
                    <input id="ptero-new-password" class="mt-1 block min-h-11 w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-card)] focus:border-[var(--accent-vivid)] px-3 text-[var(--text-primary)]" type="password" name="new_password" minlength="12" maxlength="72" autocomplete="new-password" required dir="ltr">
                  </label>
                  <label class="block sm:col-start-2 sm:row-start-1">تکرار رمز جدید
                    <input class="mt-1 block min-h-11 w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-card)] focus:border-[var(--accent-vivid)] px-3 text-[var(--text-primary)]" id="ptero-confirm-password" type="password" name="confirm_password" minlength="12" maxlength="72" autocomplete="new-password" required dir="ltr">
                  </label>
                  <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
                    <meter id="ptero-strength" class="h-3 min-w-24 flex-1" min="0" max="4" low="2" high="3" optimum="4" value="0" aria-label="قدرت رمز"></meter>
                    <output id="ptero-strength-label" for="ptero-new-password" aria-live="polite">قدرت رمز</output>
                  </div>
                  <p class="text-[var(--text-secondary)] sm:col-span-2">حداقل ۱۲ کاراکتر وارد کنید.</p>
                  <button class="justify-self-start vn-ptero-button vn-ptero-button-primary disabled:cursor-not-allowed" type="submit">تغییر رمز پنل اختصاصی</button>
                  </fieldset>
                </form>
              <?php elseif ($isPterodactyl): ?>
                <p class="text-[var(--text-secondary)]">فرم رمز پس از فعال‌شدن سرویس در دسترس است.</p>
              <?php endif; ?>
            </section>

<script>
const pteroPassword = document.getElementById('ptero-new-password');
const pteroConfirm = document.getElementById('ptero-confirm-password');
if (pteroPassword && pteroConfirm) {
  const checkMatch = () => pteroConfirm.setCustomValidity(
    pteroConfirm.value && pteroConfirm.value !== pteroPassword.value ? 'تکرار رمز با رمز جدید مطابقت ندارد.' : ''
  );
  pteroPassword.addEventListener('input', checkMatch);
  pteroConfirm.addEventListener('input', checkMatch);
}

pteroPassword?.addEventListener('input', () => {
  const value = pteroPassword.value;
  const classes = [/[a-z]/, /[A-Z]/, /\d/, /[^a-zA-Z\d]/].filter(test => test.test(value)).length;
  const score = value.length < 12 ? (value ? 1 : 0)
    : Math.min(4, 2 + Number(value.length >= 16) + Number(classes >= 3));
  document.getElementById('ptero-strength').value = score;
  document.getElementById('ptero-strength-label').textContent =
    ['قدرت رمز', 'ضعیف', 'متوسط', 'قوی', 'خیلی قوی'][score];
});
</script>
