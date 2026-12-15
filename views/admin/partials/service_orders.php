<?php
$orderContext = '<input type="hidden" name="return_customer" value="' . $customerId . '">'
    . '<input type="hidden" name="return_page" value="' . $orderPage->number . '">';
?>
<section class="service-surface" aria-label="سفارش‌های باز">
  <?php if (!$deliveryOrders): ?>
    <p class="service-empty">در این صفحه سفارش بازی برای تحویل یا بررسی وجود ندارد.</p>
  <?php endif; ?>
  <?php foreach ($deliveryOrders as $order): ?>
    <?php
    [$label, $tone] = match ($order['delivery_state']) {
        'refunded' => ['بازپرداخت ثبت شده، سرویس باز مانده است', 'warning'],
        'issuing' => ['در انتظار تأیید صدور فاکتور', 'warning'],
        'queued' => ['در صف ساخت', 'info'],
        'creating' => $order['stale'] ? ['ساخت نیازمند بررسی', 'warning'] : ['در حال ساخت', 'info'],
        'verifying' => ['در انتظار تأیید سرور', 'info'],
        'review' => ['نیازمند بررسی', 'warning'],
        'payment_expired' => ['مهلت پرداخت پایان یافته', 'neutral'],
        default => ['وضعیت تحویل ثبت نشده', 'neutral'],
    };
    $id = (int)$order['id'];
    $paid = $order['payment_status'] === 'paid';
    $deliverPath = '/admin/orders/' . $id . '/deliver';
    $reviewPath = $escape('/' . $adminSlug . '/orders/' . $id . '/review');
    $quickAction = match (true) {
        $paid && $order['delivery_state'] === 'queued' => ['run', 'اجرای ساخت'],
        $paid && $order['delivery_state'] === 'verifying' => ['verify', 'استعلام آمادگی و تحویل'],
        !$paid && $order['payment_method'] === 'gateway' && $order['core_invoice_num'] => ['check', 'استعلام پرداخت'],
        default => null,
    };
    $isReview = $paid && ($order['delivery_state'] === 'review' || ($order['delivery_state'] === 'creating' && $order['stale']));
    ?>
    <details class="service-order" id="order-<?= $id ?>">
      <summary>
        <span class="service-order-name">
          <strong><bdi><?= $escape($order['product_name']) ?></bdi></strong>
          <bdi class="service-meta"><?= $escape($order['order_number']) ?></bdi>
        </span>
        <span class="panel-tag panel-tag--<?= $tone ?>"><?= $label ?></span>
        <span class="service-order-expand" aria-hidden="true">⌄</span>
      </summary>
      <div class="service-order-body">
        <div class="service-actions service-meta">
          <span>مشتری #<?= (int)$order['user_id'] ?></span>
          <span><?= number_format((int)$order['total_amount_irr'] / 10) ?> تومان</span>
          <span><?= $paid ? 'پرداخت تأییدشده' : 'پرداخت تأیید نشده' ?></span>
          <span><?= (int)$order['delivery_attempts'] ?> تلاش</span>
        </div>
        <?php if (!empty($order['delivery_error'])): ?>
          <p class="service-notice"><?= $escape($order['delivery_error']) ?></p>
        <?php endif; ?>
        <?php if ($order['delivery_state'] === 'refunded'): ?>
          <form method="post" action="<?= $reviewPath ?>">
            <?= \VnServer\Core\Csrf::field() . $orderContext ?>
            <button class="panel-button" name="resolution" value="close-refunded">استعلام نبود سرور و بستن سرویس محلی</button>
          </form>
        <?php elseif ($quickAction): ?>
          <form method="post" action="<?= $deliverPath ?>">
            <?= \VnServer\Core\Csrf::field() . $orderContext ?>
            <button class="panel-button" name="action" value="<?= $quickAction[0] ?>"><?= $quickAction[1] ?></button>
          </form>
        <?php endif; ?>
        <?php if ($paid && !$order['has_server'] && in_array($order['delivery_state'], [null, 'queued', 'review'], true)): ?>
          <details class="service-disclosure">
            <summary>تحویل دستی سرور آماده</summary>
            <form method="post" action="<?= $deliverPath ?>" class="service-form-grid">
              <?= \VnServer\Core\Csrf::field() . $orderContext ?>
              <label>نام سرویس<input class="panel-field" name="name" maxlength="150" required></label>
              <label>آدرس IP<input class="panel-field" name="ip" dir="ltr" maxlength="45" required></label>
              <label>نام کاربری اتصال، اختیاری<input class="panel-field" name="access_user" dir="ltr" maxlength="100"></label>
              <label>رمز اولیه، اختیاری<input class="panel-field" name="access_password" type="password" dir="ltr" autocomplete="new-password" maxlength="255"></label>
              <label class="service-wide">مرجع تحویل<input class="panel-field" name="reference" maxlength="500" required></label>
              <label class="service-check service-wide"><input type="checkbox" name="confirmed" value="1" required> سرور آماده است و در پنل مقصد بررسی کردم که ساخت خودکار دیگری برای سفارش در جریان نیست.</label>
              <div class="service-wide"><button class="panel-button" name="action" value="manual">ثبت تحویل و فعال‌سازی</button></div>
            </form>
          </details>
        <?php endif; ?>
        <?php if ($isReview): ?>
          <form method="post" action="<?= $reviewPath ?>" class="service-form-grid">
            <?= \VnServer\Core\Csrf::field() . $orderContext ?>
            <label>نتیجهٔ بررسی
              <select class="panel-field" name="resolution" required>
                <?php if ($order['has_identifier']): ?>
                  <option value="recover">ادامهٔ تأیید سرور ثبت‌شده</option>
                <?php else: ?>
                  <option value="retry">ساخت مجدد پس از تأیید نبودن سرور</option>
                  <?php if ($order['delivery_state'] === 'review' && (int)$order['payment_amount'] > 0): ?><option value="refund">ثبت بازپرداخت انجام‌شده خارج از پنل</option><?php endif; ?>
                <?php endif; ?>
              </select>
            </label>
            <label>مرجع استعلام پنل یا بازپرداخت
              <input class="panel-field" name="reference" maxlength="500" required>
            </label>
            <?php if (!$order['has_server'] && isset(\VnServer\Core\ModuleRegistry::classes()[$order['delivery_module']])): ?>
              <?php $fields = dirname(__DIR__, 3) . '/modules/' . $order['delivery_module'] . '/review_fields.php'; ?>
              <?php if (is_file($fields)): ?>
                <details class="service-disclosure service-wide">
                  <summary>تنظیمات پیشرفتهٔ ساخت مجدد</summary>
                  <?php require $fields; ?>
                </details>
              <?php endif; ?>
            <?php endif; ?>
            <div class="service-wide"><button class="panel-button" type="submit">ثبت نتیجهٔ بررسی</button></div>
          </form>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
  <?php
  $pagination = $orderPage;
  $paginationKey = 'orders_page';
  $paginationLabel = 'صفحه‌بندی سفارش‌های باز';
  $paginationParams = ['tab' => 'orders'] + $customerQuery + (!empty($_GET['stalled']) ? ['stalled' => 1] : []);
  require dirname(__DIR__, 2) . '/layout/pagination.php';
  ?>
</section>
<script>
  const orderAnchor = document.getElementById(location.hash.slice(1));
  if (orderAnchor?.classList.contains('service-order')) orderAnchor.open = true;
</script>
