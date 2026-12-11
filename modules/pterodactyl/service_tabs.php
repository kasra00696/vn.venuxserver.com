<?php $securePanel = $panelUrl !== null && parse_url($panelUrl, PHP_URL_SCHEME) === 'https'; ?>
  <?php if ($isPterodactyl): ?>
    <nav aria-label="بخش‌های مدیریت سرویس" class="grid grid-cols-2 gap-1 p-1.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] sm:inline-grid">
      <?php foreach ([$servicePath => 'اطلاعات سرویس', $servicePath . '?tab=panel' => 'پنل Pterodactyl'] as $url => $label): ?>
        <?php $selected = $panelTab === str_contains($url, '?tab=panel'); ?>
        <?php $opensHttp = $url !== $servicePath && $panelUrl !== null && !$securePanel; ?>
        <a href="<?= htmlspecialchars($opensHttp ? $panelUrl : $url, ENT_QUOTES) ?>"
          <?= $opensHttp ? 'target="_blank" rel="noopener noreferrer"' : '' ?> <?= $selected ? 'aria-current="page"' : '' ?>
          class="inline-flex min-h-11 items-center justify-center rounded-xl border px-4 py-2.5 text-center text-xs font-bold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-400 <?= $selected ? 'border-cyan-400/40 bg-cyan-400/15 text-[var(--accent-vivid)]' : 'border-transparent text-[var(--text-muted)] hover:bg-[var(--bg-surface)] hover:text-[var(--text-primary)]' ?>">
          <?= htmlspecialchars($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
<?php if ($panelTab): ?>
    <section class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-bold">پنل Pterodactyl</h2>
        <?php if ($panelUrl): ?>
          <a href="<?= htmlspecialchars($panelUrl, ENT_QUOTES) ?>" class="inline-flex min-h-11 items-center rounded-xl bg-cyan-400 px-4 py-2 text-xs font-bold text-slate-950 hover:bg-cyan-300"
            target="_blank" rel="noopener noreferrer"><?= $securePanel ? 'باز کردن مستقیم پنل' : 'باز کردن پنل HTTP در تب جدید' ?></a>
        <?php endif; ?>
      </div>
      <?php if ($securePanel): ?>
        <iframe src="<?= htmlspecialchars($panelUrl, ENT_QUOTES) ?>" title="پنل Pterodactyl" referrerpolicy="no-referrer"
          sandbox="allow-scripts allow-forms allow-same-origin allow-downloads allow-popups" class="w-full min-h-[75vh] rounded-xl border"></iframe>
      <?php elseif ($panelUrl): ?>
        <p class="text-sm text-[var(--text-muted)]">مرورگر پنل HTTP را داخل صفحهٔ HTTPS ونوکس نمایش نمی‌دهد. دکمهٔ بالا پنل را در تب جدید باز می‌کند.</p>
      <?php else: ?>
        <p class="text-sm text-[var(--text-muted)]">آدرس پنل برای این سرویس در دسترس نیست.</p>
      <?php endif; ?>
    </section>
<?php endif; ?>
