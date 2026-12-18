<?php
use VnServer\Core\PersianDate;

$storeGroupSlug = $group['slug'] ?? null;
$groupStoreUrl = '/client/store' . ($group ? '?' . http_build_query(['group' => $storeGroupSlug]) : '');
$customStorePage = true;
$orderError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
require __DIR__ . '/layout/header.php';
?>
<section class="custom-order" aria-labelledby="custom-order-title">
  <a class="custom-order-back" href="<?= htmlspecialchars($groupStoreUrl) ?>">بازگشت به <?= $group ? 'پلن‌های این گروه' : 'فروشگاه' ?> <span aria-hidden="true">→</span></a>
  <header class="custom-order-heading">
    <h1 id="custom-order-title">سفارش سرور سفارشی</h1>
    <?php if ($group): ?>
      <p><?= htmlspecialchars($group['name']) ?></p>
    <?php endif; ?>
  </header>
  <?php if ($orderError): ?>
    <p role="alert" class="custom-order-card custom-order-status"><?= htmlspecialchars($orderError) ?></p>
  <?php endif; ?>

  <?php if (count($serverLinks) > 1 || (!$baseProduct && $serverLinks)): ?>
    <nav aria-label="انتخاب سرور" class="custom-order-servers">
      <span>سرور مقصد</span>
      <?php foreach ($serverLinks as $serverId => $url): ?>
        <a href="<?= htmlspecialchars($url) ?>" <?= $serverId === ($baseProduct['server_id'] ?? null) ? 'aria-current="page"' : '' ?>>
          سرور <?= PersianDate::digits((string)$serverId) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if ($baseProduct): ?>
    <?php require dirname(__DIR__) . '/layout/resource-quote.php'; ?>
  <?php else: ?>
    <section class="custom-order-card custom-order-empty">
      <h2><?= !$group ? 'گروه محصول پیدا نشد' : ($serverLinks ? 'این سرور برای این سفارش در دسترس نیست' : 'سفارش سفارشی این گروه فعلاً در دسترس نیست') ?></h2>
      <p><?= $serverLinks ? 'برای ادامه یکی از سرورهای همین گروه را انتخاب کنید.' : 'برای دیدن گزینه‌های دیگر به فروشگاه برگردید.' ?></p>
    </section>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
