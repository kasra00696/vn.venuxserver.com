<?php

$query = '?' . http_build_query(['next' => $next]);
require dirname(__DIR__, 2) . '/layout/standalone.php';
?>
<main class="login-card">
  <a href="/" aria-label="صفحهٔ اصلی ونوکس سرور">
    <img src="/assets/images/logo.png" width="56" height="56" alt="">
  </a>
  <h1><?= $standaloneTitle ?></h1>
  <?php if ($notice !== ''): ?>
    <p class="setup-success" role="status"><?= htmlspecialchars($notice) ?></p>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="login-error" role="alert"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <form method="post" action="<?= htmlspecialchars($action . $query) ?>">
    <?= \VnServer\Core\Csrf::field() ?>
