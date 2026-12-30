<!doctype html>
<html lang="fa" dir="rtl" data-theme="cream">
<head>
  <meta charset="utf-8">
  <?php require __DIR__ . '/theme-init.php'; ?>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($standaloneTitle) ?> | ونوکس سرور</title>
  <link rel="icon" href="/assets/images/logo.png">
  <link rel="preload" href="/assets/fonts/vazirmatn-arabic.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/assets/fonts/vazirmatn.css?v=1">
  <link rel="stylesheet" href="/assets/panel-forms.css?v=20261220-1">
  <?php if (!empty($clientAuthPage)): ?>
    <link rel="stylesheet" href="/assets/client-auth.css?v=9">
    <script src="/assets/js/panel-theme.js?v=20261217-theme" defer></script>
    <script src="/assets/js/client-auth.js?v=8" defer></script>
  <?php endif; ?>
  </head>
<body class="admin-login">
