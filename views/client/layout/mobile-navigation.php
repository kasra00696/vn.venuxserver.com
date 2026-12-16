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
        <?php $menuId = 'mobile'; require __DIR__ . '/navigation.php'; ?>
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
