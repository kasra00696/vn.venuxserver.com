<?php
$pageTitle = 'شارژ کیف پول';
$billingPage = true;
require __DIR__ . '/layout/header.php';
?>
<div class="billing-page wallet-topup-page">
  <header class="billing-header">
    <h1><?= $pageTitle ?></h1>
    <a class="billing-button" href="/client/invoices">بازگشت به فاکتورها</a>
  </header>
  <div class="wallet-topup-columns">
    <section class="wallet-topup-card billing-panel" aria-labelledby="wallet-topup-title">
      <h2 id="wallet-topup-title">پرداخت</h2>
      <?php if ($error !== ''): ?>
        <div class="wallet-topup-error" role="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($invoiceStatus !== ''): ?>
        <p role="status"><?= htmlspecialchars($invoiceStatus) ?></p>
      <?php endif; ?>
      <?php if ($balance !== null): ?>
        <p class="billing-wallet"><span class="billing-label">موجودی کیف پول</span>
          <strong><bdi><?= number_format((int)$balance / 10, (int)$balance % 10 === 0 ? 0 : 1) ?></bdi> تومان</strong>
        </p>
      <?php endif; ?>
      <?php if ($resumeFundingUrl !== ''): ?>
        <a class="billing-button" href="<?= htmlspecialchars($resumeFundingUrl) ?>">ادامه پرداخت همین فاکتور</a>
      <?php elseif (!$fundingPending): ?>
        <form method="post" action="/client/wallet/topup">
          <?php require __DIR__ . '/partials/wallet_topup_fields.php'; ?>
          <button class="billing-button invoice-pay-button" type="submit">ادامه به درگاه پرداخت</button>
        </form>
      <?php endif; ?>
    </section>
    <section class="wallet-topup-card billing-panel" aria-labelledby="wallet-history-title">
      <h2 id="wallet-history-title">سوابق کیف پول در ونوکس</h2>
      <nav class="wallet-topup-actions" aria-label="نوع سوابق">
        <a class="billing-button" href="?history=wallet"<?= !$showInvoices ? ' aria-current="true"' : '' ?>>تراکنش‌ها</a>
        <a class="billing-button" href="?history=invoices"<?= $showInvoices ? ' aria-current="true"' : '' ?>>فاکتورها</a>
      </nav>
      <?php $rows = $history[$showInvoices ? 'invoices' : 'transactions'] ?? []; ?>
      <?php if (!$history['success']): ?>
        <p>دریافت سوابق فعلاً ممکن نیست.</p>
      <?php elseif (!$rows): ?>
        <p>سابقه‌ای پیدا نشد.</p>
      <?php endif; ?>
      <?php foreach ($rows as $item): ?>
        <article class="wallet-history-row">
          <strong><?= number_format($item['amount_irr'] / 10, $item['amount_irr'] % 10 ? 1 : 0) ?> تومان</strong>
          <?= htmlspecialchars($showInvoices ? $item['status'] : ($item['type'] === 'deposit' ? 'واریز' : 'برداشت')) ?>
          <br><small><bdi><?= htmlspecialchars($item['invoice_num'] ?? (string)$item['transaction_id']) ?></bdi>
          · <bdi><?= htmlspecialchars($item['created_at']) ?></bdi></small>
        </article>
      <?php endforeach; ?>
      <?php if (!empty($history['next_before_id'])): ?>
        <a class="billing-button" href="?history=<?= $showInvoices ? 'invoices' : 'wallet' ?>&amp;before=<?= (int)$history['next_before_id'] ?>">سوابق قدیمی‌تر</a>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
