            <!-- Game Port (Primary) -->
            <?php if (!empty($moduleData['port'])): ?>
              <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
                <span class="text-slate-300 font-medium">پورت اصلی گیم‌سرور:</span>
                <div class="flex items-center gap-2">
                  <span class="font-mono text-emerald-400 font-bold text-sm">
                    <?= htmlspecialchars($moduleData['port']) ?>
                  </span>
                  <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($moduleData['port']) ?>', 'پورت اصلی')" class="p-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[10px] cursor-pointer" title="کپی پورت">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                  </button>
                </div>
              </div>
            <?php endif; ?>

            <!-- Extra Ports (Port 2, 3...) -->
            <?php if (!empty($moduleData['extra_ports'])): ?>
              <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
                <span class="text-slate-300 font-medium">پورت‌های کمکی / جانبی (وویس، وب، مپ):</span>
                <div class="flex items-center gap-2 flex-wrap">
                  <?php foreach ((array)$moduleData['extra_ports'] as $ep): ?>
                    <span class="px-2 py-0.5 rounded-lg bg-purple-500/20 text-purple-300 border border-purple-500/30 font-mono font-bold text-xs flex items-center gap-1">
                      <span><?= htmlspecialchars($ep) ?></span>
                      <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($ep) ?>', 'پورت کمکی')" class="text-purple-400 hover:text-white cursor-pointer" title="کپی">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                      </button>
                    </span>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <!-- Full Connection Address -->
            <?php if (!empty($moduleData['connection_address'])): ?>
              <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
                <span class="text-slate-300 font-medium">آدرس کامل اتصال به بازی:</span>
                <div class="flex items-center gap-2">
                  <span class="font-mono text-cyan-300 font-bold select-all">
                    <?= htmlspecialchars($moduleData['connection_address']) ?>
                  </span>
                  <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($moduleData['connection_address']) ?>', 'آدرس کامل بازی')" class="px-2 py-1 rounded-lg bg-cyan-500/20 text-cyan-300 hover:bg-cyan-500/30 text-[11px] font-bold flex items-center gap-1 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                    <span>کپی آدرس</span>
                  </button>
                </div>
              </div>
            <?php endif; ?>

            <section aria-labelledby="ptero-account-title" class="rounded-2xl border border-slate-700 bg-slate-900/90 p-4 sm:p-5 space-y-4 text-slate-300">
              <h4 id="ptero-account-title" class="text-sm font-bold text-white">ورود به پنل Pterodactyl</h4>
              <?php $panelUsername = $moduleData['ptero_username'] ?? $service['user_email'] ?? ''; ?>
              <?php if (!empty($moduleData['panel_login_only'])): ?>
                <p class="text-amber-300">ایمیل شما قبلاً در پنل ثبت شده است. برای این سرویس با نام کاربری زیر وارد شوید و رمز را همین‌جا تنظیم کنید. بازیابی ایمیلی برای این حساب جداگانه فعال نیست.</p>
              <?php endif; ?>
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-700 bg-slate-950/50 p-3">
                <div class="min-w-0 space-y-1">
                  <span class="block text-slate-400">ایمیل یا نام کاربری</span>
                  <bdi id="ptero-user-val" class="block break-all font-mono text-sm font-bold text-white"><?= htmlspecialchars($panelUsername ?: 'در دسترس نیست', ENT_QUOTES) ?></bdi>
                </div>
                <?php if ($panelUsername !== ''): ?>
                  <button type="button" onclick="copyToClipboard(document.getElementById('ptero-user-val').textContent, 'نام کاربری')" class="rounded-lg border border-slate-600 px-3 py-2 font-bold text-cyan-200 hover:bg-slate-800">کپی نام کاربری</button>
                <?php endif; ?>
              </div>
              <?php if ($generatedPassword !== null): ?>
                <p class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-emerald-300">رمز تصادفی جدید، فقط در همین نمایش
                  <code dir="ltr" class="block select-all break-all"><?= htmlspecialchars($generatedPassword, ENT_QUOTES) ?></code>
                </p>
              <?php endif; ?>
              <?php if ($isPterodactyl && $service['status'] === 'active'): ?>
                <h5 class="border-t border-slate-700 pt-4 text-sm font-bold text-white">تغییر رمز</h5>
                <p class="text-slate-300">تغییر رمز روی همهٔ سرورهای همین حساب Pterodactyl اعمال می‌شود.</p>
                <?php if (!$panelUrl): ?>
                  <p id="ptero-password-transport" class="rounded-xl border border-amber-400/30 bg-amber-400/10 p-3 text-amber-100">آدرس پنل برای ارسال رمز این سرویس در دسترس نیست.</p>
                <?php endif; ?>
                <form method="post" action="/client/services/<?= (int)$service['id'] ?>/action/panel-password">
                  <?= \VnServer\Core\Csrf::field() ?>
                  <button class="rounded-xl border border-cyan-400/40 px-4 py-2 font-bold text-cyan-200 disabled:cursor-not-allowed disabled:opacity-50" type="submit"
                    name="password_mode" value="random" <?= !$panelUrl ? 'disabled aria-describedby="ptero-password-transport"' : '' ?>>تنظیم رمز تصادفی</button>
                </form>
                <form method="post" action="/client/services/<?= (int)$service['id'] ?>/action/panel-password" class="space-y-3">
                  <?= \VnServer\Core\Csrf::field() ?>
                  <fieldset class="grid gap-3 sm:grid-cols-2 disabled:opacity-60" <?= !$panelUrl ? 'disabled aria-describedby="ptero-password-transport"' : '' ?>>
                  <label class="block sm:col-start-1 sm:row-start-1">رمز جدید
                    <input id="ptero-new-password" class="mt-1 block min-h-11 w-full rounded-xl border border-slate-600 bg-slate-950 px-3 text-white" type="password" name="new_password" minlength="12" maxlength="72" autocomplete="new-password" required dir="ltr">
                  </label>
                  <div class="flex flex-wrap items-center gap-3 sm:col-span-2 sm:row-start-2">
                    <meter id="ptero-strength" class="h-3 min-w-24 flex-1" min="0" max="4" low="2" high="3" optimum="4" value="0" aria-label="قدرت رمز"></meter>
                    <output id="ptero-strength-label" for="ptero-new-password" aria-live="polite">قدرت رمز</output>
                  </div>
                  <label class="block sm:col-start-2 sm:row-start-1">تکرار رمز جدید
                    <input class="mt-1 block min-h-11 w-full rounded-xl border border-slate-600 bg-slate-950 px-3 text-white" id="ptero-confirm-password" type="password" name="confirm_password" minlength="12" maxlength="72" autocomplete="new-password" required dir="ltr">
                  </label>
                  <p class="text-slate-400 sm:col-span-2">حداقل ۱۲ کاراکتر وارد کنید.</p>
                  <button class="justify-self-start rounded-xl bg-cyan-400 px-4 py-2 font-bold text-slate-950 disabled:cursor-not-allowed" type="submit">تغییر رمز Pterodactyl</button>
                  </fieldset>
                </form>
              <?php elseif ($isPterodactyl): ?>
                <p class="text-slate-300">فرم رمز پس از فعال‌شدن سرویس در دسترس است.</p>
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
