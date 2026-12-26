<?php
$pageTitle = 'مرکز جامع پیکربندی سیستم (Configuration Hub) | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';
$activeTab = $activeTab ?? '';
$serversCount      = $serversCount ?? 0;
$productsCount     = $productsCount ?? 0;
$discountsCount    = $discountsCount ?? 0;
$departmentsCount  = $departmentsCount ?? 0;
$osTemplatesCount  = $osTemplatesCount ?? 0;
$newsCount         = $newsCount ?? 0;
$settings          = $settings ?? [];
?>

<div class="max-w-7xl mx-auto w-full space-y-6">

<?php if (empty($activeTab)): ?>
  <!-- ========================================================================= -->
  <!-- 1. CONFIGURATION HUB (GRID OF CARDS - کارت‌های مرکز پیکربندی)            -->
  <!-- ========================================================================= -->

  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <a href="/<?= $adminSlug ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به پیشخوان ادمین</span>
    </a>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          مرکز جامع پیکربندی زیرساخت و سیستم (Configuration Hub)
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          مدیریت یکپارچه تنظیمات کلی، محصولات، سرورها و نودهای ماژول، قیمت‌گذاری و اتوماسیون
        </p>
      </div>

      <div class="flex items-center gap-2">
        <span class="px-3 py-1 vn-badge text-[11px] font-bold bg-[var(--accent-vivid)]/10 text-[var(--accent-vivid)] border border-[var(--accent-vivid)]/20">
          RevenueX v2.6 Ready
        </span>
      </div>
    </div>
  </div>

  <!-- Cards Grid -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 pt-2">

    <!-- Card 1: تنظیمات عمومی -->
    <a href="/<?= $adminSlug ?>/config?tab=general" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-sky-500/10 text-sky-600 border border-sky-500/20">هسته و برندینگ</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">تنظیمات عمومی سامانه</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            پیکربندی عنوان پلتفرم، ایمیل و شماره تماس پشتیبانی فنی، و آدرس اتصال امن به هسته متمرکز Venux Core
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>ورود به تنظیمات عمومی</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

    <!-- Card 2: محصولات و گروه‌ها -->
    <a href="/<?= $adminSlug ?>/products" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-indigo-500/10 text-indigo-600 border border-indigo-500/20"><?= $productsCount ?> محصول</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">محصولات و پکیج‌ها</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            تعریف و مدیریت پلن‌های ابری VPS، گیم‌سرورها، گروه‌بندی محصولات و تخصیص مستقیم به نودهای زیرساخت
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>مدیریت محصولات و گروه‌ها</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

    <!-- Card 3: سرورها و نودهای ماژول -->
    <a href="/<?= $adminSlug ?>/servers" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20"><?= $serversCount ?> سرور</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">سرورها و نودهای ماژول</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            اتصال کنترل‌پنل‌های زیرساخت و آزمون زندهٔ اتصال سرورها
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>مدیریت سرورها و ماژول‌ها</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

    <!-- Card 4: تمپلیت‌های نرخ منابع سخت‌افزاری و قیمت‌گذاری -->
    <a href="/<?= $adminSlug ?>/rates" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">الگوهای نرخ منابع</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">تمپلیت‌های نرخ منابع و نرخ روز</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            تعریف الگوهای نرخ هر هسته پردازنده (CPU)، حافظه رم و دیسک با سوئیچ پلن رایگان و نام دلخواه، و فرمول لحظه‌ای منابع
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>مدیریت تمپلیت‌ها و نرخ روز</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

    <!-- Card 5: کوپن‌های تخفیف -->
    <a href="/<?= $adminSlug ?>/discounts" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20"><?= $discountsCount ?> کد فعال</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">کوپن‌های تخفیف</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            ساخت و حذف کدهای تخفیف، تخصیص به سرویس‌ها یا محصولات مشخص، اعمال سقف تخفیف و شرط سفارش اول
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>مدیریت کوپن‌های تخفیف</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

    <!-- Card 6: قوانین اتوماسیون (Cron) -->
    <a href="/<?= $adminSlug ?>/config?tab=automation" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-purple-500/10 text-purple-600 border border-purple-500/20">Billing Runner</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">قوانین اتوماسیون (Cron)</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            تعیین مواعد خودکار تعلیق (Suspend) و آزادسازی (Terminate) سرویس‌های معوق، و دستور کران‌جاب سیستمی
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>تنظیم قوانین اتوماسیون</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

    <!-- Card 7: دپارتمان‌های تیکتینگ -->
    <a href="/<?= $adminSlug ?>/departments" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-teal-500/10 text-teal-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-teal-500/10 text-teal-600 border border-teal-500/20"><?= $departmentsCount ?> دپارتمان</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">دپارتمان‌های تیکتینگ</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            تعریف و ویرایش واحدهای پشتیبانی (فنی، مالی، فروش، ابری و...) و ترتیب نمایش آن‌ها هنگام ثبت تیکت
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>مدیریت دپارتمان‌ها</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

    <!-- Card 8: سیستم‌عامل‌ها و تمپلیت‌ها -->
    <a href="/<?= $adminSlug ?>/os-templates" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-cyan-500/10 text-cyan-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-cyan-500/10 text-cyan-600 border border-cyan-500/20"><?= $osTemplatesCount ?> سیستم‌عامل</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">سیستم‌عامل‌ها و تمپلیت‌ها</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            افزودن و فعال‌سازی توزیع‌های لینوکس و ویندوز سرور برای نمایش و انتخاب کاربر در فرآیند سفارش سرور مجازی
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>مدیریت سیستم‌عامل‌ها</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

    <!-- Card 9: اخبار و اطلاعیه‌های سامانه -->
    <a href="/<?= $adminSlug ?>/news" class="group p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between block cursor-pointer">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 group-hover:scale-110 flex items-center justify-center transition-transform">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
          </div>
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20"><?= $newsCount ?> خبر</span>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">اخبار و اطلاعیه‌های سامانه</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
            انتشار گزارش‌های ارتقای سخت‌افزاری، اعلام تخفیف‌ها و هشدارهای نگهداری شبکه با قابلیت سنجاق و دسته‌بندی
          </p>
        </div>
      </div>
      <div class="pt-4 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs font-bold text-[var(--accent-vivid)] mt-4">
        <span>مدیریت اخبار و اطلاعیه‌ها</span>
        <span class="transform group-hover:-translate-x-1 transition-transform">&larr;</span>
      </div>
    </a>

  </div>

<?php elseif ($activeTab === 'general'): ?>
  <!-- ========================================================================= -->
  <!-- 2. DEDICATED GENERAL SETTINGS VIEW                                        -->
  <!-- ========================================================================= -->

  <div class="space-y-2">
    <a href="/<?= $adminSlug ?>/config" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به مرکز پیکربندی</span>
    </a>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          تنظیمات عمومی سامانه و پل ارتباطی Venux Core
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          پیکربندی هویت سامانه، راه‌های ارتباطی با کاربران و مشخصات اتصال امن به هسته متمرکز
        </p>
      </div>
    </div>
  </div>

  <div id="sso-key" class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <form action="/<?= $adminSlug ?>/config/sso-key" method="POST" class="space-y-3">
      <?= \VnServer\Core\Csrf::field() ?>
      <label class="font-bold block" for="sso-service-key">کلید ورود یکپارچهٔ Core</label>
      <p class="text-xs"><?= VENUX_API_SECRET !== '' ? 'کلید تنظیم شده است.' : 'کلید تنظیم نشده است.' ?>
        برای بررسی کلید فعلی، این فیلد را خالی بگذارید.</p>
      <input id="sso-service-key" type="password" dir="ltr" name="sso_key" autocomplete="new-password"
        pattern="[0-9a-f]{64}" maxlength="64" placeholder="کلید سرویس vnserver"
        class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
      <button type="submit" class="px-5 py-2 rounded-xl bg-[var(--accent-vivid)] text-white text-sm font-bold">بررسی اتصال و ذخیره</button>
    </form>
  </div>

  <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <form action="/<?= $adminSlug ?>/config/save" method="POST" class="space-y-6">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="redirect_tab" value="general">
      <?php if (!empty($holds)): ?>
        <div class="text-sm space-y-2" role="alert">
          <strong>پرداخت‌های قدیمی نیازمند تطبیق دستی با CORE</strong>
          <p>تا زمان بررسی رسیدها، این عملیات خودکار تکرار نمی‌شوند.</p>
          <?php foreach ($holds as $hold): ?>
            <span><?= htmlspecialchars($hold['kind']) ?> #<?= (int)$hold['id'] ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($receipts)): ?>
        <details class="text-xs overflow-x-auto">
          <summary class="cursor-pointer">آخرین رسیدهای تأییدشدهٔ کیف پول</summary>
          <table class="w-full text-right">
            <thead><tr><th>رسید</th><th>کاربر</th><th>نوع</th><th>ریال</th><th>زمان ثبت</th></tr></thead>
            <tbody>
            <?php foreach ($receipts as $receipt): ?>
              <tr><td><?= (int)$receipt['transaction_id'] ?></td><td><?= (int)$receipt['user_id'] ?></td>
                <td><?= $receipt['direction'] === 'deposit' ? 'واریز' : 'برداشت' ?></td>
                <td><?= number_format($receipt['amount_irr']) ?></td><td dir="ltr"><?= htmlspecialchars($receipt['recorded_at']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </details>
      <?php endif; ?>
      <div class="space-y-2 text-xs">
        <label class="font-bold block" for="system-key">کلید سیستمی مالی CORE (System API Key)</label>
        <input id="system-key" type="password" dir="ltr" name="system_api_key" autocomplete="new-password"
          pattern="vns_[0-9a-f]{64}" maxlength="68" placeholder="vns_…"
          class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
        <p><?= \VnServer\Core\SystemKey::read() !== '' ? 'کلید ثبت شده است.' : 'کلید تنظیم نشده است.' ?>
          برای حفظ کلید فعلی این قسمت را خالی بگذارید. کلید جدید باید متعلق به همان سرویس ونوکس سرور باشد.</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
        <div class="space-y-2">
          <label class="font-bold text-[var(--text-primary)] block">عنوان اصلی سامانه (Site Title):</label>
          <input type="text" name="settings[site_title]" value="<?= htmlspecialchars($settings['site_title'] ?? 'ونوکس سرور | پلتفرم ابری هوشمند') ?>" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:outline-none focus:border-[var(--accent-vivid)]" required>
          <span class="text-[10px] text-[var(--text-muted)] block">عنوان در تب مرورگر و سربرگ ایمیل‌ها و فاکتورها نمایش داده می‌شود.</span>
        </div>

        <div class="space-y-2">
          <label class="font-bold text-[var(--text-primary)] block">شماره تلفن پشتیبانی فنی:</label>
          <input type="text" name="settings[support_phone]" value="<?= htmlspecialchars($settings['support_phone'] ?? '021-91000000') ?>" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:outline-none focus:border-[var(--accent-vivid)] font-mono" dir="ltr">
          <span class="text-[10px] text-[var(--text-muted)] block">شماره تماس اضطراری در فوتر سایت و فاکتورها.</span>
        </div>

        <div class="space-y-2">
          <label class="font-bold text-[var(--text-primary)] block">ایمیل رسمی پشتیبانی:</label>
          <input type="email" name="settings[support_email]" value="<?= htmlspecialchars($settings['support_email'] ?? 'support@venuxserver.com') ?>" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:outline-none focus:border-[var(--accent-vivid)] font-mono" dir="ltr">
          <span class="text-[10px] text-[var(--text-muted)] block">آدرس ارسال اعلان‌های فنی و مکاتبات مشتریان.</span>
        </div>

        <div class="space-y-2">
          <label class="font-bold text-[var(--text-primary)] block">آدرس هسته متمرکز ونوکس (Core Bridge URL):</label>
          <input type="text" readonly value="<?= defined('VENUX_CORE_URL') ? VENUX_CORE_URL : 'https://core.venuxserver.com' ?>" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-purple-600 text-xs font-mono select-all" dir="ltr">
          <span class="text-[10px] text-[var(--text-muted)] block">آدرس API جهت احراز هویت متمرکز، شارژ کیف پول و ارسال پیامک.</span>
        </div>
      </div>

      <div class="space-y-2 text-xs">
        <label for="enamad-url" class="font-bold block">لینک تأیید اینماد فوتر</label>
        <input id="enamad-url" type="url" name="settings[enamad_url]" value="<?= htmlspecialchars($settings['enamad_url'] ?? \VnServer\Core\PublicSite::DEFAULT_ENAMAD_URL, ENT_QUOTES, 'UTF-8') ?>" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]" dir="ltr">
        <p class="text-[var(--text-secondary)]">لینک HTTPS از enamad.ir. برای پنهان کردن نشان، این فیلد را خالی بگذارید.</p>
      </div>

      <div class="space-y-2 text-xs">
        <label for="renewal-invoice-days" class="font-bold block">صدور فاکتور تمدید چند روز پیش از سررسید</label>
        <?php
        $renewalKey = \VnServer\Core\BillingDates::RENEWAL_DAYS_KEY;
        $renewalDays = \VnServer\Core\BillingDates::parseRenewalDays($settings[$renewalKey] ?? null)
            ?? \VnServer\Core\BillingDates::DEFAULT_RENEWAL_DAYS;
        ?>
        <input id="renewal-invoice-days" name="settings[<?= $renewalKey ?>]" type="number" dir="ltr"
          min="0" max="<?= \VnServer\Core\BillingDates::MAX_RENEWAL_DAYS ?>" step="1" required value="<?= $renewalDays ?>"
          class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
        <p class="text-[var(--text-secondary)]">با عدد صفر، فاکتور در روز سررسید صادر می‌شود.</p>
      </div>

      <div class="space-y-2 text-xs">
        <label for="ticket-reply-sms" class="font-bold block">پیامک اطلاع‌رسانی پاسخ تیکت</label>
        <?php $ticketReplySms = (string)($settings['ticket_reply_sms'] ?? '1') === '1'; ?>
        <select id="ticket-reply-sms" name="settings[ticket_reply_sms]" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)]">
          <option value="1" <?= $ticketReplySms ? 'selected' : '' ?>>روشن</option>
          <option value="0" <?= !$ticketReplySms ? 'selected' : '' ?>>خاموش</option>
        </select>
        <p class="text-[var(--text-secondary)]">وقتی روشن باشد، با ثبت پاسخ کارشناس برای مشتری پیامک اطلاع‌رسانی ارسال می‌شود.</p>
      </div>

      <div class="flex items-center justify-between pt-6 border-t border-[var(--border-subtle)]">
        <a href="/<?= $adminSlug ?>/config" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors">
          انصراف و بازگشت
        </a>
        <button type="submit" class="px-6 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
          <span>ذخیره تنظیمات عمومی</span>
        </button>
      </div>
    </form>
  </div>

  <section id="landing-groups" class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 class="text-lg font-black">محصولات صفحات فرود</h2>
        <p class="text-xs text-[var(--text-secondary)] mt-1">برای هر آدرس، گروهی را انتخاب کنید تا کارت‌های محصولات آن به‌روز بمانند.</p>
      </div>
      <a class="text-sm text-[var(--accent-vivid)]" href="/sitemap.xml">نقشهٔ سایت XML</a>
    </div>
    <?php
    $landingGroups = \VnServer\Core\LandingOffers::decode($settings[\VnServer\Core\LandingOffers::SETTING_KEY] ?? null);
    $savedGroupIds = array_map('intval', array_column($groups, 'id'));
    ?>
    <form method="post" action="/<?= $adminSlug ?>/config/save" class="space-y-4">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="redirect_tab" value="general">
      <div class="divide-y divide-[var(--border-subtle)] rounded-2xl border border-[var(--border-subtle)]">
        <?php foreach (\VnServer\Core\PublicSite::paths() as $index => $path):
            $groupId = $landingGroups[$path] ?? null;
            $url = VNSERVER_BASE_URL . $path;
        ?>
          <div class="grid grid-cols-1 sm:grid-cols-2 sm:items-center gap-2 px-4 py-3">
            <a class="min-w-0 text-sm text-[var(--accent-vivid)] hover:underline break-all" href="<?= htmlspecialchars($url) ?>"><bdi dir="ltr"><?= htmlspecialchars($url) ?></bdi></a>
            <select id="landing-group-<?= $index ?>" name="landing_groups[<?= htmlspecialchars($path) ?>]" aria-label="گروه محصولات <?= htmlspecialchars($path) ?>"
                    class="w-full min-w-0 py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-sm">
              <option value="">نمایش محتوای فعلی صفحه</option>
              <?php if ($groupId && !in_array($groupId, $savedGroupIds, true)): ?>
                <option value="" selected>گروه حذف شده است · گروه دیگری انتخاب کنید</option>
              <?php endif; ?>
              <?php foreach ($groups as $group): ?>
                <option value="<?= (int)$group['id'] ?>" <?= $groupId === (int)$group['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($group['name']) ?><?= empty($group['is_active']) ? ' · غیرفعال' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="px-5 py-2 rounded-xl bg-[var(--accent-vivid)] text-white text-sm font-bold">ذخیرهٔ گروه‌های صفحات فرود</button>
    </form>
  </section>

<?php elseif ($activeTab === 'automation'): ?>
  <!-- ========================================================================= -->
  <!-- 3. DEDICATED AUTOMATION / CRON VIEW                                       -->
  <!-- ========================================================================= -->

  <div class="space-y-2">
    <a href="/<?= $adminSlug ?>/config" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به مرکز پیکربندی</span>
    </a>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          قوانین اتوماسیون تمدید، ساسپند و ترمینیت سرویس‌ها
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          تعیین زمان‌بندی معلق‌سازی ماشین‌های مجازی، آزادسازی منابع و تنظیم جاب Billing Runner
        </p>
      </div>
    </div>
  </div>

  <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <form action="/<?= $adminSlug ?>/config/save" method="POST" class="space-y-6">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="redirect_tab" value="automation">

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
        <div class="space-y-2">
          <label class="font-bold text-[var(--text-primary)] block">مهلت ساسپند سرویس (چند روز پس از سررسید):</label>
          <input type="number" name="settings[auto_suspend_days_after_due]" value="<?= (int)($settings['auto_suspend_days_after_due'] ?? 2) ?>" min="0" max="30" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono focus:outline-none focus:border-[var(--accent-vivid)]" required>
          <span class="text-[10px] text-[var(--text-muted)] block">در صورت عدم تمدید فاکتور، سرور به شکل خودکار خاموش و معلق می‌گردد.</span>
        </div>

        <div class="space-y-2">
          <label class="font-bold text-[var(--text-primary)] block">مهلت پاکسازی کامل و دائم سرور (Terminate):</label>
          <input type="number" name="settings[auto_terminate_days_after_due]" value="<?= (int)($settings['auto_terminate_days_after_due'] ?? 7) ?>" min="1" max="90" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono focus:outline-none focus:border-[var(--accent-vivid)]" required>
          <span class="text-[10px] text-[var(--text-muted)] block">پس از این مدت، ماشین مجازی از روی سرور فیزیکی حذف و منابع بازیافت می‌شوند.</span>
        </div>
      </div>

      <div class="space-y-2 pt-2 text-xs">
        <label class="font-bold text-[var(--text-primary)] block">فرمان کران‌جاب سیستمی cPanel / Linux Crontab:</label>
        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-center justify-between">
          <code class="text-xs font-mono text-emerald-600 select-all" dir="ltr">* * * * * php <?= dirname(dirname(__DIR__)) ?>/cron/billing_runner.php >/dev/null 2>&1</code>
          <span class="text-[10px] text-[var(--text-muted)] font-bold">هر دقیقه ۱ بار</span>
        </div>
        <span class="text-[10px] text-[var(--text-muted)] block">این جاب وظیفه ارسال هشدارهای تمدید، اجرای ساسپند و همگام‌سازی وضعیت سرورها را برعهده دارد.</span>
      </div>

      <div class="flex items-center justify-between pt-6 border-t border-[var(--border-subtle)]">
        <a href="/<?= $adminSlug ?>/config" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors">
          انصراف و بازگشت
        </a>
        <button type="submit" class="px-6 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
          <span>ذخیره قوانین اتوماسیون</span>
        </button>
      </div>
    </form>
  </div>

<?php endif; ?>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
