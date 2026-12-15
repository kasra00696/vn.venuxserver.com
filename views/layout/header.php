<?php
require __DIR__ . '/icons.php';
$catalog ??= require dirname(__DIR__) . '/landing/catalog.php';
$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentPath = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$accountUrl = empty($_SESSION['venux_user']) ? '/auth/login' : '/client';
$accountLabel = empty($_SESSION['venux_user']) ? 'ورود به حساب' : 'پنل کاربری';
$siteUrl = defined('VNSERVER_BASE_URL') ? VNSERVER_BASE_URL : 'https://new.venuxserver.com';
$canonical = isset($publicPath) ? $siteUrl . $publicPath : null;
$shareImage = $siteUrl . ($shareImagePath ?? '/assets/images/logo.png');
$navGroup = $parent ?? (!empty($category) ? $slug : null);
?>
<!DOCTYPE html>
<html lang="fa-IR" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php require __DIR__ . '/theme-init.php'; ?>
  <?php if (isset($heroSmall, $heroLarge)): ?>
    <link rel="preload" as="image" href="<?= $escape($heroSmall) ?>" fetchpriority="high"
      <?php if ($heroLarge !== $heroSmall): ?>imagesrcset="<?= $escape($heroSmall) ?> 480w, <?= $escape($heroLarge) ?> 960w" imagesizes="(max-width: 700px) 100vw, 1280px"<?php endif; ?>>
  <?php endif; ?>
  <title><?= $escape($pageTitle) ?></title>
  <?php if ($canonical): ?>
    <meta name="description" content="<?= $escape($landingDescription) ?>">
    <link rel="canonical" href="<?= $escape($canonical) ?>">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="ونوکس سرور">
    <meta property="og:title" content="<?= $escape($pageTitle) ?>">
    <meta property="og:description" content="<?= $escape($landingDescription) ?>">
    <meta property="og:url" content="<?= $escape($canonical) ?>">
    <meta property="og:image" content="<?= $escape($shareImage) ?>">
    <meta name="twitter:card" content="summary_large_image">
  <?php else: ?>
    <meta name="robots" content="noindex,follow">
  <?php endif; ?>
  <link rel="icon" type="image/png" href="/assets/images/logo.png">
  <link rel="apple-touch-icon" href="/assets/images/logo.png">
  <link rel="preload" href="/assets/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/fonts/vazirmatn.css">
  <?php if (!empty($configurator)): ?><link rel="stylesheet" href="/assets/tailwind.css"><?php endif; ?>
  <link rel="stylesheet" href="/assets/ui-type.css?v=1">
  <link rel="stylesheet" href="/assets/venux-controls.css?v=1">
  <link rel="stylesheet" href="/assets/landing-navigation.css?v=20261212">
  <script src="/assets/landing-navigation.js?v=20261211" defer></script>
  <script src="/assets/scroll-navigation.js?v=20261211" defer></script>
  <?php if ($canonical && \VnServer\Controllers\ClientController::shouldCheckPublicSession()): ?>
    <script src="/assets/core-session.js" defer></script>
  <?php endif; ?>
</head>
<body id="top" class="vn-site <?= !empty($configurator) ? 'vn-configurator' : '' ?>">
<a class="vn-skip" href="#main-content">رفتن به محتوای اصلی</a>
<header class="vn-nav" data-scroll-nav>
  <div class="vn-wrap vn-nav-inner">
    <a class="vn-brand" href="/" aria-label="ونوکس سرور، صفحه اصلی">
      <img src="/assets/images/logo.png" width="38" height="38" alt="">
      <span>ونوکس سرور<small dir="ltr">VENUXSERVER</small></span>
    </a>
    <div class="vn-nav-actions">
      <button class="vn-theme" type="button" aria-label="تم تیره" aria-pressed="false" hidden><?= $icon('moon') ?><?= $icon('sun') ?></button>
      <a class="vn-btn vn-btn-primary vn-account" href="<?= $accountUrl ?>"><span class="vn-account-label"><?= $accountLabel ?></span> <?= $icon('account') ?></a>
    </div>
    <button class="vn-mobile-toggle" type="button" aria-label="باز کردن منوی سایت" aria-controls="vn-drawer" aria-expanded="false" hidden><?= $icon('menu') ?></button>
  </div>
  <dialog class="vn-drawer" id="vn-drawer" aria-labelledby="vn-drawer-title">
    <div class="vn-drawer-head">
      <a class="vn-brand" href="/" id="vn-drawer-title"><img src="/assets/images/logo.png" width="38" height="38" alt="">ونوکس سرور</a>
      <form method="dialog"><button class="vn-drawer-close" aria-label="بستن منو" autofocus><?= $icon('close') ?></button></form>
    </div>
      <nav aria-label="ناوبری موبایل">
        <a href="/"><?= $icon('home') ?>خانه</a>

        <?php foreach ($catalog as $key => $group): ?>
          <details class="vn-nav-group">
            <summary<?= $navGroup === $key ? ' class="is-current"' : '' ?>><?= $icon($familyIcons[$key]) ?><?= $escape($group[0]) ?></summary>
            <div class="vn-mobile-links">
              <a href="/<?= $escape($key) ?>"<?= $currentPath === '/' . $key ? ' aria-current="page"' : '' ?>>همه خدمات <?= $escape($group[0]) ?></a>
              <?php foreach ($group[3] as $path => $entry): ?>
                <a href="/<?= $escape($path) ?>"<?= $currentPath === '/' . $path ? ' aria-current="page"' : '' ?>><?= $escape($entry[0]) ?></a>
              <?php endforeach; ?>
            </div>
          </details>
        <?php endforeach; ?>
        <a href="/client/tickets/new"><?= $icon('support') ?>پشتیبانی</a>
        <a href="<?= $accountUrl ?>"><?= $accountLabel ?></a>
      </nav>
  </dialog>
    <nav class="vn-desktop" aria-label="ناوبری اصلی">
      <a href="/"><?= $icon('home') ?>خانه</a>
      <?php foreach ($catalog as $key => $group): ?>
        <details class="vn-nav-group">
          <summary<?= $navGroup === $key ? ' class="is-current"' : '' ?>><?= $icon($familyIcons[$key]) ?><?= $escape($group[0]) ?></summary>
          <div class="vn-dropdown">
            <a class="vn-dropdown-heading" href="/<?= $escape($key) ?>"<?= $currentPath === '/' . $key ? ' aria-current="page"' : '' ?>>همه خدمات <?= $escape($group[0]) ?> <?= $icon('arrow') ?></a>
            <?php foreach ($group[3] as $path => $entry): ?>
              <a href="/<?= $escape($path) ?>"<?= $currentPath === '/' . $path ? ' aria-current="page"' : '' ?>><?= $escape($entry[0]) ?></a>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
      <a href="/client/tickets/new"><?= $icon('support') ?>پشتیبانی</a>
    </nav>
</header>
<main id="main-content" tabindex="-1">
