<?php if ($hasOrders): ?>
<section id="order-tracking" class="billing-panel" aria-labelledby="order-title">
  <header class="billing-panel-header"><h2 id="order-title">پیگیری سفارش‌ها</h2></header>
  <?php if (!$orders): ?><p class="billing-empty">سفارشی در این صفحه نیست.</p><?php endif; ?>
  <?php if ($orders): ?>
  <div class="billing-order-columns" aria-hidden="true">
    <span>سفارش</span><div><span>مبلغ</span><span>پرداخت</span><span>وضعیت سفارش</span></div><span></span>
  </div>
  <div class="billing-orders">
  <?php foreach ($orders as $order): ?>
    <?php
    $expired = $order['delivery_state'] === 'payment_expired';
    $cancelled = json_decode($order['cancellation'] ?? '', true);
    $free = $order['payment_method'] === 'free';
    $awaiting = $order['status'] === 'pending_payment';
    $paid = $order['invoice_status'] === 'paid' || in_array($order['status'], ['processing', 'completed'], true);
    $payment = match (true) {
        $free => 'بدون نیاز به پرداخت',
        $order['invoice_status'] === 'refunded' => 'بازپرداخت شده',
        $order['delivery_state'] === 'refund_pending' => 'پرداخت شده',
        $paid => 'پرداخت شده',
        $expired => 'مهلت پرداخت تمام شد',
        $order['status'] === 'cancelled' => 'پرداخت نشده',
        $awaiting && !empty($order['core_invoice_num']) => 'در انتظار تأیید پرداخت',
        $awaiting => 'در انتظار صدور فاکتور',
        default => 'وضعیت پرداخت نامشخص',
    };
    $delivery = match ($order['delivery_state']) {
        'refund_pending' => 'لغو شده، در انتظار واریز به کیف پول',
        'payment_expired' => 'رزرو پایان یافته است',
        'issuing' => 'در انتظار صدور فاکتور',
        'refunded' => 'بازپرداخت ثبت شد',
        'queued' => 'در صف آماده‌سازی',
        'creating' => 'در حال ساخت',
        'verifying' => 'در انتظار تأیید سرویس',
        'review' => 'نیازمند بررسی پشتیبانی',
        'delivered' => 'سرویس آماده است',
        default => match ($order['status']) {
            'completed' => 'تکمیل شده',
            'cancelled' => 'لغو شده',
            'failed' => 'نیازمند بررسی پشتیبانی',
            'pending_payment' => $free ? 'در انتظار ثبت نهایی' : 'در انتظار تأیید پرداخت',
            default => 'نامشخص',
        },
    };
    $tone = match (true) {
        $cancelled || $order['status'] === 'cancelled' || $expired => 'neutral',
        $order['delivery_state'] === 'delivered' || $order['status'] === 'completed' => 'success',
        default => 'progress',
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
          <span class="billing-order-status billing-order-status-<?= $tone ?>"><?= $cancelled ? 'سرویس لغو شد' : $delivery ?></span>
        <?php if ($cancelled && $cancelled['amount'] > 0): ?>
          <small class="billing-refund"><?= number_format($cancelled['amount'] / 10) ?> تومان · <?= $cancelled['state'] === 'credited' ? 'واریز شد' : 'در انتظار واریز' ?></small>
        <?php endif; ?>
        </dd></div>
      </dl>
      <div class="billing-order-action">
      <?php if ($awaiting && !$expired && $order['can_resume']): ?>
        <form method="post" action="/client/orders/<?= (int)$order['id'] ?>/pay">
          <?= \VnServer\Core\Csrf::field() ?>
          <button type="submit" class="billing-button billing-button-primary"><?= $free ? 'ادامهٔ ثبت سفارش' : 'ادامه پرداخت' ?></button>
        </form>
      <?php elseif (!$cancelled && $order['service_id'] && ($order['delivery_state'] === 'delivered' || $order['status'] === 'completed')): ?>
        <a class="billing-button" href="/client/services/<?= (int)$order['service_id'] ?>">مشاهدهٔ سرویس</a>
      <?php elseif ($expired || $order['delivery_state'] === 'review' || $order['status'] === 'failed'): ?>
        <a class="billing-button" href="/client/tickets/new">تماس با پشتیبانی</a>
      <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php
  $pagination = $orderPage;
  $paginationKey = 'orders_page';
  $paginationLabel = 'صفحه‌بندی سفارش‌ها';
  $paginationParams = ['page' => $page->number, 'status' => $status];
  $paginationFragment = '#order-tracking';
  require dirname(__DIR__, 2) . '/layout/pagination.php';
  ?>
</section>
<?php endif; ?>
