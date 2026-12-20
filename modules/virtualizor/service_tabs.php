  <?php if ($hasVpsDashboard): ?>
    <nav aria-label="مدیریت سرور مجازی" class="flex flex-wrap items-center gap-2 text-sm font-bold">
      <?php foreach (['' => 'نمای کلی', 'settings' => 'تنظیمات سرور', 'virtualizor' => 'پنل Virtualizor'] as $tab => $label): ?>
        <a href="<?= $servicePath . ($tab !== '' ? '?tab=' . $tab : '') ?>"
           <?= $vpsTab === $tab ? 'aria-current="page"' : '' ?>
           class="rounded-xl border border-[var(--border-subtle)] px-4 py-3 <?= $vpsTab === $tab ? 'bg-cyan-400/15 text-[var(--accent-vivid)]' : 'bg-[var(--bg-card)]' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if ($vpsTab === 'virtualizor'): ?>
    <section class="space-y-4 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-base font-bold"><?= $vpsPanelUrl ? 'پنل اصلی Virtualizor' : 'مدیریت سرور با Virtualizor' ?></h2>
        <?php if ($vpsPanelUrl): ?>
          <a href="<?= htmlspecialchars($vpsPanelUrl, ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer"
             class="rounded-xl border border-[var(--border-subtle)] px-4 py-2 text-sm font-bold">باز کردن در تب جدید</a>
        <?php else: ?>
          <a href="<?= $servicePath ?>?tab=settings"
             class="rounded-xl border border-[var(--border-subtle)] px-4 py-2 text-sm font-bold">تنظیمات سرور</a>
        <?php endif; ?>
      </div>
      <?php if ($vpsPanelUrl): ?>
        <iframe src="<?= htmlspecialchars($vpsPanelUrl, ENT_QUOTES) ?>" title="پنل کاربری Virtualizor" referrerpolicy="no-referrer"
          sandbox="allow-scripts allow-forms allow-same-origin allow-popups allow-downloads"
          class="min-h-[75vh] w-full rounded-xl border border-[var(--border-subtle)]"></iframe>
      <?php else: ?>
        <?php require __DIR__ . '/service_metrics.php'; ?>
        <div class="flex flex-wrap gap-2.5">
          <?php foreach ($clientActions as $act): ?>
            <?php if (!in_array($act['action'] ?? '', ['start', 'poweroff', 'reboot'], true)) continue; ?>
            <form method="post" action="<?= $servicePath ?>/action/<?= htmlspecialchars($act['action']) ?>?tab=virtualizor"
                  onsubmit="return confirm(<?= htmlspecialchars(json_encode($act['confirm'] ?? 'فرمان برای این سرور ارسال شود؟', JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>);">
              <?= \VnServer\Core\Csrf::field() ?>
              <button type="submit" class="rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-4 py-2 text-sm font-bold hover:border-[var(--accent-vivid)]">
                <?= htmlspecialchars($act['label']) ?>
              </button>
            </form>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php elseif ($vpsTab === 'settings'): ?>
    <?php
    $inputClass = 'block min-h-11 w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-3';
    $formClass = 'space-y-4 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5';
    ?>
    <div class="grid gap-4 lg:grid-cols-2">
      <form method="post" action="<?= $servicePath ?>/action/guest-hostname" class="<?= $formClass ?>">
        <?= \VnServer\Core\Csrf::field() ?>
        <h2 class="font-bold">تغییر نام میزبان</h2>
        <label class="block space-y-2 text-sm">نام میزبان جدید
          <input name="new_hostname" dir="ltr" required maxlength="150" class="<?= $inputClass ?>"
                 value="<?= htmlspecialchars($service['hostname'] ?? '', ENT_QUOTES) ?>" placeholder="server.example.com">
        </label>
        <button type="submit" class="rounded-xl bg-cyan-400 px-4 py-2 text-sm font-bold text-slate-950">ذخیره نام میزبان</button>
      </form>
      <?php foreach (['guest-password' => 'تغییر رمز ورود سرور', 'guest-reinstall' => 'تغییر سیستم‌عامل'] as $operation => $title): ?>
        <?php $reinstall = $operation === 'guest-reinstall'; ?>
        <form method="post" action="<?= $servicePath . '/action/' . $operation ?>" class="<?= $formClass ?> <?= $reinstall ? 'lg:col-span-2' : '' ?>">
          <?= \VnServer\Core\Csrf::field() ?>
          <h2 class="font-bold"><?= $title ?></h2>
          <?php if ($reinstall && (!$reinstallAllowed || !$osTemplates)): ?>
            <p class="text-sm text-[var(--text-secondary)]"><?= $reinstallAllowed
                ? 'قالب‌های سیستم‌عامل نود در دسترس نیستند. صفحه را دوباره بارگذاری کنید.'
                : 'نصب مجدد برای پلن این سرویس فعال نیست.' ?></p>
          <?php else: ?>
            <?php if ($reinstall): ?>
              <label class="block space-y-2 text-sm">سیستم‌عامل جدید
                <select name="guest_os" required dir="ltr" class="<?= $inputClass ?>">
                  <option value="">انتخاب قالب سیستم‌عامل</option>
                  <?php foreach ($osTemplates as $osId => $template): ?>
                    <option value="<?= (int)$osId ?>"><?= htmlspecialchars($template['name'], ENT_QUOTES) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php endif; ?>
            <p class="text-xs text-[var(--text-secondary)]">۱۲ تا ۷۲ بایت، شامل حرف بزرگ، حرف کوچک، عدد و نشانه</p>
            <label class="block space-y-2 text-sm">رمز جدید
              <input type="password" name="guest_password" autocomplete="new-password" dir="ltr" minlength="12" maxlength="72" required class="<?= $inputClass ?>">
            </label>
            <label class="block space-y-2 text-sm">تکرار رمز جدید
              <input type="password" name="confirm_guest_password" autocomplete="new-password" dir="ltr" minlength="12" maxlength="72" required class="<?= $inputClass ?>">
            </label>
            <?php if ($reinstall): ?>
              <label class="flex items-start gap-2 text-sm text-rose-500">
                <input type="checkbox" name="confirm_reinstall" value="1" required>
                تأیید می‌کنم که نصب مجدد، اطلاعات دیسک اصلی سرور را پاک می‌کند.
              </label>
            <?php endif; ?>
            <button type="submit" class="rounded-xl px-4 py-2 text-sm font-bold <?= $reinstall ? 'bg-rose-600 text-white' : 'bg-cyan-400 text-slate-950' ?>">
              <?= $reinstall ? 'نصب مجدد سیستم‌عامل' : 'ثبت رمز جدید' ?>
            </button>
          <?php endif; ?>
        </form>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
