<?php
if (!defined('VNSERVER_EXEC')) {
    define('VNSERVER_EXEC', true);
}
$adminSlug = 'admin';
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/' . $adminSlug, PHP_URL_PATH);
$pageTitle = $pageTitle ?? 'پنل مدیریت مرکزی vnserver | ونوکس سرور';

// استخراج تعداد تیکت‌های باز جهت نمایش در نشانگر منو
$dbInstance = \VnServer\Core\Database::getInstance();
$openTicketsBadge = 0;
$staffAccount = \VnServer\Core\StaffAccess::account();
$staffUsername = $staffAccount['username'] ?? 'مدیر';
$isFullAdmin = ($staffAccount['role'] ?? '') === 'full';
try {
    [$ticketScope, $ticketParams] = \VnServer\Core\StaffAccess::ticketScope($staffAccount, 'department');
    $openTicketsBadge = (int)$dbInstance->fetchColumn("SELECT COUNT(*) FROM `vn_tickets` WHERE `status` IN ('open', 'customer_reply') AND $ticketScope", $ticketParams);
} catch (\Throwable $t) {}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <style>
    html { color-scheme: light; background-color: #EFE7DB; }
    html[data-theme="navy"] { color-scheme: dark; background-color: #070B16; }
  </style>
  <script>
    (() => {
      let saved;
      try { saved = localStorage.getItem('venux_theme'); } catch {}
      const dark = saved === 'navy' || (saved !== 'cream' && window.matchMedia('(prefers-color-scheme: dark)').matches);
      document.documentElement.dataset.theme = dark ? 'navy' : 'cream';
    })();
  </script>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  
  <!-- Favicon با لوگوی رسمی ۳ بعدی ونوکس -->
  <link rel="icon" type="image/png" href="/assets/images/logo.png">
  <link rel="apple-touch-icon" href="/assets/images/logo.png">

  <link rel="stylesheet" href="/assets/fonts/vazirmatn.css">
  <link rel="stylesheet" href="/assets/tailwind.css">
  <?php if (!empty($needsChart)): ?>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <?php endif; ?>
  <style>
    
    * {
      transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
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
  <link rel="stylesheet" href="/assets/panel-forms.css?v=2">
  <link rel="stylesheet" href="/assets/ui-type.css?v=1">
  <link rel="stylesheet" href="/assets/venux-controls.css?v=1">
  <link rel="stylesheet" href="/assets/panel-type-radius.css?v=4">
  <?php if (!empty($serviceWorkspace)): ?><link rel="stylesheet" href="/assets/admin-services.css?v=1"><?php endif; ?>
</head>
<body class="vn-panel min-h-screen bg-[var(--bg-base)] text-[var(--text-primary)] antialiased select-none flex w-full relative overflow-x-hidden">

  <!-- ========================================================================= -->
  <!-- 1. MOBILE BACKDROP & OFFCANVAS ADMIN DRAWER                                -->
  <!-- ========================================================================= -->
  <div id="drawerBackdrop" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden transition-opacity opacity-0"></div>

  <aside id="sideDrawer" inert class="fixed top-0 right-0 h-full w-72 max-w-[85vw] bg-[var(--bg-card)] border-l border-[var(--border-subtle)] z-50 transform translate-x-full transition-transform duration-300 ease-out p-5 flex flex-col justify-between shadow-2xl overflow-y-auto">
    <div class="space-y-5">
      
      <!-- Brand & Close -->
      <div class="flex items-center justify-between pb-4 border-b border-[var(--border-subtle)]">
        <div class="flex items-center gap-2.5">
          <img src="/assets/images/logo.png" alt="RevenueX Core" class="w-8 h-8 rounded-xl object-cover shadow-sm ring-1 ring-[var(--border-subtle)] shrink-0">
          <div>
            <span class="font-bold text-sm block text-[var(--text-primary)]">RevenueX Core</span>
            <span class="text-[10px] text-[var(--text-muted)] font-mono">Venux Core v2.6</span>
          </div>
        </div>
        <button data-drawer-close aria-label="بستن منو" class="w-8 h-8 rounded-xl border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-primary)] cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
      </div>

      <!-- Navigation Links -->
      <?php require __DIR__ . '/navigation.php'; ?>



    </div>

    <!-- Admin User Badge -->
    <div class="staff-account flex items-center justify-between mt-4">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 shrink-0 rounded-xl bg-slate-900 text-white font-bold flex items-center justify-center text-xs">
          VX
        </div>
        <div>
          <span class="staff-account-name text-xs font-bold block text-[var(--text-primary)]" dir="auto"><?= htmlspecialchars($staffUsername) ?></span>
          <span class="staff-account-role vn-badge"><?= $isFullAdmin ? 'مدیر کل' : 'مدیر پشتیبانی' ?></span>
        </div>
      </div>
      <form method="post" action="/admin/logout"><?= \VnServer\Core\Csrf::field() ?><button type="submit" title="خروج از پنل مدیریت" class="w-7 h-7 rounded-lg border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-muted)] hover:text-rose-500 transition-colors">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"></path></svg>
      </button></form>
    </div>
  </aside>

  <!-- ========================================================================= -->
  <!-- 2. DESKTOP PERMANENT REVENUEX ADMIN SIDEBAR (w-64)                         -->
  <!-- ========================================================================= -->
  <aside class="hidden lg:flex flex-col justify-between w-64 shrink-0 h-screen sticky top-0 border-l border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 select-none overflow-y-auto z-30">
    <div class="space-y-5">
      
      <!-- Brand Logo -->
      <div class="flex items-center gap-3 pb-4 border-b border-[var(--border-subtle)]">
        <a href="/<?= $adminSlug ?>" class="flex items-center gap-3">
          <img src="/assets/images/logo.png" alt="RevenueX Core" class="w-9 h-9 rounded-2xl object-cover shadow-sm ring-1 ring-[var(--border-subtle)] shrink-0">
          <div>
            <div class="flex items-center gap-1.5">
              <span class="font-extrabold text-sm block leading-tight text-[var(--text-primary)]">RevenueX Core</span>
              <span class="w-2 h-2 rounded-full bg-[var(--status-live)] animate-pulse" title="سیستم پایدار است"></span>
            </div>
            <span class="text-[10px] text-[var(--text-muted)] font-mono">Venux Core v2.6</span>
          </div>
        </a>
      </div>

      <!-- Navigation Links -->
      <div>
        <span class="text-[10px] font-bold text-[var(--text-muted)] tracking-wider block px-3 mb-2">منوی اصلی مدیریت</span>
        <?php require __DIR__ . '/navigation.php'; ?>
      </div>



    </div>

    <!-- Admin Profile Pill -->
    <div class="staff-account flex items-center justify-between">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 shrink-0 rounded-xl bg-slate-900 text-white font-bold flex items-center justify-center text-xs">
          VX
        </div>
        <div>
          <span class="staff-account-name text-xs font-bold block text-[var(--text-primary)]" dir="auto"><?= htmlspecialchars($staffUsername) ?></span>
          <span class="staff-account-role vn-badge"><?= $isFullAdmin ? 'مدیر کل' : 'مدیر پشتیبانی' ?></span>
        </div>
      </div>
      <form method="post" action="/admin/logout"><?= \VnServer\Core\Csrf::field() ?><button type="submit" title="خروج از پنل مدیریت" class="w-7 h-7 rounded-lg border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-muted)] hover:text-rose-500 transition-colors">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"></path></svg>
      </button></form>
    </div>
  </aside>

  <!-- ========================================================================= -->
  <!-- 3. MAIN ADMIN WORKSPACE (REVENUEX PERFORMANCE OVERVIEW)                   -->
  <!-- ========================================================================= -->
  <div class="flex-1 flex flex-col min-w-0 w-full">
    
    <!-- Top Action & Search Bar -->
    <header class="sticky top-0 z-20 border-b border-[var(--border-subtle)] bg-[var(--bg-card)] apple-glass px-4 sm:px-8 py-3.5 flex items-center justify-between gap-4 w-full">
      
      <!-- Right: Mobile Drawer Toggle -->
      <div class="flex items-center gap-3">
        <button data-drawer-toggle aria-expanded="false" aria-controls="sideDrawer" class="lg:hidden w-10 h-10 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-center text-[var(--text-primary)] shrink-0 shadow-sm cursor-pointer" aria-label="منوی ادمین">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
      </div>

      <!-- Left: Action Controls + Single-Icon Theme Switcher -->
      <div class="flex items-center gap-2 sm:gap-3 shrink-0">
        
        <button onclick="location.reload()" class="px-3 sm:px-4 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-xs font-semibold text-[var(--text-secondary)] hover:text-[var(--text-primary)] hidden sm:flex items-center gap-1.5 cursor-pointer">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
          <span>بروزرسانی</span>
        </button>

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

    <!-- Admin Main Content Area -->
    <main class="flex-1 w-full px-4 sm:px-8 py-6">
