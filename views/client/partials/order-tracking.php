<?php if ($orders || $orderPage->number > 1): ?>
<section class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-4 sm:p-6 space-y-3">
  <h2 class="font-bold text-[var(--text-primary)]">پیگیری سفارش‌ها</h2>
  <?php foreach ($orders as $order): ?>
    <?php
    $expired = $order['delivery_state'] === 'payment_expired';
    $cancelled = json_decode($order['cancellation'] ?? '', true);
    $free = $order['payment_method'] === 'free';
    $awaiting = $order['status'] === 'pending_payment';
    $paid = $order['invoice_status'] === 'paid' || in_array($order['status'], ['processing', 'completed'], true);
    $payment = match (true) {
        $free => 'بدون نیاز به پرداخت',
        $paid => 'پرداخت تأیید شد',
        $expired => 'مهلت پرداخت پایان یافته است',
        $order['status'] === 'cancelled' => 'لغو شده',
        $awaiting && !empty($order['core_invoice_num']) => 'در انتظار پرداخت یا تأیید درگاه',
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
    ?>
    <article class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-3 space-y-2">
      <h3 class="font-bold text-sm">سفارش <bdi><?= htmlspecialchars($order['order_number']) ?></bdi></h3>
      <p class="text-sm text-[var(--text-secondary)]"><?= number_format((int)$order['total_amount_irr'] / 10) ?> تومان</p>
      <dl class="flex flex-wrap gap-x-5 gap-y-2 text-sm">
        <div><dt class="text-[var(--text-secondary)]">پرداخت</dt><dd><?= $payment ?></dd></div>
        <div><dt class="text-[var(--text-secondary)]">تحویل</dt><dd><?= $cancelled ? 'سرویس لغو شد' : $delivery ?></dd></div>
        <?php if ($cancelled && $cancelled['amount'] > 0): ?>
          <div><dt class="text-[var(--text-secondary)]">بازپرداخت</dt>
            <dd><?= number_format($cancelled['amount'] / 10) ?> تومان · <?= $cancelled['state'] === 'credited' ? 'واریز به کیف پول انجام شد' : 'در انتظار واریز' ?></dd>
          </div>
        <?php endif; ?>
      </dl>
      <?php if ($awaiting && !$expired && $order['can_resume']): ?>
        <form method="post" action="/client/orders/<?= (int)$order['id'] ?>/pay">
          <?= \VnServer\Core\Csrf::field() ?>
          <button type="submit" class="rounded-xl bg-[var(--accent-vivid)] px-4 py-2 text-sm font-bold text-white"><?= $free ? 'ادامهٔ ثبت سفارش' : 'ادامه پرداخت' ?></button>
        </form>
      <?php elseif (!$cancelled && $order['service_id'] && ($order['delivery_state'] === 'delivered' || $order['status'] === 'completed')): ?>
        <a class="text-sm font-bold text-[var(--accent-vivid)]" href="/client/services/<?= (int)$order['service_id'] ?>">مشاهدهٔ سرویس</a>
      <?php elseif ($expired || $order['delivery_state'] === 'review' || $order['status'] === 'failed'): ?>
        <a class="text-sm font-bold text-[var(--accent-vivid)]" href="/client/tickets/new">تماس با پشتیبانی</a>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <?php
  $pagination = $orderPage;
  $paginationKey = 'orders_page';
  $paginationLabel = 'صفحه‌بندی سفارش‌ها';
  $paginationParams = ['page' => $page->number, 'status' => $status];
  require dirname(__DIR__, 2) . '/layout/pagination.php';
  ?>
</section>
<?php endif; ?>
