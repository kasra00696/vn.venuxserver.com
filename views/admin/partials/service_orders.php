<?php
$orderContext = '<input type="hidden" name="return_customer" value="' . $customerId . '">'
    . '<input type="hidden" name="return_page" value="' . $orderPage->number . '">';
$queueQuery = ['tab' => 'orders'] + $customerQuery;
$stalledOnly = !empty($_GET['stalled']) && !$orderId;
if ($query !== '') {
    $queueQuery['q'] = $query;
    $orderContext .= '<input type="hidden" name="return_q" value="' . $escape($query) . '">';
}
if ($stalledOnly) {
    $orderContext .= '<input type="hidden" name="return_stalled" value="1">';
}
?>
<section class="service-order-queue" aria-labelledby="delivery-queue-title">
  <header class="service-queue-heading">
    <h2 id="delivery-queue-title">سفارش‌های در صف تحویل</h2>
    <nav class="service-queue-filters" aria-label="فیلتر صف تحویل">
      <a href="<?= $url($queueQuery) ?>"<?= !$stalledOnly && empty($_GET['order']) ? ' aria-current="page"' : '' ?>>همهٔ سفارش‌های باز</a>
      <a href="<?= $url($queueQuery + ['stalled' => 1]) ?>"<?= $stalledOnly && empty($_GET['order']) ? ' aria-current="page"' : '' ?>>سفارش‌های معطل</a>
    </nav>
  </header>
  <form method="get" class="flex flex-wrap items-end gap-2">
    <input type="hidden" name="tab" value="orders">
    <?php if ($customerId): ?><input type="hidden" name="customer" value="<?= $customerId ?>"><?php endif; ?>
    <?php if ($stalledOnly): ?><input type="hidden" name="stalled" value="1"><?php endif; ?>
    <label class="grow min-w-48 text-xs font-bold">شماره سفارش، شماره فاکتور یا شناسه مشتری
      <input class="panel-field" name="q" type="search" maxlength="100" value="<?= $escape($query) ?>">
    </label>
    <button class="panel-button">جستجو</button>
    <?php if ($query !== ''): ?>
      <a class="service-text-link" href="<?= $url(['tab' => 'orders'] + $customerQuery + ($stalledOnly ? ['stalled' => 1] : [])) ?>">پاک کردن جستجو</a>
    <?php endif; ?>
  </form>
  <?php if (!$deliveryOrders): ?>
    <p class="service-empty">در این صفحه سفارش بازی برای تحویل یا بررسی وجود ندارد.</p>
  <?php endif; ?>
  <?php foreach ($deliveryOrders as $order): ?>
    <?php
    [$label, $tone] = match ($order['delivery_state']) {
        'refunded' => ['بازپرداخت ثبت شده، سرویس باز مانده است', 'warning'],
        'issuing' => ['در انتظار تأیید صدور فاکتور', 'warning'],
        'queued' => ['در صف ساخت', 'info'],
        'manual_pending' => ['در انتظار تحویل دستی', 'info'],
        'creating' => $order['stale'] ? ['ساخت نیازمند بررسی', 'warning'] : ['در حال ساخت', 'info'],
        'verifying' => ['در انتظار تأیید سرور', 'info'],
        'review' => ['نیازمند بررسی', 'warning'],
        'cancelling' => ['لغو در دست بررسی', 'warning'],
        'payment_expired' => ['مهلت پرداخت پایان یافته', 'neutral'],
        default => ['وضعیت تحویل ثبت نشده', 'neutral'],
    };
    $id = (int)$order['id'];
    $paid = $order['payment_status'] === 'paid';
    $deliverPath = '/admin/orders/' . $id . '/deliver';
    $reviewPath = $escape('/' . $adminSlug . '/orders/' . $id . '/review');
    $deliveryModule = $order['delivery_module'] ?? '';
    $isManual = $deliveryModule === 'manual';
    $hasDriver = isset(\VnServer\Core\ModuleRegistry::classes()[$deliveryModule]);
    $quickAction = match (true) {
        $paid && !$hasDriver => null,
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
          <strong>سفارش <bdi>#<?= $id ?></bdi></strong>
          <span class="service-meta">محصول <bdi><?= $escape($order['product_name']) ?></bdi> · <bdi><?= $escape($order['order_number']) ?></bdi></span>
        </span>
        <span class="panel-tag panel-tag--<?= $tone ?>"><?= $label ?></span>
        <span class="service-order-expand" aria-hidden="true">⌄</span>
      </summary>
      <div class="service-order-body">
        <?php if ($deliveryModule !== '' && !$hasDriver && !$isManual): ?>
          <p role="status">ماژول تحویل <bdi><?= $escape($deliveryModule) ?></bdi> نصب نیست.</p>
        <?php endif; ?>
        <dl class="service-facts service-order-facts">
          <div><dt>مشتری</dt><dd><bdi>#<?= (int)$order['user_id'] ?></bdi></dd></div>
          <div><dt>مبلغ سفارش</dt><dd><?= number_format((int)$order['total_amount_irr'] / 10) ?> تومان</dd></div>
          <div><dt>وضعیت پرداخت</dt><dd><?= $paid ? 'تأییدشده' : 'تأیید نشده' ?></dd></div>
          <?php if ($isManual): ?>
            <div><dt>سرور مقصد</dt><dd><bdi><?= $escape($order['delivery_server_name'] ?? '—') ?></bdi></dd></div>
          <?php endif; ?>
          <div><dt>تلاش‌های تحویل</dt><dd><?= (int)$order['delivery_attempts'] ?></dd></div>
        </dl>
        <?php if (!empty($order['delivery_error'])): ?>
          <div class="service-notice">
            <strong>پیام آخرین خطای تحویل</strong>
            <p dir="auto"><?= $escape($order['delivery_error']) ?></p>
          </div>
        <?php endif; ?>
        <?php if ($order['service_id']): ?>
          <a class="service-text-link" href="<?= $escape('/' . $adminSlug . '/services/' . (int)$order['service_id']) ?>">مدیریت سرویس #<?= (int)$order['service_id'] ?></a>
        <?php endif; ?>
        <?php if (!in_array($order['delivery_state'], ['refunded', 'cancelling'], true)): ?>
          <details class="service-disclosure service-danger">
            <summary>لغو سفارش</summary>
            <?php if (in_array($order['delivery_state'], ['creating', 'issuing'], true)): ?>
              <p>پس از مشخص شدن نتیجهٔ ساخت یا صدور فاکتور، صفحه را به‌روز کنید.</p>
            <?php else: ?>
              <form method="post" action="<?= $reviewPath ?>" class="service-form-grid">
                <?= \VnServer\Core\Csrf::field() . $orderContext ?>
                <input type="hidden" name="resolution" value="cancel-order">
                <input type="hidden" name="amount" value="<?= $paid ? (int)$order['payment_amount'] : 0 ?>">
                <?php if ($paid && (int)$order['payment_amount'] > 0): ?>
                  <label class="service-check service-wide"><input type="radio" name="mode" value="refund" required> لغو و بازگشت <?= number_format($order['payment_amount'] / 10) ?> تومان به کیف پول</label>
                  <label class="service-check service-wide"><input type="radio" name="mode" value="cancel" required> لغو بدون بازپرداخت</label>
                <?php else: ?>
                  <input type="hidden" name="mode" value="cancel">
                <?php endif; ?>
                <?php if (!$order['has_identifier'] && ($order['service_id'] || $order['delivery_attempts'])): ?>
                  <label class="service-check service-wide"><input type="checkbox" name="external_confirmed" value="1" required> در پنل مقصد بررسی کردم که سروری ساخته نشده و ساختی در جریان نیست.</label>
                <?php endif; ?>
                <label class="service-check service-wide"><input type="checkbox" name="confirmed" value="1" required> لغو قطعی سفارش #<?= $id ?> و حذف سرویس مرتبط را تأیید می‌کنم.</label>
                <div class="service-wide"><button class="service-secondary" type="submit">لغو قطعی سفارش</button></div>
              </form>
            <?php endif; ?>
          </details>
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
        <?php if ($paid && !$order['has_server'] && in_array($order['delivery_state'], [null, 'queued', 'review', 'manual_pending'], true)): ?>
          <details class="service-disclosure">
            <summary>تحویل دستی سرور آماده</summary>
            <form method="post" action="<?= $deliverPath ?>" class="service-form-grid">
              <?= \VnServer\Core\Csrf::field() . $orderContext ?>
              <label>نام سرویس<input class="panel-field" name="name" maxlength="150" value="<?= $escape($isManual ? ($order['requested_server_name'] ?? '') : '') ?>" required></label>
              <label>آدرس IP<input class="panel-field" name="ip" dir="ltr" maxlength="45" required></label>
              <label>نام کاربری اتصال<?= $isManual ? '' : '، اختیاری' ?><input class="panel-field" name="access_user" dir="ltr" maxlength="100"<?= $isManual ? ' required' : '' ?>></label>
              <label>رمز اولیه<?= $isManual ? '' : '، اختیاری' ?><input class="panel-field" name="access_password" type="password" dir="ltr" autocomplete="new-password" maxlength="255"<?= $isManual ? ' required' : '' ?>></label>
              <label class="service-check service-wide"><input type="checkbox" name="confirmed" value="1" required> <?= $isManual ? 'سرور آمادهٔ تحویل است.' : 'سرور آماده است و در پنل مقصد بررسی کردم که ساخت خودکار دیگری برای سفارش در جریان نیست.' ?></label>
              <div class="service-wide"><button class="panel-button" name="action" value="manual">ثبت تحویل و فعال‌سازی</button></div>
            </form>
          </details>
        <?php endif; ?>
        <?php if ($isReview && $order['has_identifier'] && $hasDriver): ?>
          <form method="post" action="<?= $reviewPath ?>">
            <?= \VnServer\Core\Csrf::field() . $orderContext ?>
            <button class="panel-button" name="resolution" value="recover">ادامهٔ تأیید سرور ثبت‌شده</button>
          </form>
        <?php elseif ($isReview && !$order['has_identifier']): ?>
          <?php if (isset(\VnServer\Core\ModuleRegistry::manageable()[$deliveryModule])): ?>
          <form method="post" action="<?= $reviewPath ?>" class="service-form-grid service-order-review">
            <?= \VnServer\Core\Csrf::field() . $orderContext ?>
            <input type="hidden" name="resolution" value="retry">
            <h3 class="service-wide">ساخت مجدد</h3>
            <?php $fields = \VnServer\Core\ModuleRegistry::reviewFields($deliveryModule); ?>
            <?php if (!$order['has_server'] && $fields): ?>
                <details class="service-disclosure service-wide">
                  <summary>تنظیمات پیشرفتهٔ ساخت مجدد</summary>
                  <?php require $fields; ?>
                </details>
            <?php endif; ?>
            <label class="service-check service-wide"><input type="checkbox" name="confirmed" value="1" required> در پنل مقصد بررسی کردم که برای این سفارش سروری ساخته نشده و ساختی در جریان نیست.</label>
            <div class="service-wide"><button class="panel-button" type="submit">قرار دادن در صف ساخت</button></div>
          </form>
          <?php endif; ?>
          <?php if ($order['delivery_state'] === 'review' && (int)$order['payment_amount'] > 0): ?>
            <details class="service-disclosure service-danger">
              <summary>ثبت بازپرداخت انجام‌شده</summary>
              <form method="post" action="<?= $reviewPath ?>" class="service-form-grid">
                <?= \VnServer\Core\Csrf::field() . $orderContext ?>
                <input type="hidden" name="resolution" value="refund">
                <label class="service-check service-wide"><input type="checkbox" name="confirmed" value="1" required> مبلغ را خارج از پنل به مشتری بازگردانده‌ام.</label>
                <div class="service-wide"><button class="service-secondary" type="submit">ثبت بازپرداخت و لغو سفارش</button></div>
              </form>
            </details>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
  <?php
  $pagination = $orderPage;
  $paginationKey = 'orders_page';
  $paginationLabel = 'صفحه‌بندی سفارش‌های باز';
  $paginationParams = $queueQuery + ($stalledOnly ? ['stalled' => 1] : []);
  require dirname(__DIR__, 2) . '/layout/pagination.php';
  ?>
</section>
<script>
  const orderAnchor = document.getElementById(location.hash.slice(1));
  if (orderAnchor?.classList.contains('service-order')) orderAnchor.open = true;
</script>
