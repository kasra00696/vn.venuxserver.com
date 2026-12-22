<?php
use VnServer\Core\PersianDate;

$pageTitle = 'فاکتورها';
$billingPage = true;
$invoiceStatuses = [
    'paid' => 'پرداخت‌شده',
    'unpaid' => 'در انتظار پرداخت',
    'cancelled' => 'لغوشده',
    'refunded' => 'بازپرداخت‌شده',
];
$invoiceTypes = [
    'new_service' => 'خرید سرویس',
    'renewal' => 'تمدید سرویس',
    'upgrade' => 'ارتقای سرویس',
    'addon' => 'افزونهٔ سرویس',
];
require __DIR__ . '/layout/header.php';
?>

<div class="billing-page invoice-page">
  <header class="billing-header">
    <h1 id="invoice-title" class="font-black">فاکتورها</h1>
    <div class="billing-wallet">
      <div>
        <span class="billing-label">موجودی کیف پول</span>
        <strong class="vn-amount"><?= number_format($balanceToman) ?> تومان</strong>
      </div>
      <a href="/client/wallet/topup" id="open-wallet-topup" aria-haspopup="dialog" aria-controls="wallet-topup"
        class="billing-button billing-button-primary">شارژ کیف پول</a>
    </div>
  </header>

  <dialog id="wallet-topup" class="wallet-topup-dialog" aria-labelledby="wallet-topup-title"<?= $form['error'] !== '' ? ' data-open-on-load' : '' ?>>
    <h2 id="wallet-topup-title">شارژ کیف پول</h2>
    <?php if ($form['error'] !== ''): ?>
      <p class="wallet-topup-error" role="alert"><?= htmlspecialchars($form['error']) ?></p>
    <?php endif; ?>
    <form method="post">
      <?php require __DIR__ . '/partials/wallet_topup_fields.php'; ?>
      <div class="wallet-topup-actions">
        <button type="submit" class="billing-button invoice-pay-button">شارژ و ادامه به درگاه</button>
        <button type="button" class="billing-button" id="close-wallet-topup">انصراف</button>
      </div>
    </form>
  </dialog>

  <section id="invoice-list" class="billing-panel" aria-labelledby="invoice-title">
    <nav class="invoice-filters" aria-label="فیلتر وضعیت فاکتورها">
      <?php foreach (['' => 'همه'] + $invoiceStatuses as $value => $label): ?>
        <?php $url = '/client/invoices' . ($value === '' ? '' : '?' . http_build_query(['status' => $value])); ?>
        <a href="<?= htmlspecialchars($url) ?>"<?= $status === $value ? ' aria-current="true"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>

    <?php if (!$invoices): ?>
      <p class="billing-empty"><?= $page->number > 1 ? 'فاکتوری در این صفحه نیست.'
          : ($status === '' ? 'هنوز فاکتوری صادر نشده است.' : 'فاکتوری با این وضعیت پیدا نشد.') ?></p>
    <?php else: ?>
      <ul class="invoice-list" role="list">
        <?php foreach ($invoices as $inv): ?>
          <?php
          $type = $invoiceTypes[$inv['type']] ?? 'فاکتور سرویس';
          $service = trim($inv['server_name'] ?? '') ?: trim($inv['product_name'] ?? '');
          $description = trim($inv['description']);
          $title = $service ?: $type;
          $unpaid = $inv['status'] === 'unpaid';
          $free = (int)$inv['amount_irr'] === 0 && $inv['payment_method'] === 'free';
          $statusLabel = $free && $inv['status'] === 'paid'
              ? 'بدون نیاز به پرداخت' : ($invoiceStatuses[$inv['status']] ?? 'نامشخص');
          $tone = match ($inv['status']) {
              'paid' => $free ? 'neutral' : 'success',
              'unpaid' => 'progress',
              default => 'neutral',
          };
          $canPay = $unpaid && $inv['type'] === 'renewal'
              && !\VnServer\Core\RenewalPayment::walletPending($inv)
              && \VnServer\Core\RenewalPayment::eligible($inv)
              && \VnServer\Core\PricingEngine::payable((int)$inv['amount_irr'], false);
          $method = match ($inv['payment_method']) {
              'wallet' => 'کیف پول ونوکس',
              'wallet_pending' => 'در انتظار تأیید کیف پول',
              'gateway' => 'درگاه بانکی',
              'free' => 'بدون نیاز به پرداخت',
              default => null,
          };
          $date = $unpaid ? $inv['due_date'] : substr((string)$inv['created_at'], 0, 10);
          ?>
          <li class="invoice-entry">
            <div class="invoice-summary">
              <div class="invoice-service">
                <h2><bdi><?= htmlspecialchars($title) ?></bdi></h2>
                <?php if ($service !== ''): ?><span class="invoice-muted"><?= $type ?></span><?php endif; ?>
              </div>
              <div class="invoice-total">
                <strong class="vn-amount"><?= $free ? 'رایگان' : number_format((int)($inv['amount_irr'] / 10)) . ' تومان' ?></strong>
                <span class="billing-order-status billing-order-status-<?= $tone ?>"><?= $statusLabel ?></span>
              </div>
              <p class="invoice-date invoice-muted">
                <?= $unpaid ? 'سررسید' : 'تاریخ صدور' ?>
                <time datetime="<?= htmlspecialchars($date) ?>" dir="ltr"><?= PersianDate::display($date) ?></time>
              </p>
              <?php if ($canPay): ?>
                <form method="post" action="/client/invoices/<?= (int)$inv['id'] ?>/pay" class="invoice-payment">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['renewal_csrf']) ?>">
                  <button type="submit" class="billing-button invoice-pay-button">پرداخت تمدید</button>
                </form>
              <?php endif; ?>
            </div>
            <details class="invoice-details">
              <summary>جزئیات فاکتور</summary>
              <dl>
                <div><dt>شماره فاکتور</dt><dd><bdi dir="ltr"><?= htmlspecialchars($inv['invoice_number']) ?></bdi></dd></div>
                <?php if ($method !== null && !$free): ?>
                  <div><dt>روش پرداخت</dt><dd><?= $method ?></dd></div>
                <?php endif; ?>
                <?php if (!$free && !empty($inv['paid_at'])): ?>
                  <?php $paidDate = substr($inv['paid_at'], 0, 10); ?>
                  <div><dt>تاریخ پرداخت</dt><dd><time datetime="<?= htmlspecialchars($paidDate) ?>" dir="ltr"><?= PersianDate::display($paidDate) ?></time></dd></div>
                <?php endif; ?>
                <?php if (!$unpaid && !$free && !empty($inv['due_date'])): ?>
                  <div><dt>سررسید</dt><dd><time datetime="<?= htmlspecialchars($inv['due_date']) ?>" dir="ltr"><?= PersianDate::display($inv['due_date']) ?></time></dd></div>
                <?php endif; ?>
                <?php if ($description !== '' && $description !== $title && $description !== $type && $description !== "تمدید سرویس $service"
                    && !preg_match('/^Order ORD-\\S+$/D', $description)): ?>
                  <div><dt>شرح فاکتور</dt><dd><bdi><?= htmlspecialchars($description) ?></bdi></dd></div>
                <?php endif; ?>
              </dl>
            </details>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php
    $pagination = $page;
    $paginationKey = 'page';
    $paginationLabel = 'صفحه‌بندی فاکتورها';
    $paginationParams = $status === '' ? [] : ['status' => $status];
    $paginationFragment = '#invoice-list';
    require dirname(__DIR__) . '/layout/pagination.php';
    ?>
  </section>
</div>

<script>
  (() => {
    const dialog = document.getElementById('wallet-topup');
    const opener = document.getElementById('open-wallet-topup');
    if (typeof dialog.showModal !== 'function') return;

    opener.addEventListener('click', (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      dialog.showModal();
    });
    document.getElementById('close-wallet-topup').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => opener.focus());
    if (dialog.hasAttribute('data-open-on-load')) dialog.showModal();
  })();
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>
