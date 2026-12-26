<?php
$pageTitle = 'پیگیری سفارش‌ها | ونوکس سرور';
$billingPage = true;
require_once __DIR__ . '/layout/header.php';
?>

<div class="billing-page">
<section id="order-tracking" class="billing-panel" aria-labelledby="order-title">
  <header class="billing-panel-header"><h1 id="order-title" class="text-lg font-extrabold">پیگیری سفارش‌ها</h1></header>
  <?php if (!$orders): ?>
    <p class="billing-empty"><?= $page->number === 1 ? 'هنوز سفارشی ثبت نکرده‌اید.' : 'سفارشی در این صفحه نیست.' ?></p>
  <?php else: ?>
  <div class="billing-order-columns" aria-hidden="true">
    <span>سفارش</span><div><span>مبلغ</span><span>پرداخت</span><span>وضعیت سفارش</span></div><span></span>
  </div>
  <div class="billing-orders">
  <?php foreach ($orders as $order): ?>
    <?php
    $state = $order['delivery_state'];
    $expired = $state === 'payment_expired';
    $cancelled = json_decode($order['cancellation'] ?? '', true);
    $serviceStatus = $order['service_status'];
    $delivered = $state === 'delivered' || $order['status'] === 'completed';
    $showService = $delivered && !$cancelled && $order['status'] !== 'cancelled'
        && in_array($serviceStatus, ['active', 'suspended'], true)
        && !in_array($state, ['refund_pending', 'refunded', 'payment_expired'], true);
    $free = $order['payment_method'] === 'free';
    $awaiting = $order['status'] === 'pending_payment';
    $paid = $order['invoice_status'] === 'paid' || in_array($order['status'], ['processing', 'completed'], true);
    $payment = match (true) {
        $free => 'بدون نیاز به پرداخت',
        $order['invoice_status'] === 'refunded' => 'بازپرداخت شده',
        $state === 'refund_pending' => 'پرداخت شده',
        $paid => 'پرداخت شده',
        $expired => 'مهلت پرداخت تمام شد',
        $order['status'] === 'cancelled' => 'پرداخت نشده',
        $awaiting && !empty($order['core_invoice_num']) => 'در انتظار تأیید پرداخت',
        $awaiting && $order['payment_method'] === 'wallet' => 'در حال بررسی رسید کیف پول',
        $awaiting => 'در انتظار صدور فاکتور',
        default => 'وضعیت پرداخت نامشخص',
    };
    [$delivery, $tone] = match (true) {
        (bool)$cancelled => ['سرویس لغو شد', 'neutral'],
        $state === 'refund_pending' => ['لغو شده، در انتظار واریز به کیف پول', 'neutral'],
        $state === 'refunded' => ['بازپرداخت ثبت شد', 'neutral'],
        $serviceStatus === 'terminated' => ['سرویس خاتمه یافته است', 'neutral'],
        $expired => ['رزرو پایان یافته است', 'neutral'],
        $order['status'] === 'cancelled' => ['لغو شده', 'neutral'],
        $showService && $serviceStatus === 'suspended' => ['سرویس معلق است', 'neutral'],
        $showService => ['سرویس آماده است', 'success'],
        $delivered && $serviceStatus === 'pending' => ['در انتظار فعال‌سازی سرویس', 'progress'],
        $delivered => ['سرویس در دسترس نیست', 'neutral'],
        default => [match ($state) {
            'issuing' => $order['payment_method'] === 'wallet' ? 'بررسی پرداخت' : 'در انتظار صدور فاکتور',
            'queued' => 'در صف آماده‌سازی',
            'manual_pending' => 'در انتظار تحویل دستی',
            'creating' => 'در حال ساخت',
            'verifying' => 'در انتظار تأیید سرویس',
            'review' => 'نیازمند بررسی پشتیبانی',
            default => match ($order['status']) {
                'failed' => 'نیازمند بررسی پشتیبانی',
                'pending_payment' => $free ? 'در انتظار ثبت نهایی' : 'در انتظار تأیید پرداخت',
                default => 'نامشخص',
            },
        }, 'progress'],
    };
    ?>
    <article class="billing-order">
      <header>
        <h3><?= htmlspecialchars($order['product_name'] ?: 'سفارش سرویس') ?></h3>
        <bdi class="billing-order-number" dir="ltr"><?= htmlspecialchars($order['order_number']) ?></bdi>
      </header>
      <dl>
        <div><dt>مبلغ</dt><dd class="billing-amount"><?= number_format((int)$order['total_amount_irr'] / 10) ?> تومان</dd></div>
        <div><dt>پرداخت</dt><dd><?= $payment ?></dd></div>
        <div><dt>وضعیت سفارش</dt><dd>
          <span class="billing-order-status billing-order-status-<?= $tone ?>"><?= $delivery ?></span>
        <?php if (($cancelled['amount'] ?? 0) > 0): ?>
          <small class="billing-refund"><?= number_format($cancelled['amount'] / 10) ?> تومان · <?= ($cancelled['state'] ?? null) === 'credited' ? 'واریز شد' : 'در انتظار واریز' ?></small>
        <?php endif; ?>
        </dd></div>
      </dl>
      <div class="billing-order-action">
      <?php if ($awaiting && !$expired && $order['can_resume']): ?>
        <form method="post" action="/client/orders/<?= (int)$order['id'] ?>/pay">
          <?= \VnServer\Core\Csrf::field() ?>
          <button type="submit" class="billing-button billing-button-primary"><?= $free ? 'ادامهٔ ثبت سفارش' : 'ادامه پرداخت' ?></button>
        </form>
      <?php elseif ($showService): ?>
        <a class="billing-button" href="/client/services/<?= (int)$order['service_id'] ?>">مشاهدهٔ سرویس</a>
      <?php elseif ($expired || $state === 'review' || $order['status'] === 'failed'): ?>
        <a class="billing-button" href="/client/tickets/new">تماس با پشتیبانی</a>
      <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php
  $pagination = $page;
  $paginationKey = 'page';
  $paginationLabel = 'صفحه‌بندی سفارش‌ها';
  $paginationParams = [];
  $paginationFragment = '#order-tracking';
  require dirname(__DIR__) . '/layout/pagination.php';
  ?>
</section>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
