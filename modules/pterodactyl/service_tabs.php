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
  <section class="space-y-4 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 class="text-base font-bold">پنل اختصاصی</h2>
      <?php if ($panelUrl): ?>
        <a href="<?= htmlspecialchars($embeddedPanelUrl ?? $panelUrl, ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer"
           class="rounded-xl border border-[var(--border-subtle)] px-4 py-2 text-sm font-bold">باز کردن در تب جدید</a>
      <?php endif; ?>
    </div>
    <?php if ($embeddedPanelUrl): ?>
      <iframe src="<?= htmlspecialchars($embeddedPanelUrl, ENT_QUOTES) ?>" title="پنل اختصاصی سرور" referrerpolicy="no-referrer"
        sandbox="allow-scripts allow-forms allow-same-origin allow-popups allow-downloads allow-modals"
        allow="fullscreen" style="display:block;width:100%;height:max(80vh,760px)"
        class="rounded-xl border border-[var(--border-subtle)]"></iframe>
    <?php elseif ($panelUrl): ?>
      <p class="text-sm text-[var(--text-muted)]">برای نمایش پنل در این صفحه، آدرس امن پنل باید توسط مدیر تنظیم شود. اتصال مستقیم فعلی از نوع HTTP است و رمزگذاری نمی‌شود.</p>
    <?php else: ?>
      <p class="text-sm text-[var(--text-muted)]">پنل این سرویس در دسترس نیست.</p>
    <?php endif; ?>
  </section>
<?php endif; ?>
