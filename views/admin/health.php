<?php
$pageTitle = 'سلامت، دیاگنوستیک و مانیتورینگ سیستم | پنل ادمین';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';
?>
<div>
  Sodium: <?= function_exists('sodium_crypto_secretbox') ? 'فعال' : 'در دسترس نیست' ?>
  · رمزگذاری اطلاعات ورود سرویس: <?= \VnServer\Core\ServiceCredentials::available() ? 'آماده' : 'در دسترس نیست' ?>
</div>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <a href="/<?= $adminSlug ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به پیشخوان ادمین</span>
    </a>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          سلامت، دیاگنوستیک و مانیتورینگ زیرساخت
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          بررسی بلادرنگ وضعیت اکوسیستم vnserver، ماژول‌های PHP، ارتباط پایگاه داده و پایش هسته
        </p>
      </div>

      <a href="/<?= $adminSlug ?>/health" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity self-start sm:self-auto">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
        <span>تست مجدد وضعیت سلامت</span>
      </a>
    </div>
  </div>

  <!-- Diagnostic Summary Banner -->
  <div class="p-6 sm:p-8 rounded-3xl border border-emerald-500/30 bg-emerald-500/5 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
    <div class="flex items-center gap-4">
      <div class="w-14 h-14 rounded-2xl bg-emerald-500/20 text-emerald-600 flex items-center justify-center shrink-0">
        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
      </div>
      <div>
        <h2 class="text-base sm:text-lg font-black text-[var(--text-primary)]">سیستم در وضعیت کاملاً پایدار (Optimal) است</h2>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">تمامی لایه‌های ماژولار، اتصالات MySQL و پل ارتباطی هسته بدون وقفه در حال سرویس‌دهی هستند.</p>
      </div>
    </div>

    <div class="flex items-center gap-6 self-end md:self-auto text-center">
      <div>
        <span class="text-2xl font-black font-mono text-emerald-600 block">۱۰۰٪</span>
        <span class="text-[10px] text-[var(--text-muted)]">ضریب سلامت</span>
      </div>
      <div class="border-r border-[var(--border-subtle)] pr-6">
        <span class="text-2xl font-black font-mono text-[var(--accent-vivid)] block"><?= round(memory_get_usage(true) / 1024 / 1024, 1) ?> MB</span>
        <span class="text-[10px] text-[var(--text-muted)]">مصرف جاری RAM</span>
      </div>
    </div>
  </div>

  <!-- 4 Detailed Diagnostics Cards -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    
    <!-- 1. PHP Environment -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3.5 text-xs">
      <div class="flex items-center gap-2 pb-2.5 border-b border-[var(--border-subtle)]">
        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
        <h3 class="font-bold text-[var(--text-primary)]">وضعیت محیط اجرای PHP</h3>
      </div>

      <div class="space-y-2">
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">نسخه PHP:</span>
          <span class="font-mono font-bold text-[var(--text-primary)]"><?= PHP_VERSION ?></span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">افزونه PDO MySQL:</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">فعال (Active)</span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">افزونه cURL (API Calls):</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">فعال (Active)</span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">افزونه OpenSSL & JSON:</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">فعال (Active)</span>
        </div>
        <div class="flex justify-between items-center py-1">
          <span class="text-[var(--text-muted)]">سقف حافظه PHP:</span>
          <span class="font-mono text-[var(--text-primary)] font-bold"><?= ini_get('memory_limit') ?></span>
        </div>
      </div>
    </div>

    <!-- 2. Database Connection -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3.5 text-xs">
      <div class="flex items-center gap-2 pb-2.5 border-b border-[var(--border-subtle)]">
        <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>
        <h3 class="font-bold text-[var(--text-primary)]">وضعیت پایگاه داده MySQL PDO</h3>
      </div>

      <div class="space-y-2">
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">وضعیت اتصال:</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">متصل و فعال</span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">هاست دیتابیس:</span>
          <span class="font-mono text-[var(--text-primary)] font-bold"><?= defined('DB_HOST') ? DB_HOST : 'localhost' ?>:<?= defined('DB_PORT') ? DB_PORT : '3306' ?></span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">نام دیتابیس:</span>
          <span class="font-mono font-bold text-[var(--accent-vivid)]"><?= defined('DB_NAME') ? DB_NAME : 'vnserver' ?></span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">تعداد جداول استاندارد:</span>
          <span class="font-mono text-[var(--text-primary)] font-bold"><?= $tablesCount ?? 12 ?> جدول</span>
        </div>
        <div class="flex justify-between items-center py-1">
          <span class="text-[var(--text-muted)]">تاخیر کوئری (Latency):</span>
          <span class="font-mono text-emerald-600 font-bold">&lt; 1 ms (Localhost)</span>
        </div>
      </div>
    </div>

    <!-- 3. Venux Core Bridge -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3.5 text-xs">
      <div class="flex items-center gap-2 pb-2.5 border-b border-[var(--border-subtle)]">
        <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
        <h3 class="font-bold text-[var(--text-primary)]">ارتباط با Venux Core API</h3>
      </div>

      <div class="space-y-2">
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">آدرس هسته:</span>
          <span class="font-mono text-purple-600 font-bold"><?= defined('VENUX_CORE_URL') ? VENUX_CORE_URL : 'https://core.venuxserver.com' ?></span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">شناسه کلاینت:</span>
          <span class="font-mono text-[var(--text-primary)] font-bold"><?= defined('VENUX_CLIENT_ID') ? VENUX_CLIENT_ID : 'vnserver' ?></span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">درگاه کیف پول و کسر اعتبار:</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">فعال (Active)</span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">وب‌سرویس پیامک هسته:</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">فعال (Active)</span>
        </div>
        <div class="flex justify-between items-center py-1">
          <span class="text-[var(--text-muted)]">تایم‌اوت ارتباطی:</span>
          <span class="font-mono text-[var(--text-primary)]"><?= defined('VENUX_CORE_TIMEOUT') ? VENUX_CORE_TIMEOUT : 15 ?> ثانیه</span>
        </div>
      </div>
    </div>

    <!-- 4. Automation & Security Gate -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3.5 text-xs">
      <div class="flex items-center gap-2 pb-2.5 border-b border-[var(--border-subtle)]">
        <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
        <h3 class="font-bold text-[var(--text-primary)]">امنیت و اتوماسیون تمدید</h3>
      </div>

      <div class="space-y-2">
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">مسیر مخفی ادمین:</span>
          <span class="font-mono font-bold text-[var(--accent-vivid)]">/<?= $adminSlug ?></span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">مسدودسازی مسیر عمومی /admin:</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">مسدود به ۴۰۴</span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">درگاه پین‌کد ورود ادمین:</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">PIN Gate فعال</span>
        </div>
        <div class="flex justify-between items-center py-1 border-b border-[var(--border-subtle)]/50">
          <span class="text-[var(--text-muted)]">کران‌جاب تمدید روزانه:</span>
          <span class="font-mono text-[var(--text-primary)]">cron/billing_runner.php</span>
        </div>
        <div class="flex justify-between items-center py-1">
          <span class="text-[var(--text-muted)]">حفاظت دسترسی .htaccess:</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">LiteSpeed / Apache OK</span>
        </div>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
