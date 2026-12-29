<?php

$query = '?' . http_build_query(['next' => $next]);
$clientAuthPage = true;
$errorField = $errorField ?? '';
$fieldAttributes = static function (string $field, string $help = '') use ($errorField): string {
    $description = trim($help . ' auth-' . $field . '-error');
    return 'aria-describedby="' . htmlspecialchars($description) . '"'
        . ($errorField === $field ? ' aria-invalid="true"' : '');
};
$fieldMessage = static function (string $field) use ($error, $errorField): void {
    $message = $errorField === $field ? $error : '';
    ?>
    <small class="auth-error" id="auth-<?= htmlspecialchars($field) ?>-error" data-field-error<?= $message === '' ? ' hidden' : '' ?>><?= htmlspecialchars($message) ?></small>
    <?php
};
require dirname(__DIR__, 2) . '/layout/standalone.php';
?>
<main class="login-card client-auth">
  <header class="auth-header">
    <div class="auth-top">
      <a class="auth-brand" href="/" aria-label="صفحهٔ اصلی ونوکس سرور">
        <img src="/assets/images/logo.png" width="32" height="32" alt="">
        <span>ونوکس سرور</span>
      </a>
      <?php require dirname(__DIR__, 2) . '/layout/theme-toggle.php'; ?>
    </div>
    <h1><?= htmlspecialchars($standaloneTitle) ?></h1>
    <?php if (!empty($authIntro)): ?><p><?= htmlspecialchars($authIntro) ?></p><?php endif; ?>
  </header>
  <?php if (isset($loginMethod)): ?>
    <nav class="auth-methods" aria-label="روش ورود">
      <a href="<?= htmlspecialchars('/auth/login' . $query) ?>"<?= $loginMethod === 'password' ? ' aria-current="page"' : '' ?>>با رمز عبور</a>
      <a href="<?= htmlspecialchars('/auth/login/sms' . $query) ?>"<?= $loginMethod === 'sms' ? ' aria-current="page"' : '' ?>>با کد پیامکی</a>
    </nav>
  <?php endif; ?>
  <?php if (isset($authProgress)): ?>
    <ol class="auth-progress" aria-label="مراحل بازیابی رمز">
      <?php foreach ($authProgress as $index => $label): ?>
        <li<?= $index === $currentStep ? ' aria-current="step"' : '' ?>>
          <span aria-hidden="true"><?= ['۱', '۲', '۳'][$index] ?></span>
          <?= htmlspecialchars($label) ?>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
  <?php if (!empty($notice)): ?>
    <p class="auth-notice" role="status"><?= htmlspecialchars($notice) ?></p>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <p class="<?= $errorField === '' ? 'auth-alert' : 'auth-visually-hidden' ?>" role="alert"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>
  <form class="auth-form" method="post" action="<?= htmlspecialchars($formAction ?? $action . $query) ?>">
    <?= \VnServer\Core\Csrf::field() ?>
