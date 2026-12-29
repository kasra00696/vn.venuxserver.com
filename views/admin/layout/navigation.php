<nav class="space-y-1 text-xs font-semibold" aria-label="منوی مدیریت">
        <span class="text-[10px] text-[var(--text-muted)] font-bold block px-2 mb-1">منوی اصلی مدیریت:</span>
        
        <?php if ($isFullAdmin): ?>
        <a href="/<?= $adminSlug ?>" class="flex items-center gap-3 p-2.5 rounded-2xl <?= ($currentUri === '/' . $adminSlug || $currentUri === '/' . $adminSlug . '/') ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
          <span>داشبورد مرکزی</span>
        </a>
        <a href="/<?= $adminSlug ?>/accounts"
           class="flex items-center gap-3 p-2.5 rounded-2xl transition-colors <?= rtrim($currentUri, '/') === '/' . $adminSlug . '/accounts' ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?>"
           <?= rtrim($currentUri, '/') === '/' . $adminSlug . '/accounts' ? 'aria-current="page"' : '' ?>>
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/><circle cx="9" cy="7" r="4"/></svg>
          <span>مدیریت مدیران</span>
        </a>

        <a href="/<?= $adminSlug ?>/customers" class="flex items-center gap-3 p-2.5 rounded-2xl transition-colors <?= rtrim($currentUri, '/') === '/admin/customers' ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?>">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/></svg>
          <span>مدیریت مشتریان</span>
        </a>

        <a href="/<?= $adminSlug ?>/services" class="flex items-center gap-3 p-2.5 rounded-2xl <?= strpos($currentUri, '/' . $adminSlug . '/services') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"></path></svg>
          <span>مدیریت سرویس‌ها</span>
        </a>

        <?php endif; ?>
        <a href="/<?= $adminSlug ?>/tickets" class="flex items-center justify-between p-2.5 rounded-2xl <?= strpos($currentUri, '/' . $adminSlug . '/tickets') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">
          <div class="flex items-center gap-3">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
            <span>تیکت‌های پشتیبانی</span>
          </div>
          <?php if ($openTicketsBadge > 0): ?>
            <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-rose-500 text-white"><?= $openTicketsBadge ?></span>
          <?php endif; ?>
        </a>

        <a href="/<?= $adminSlug ?>/news" class="flex items-center gap-3 p-2.5 rounded-2xl <?= strpos($currentUri, '/' . $adminSlug . '/news') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
          <span>اخبار و اطلاعیه‌ها</span>
        </a>

        <?php if ($isFullAdmin): ?>
        <?php $visitorsActive = rtrim($currentUri, '/') === '/' . $adminSlug . '/visitors'; ?>
        <a href="/<?= $adminSlug ?>/visitors" class="flex items-center gap-3 p-2.5 rounded-2xl transition-colors <?= $visitorsActive ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?>" <?= $visitorsActive ? 'aria-current="page"' : '' ?>>
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18M8 16v-4m5 4V8m5 8V5"/></svg>
          <span>بازدیدکنندگان</span>
        </a>
        <a href="/<?= $adminSlug ?>/health" class="flex items-center gap-3 p-2.5 rounded-2xl <?= strpos($currentUri, '/' . $adminSlug . '/health') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>
          <span>سلامت سیستم</span>
        </a>

        <a href="/<?= $adminSlug ?>/logs" class="flex items-center gap-3 p-2.5 rounded-2xl <?= strpos($currentUri, '/' . $adminSlug . '/logs') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          <span>لاگ‌های سیستم</span>
        </a>

        <a href="/<?= $adminSlug ?>/config" class="flex items-center gap-3 p-2.5 rounded-2xl <?= (strpos($currentUri, '/' . $adminSlug . '/config') === 0 || strpos($currentUri, '/' . $adminSlug . '/servers') === 0 || strpos($currentUri, '/' . $adminSlug . '/products') === 0 || strpos($currentUri, '/' . $adminSlug . '/rates') === 0 || strpos($currentUri, '/' . $adminSlug . '/discounts') === 0) ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
          <span>پیکربندی سیستم</span>
        </a>
        <?php endif; ?>
      </nav>
