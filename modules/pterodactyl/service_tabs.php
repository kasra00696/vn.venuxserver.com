<?php if ($panelUrl): ?>
  <nav aria-label="بخش‌های مدیریت سرویس" class="grid grid-cols-2 gap-1 p-1.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] sm:inline-grid">
    <a href="<?= htmlspecialchars($servicePath, ENT_QUOTES) ?>" aria-current="page"
       class="inline-flex min-h-11 items-center justify-center rounded-xl border border-cyan-400/40 bg-cyan-400/15 px-4 py-2.5 text-xs font-bold text-[var(--accent-vivid)]">اطلاعات سرویس</a>
    <a href="<?= htmlspecialchars($panelUrl, ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer"
       class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold text-[var(--text-muted)] hover:bg-[var(--bg-surface)] hover:text-[var(--text-primary)]">
      پنل اختصاصی
      <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M14 3h7v7M21 3 10 14M10 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/>
      </svg>
    </a>
  </nav>
<?php endif; ?>
