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
  <?php if ($resumeFundingUrl !== ''): ?>
    <a class="login-back" href="<?= htmlspecialchars($resumeFundingUrl) ?>">ادامه پرداخت همین فاکتور</a>
  <?php elseif (!$fundingPending): ?>
    <form method="post" action="/client/wallet/topup">
      <?php require __DIR__ . '/partials/wallet_topup_fields.php'; ?>
      <button class="panel-button" type="submit">ادامه به درگاه پرداخت</button>
    </form>
  <?php endif; ?>
  <nav class="account-links" aria-label="گزینه‌های کیف پول">
    <a class="login-back" href="/client/profile">پروفایل</a>
    <a class="login-back" href="/client/invoices">فاکتورها</a>
  </nav>
  <section class="space-y-3">
    <h2>سوابق این سرویس در CORE</h2>
    <nav class="account-links">
      <a class="login-back" href="?history=wallet">تراکنش‌ها</a>
      <a class="login-back" href="?history=invoices">فاکتورها</a>
    </nav>
    <?php $rows = $history[$showInvoices ? 'invoices' : 'transactions'] ?? []; ?>
    <?php if (!$history['success']): ?>
      <p>دریافت سوابق فعلاً ممکن نیست.</p>
    <?php elseif (!$rows): ?>
      <p>سابقه‌ای پیدا نشد.</p>
    <?php endif; ?>
    <?php foreach ($rows as $item): ?>
      <article dir="rtl" style="overflow-wrap:anywhere">
        <strong><?= number_format($item['amount_irr'] / 10, $item['amount_irr'] % 10 ? 1 : 0) ?> تومان</strong>
        <?= htmlspecialchars($showInvoices ? $item['status'] : ($item['type'] === 'deposit' ? 'واریز' : 'برداشت')) ?>
        <br><small><bdi><?= htmlspecialchars($item['invoice_num'] ?? (string)$item['transaction_id']) ?></bdi>
        · <bdi><?= htmlspecialchars($item['created_at']) ?></bdi></small>
      </article>
    <?php endforeach; ?>
    <?php if (!empty($history['next_before_id'])): ?>
      <a class="login-back" href="?history=<?= $showInvoices ? 'invoices' : 'wallet' ?>&amp;before=<?= (int)$history['next_before_id'] ?>">سوابق قدیمی‌تر</a>
    <?php endif; ?>
  </section>
</main>
</body>
</html>
