<?php
if (!defined('VNSERVER_EXEC')) {
    define('VNSERVER_EXEC', true);
}

$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/client', PHP_URL_PATH);
$currentGroupParam = $storeGroupSlug ?? (is_string($_GET['group'] ?? null) ? trim($_GET['group']) : '');
$pageTitle = $pageTitle ?? 'پرتال کاربری ونوکس سرور | Venux Client Suite';
$currentUser = $currentUser ?? $_SESSION['venux_user'] ?? [];
$sidebarUserId = (int)($_SESSION['venux_user']['id'] ?? 0);
$sidebarAccount = $_SESSION['venux_user'] ?? [];
$profileName = null;
$userServicesCount = null;
$userOpenTicketsCount = 0;
if ($sidebarUserId > 0) {
    try {
        $sidebarStats = \VnServer\Core\Database::getInstance()->fetchOne(
            "SELECT (SELECT display_name FROM vn_users WHERE id = ?) AS display_name,
                    (SELECT COUNT(*) FROM vn_services WHERE user_id = ? AND status = 'active') AS active_services,
                    (SELECT COUNT(*) FROM vn_tickets WHERE user_id = ? AND status != 'closed') AS open_tickets",
            [$sidebarUserId, $sidebarUserId, $sidebarUserId]
        );
        $profileName = $sidebarStats['display_name'];
        $userServicesCount = (int)$sidebarStats['active_services'];
        $userOpenTicketsCount = (int)$sidebarStats['open_tickets'];
    } catch (\Throwable $t) {
        error_log('Client sidebar: account summary unavailable');
    }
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
try {
    $dbInstance = \VnServer\Core\Database::getInstance();
    $sidebarProductGroups = $dbInstance->fetchAll("
        SELECT id, name, slug
        FROM `vn_product_groups` 
        WHERE `is_active` = 1 
        ORDER BY `sort_order` ASC, `id` ASC
    ");
} catch (\Throwable $t) {}

// وضعیت بخش‌های فعال ناوبری
$isServicesSectionActive = (strpos($currentUri, '/client/services') === 0 || strpos($currentUri, '/client/store') === 0);
$isStoreActive = (strpos($currentUri, '/client/store') === 0);
$isMyServicesActive = (strpos($currentUri, '/client/services') === 0);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <?php require dirname(__DIR__, 2) . '/layout/theme-init.php'; ?>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  
  <!-- Favicon با لوگوی رسمی سه بعدی ونوکس -->
  <link rel="icon" type="image/png" href="/assets/images/logo.png">
  <link rel="apple-touch-icon" href="/assets/images/logo.png">

  <link rel="preload" href="/assets/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/fonts/vazirmatn.css?v=1">
  <link rel="stylesheet" href="/assets/tailwind.css?v=1">
  <script src="/assets/js/panel-theme.js?v=20261217-theme" defer></script>
  <script src="/assets/panel-navigation.js?v=1" defer></script>
  
  <link rel="stylesheet" href="/assets/css/client-layout.css?v=20261220-1">
  <?php if (!empty($customStorePage)): ?><link rel="stylesheet" href="/assets/css/custom-order.css?v=20261220-1"><?php endif; ?>
  <?php if (!empty($billingPage)): ?><link rel="stylesheet" href="/assets/css/client-billing.css?v=20261220-1"><?php endif; ?>
  <script src="/assets/scroll-navigation.js?v=20261211" defer></script>
  <link rel="stylesheet" href="/assets/ui-type.css?v=1">
  <link rel="stylesheet" href="/assets/venux-controls.css?v=20261220-1">
  <link rel="stylesheet" href="/assets/panel-type-radius.css?v=4">
  <?php if (!empty($storePage)): ?><link rel="stylesheet" href="/assets/css/store.css?v=2"><?php endif; ?>
  <?php if (!empty($showTicketChat)): ?><link rel="stylesheet" href="/assets/ticket-chat.css"><?php endif; ?>
  <?php if (!empty($showServerAccess)): ?><link rel="stylesheet" href="/assets/css/server-access.css?v=20261221-1"><?php endif; ?>
  <?php if (isset($ticketTopbarTitle)): ?><link rel="stylesheet" href="/assets/css/client-tickets.css"><?php endif; ?>
</head>
<body id="client-top" class="vn-panel min-h-screen bg-[var(--bg-base)] text-[var(--text-primary)] antialiased select-none flex w-full relative">

  <?php require __DIR__ . '/mobile-navigation.php'; ?>
  <?php require __DIR__ . '/desktop-navigation.php'; ?>

  <!-- ========================================================================= -->
  <!-- 3. MAIN WORKSPACE (محیط اصلی پرتال کاربری)                                 -->
  <!-- ========================================================================= -->
  <div class="flex-1 flex flex-col min-w-0 w-full">
    
    <!-- Dedicated Client Topbar (کاملاً مستقل و مدرن) -->
    <header data-scroll-nav data-scroll-drawer="#sideDrawer" class="sticky top-0 z-20 border-b border-[var(--border-subtle)] bg-[var(--bg-card)] apple-glass px-4 sm:px-8 py-3.5 flex items-center justify-between gap-4 w-full<?= isset($ticketTopbarTitle) ? ' vn-ticket-topbar' : '' ?>">
      
      <!-- Right: Mobile Drawer Toggle & Breadcrumb Title -->
      <div class="flex items-center gap-3">
        <button data-drawer-toggle aria-expanded="false" aria-controls="sideDrawer" class="lg:hidden w-10 h-10 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-center text-[var(--text-primary)] shrink-0 shadow-sm hover:scale-105 active:scale-95 transition-transform cursor-pointer" aria-label="منوی پرتال">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>

        <div class="flex items-center gap-2">
          <span class="text-xs sm:text-sm font-extrabold text-[var(--text-primary)]">
            <?= htmlspecialchars($ticketTopbarTitle ?? $pageTitle) ?>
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
        <?php require dirname(__DIR__, 2) . '/layout/theme-toggle.php'; ?>

      </div>

    </header>

    <?php require dirname(__DIR__, 2) . '/layout/flash-messages.php'; ?>

    <!-- Client Page Main Container -->
    <main class="flex-1 w-full px-4 sm:px-8 py-6">
