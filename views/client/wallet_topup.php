<?php
$standaloneTitle = 'شارژ کیف پول';
require __DIR__ . '/../layout/standalone.php';
?>
<main class="login-card">
  <a href="/client" aria-label="پنل کاربری ونوکس سرور">
    <img src="/assets/images/logo.png" width="56" height="56" alt="">
  </a>
  <h1><?= $standaloneTitle ?></h1>
  <?php if ($error !== ''): ?>
    <div class="login-error" role="alert"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($invoiceStatus !== ''): ?>
    <p role="status"><?= htmlspecialchars($invoiceStatus) ?></p>
  <?php endif; ?>
  <?php if ($balance !== null): ?>
    <p>موجودی کیف پول <strong><?= number_format((int)$balance / 10, (int)$balance % 10 === 0 ? 0 : 1) ?> تومان</strong></p>
  <?php endif; ?>
  <form method="post" action="/client/wallet/topup">
    <?= \VnServer\Core\Csrf::field() ?>
    <input type="hidden" name="request_key" value="<?= htmlspecialchars($key) ?>">
    <label>مبلغ شارژ (تومان)
      <input class="panel-field" name="amount" value="<?= htmlspecialchars($amount) ?>" inputmode="numeric" required maxlength="18" dir="ltr" aria-describedby="amount-help">
    </label>
    <small id="amount-help">حداقل مبلغ شارژ ۱٬۰۰۰ تومان است.</small>
    <button class="panel-button" type="submit">ادامه به درگاه پرداخت</button>
  </form>
  <nav class="account-links" aria-label="گزینه‌های کیف پول">
    <a class="login-back" href="/client/profile">پروفایل</a>
    <a class="login-back" href="/client/invoices">فاکتورها</a>
  </nav>
</main>
</body>
</html>
