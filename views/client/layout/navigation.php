<?php
$desktopMenu = $menuId === 'desktop';
$billingLinks = ['/client/invoices' => 'فاکتورها', '/client/orders' => 'پیگیری سفارش‌ها'];
$billingPath = rtrim($currentUri, '/');
$isBillingSectionActive = isset($billingLinks[$billingPath]);
?>
<nav class="space-y-1.5 text-xs font-semibold">

  <a href="/client" class="<?= $desktopMenu ? 'w-full px-3.5 py-3' : 'p-3' ?> flex items-center gap-3 rounded-2xl <?= ($currentUri === '/client' || $currentUri === '/client/') ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
    <span>نمای کلی</span>
  </a>

  <div class="rounded-2xl border border-[var(--border-subtle)] <?= $desktopMenu ? 'bg-[var(--bg-surface)]/40' : 'bg-[var(--bg-surface)]/50' ?> overflow-hidden">
    <button aria-controls="<?= $menuId ?>-services-menu" aria-expanded="<?= $isServicesSectionActive ? 'true' : 'false' ?>" data-accordion-chevron="<?= $menuId ?>-services-chevron" type="button" class="w-full flex items-center justify-between <?= $desktopMenu ? 'px-3.5 py-3' : 'p-3' ?> <?= $isServicesSectionActive ? 'bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors cursor-pointer text-right">
      <div class="flex items-center gap-3">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        <span class="text-xs font-bold">سرویس‌ها</span>
      </div>
      <div class="flex items-center gap-1.5">
        <?php if ($userServicesCount > 0): ?>
          <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20"><?= $userServicesCount ?></span>
        <?php endif; ?>
        <svg id="<?= $menuId ?>-services-chevron" class="w-3.5 h-3.5 transition-transform duration-200 <?= $isServicesSectionActive ? 'rotate-180' : '' ?>" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"></path></svg>
      </div>
    </button>

    <div id="<?= $menuId ?>-services-menu" class="p-2 space-y-1 bg-[var(--bg-card)] border-t border-[var(--border-subtle)] <?= $isServicesSectionActive ? '' : 'hidden' ?>">

      <a href="/client/services" class="flex items-center justify-between <?= $desktopMenu ? 'px-3 py-2.5 text-xs' : 'p-2.5' ?> rounded-xl <?= $isMyServicesActive ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
        <div class="flex items-center gap-2">
          <span class="w-1.5 h-1.5 rounded-full <?= $isMyServicesActive ? 'bg-white' : 'bg-emerald-500' ?>"></span>
          <span>سرویس‌های من</span>
        </div>
        <?php if ($userServicesCount !== null): ?><span class="text-[10px] font-mono opacity-80"><?= $userServicesCount ?> فعال</span><?php endif; ?>
      </a>

      <button aria-controls="<?= $menuId ?>-categories-menu" aria-expanded="<?= $isStoreActive ? 'true' : 'false' ?>" data-accordion-chevron="<?= $menuId ?>-categories-chevron" type="button" class="w-full flex items-center justify-between <?= $desktopMenu ? 'px-3 py-2.5 text-xs' : 'p-2.5' ?> rounded-xl <?= $isStoreActive ? 'bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors cursor-pointer">
        <div class="flex items-center gap-2">
          <svg class="w-3.5 h-3.5<?= $desktopMenu ? ' shrink-0' : '' ?>" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
          <span>خرید سرورهای جدید</span>
        </div>
        <div class="flex items-center gap-1.5">
          <span class="text-[10px] font-mono opacity-80">فروشگاه</span>
          <svg id="<?= $menuId ?>-categories-chevron" class="w-3.5 h-3.5 transition-transform duration-200 <?= $isStoreActive ? 'rotate-180' : '' ?>" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"></path></svg>
        </div>
      </button>

      <div id="<?= $menuId ?>-categories-menu" class="pr-3 mr-2 border-r border-[var(--border-subtle)] space-y-1 pt-1 mt-1 <?= $isStoreActive ? '' : 'hidden' ?>">
        <span class="text-[9px] font-bold text-[var(--text-muted)] block pr-1"><?= $desktopMenu ? 'دسته‌بندی‌های سرور:' : 'دسته‌بندی‌های محصولات:' ?></span>

        <a href="/client/store" class="flex items-center justify-between <?= $desktopMenu ? 'px-2.5 py-1.5' : 'p-2' ?> rounded-lg text-[11px] <?= ($isStoreActive && empty($currentGroupParam)) ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors truncate">
          <span>همه محصولات و خدمات</span>
        </a>

        <?php foreach ($sidebarProductGroups as $grp): ?>
          <?php $isGrpActive = ($isStoreActive && ($currentGroupParam === $grp['slug'] || $currentGroupParam === (string)$grp['id'])); ?>
          <a href="/client/store?group=<?= urlencode($grp['slug'] ?: $grp['id']) ?>" class="flex items-center justify-between <?= $desktopMenu ? 'px-2.5 py-1.5' : 'p-2' ?> rounded-lg text-[11px] <?= $isGrpActive ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors truncate"<?php if ($desktopMenu): ?> title="<?= htmlspecialchars($grp['name']) ?>"<?php endif; ?>>
            <span class="truncate"><?= htmlspecialchars($grp['name']) ?></span>
            <?php if (!empty($grp['allow_custom_specs'])): ?>
              <span class="px-1 py-0.2 rounded text-[8px] font-bold <?= $isGrpActive ? 'bg-white/20 text-white' : 'bg-amber-500/15 text-amber-500' ?>">سفارشی</span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>

        <a href="/client/store/custom" class="flex items-center justify-between <?= $desktopMenu ? 'px-2.5 py-1.5' : 'p-2' ?> rounded-lg text-[11px] <?= strpos($currentUri, '/client/store/custom') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-amber-600 dark:text-amber-400 font-semibold' ?> transition-colors">
          <span class="flex items-center gap-1.5">
            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
            <span>طراحی سرور دلخواه</span>
          </span>
          <span class="text-[8px] font-bold px-1 py-0.2 rounded bg-amber-500/15 text-amber-500">سفارشی</span>
        </a>
      </div>

    </div>
  </div>

  <div class="rounded-2xl border border-[var(--border-subtle)] <?= $desktopMenu ? 'bg-[var(--bg-surface)]/40' : 'bg-[var(--bg-surface)]/50' ?> overflow-hidden">
    <button aria-controls="<?= $menuId ?>-billing-menu" aria-expanded="<?= $isBillingSectionActive ? 'true' : 'false' ?>" data-accordion-chevron="<?= $menuId ?>-billing-chevron" type="button" class="w-full flex items-center justify-between <?= $desktopMenu ? 'px-3.5 py-3' : 'p-3' ?> <?= $isBillingSectionActive ? 'bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors cursor-pointer text-right">
      <span class="flex items-center gap-3">
        <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
        <span>پرداخت‌ها و فاکتورها</span>
      </span>
      <svg aria-hidden="true" id="<?= $menuId ?>-billing-chevron" class="w-3.5 h-3.5 transition-transform duration-200 <?= $isBillingSectionActive ? 'rotate-180' : '' ?>" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"></path></svg>
    </button>
    <div id="<?= $menuId ?>-billing-menu" class="p-2 space-y-1 bg-[var(--bg-card)] border-t border-[var(--border-subtle)] <?= $isBillingSectionActive ? '' : 'hidden' ?>">
      <?php foreach ($billingLinks as $path => $label): ?>
        <?php $active = $billingPath === $path; ?>
        <a href="<?= $path ?>"<?= $active ? ' aria-current="page"' : '' ?> class="block <?= $desktopMenu ? 'px-3 py-2.5 text-xs' : 'p-2.5' ?> rounded-xl <?= $active ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <a href="/client/tickets" class="<?= $desktopMenu ? 'w-full px-3.5 py-3' : 'p-3' ?> flex items-center justify-between rounded-2xl <?= strpos($currentUri, '/client/tickets') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
    <div class="flex items-center gap-3">
      <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
      <span>تیکت‌های من</span>
    </div>
    <?php if ($userOpenTicketsCount > 0): ?>
      <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-amber-500 text-white"><?= $userOpenTicketsCount ?></span>
    <?php endif; ?>
  </a>

  <a href="/client/news" class="<?= $desktopMenu ? 'w-full px-3.5 py-3' : 'p-3' ?> flex items-center gap-3 rounded-2xl <?= strpos($currentUri, '/client/news') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
    <span>اخبار و اطلاعیه‌ها</span>
  </a>

  <a href="/client/profile" class="<?= $desktopMenu ? 'w-full px-3.5 py-3' : 'p-3' ?> flex items-center gap-3 rounded-2xl <?= strpos($currentUri, '/client/profile') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
    <span>مشخصات من</span>
  </a>

  <a href="/client/sessions"<?= $currentUri === '/client/sessions' ? ' aria-current="page"' : '' ?> class="<?= $desktopMenu ? 'w-full px-3.5 py-3' : 'p-3' ?> flex items-center gap-3 rounded-2xl <?= $currentUri === '/client/sessions' ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
    <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"></rect><path d="M8 21h8m-4-4v4"></path></svg>
    <span>نشست‌ها</span>
  </a>

</nav>
