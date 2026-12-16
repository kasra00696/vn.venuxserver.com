  <!-- ========================================================================= -->
  <!-- 1. MOBILE BACKDROP & OFFCANVAS CLIENT DRAWER (منوی کشویی موبایل)             -->
  <!-- ========================================================================= -->
  <div id="drawerBackdrop" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden transition-opacity opacity-0"></div>

  <aside id="sideDrawer" inert class="fixed top-0 right-0 h-full w-80 max-w-[88vw] bg-[var(--bg-card)] border-l border-[var(--border-subtle)] z-50 transform translate-x-full transition-transform duration-300 ease-out p-5 flex flex-col justify-between shadow-2xl overflow-y-auto">
    <div class="space-y-6">

      <!-- Brand & Close with 3D Logo -->
      <div class="flex items-center justify-between pb-4 border-b border-[var(--border-subtle)]">
        <div class="flex items-center gap-3">
          <img src="/assets/images/logo.png" alt="Venux" class="w-10 h-10 rounded-2xl object-cover shadow-sm ring-1 ring-[var(--border-subtle)] shrink-0">
          <div>
            <div class="flex items-center gap-1.5">
              <span class="font-extrabold text-sm block leading-tight text-[var(--text-primary)]">ونوکس سرور</span>
              <span class="w-2 h-2 rounded-full bg-[var(--status-live)] animate-pulse"></span>
            </div>
            <span class="text-[10px] text-[var(--text-muted)] font-mono">پنل کاربری ابری</span>
          </div>
        </div>
        <button data-drawer-close aria-label="بستن منو" class="w-8 h-8 rounded-xl border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-primary)] hover:border-[var(--accent-vivid)] transition-colors cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
      </div>

      <!-- Navigation Links (حساب کاربری و سرویس‌ها با ساختار درختی درخواستی) -->
      <div>
        <span class="text-[10px] text-[var(--text-muted)] font-bold block px-2 mb-2">حساب کاربری:</span>
        <nav class="space-y-1.5 text-xs font-semibold">

          <!-- نمای کلی (پیشخوان) -->
          <a href="/client" class="flex items-center gap-3 p-3 rounded-2xl <?= ($currentUri === '/client' || $currentUri === '/client/') ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
            <span>نمای کلی</span>
          </a>

          <!-- منوی آکاردئونی «سرویس‌ها» با زیرمجموعه‌های درخواستی -->
          <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)]/50 overflow-hidden">
            <button aria-controls="mobile-services-menu" aria-expanded="<?= $isServicesSectionActive ? 'true' : 'false' ?>" data-accordion-chevron="mobile-services-chevron" type="button" class="w-full flex items-center justify-between p-3 <?= $isServicesSectionActive ? 'bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors cursor-pointer text-right">
              <div class="flex items-center gap-3">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
                <span class="text-xs font-bold">سرویس‌ها</span>
              </div>
              <div class="flex items-center gap-1.5">
                <?php if ($userServicesCount > 0): ?>
                  <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20"><?= $userServicesCount ?></span>
                <?php endif; ?>
                <svg id="mobile-services-chevron" class="w-3.5 h-3.5 transition-transform duration-200 <?= $isServicesSectionActive ? 'rotate-180' : '' ?>" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"></path></svg>
              </div>
            </button>

            <!-- محتوای آکاردئون سرویس‌ها -->
            <div id="mobile-services-menu" class="p-2 space-y-1 bg-[var(--bg-card)] border-t border-[var(--border-subtle)] <?= $isServicesSectionActive ? '' : 'hidden' ?>">

              <!-- زیرمجموعه ۱: سرویس‌های من -->
              <a href="/client/services" class="flex items-center justify-between p-2.5 rounded-xl <?= $isMyServicesActive ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
                <div class="flex items-center gap-2">
                  <span class="w-1.5 h-1.5 rounded-full <?= $isMyServicesActive ? 'bg-white' : 'bg-emerald-500' ?>"></span>
                  <span>سرویس‌های من</span>
                </div>
                <?php if ($userServicesCount !== null): ?><span class="text-[10px] font-mono opacity-80"><?= $userServicesCount ?> فعال</span><?php endif; ?>
              </a>

              <!-- زیرمجموعه ۲: خرید سرورهای جدید -->
              <button aria-controls="mobile-categories-menu" aria-expanded="<?= $isStoreActive ? 'true' : 'false' ?>" data-accordion-chevron="mobile-categories-chevron" type="button" class="w-full flex items-center justify-between p-2.5 rounded-xl <?= $isStoreActive ? 'bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors cursor-pointer">
                <div class="flex items-center gap-2">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                  <span>خرید سرورهای جدید</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="text-[10px] font-mono opacity-80">فروشگاه</span>
                  <svg id="mobile-categories-chevron" class="w-3.5 h-3.5 transition-transform duration-200 <?= $isStoreActive ? 'rotate-180' : '' ?>" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"></path></svg>
                </div>
              </button>

              <!-- زیرمجموعه‌های دسته‌بندی‌های سرور (Dynamic Categories from vn_product_groups) -->
              <div id="mobile-categories-menu" class="pr-3 mr-2 border-r border-[var(--border-subtle)] space-y-1 pt-1 mt-1 <?= $isStoreActive ? '' : 'hidden' ?>">
                <span class="text-[9px] font-bold text-[var(--text-muted)] block pr-1">دسته‌بندی‌های محصولات:</span>

                <a href="/client/store" class="flex items-center justify-between p-2 rounded-lg text-[11px] <?= ($isStoreActive && empty($currentGroupParam)) ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors truncate">
                  <span>همه محصولات و خدمات</span>
                </a>

                <?php foreach ($sidebarProductGroups as $grp): ?>
                  <?php $isGrpActive = ($isStoreActive && ($currentGroupParam === $grp['slug'] || $currentGroupParam === (string)$grp['id'])); ?>
                  <a href="/client/store?group=<?= urlencode($grp['slug'] ?: $grp['id']) ?>" class="flex items-center justify-between p-2 rounded-lg text-[11px] <?= $isGrpActive ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors truncate">
                    <span class="truncate"><?= htmlspecialchars($grp['name']) ?></span>
                    <?php if (!empty($grp['allow_custom_specs'])): ?>
                      <span class="px-1 py-0.2 rounded text-[8px] font-bold <?= $isGrpActive ? 'bg-white/20 text-white' : 'bg-amber-500/15 text-amber-500' ?>">سفارشی</span>
                    <?php endif; ?>
                  </a>
                <?php endforeach; ?>

                <!-- لینک ساخت سرور اختصاصی سفارشی -->
                <a href="/client/store/custom" class="flex items-center justify-between p-2 rounded-lg text-[11px] <?= strpos($currentUri, '/client/store/custom') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-amber-600 dark:text-amber-400 font-semibold' ?> transition-colors">
                  <span class="flex items-center gap-1.5">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    <span>طراحی سرور دلخواه</span>
                  </span>
                  <span class="text-[8px] font-bold px-1 py-0.2 rounded bg-amber-500/15 text-amber-500">سفارشی</span>
                </a>
              </div>

            </div>
          </div>

          <!-- پرداخت‌ها و فاکتورها -->
          <a href="/client/invoices" class="flex items-center gap-3 p-3 rounded-2xl <?= strpos($currentUri, '/client/invoices') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>پرداخت‌ها و فاکتورها</span>
          </a>

          <!-- تیکت‌های من -->
          <a href="/client/tickets" class="flex items-center justify-between p-3 rounded-2xl <?= strpos($currentUri, '/client/tickets') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <div class="flex items-center gap-3">
              <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
              <span>تیکت‌های من</span>
            </div>
            <?php if ($userOpenTicketsCount > 0): ?>
              <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-amber-500 text-white"><?= $userOpenTicketsCount ?></span>
            <?php endif; ?>
          </a>

          <!-- اخبار و اطلاعیه‌ها -->
          <a href="/client/news" class="flex items-center gap-3 p-3 rounded-2xl <?= strpos($currentUri, '/client/news') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
            <span>اخبار و اطلاعیه‌ها</span>
          </a>

          <!-- مشخصات من (اطلاعات حساب و تغییر رمز) -->
          <a href="/client/profile" class="flex items-center gap-3 p-3 rounded-2xl <?= strpos($currentUri, '/client/profile') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            <span>مشخصات من</span>
          </a>

        </nav>
      </div>

      <!-- بازگشت به صفحه اصلی سایت -->
      <div class="space-y-2 pt-4 border-t border-[var(--border-subtle)]">
        <a href="/" class="flex items-center justify-between p-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-xs text-[var(--text-primary)] font-bold hover:border-[var(--accent-vivid)] transition-colors">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span>صفحه اصلی سایت</span>
          </div>
          <span>&larr;</span>
        </a>
      </div>

    </div>

    <!-- Client Profile Pill مطابق دیزاین اکسینو -->
    <div class="p-3.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-between mt-4">
      <a href="/client/profile" title="مشاهده و ویرایش مشخصات" class="flex items-center gap-3 min-w-0 hover:opacity-85 transition-opacity">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white font-bold flex items-center justify-center text-xs shrink-0 shadow-sm">
          <?= htmlspecialchars(mb_substr($displayName, 0, 1, 'UTF-8')) ?>
        </div>
        <div class="min-w-0">
          <span class="text-xs font-bold block leading-none text-[var(--text-primary)] truncate font-mono"><?= htmlspecialchars($displayName) ?></span>
          <span class="text-[10px] font-semibold block mt-1 <?= $isVerified ? 'text-emerald-600 dark:text-emerald-400' : 'text-[var(--text-muted)]' ?>"><?= htmlspecialchars($verificationLabel) ?></span>
        </div>
      </a>
      <form action="/auth/logout" method="post"><?= \VnServer\Core\Csrf::field() ?><button type="submit" title="خروج از حساب" class="w-8 h-8 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex items-center justify-center text-[var(--text-muted)] hover:text-rose-500 hover:border-rose-400 transition-colors shrink-0 cursor-pointer">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"></path></svg>
      </button></form>
    </div>
  </aside>
