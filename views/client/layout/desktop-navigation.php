  <!-- ========================================================================= -->
  <!-- 2. DESKTOP PERMANENT SIDEBAR (w-72 - الگوبرداری شده دقیق از اکسینو)         -->
  <!-- ========================================================================= -->
  <aside class="hidden lg:flex flex-col justify-between w-72 shrink-0 h-screen sticky top-0 border-l border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 select-none overflow-y-auto z-30">
    <div class="space-y-6">

      <!-- Brand Logo with Isometric 3D "V" -->
      <div class="flex items-center gap-3 pb-4 border-b border-[var(--border-subtle)]">
        <a href="/client" class="flex items-center gap-3">
          <img src="/assets/images/logo.png" alt="Venux Server" class="w-10 h-10 rounded-2xl object-cover shadow-sm ring-1 ring-[var(--border-subtle)] shrink-0">
          <div>
            <div class="flex items-center gap-2">
              <span class="font-extrabold text-sm block leading-tight text-[var(--text-primary)]">ونوکس سرور</span>
              <span class="w-2 h-2 rounded-full bg-[var(--status-live)] animate-pulse" title="سیستم‌ها پایدار و آنلاین است"></span>
            </div>
            <span class="text-[10px] text-[var(--text-muted)] font-mono">Venux Cloud Suite</span>
          </div>
        </a>
      </div>

      <!-- Navigation Section (حساب کاربری) -->
      <div>
        <span class="text-[10px] font-bold text-[var(--text-muted)] tracking-wider block px-3 mb-2">حساب کاربری</span>
        <?php $menuId = 'desktop'; require __DIR__ . '/navigation.php'; ?>
      </div>



    </div>

    <!-- Client Profile Pill مطابق استایل اکسینو با اطلاعات کاربر و دکمه خروج -->
    <div class="p-3.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-between">
      <a href="/client/profile" title="مشاهده و ویرایش مشخصات" class="flex items-center gap-3 min-w-0 hover:opacity-85 transition-opacity">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white font-bold flex items-center justify-center text-xs shrink-0 shadow-sm">
          <?= htmlspecialchars(mb_substr($displayName, 0, 1, 'UTF-8')) ?>
        </div>
        <div class="min-w-0">
          <span class="text-xs font-bold block leading-none text-[var(--text-primary)] truncate font-mono"><?= htmlspecialchars($displayName) ?></span>
          <span class="text-[10px] font-semibold block mt-1 <?= $isVerified ? 'text-emerald-600 dark:text-emerald-400' : 'text-[var(--text-muted)]' ?>"><?= htmlspecialchars($verificationLabel) ?></span>
        </div>
      </a>
      <form action="/auth/logout" method="post"><?= \VnServer\Core\Csrf::field() ?><button type="submit" title="خروج از حساب کاربری" class="w-8 h-8 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex items-center justify-center text-[var(--text-muted)] hover:text-rose-500 hover:border-rose-400 transition-colors shrink-0 cursor-pointer">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"></path></svg>
      </button></form>
    </div>
  </aside>
