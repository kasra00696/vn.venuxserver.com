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
  
  <link rel="stylesheet" href="/assets/css/client-layout.css">
  <script src="/assets/scroll-navigation.js?v=20261211" defer></script>
  <link rel="stylesheet" href="/assets/ui-type.css?v=1">
  <link rel="stylesheet" href="/assets/venux-controls.css?v=1">
  <link rel="stylesheet" href="/assets/panel-type-radius.css?v=4">
</head>
<body id="client-top" class="vn-panel min-h-screen bg-[var(--bg-base)] text-[var(--text-primary)] antialiased select-none flex w-full relative">

  <?php require __DIR__ . '/mobile-navigation.php'; ?>
  <?php require __DIR__ . '/desktop-navigation.php'; ?>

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
