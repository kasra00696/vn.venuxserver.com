<?php
use VnServer\Core\PersianDate;
$resources = [
    'cpu' => ['پردازنده', 'هسته'],
    'ram_gb' => ['حافظهٔ رم', 'گیگابایت'],
    'disk_gb' => ['فضای دیسک', 'گیگابایت'],
];
?>
    <h2 id="custom-resources-title">منابع سرور</h2>
    <div class="custom-order-resources">
      <?php foreach ($fields as $name => $field): ?>
        <?php [$label, $unit] = $resources[$name]; ?>
        <div class="custom-order-resource">
          <div class="custom-order-resource-head">
            <label for="custom-<?= $name ?>"><?= $label ?> <small>(<?= $unit ?>)</small></label>
            <div class="custom-order-stepper">
              <button type="button" data-resource-step="1" aria-label="افزایش <?= $label ?>" hidden>+</button>
              <input class="panel-field" id="custom-<?= $name ?>" type="number" dir="ltr" inputmode="numeric"
                     <?= isset($field['allowed']) ? 'data-allowed="' . implode(',', $field['allowed']) . '"' : '' ?>
                     name="<?= $name ?>" min="<?= $field['min'] ?>" max="<?= $field['max'] ?>" step="<?= $field['step'] ?>" value="<?= $field['value'] ?>"
                     aria-describedby="custom-range-<?= $name ?>" required>
              <button type="button" data-resource-step="-1" aria-label="کاهش <?= $label ?>" hidden>−</button>
            </div>
          </div>
          <input type="range" dir="ltr" class="custom-order-slider" data-resource-slider="<?= $name ?>"
                 min="<?= $field['min'] ?>" max="<?= $field['max'] ?>" step="<?= $field['step'] ?>" value="<?= $field['value'] ?>"
                 aria-label="تنظیم <?= $label ?> به <?= $unit ?>" hidden>
          <div class="custom-order-scale" data-resource-scale="<?= $name ?>" dir="ltr" aria-hidden="true" hidden>
            <span><?= PersianDate::digits((string)$field['min']) ?></span>
            <span><?= PersianDate::digits((string)$field['max']) ?></span>
          </div>
          <small id="custom-range-<?= $name ?>">
            <?= PersianDate::digits((string)$field['min']) ?><?= $field['min'] !== $field['max'] ? ' تا ' . PersianDate::digits((string)$field['max']) : '' ?> <?= $unit ?>
          </small>
        </div>
      <?php endforeach; ?>
    </div>
    <p data-quote-adjustments role="status" class="custom-order-adjustments" hidden></p>
