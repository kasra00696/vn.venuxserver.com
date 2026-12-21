<?php $securePanel = $panelUrl !== null && parse_url($panelUrl, PHP_URL_SCHEME) === 'https'; ?>
  <?php if ($isPterodactyl): ?>
    <nav aria-label="بخش‌های مدیریت سرویس" class="grid grid-cols-2 gap-1 p-1.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] sm:inline-grid">
      <?php foreach ([$servicePath => 'اطلاعات سرویس', $servicePath . '?tab=panel' => 'پنل اختصاصی'] as $url => $label): ?>
        <?php $selected = $panelTab === str_contains($url, '?tab=panel'); ?>
        <a href="<?= htmlspecialchars($url, ENT_QUOTES) ?>" <?= $selected ? 'aria-current="page"' : '' ?>
          class="inline-flex min-h-11 items-center justify-center rounded-xl border px-4 py-2.5 text-center text-xs font-bold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-400 <?= $selected ? 'border-cyan-400/40 bg-cyan-400/15 text-[var(--accent-vivid)]' : 'border-transparent text-[var(--text-muted)] hover:bg-[var(--bg-surface)] hover:text-[var(--text-primary)]' ?>">
          <?= htmlspecialchars($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
<?php if ($panelTab): ?>
  <section class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 class="font-bold">پنل اختصاصی</h2>
      <?php if ($panelUrl): ?>
        <div class="flex flex-wrap gap-2 text-xs font-bold">
          <a class="rounded-xl border border-[var(--border-subtle)] px-4 py-3" href="<?= $servicePath ?>?tab=panel">به‌روزرسانی</a>
          <a class="rounded-xl bg-cyan-400 px-4 py-3 text-slate-950" href="<?= htmlspecialchars($panelUrl, ENT_QUOTES) ?>"
             target="_blank" rel="noopener noreferrer">پنل کامل در تب جدید<?= $securePanel ? '' : ' (HTTP)' ?></a>
        </div>
      <?php endif; ?>
    </div>
    <?php if (!$panelUrl): ?>
      <p class="text-sm text-[var(--text-muted)]">پنل این سرویس در دسترس نیست.</p>
    <?php elseif (!$gameDashboard): ?>
      <p role="status" class="text-sm text-[var(--text-muted)]">دریافت اطلاعات سرور ممکن نشد. دوباره به‌روزرسانی کنید.</p>
    <?php else:
      $state = ['running' => 'روشن', 'offline' => 'خاموش', 'starting' => 'در حال راه‌اندازی',
        'stopping' => 'در حال توقف', 'installing' => 'در حال نصب', 'suspended' => 'معلق'][$gameDashboard['state']] ?? null;
      $addresses = $gameDashboard['addresses'];
      if (!$addresses && !empty($moduleData['connection_address'])) $addresses[] = $moduleData['connection_address'];
    ?>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1">
          <?php foreach ($addresses as $index => $address): ?>
            <p class="text-sm"><?= $index ? 'آدرس اضافی' : 'اتصال به سرور' ?>
              <bdi dir="ltr" class="font-mono font-bold text-[var(--accent-vivid)]"><?= htmlspecialchars($address, ENT_QUOTES) ?></bdi>
            </p>
          <?php endforeach; ?>
        </div>
        <?php if ($state): ?><strong class="text-sm"><?= $state ?></strong><?php endif; ?>
      </div>
      <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <?php foreach (['cpu' => ['پردازنده', 'cpu_absolute', '%'], 'memory' => ['حافظهٔ رم', 'memory_bytes', 'MB'],
            'disk' => ['فضای دیسک', 'disk_bytes', 'MB']] as $key => [$title, $metric, $unit]):
          $limit = $gameDashboard['limits'][$key] ?? null;
          $used = $gameDashboard['usage'][$metric] ?? null;
        ?>
          <div class="rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 space-y-2">
            <dt class="text-xs text-[var(--text-muted)]"><?= $title ?></dt>
            <dd class="font-bold"><bdi dir="ltr"><?= !is_numeric($limit) ? '—' : ($limit > 0 ? number_format($limit) . ' ' . $unit : 'نامحدود') ?></bdi></dd>
            <?php if (is_numeric($used)): ?>
              <dd class="text-xs">مصرف فعلی <bdi dir="ltr"><?= number_format($used / ($key === 'cpu' ? 1 : 1048576), 1) . ' ' . $unit ?></bdi></dd>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </dl>
      <?php if ($gameDashboard['state'] !== 'suspended'): ?>
        <div class="flex flex-wrap gap-2">
          <?php foreach ($clientActions as $control):
            if ($control['type'] !== 'button') continue; ?>
            <form method="post" action="<?= $servicePath ?>/action/<?= htmlspecialchars($control['action']) ?>" onsubmit="return confirm('این فرمان روی سرور اجرا شود؟')">
              <?= \VnServer\Core\Csrf::field() ?>
              <input type="hidden" name="return_tab" value="panel">
              <button class="rounded-xl border border-[var(--border-subtle)] px-4 py-3 text-xs font-bold"><?= htmlspecialchars($control['label']) ?></button>
            </form>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($securePanel): ?>
      <iframe src="<?= htmlspecialchars($panelUrl, ENT_QUOTES) ?>" title="پنل اختصاصی" referrerpolicy="no-referrer"
        sandbox="allow-scripts allow-forms allow-same-origin allow-downloads allow-popups" class="w-full min-h-[75vh] rounded-xl border"></iframe>
    <?php elseif ($panelUrl): ?>
      <p class="text-xs text-[var(--text-muted)]">برای کنسول و مدیریت فایل‌ها، پنل کامل را در تب جدید باز کنید. اتصال مستقیم به این پنل رمزگذاری نشده است.</p>
    <?php endif; ?>
  </section>
<?php endif; ?>
