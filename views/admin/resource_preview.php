<?php
$pageTitle = 'بررسی تغییر منابع';
$serviceWorkspace = true;
$path = '/admin/services/' . (int)$id;
$escape = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
require __DIR__ . '/layout/header.php';
?>
<section class="service-surface service-workspace">
  <h1>بررسی تغییر منابع · <?= $escape($service['server_name']) ?></h1>
  <p>مبنای تمدید این سرویس <?= $escape($preview['basis']) ?> است.</p>
  <?php if ($preview['after'] !== null): ?>
    <div class="vn-focus">
      <strong>تمدید فعلی <?= number_format($preview['before'] / 10) ?> تومان</strong>
      <strong>پس از تغییر <?= number_format($preview['after'] / 10) ?> تومان</strong>
    </div>
    <p>این برآورد برای دورهٔ فعلی و نرخ‌های امروز است. مبلغی در این مرحله دریافت نمی‌شود.</p>
  <?php endif; ?>
  <form method="post" action="<?= $path ?>/settings" class="service-form-grid">
    <?= \VnServer\Core\Csrf::field() ?>
    <input type="hidden" name="quote_signature" value="<?= $preview['signature'] ?>">
    <?php foreach (['section','version','confirm_resize','cpu','ram_gb','disk_gb','ips','disk_type'] as $field): ?>
      <?php if (isset($_POST[$field]) && is_string($_POST[$field])): ?>
        <input type="hidden" name="<?= $field ?>" value="<?= $escape($_POST[$field]) ?>">
      <?php endif; ?>
    <?php endforeach; ?>
    <?php foreach (['cpu'=>'پردازنده','ram_gb'=>'حافظه (GB)','disk_gb'=>'دیسک (GB)','ips'=>'تعداد IP','disk_type'=>'نوع دیسک'] as $key=>$label): ?>
      <?php if (isset($preview['updated'][$key])): ?><p><?= $label ?> · <bdi><?= $escape($preview['updated'][$key]) ?></bdi></p><?php endif; ?>
    <?php endforeach; ?>
    <div class="service-wide service-actions">
      <button class="panel-button">تأیید و اعمال تغییر</button>
      <a href="<?= $path ?>#service-resources">بازگشت بدون تغییر</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
