<?php
if (!defined('VNSERVER_EXEC')) {
    define('VNSERVER_EXEC', true);
}

$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/client', PHP_URL_PATH);
$currentGroupParam = trim($_GET['group'] ?? '');
$pageTitle = $pageTitle ?? 'پرتال کاربری ونوکس سرور | Venux Client Suite';
$currentUser = $currentUser ?? $_SESSION['venux_user'] ?? [];
$sidebarUserId = (int)($_SESSION['venux_user']['id'] ?? 0);
$sidebarAccount = $_SESSION['venux_user'] ?? [];
$profileName = null;
if ($sidebarUserId > 0) {
    try {
        $profileName = \VnServer\Core\Database::getInstance()->fetchColumn(
            'SELECT display_name FROM vn_users WHERE id = ?', [$sidebarUserId]
        );
    } catch (\Throwable $t) {}
}
$displayName = 'مشتری گرامی';
foreach ([$profileName, $currentUser['display_name'] ?? null, $sidebarAccount['display_name'] ?? null,
          $currentUser['username'] ?? null, $sidebarAccount['username'] ?? null] as $name) {
    if (is_string($name) && trim($name) !== '') {
        $displayName = trim($name);
        break;
    }
}
$verification = $sidebarAccount['is_verified'] ?? null;
$isVerified = in_array($verification, [true, 1, '1'], true);
$verificationLabel = $verification === null ? 'وضعیت تأیید نامشخص' : ($isVerified ? 'حساب تأیید شده' : 'حساب تأیید نشده');
$balanceToman = (int)(($currentUser['balance_irr'] ?? 0) / 10);

// استخراج داینامیک دسته‌بندی‌های محصولات جهت منوی تودرتوی سایدبار
$sidebarProductGroups = [];
$userServicesCount = null;
$userOpenTicketsCount = 0;
try {
    $dbInstance = \VnServer\Core\Database::getInstance();
    $sidebarProductGroups = $dbInstance->fetchAll("
        SELECT id, name, slug, allow_custom_specs 
        FROM `vn_product_groups` 
        WHERE `is_active` = 1 
        ORDER BY `sort_order` ASC, `id` ASC
    ");
} catch (\Throwable $t) {}

if ($sidebarUserId > 0) {
    try {
        $userServicesCount = (int)\VnServer\Core\Database::getInstance()->fetchColumn(
            "SELECT COUNT(*) FROM `vn_services` WHERE `user_id` = ? AND `status` = 'active'",
            [$sidebarUserId]
        );
    } catch (\Throwable $t) {
        error_log('Client sidebar: active service count unavailable');
    }
    try {
        $userOpenTicketsCount = (int)\VnServer\Core\Database::getInstance()->fetchColumn(
            "SELECT COUNT(*) FROM `vn_tickets` WHERE `user_id` = ? AND `status` != 'closed'",
            [$sidebarUserId]
        );
    } catch (\Throwable $t) {}
}

// وضعیت بخش‌های فعال ناوبری
$isServicesSectionActive = (strpos($currentUri, '/client/services') === 0 || strpos($currentUri, '/client/store') === 0);
$isStoreActive = (strpos($currentUri, '/client/store') === 0);
$isMyServicesActive = (strpos($currentUri, '/client/services') === 0);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <style>
    html { color-scheme: light; background-color: #EFE7DB; }
    html[data-theme="navy"] { color-scheme: dark; background-color: #070B16; }
  </style>
  <?php require dirname(__DIR__, 2) . '/layout/theme-init.php'; ?>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  
  <!-- Favicon با لوگوی رسمی سه بعدی ونوکس -->
  <link rel="icon" type="image/png" href="/assets/images/logo.png">
  <link rel="apple-touch-icon" href="/assets/images/logo.png">

  <link rel="stylesheet" href="/assets/fonts/vazirmatn.css">
  <link rel="stylesheet" href="/assets/tailwind.css">
  
  <style>
    * {
      transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
    }

    [data-theme="cream"] {
      --bg-base: #EFE7DB;
      --bg-surface: #F8F3EA;
      --bg-card: #FAF6EF;
      --border-subtle: #DECDBE;
      --border-hover: #2563EB;
      
      --text-primary: #0F172A;
      --text-secondary: #475569;
      --text-muted: #7C7164;
      
      --accent-vivid: #2563EB;
      --accent-vivid-soft: rgba(37, 99, 235, 0.08);
      --accent-primary: #0F172A;
      --accent-hover: #1E293B;

      --status-live: #059669;

      --gold-gradient: linear-gradient(135deg, #FDE68A 0%, #F59E0B 100%);
      --gold-text: #78350F;
    }

    [data-theme="navy"] {
      --bg-base: #070B16;
      --bg-surface: #0E1726;
      --bg-card: #0F1B2E;
      --border-subtle: rgba(255, 255, 255, 0.08);
      --border-hover: rgba(56, 189, 248, 0.35);
      
      --text-primary: #F8FAFC;
      --text-secondary: #94A3B8;
      --text-muted: #64748B;
      
      --accent-vivid: #06B6D4;
      --accent-vivid-soft: rgba(6, 182, 212, 0.15);
      --accent-primary: #0284C7;
      --accent-hover: #0369A1;

      --status-live: #10B981;

      --gold-gradient: linear-gradient(135deg, #1E293B 0%, #0F172A 100%);
      --gold-text: #F8FAFC;
    }

    .apple-glass {
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
    }

    .card {
      background: var(--bg-card);
      border: 1px solid var(--border-subtle);
      border-radius: 1.5rem;
      padding: 1.5rem;
    }
    .form-control {
      background: var(--bg-surface);
      border: 1px solid var(--border-subtle);
      border-radius: 0.75rem;
      padding: 0.5rem 0.75rem;
      color: var(--text-primary);
      font-size: 0.75rem;
      outline: none;
    }
    .form-control:focus {
      border-color: var(--accent-vivid);
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.375rem;
      font-weight: 700;
      border-radius: 1rem;
      padding: 0.5rem 1rem;
      font-size: 0.75rem;
      cursor: pointer;
      transition: all 0.2s;
    }
    .btn-primary {
      background: var(--accent-vivid);
      color: #fff;
      border: none;
    }
    .btn-outline {
      background: var(--bg-surface);
      border: 1px solid var(--border-subtle);
      color: var(--text-primary);
    }
    .btn-sm {
      padding: 0.35rem 0.75rem;
      font-size: 0.75rem;
      border-radius: 0.75rem;
    }
    .badge {
      display: inline-block;
      padding: 0.125rem 0.625rem;
      border-radius: var(--ui-radius-badge);
      font-size: 0.6875rem;
      font-weight: 700;
    }
    .badge-active {
      background: rgba(16, 185, 129, 0.1);
      color: #059669;
      border: 1px solid rgba(16, 185, 129, 0.2);
    }
    .badge-pending {
      background: rgba(245, 158, 11, 0.1);
      color: #d97706;
      border: 1px solid rgba(245, 158, 11, 0.2);
    }
    .badge-error, .badge-suspended {
      background: rgba(239, 68, 68, 0.1);
      color: #dc2626;
      border: 1px solid rgba(239, 68, 68, 0.2);
    }
  </style>
  <style>
    #client-top { overflow-x: clip; }
    [data-scroll-nav] { transition: transform .24s ease; }
    [data-scroll-nav].vn-nav-away:not(:has(:focus-visible)) { transform: translateY(-102%); }
    .vn-client-top { position:fixed; z-index:40; inset-inline-end:18px; bottom:18px; display:grid; place-items:center; width:44px; height:44px; border-radius:14px; background:var(--bg-card); border:1px solid var(--border-subtle); color:var(--accent-vivid); }
    .vn-client-top[hidden] { display:none; }
    @media (prefers-reduced-motion: reduce) { [data-scroll-nav], #sideDrawer, #drawerBackdrop { transition:none; } }
  </style>
  <script src="/assets/scroll-navigation.js?v=20261211" defer></script>
  <link rel="stylesheet" href="/assets/ui-type.css?v=1">
  <link rel="stylesheet" href="/assets/venux-controls.css?v=1">
  <link rel="stylesheet" href="/assets/panel-type-radius.css?v=4">
</head>
<body id="client-top" class="vn-panel min-h-screen bg-[var(--bg-base)] text-[var(--text-primary)] antialiased select-none flex w-full relative">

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
        <nav class="space-y-1.5 text-xs font-semibold">
          
          <!-- نمای کلی (پیشخوان) -->
          <a href="/client" class="w-full flex items-center gap-3 px-3.5 py-3 rounded-2xl <?= ($currentUri === '/client' || $currentUri === '/client/') ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
            <span>نمای کلی</span>
          </a>

          <!-- منوی آکاردئونی «سرویس‌ها» شامل: سرویس‌های من + خرید سرویس‌های جدید (با دسته‌بندی‌ها) -->
          <div class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)]/40 overflow-hidden">
            <button aria-controls="desktop-services-menu" aria-expanded="<?= $isServicesSectionActive ? 'true' : 'false' ?>" data-accordion-chevron="desktop-services-chevron" type="button" class="w-full flex items-center justify-between px-3.5 py-3 <?= $isServicesSectionActive ? 'bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors cursor-pointer text-right">
              <div class="flex items-center gap-3">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
                <span class="text-xs font-bold">سرویس‌ها</span>
              </div>
              <div class="flex items-center gap-1.5">
                <?php if ($userServicesCount > 0): ?>
                  <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20"><?= $userServicesCount ?></span>
                <?php endif; ?>
                <svg id="desktop-services-chevron" class="w-3.5 h-3.5 transition-transform duration-200 <?= $isServicesSectionActive ? 'rotate-180' : '' ?>" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"></path></svg>
              </div>
            </button>

            <!-- محتوای درختی سرویس‌ها -->
            <div id="desktop-services-menu" class="p-2 space-y-1 bg-[var(--bg-card)] border-t border-[var(--border-subtle)] <?= $isServicesSectionActive ? '' : 'hidden' ?>">
              
              <!-- زیرمجموعه ۱: سرویس‌های من -->
              <a href="/client/services" class="flex items-center justify-between px-3 py-2.5 rounded-xl <?= $isMyServicesActive ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors text-xs">
                <div class="flex items-center gap-2">
                  <span class="w-1.5 h-1.5 rounded-full <?= $isMyServicesActive ? 'bg-white' : 'bg-emerald-500' ?>"></span>
                  <span>سرویس‌های من</span>
                </div>
                <?php if ($userServicesCount !== null): ?><span class="text-[10px] font-mono opacity-80"><?= $userServicesCount ?> فعال</span><?php endif; ?>
              </a>

              <!-- زیرمجموعه ۲: خرید سرورهای جدید -->
              <button aria-controls="desktop-categories-menu" aria-expanded="<?= $isStoreActive ? 'true' : 'false' ?>" data-accordion-chevron="desktop-categories-chevron" type="button" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl <?= $isStoreActive ? 'bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors text-xs cursor-pointer">
                <div class="flex items-center gap-2">
                  <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                  <span>خرید سرورهای جدید</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="text-[10px] font-mono opacity-80">فروشگاه</span>
                  <svg id="desktop-categories-chevron" class="w-3.5 h-3.5 transition-transform duration-200 <?= $isStoreActive ? 'rotate-180' : '' ?>" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7"></path></svg>
                </div>
              </button>

              <!-- زیرمجموعه‌های دسته‌بندی‌ها (Categories under خرید سرورهای جدید) -->
              <div id="desktop-categories-menu" class="pr-3 mr-2 border-r border-[var(--border-subtle)] space-y-1 pt-1 mt-1 <?= $isStoreActive ? '' : 'hidden' ?>">
                <span class="text-[9px] font-bold text-[var(--text-muted)] block pr-1">دسته‌بندی‌های سرور:</span>
                
                <a href="/client/store" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11px] <?= ($isStoreActive && empty($currentGroupParam)) ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors truncate">
                  <span>همه محصولات و خدمات</span>
                </a>

                <?php foreach ($sidebarProductGroups as $grp): ?>
                  <?php $isGrpActive = ($isStoreActive && ($currentGroupParam === $grp['slug'] || $currentGroupParam === (string)$grp['id'])); ?>
                  <a href="/client/store?group=<?= urlencode($grp['slug'] ?: $grp['id']) ?>" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11px] <?= $isGrpActive ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> transition-colors truncate" title="<?= htmlspecialchars($grp['name']) ?>">
                    <span class="truncate"><?= htmlspecialchars($grp['name']) ?></span>
                    <?php if (!empty($grp['allow_custom_specs'])): ?>
                      <span class="px-1 py-0.2 rounded text-[8px] font-bold <?= $isGrpActive ? 'bg-white/20 text-white' : 'bg-amber-500/15 text-amber-500' ?>">سفارشی</span>
                    <?php endif; ?>
                  </a>
                <?php endforeach; ?>

                <!-- لینک مستقیم به ساخت سرور سفارشی -->
                <a href="/client/store/custom" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11px] <?= strpos($currentUri, '/client/store/custom') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-amber-600 dark:text-amber-400 font-semibold' ?> transition-colors">
                  <span class="flex items-center gap-1.5">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    <span>طراحی سرور دلخواه</span>
                  </span>
                  <span class="text-[8px] font-bold px-1 py-0.2 rounded bg-amber-500/15 text-amber-500">سفارشی</span>
                </a>
              </div>

            </div>
          </div>

          <!-- پرداخت‌ها و صورتحساب‌ها -->
          <a href="/client/invoices" class="w-full flex items-center gap-3 px-3.5 py-3 rounded-2xl <?= strpos($currentUri, '/client/invoices') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>پرداخت‌ها و فاکتورها</span>
          </a>

          <!-- تیکت‌های من -->
          <a href="/client/tickets" class="w-full flex items-center justify-between px-3.5 py-3 rounded-2xl <?= strpos($currentUri, '/client/tickets') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <div class="flex items-center gap-3">
              <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
              <span>تیکت‌های من</span>
            </div>
            <?php if ($userOpenTicketsCount > 0): ?>
              <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-amber-500 text-white"><?= $userOpenTicketsCount ?></span>
            <?php endif; ?>
          </a>

          <!-- اخبار و اطلاعیه‌ها -->
          <a href="/client/news" class="w-full flex items-center gap-3 px-3.5 py-3 rounded-2xl <?= strpos($currentUri, '/client/news') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
            <span>اخبار و اطلاعیه‌ها</span>
          </a>

          <!-- مشخصات من (اطلاعات حساب و تغییر رمز) -->
          <a href="/client/profile" class="w-full flex items-center gap-3 px-3.5 py-3 rounded-2xl <?= strpos($currentUri, '/client/profile') === 0 ? 'bg-[var(--accent-vivid)] text-white font-bold shadow-sm' : 'hover:bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?> text-right transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            <span>مشخصات من</span>
          </a>

        </nav>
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

  <!-- ========================================================================= -->
  <!-- 3. MAIN WORKSPACE (محیط اصلی پرتال کاربری)                                 -->
  <!-- ========================================================================= -->
  <div class="flex-1 flex flex-col min-w-0 w-full">
    
    <!-- Dedicated Client Topbar (کاملاً مستقل و مدرن) -->
    <header data-scroll-nav data-scroll-drawer="#sideDrawer" class="sticky top-0 z-20 border-b border-[var(--border-subtle)] bg-[var(--bg-card)] apple-glass px-4 sm:px-8 py-3.5 flex items-center justify-between gap-4 w-full">
      
      <!-- Right: Mobile Drawer Toggle & Breadcrumb Title -->
      <div class="flex items-center gap-3">
        <button data-drawer-toggle aria-expanded="false" aria-controls="sideDrawer" class="lg:hidden w-10 h-10 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-center text-[var(--text-primary)] shrink-0 shadow-sm hover:scale-105 active:scale-95 transition-transform cursor-pointer" aria-label="منوی پرتال">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>

        <div class="flex items-center gap-2">
          <span class="text-xs sm:text-sm font-extrabold text-[var(--text-primary)]">
            <?= htmlspecialchars($pageTitle) ?>
          </span>
        </div>
      </div>

      <!-- Left: Store CTA, wallet balance and theme toggle -->
      <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
        
        <!-- Buy New Server CTA -->
        <a href="/client/store" class="px-3.5 sm:px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
          <span class="hidden sm:inline">سفارش سرور جدید</span>
          <span class="sm:hidden">خرید سرور</span>
        </a>

        <div class="client-balance hidden md:flex">
          <span class="client-balance-label">اعتبار</span>
          <span><bdi class="vn-amount"><?= number_format($balanceToman) ?></bdi> <span class="client-balance-unit">تومان</span></span>
        </div>

        <!-- THEME TOGGLE: فقط یک آیکون واحد SVG بدون متن -->
        <button onclick="toggleTheme()" id="themeToggleBtn" title="تغییر تم (کرمی لوکس / دارک سرمه‌ای)" class="w-10 h-10 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:scale-105 active:scale-95 flex items-center justify-center text-[var(--text-primary)] shadow-sm transition-transform cursor-pointer">
          <svg id="iconSun" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"></circle><path stroke-linecap="round" d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72l1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"></path></svg>
          <svg id="iconMoon" class="w-5 h-5 block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path></svg>
        </button>

      </div>

    </header>

    <!-- Flash Messages Container -->
    <div class="px-4 sm:px-8 pt-4 w-full">
      <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 text-xs font-semibold flex items-center justify-between mb-4">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
          </div>
          <button onclick="this.parentElement.remove()" class="text-xs cursor-pointer">&times;</button>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
      <?php endif; ?>

      <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-700 text-xs font-semibold flex items-center justify-between mb-4">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
          </div>
          <button onclick="this.parentElement.remove()" class="text-xs cursor-pointer">&times;</button>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
      <?php endif; ?>
    </div>

    <!-- Client Page Main Container -->
    <main class="flex-1 w-full px-4 sm:px-8 py-6">
