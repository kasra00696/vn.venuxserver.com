<?php

use VnServer\Core\Csrf;
use VnServer\Core\Router;

$retryLogout = $retryLogout ?? false;
$message = $retryLogout
    ? 'ونوکس خروج سراسری را تأیید نکرد. دوباره تلاش کنید.'
    : 'بررسی نشست ونوکس موقتاً در دسترس نیست. دوباره تلاش کنید.';
header('Cache-Control: no-store');
if (Router::isJsonRequest()) {
    Router::json(['success' => false, 'message' => $message], 503);
    return;
}

http_response_code(503);
$standaloneTitle = $retryLogout ? 'خروج از حساب ونوکس' : 'بررسی نشست ونوکس';
$retry = $_SERVER['REQUEST_URI'] ?? '/client';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !preg_match('~^/(?:client|order|ticket-attachments)(?:/|\?|$)[^\\\\\x00-\x20\x7f]*$~D', $retry)) {
    $retry = '/client';
}
require dirname(__DIR__) . '/layout/standalone.php';
?>
<main class="login-card">
  <h1><?= htmlspecialchars($standaloneTitle) ?></h1>
  <p class="login-error" role="alert"><?= htmlspecialchars($message) ?></p>
  <?php if ($retryLogout): ?>
    <form method="post" action="/auth/logout">
      <?= Csrf::field() ?>
      <button class="panel-button account-submit" type="submit">تلاش دوباره برای خروج</button>
    </form>
  <?php else: ?>
    <a class="login-back" href="<?= htmlspecialchars($retry) ?>">تلاش دوباره</a>
  <?php endif; ?>
  <a class="login-back" href="/">صفحهٔ اصلی</a>
</main>
</body>
</html>
