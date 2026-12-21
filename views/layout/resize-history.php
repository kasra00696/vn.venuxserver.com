<?php
use VnServer\Core\{ServiceResize, PersianDate};
if ($resizeHistory): ?>
<section class="space-y-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 text-sm">
  <h2 class="font-bold">تاریخچهٔ تغییر منابع</h2>
  <?php foreach ($resizeHistory as $change): ?>
    <?php $details = json_decode($change['quote'], true); ?>
    <div class="flex flex-wrap gap-3 items-center">
      <span><?= PersianDate::display($change['created_at'], 'H:i') ?></span>
      <strong><?= ServiceResize::LABELS[$change['status']] ?></strong>
      <?php foreach (['cpu' => 'هسته', 'ram_gb' => 'رم', 'disk_gb' => 'دیسک'] as $field => $title): ?>
        <?php if ($details['old'][$field] !== $details['new'][$field]): ?>
          <span><?= $title ?> از <?= (int)$details['old'][$field] ?> به <?= (int)$details['new'][$field] ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
      <span><?= $change['amount_irr'] < 0 ? 'اعتبار' : 'هزینه' ?> <?= number_format(abs($change['amount_irr']) / 10) ?> تومان</span>
      <?php if ($change['status'] === 'awaiting' && !empty($resizeTab)): ?>
        <a class="text-[var(--accent-vivid)]" href="<?= VENUX_CORE_URL ?>/pay.php?invoice=<?= urlencode($change['core_invoice_num']) ?>">ادامهٔ پرداخت</a>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
