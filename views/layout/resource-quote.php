<?php
use VnServer\Core\CustomBuild;
use VnServer\Core\PersianDate;
use VnServer\Core\PricingEngine;

$diskType = isset($diskOptions[$baseProduct['disk_type']]) ? $baseProduct['disk_type'] : array_key_first($diskOptions);
$fields = $diskOptions[$diskType];
$ipOptions = CustomBuild::ipOptions($baseProduct, $rates);
$defaultIps = (int)$baseProduct['default_ips'];
$selectedIps = in_array($defaultIps, $ipOptions, true) ? $defaultIps : $ipOptions[0];
$resources = [
    'cpu' => ['پردازنده', 'هسته'],
    'ram_gb' => ['حافظهٔ رم', 'گیگابایت'],
    'disk_gb' => ['فضای دیسک', 'گیگابایت'],
];
?>
<form data-resource-quote method="get" action="/order/checkout" class="custom-order-form">
  <input type="hidden" name="product" value="<?= htmlspecialchars($baseProduct['slug']) ?>">
  <input type="hidden" name="is_custom" value="1">
  <input type="hidden" name="custom_server_id" value="<?= (int)$baseProduct['server_id'] ?>">

  <section class="custom-order-card" aria-labelledby="custom-resources-title">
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
          <small id="custom-range-<?= $name ?>" data-resource-range="<?= $name ?>" data-unit="<?= $unit ?>">
            <?= PersianDate::digits((string)$field['min']) ?><?= $field['min'] !== $field['max'] ? ' تا ' . PersianDate::digits((string)$field['max']) : '' ?> <?= $unit ?>
          </small>
        </div>
      <?php endforeach; ?>
    </div>
    <p data-quote-adjustments role="status" class="custom-order-adjustments" hidden></p>
    <div class="custom-order-options">
      <label>
        نوع دیسک
        <select name="disk_type" data-disk-options="<?= htmlspecialchars(json_encode($diskOptions, JSON_THROW_ON_ERROR)) ?>" class="panel-field">
          <?php foreach (array_keys($diskOptions) as $type): ?>
            <option value="<?= $type ?>" <?= $type === $diskType ? 'selected' : '' ?>><?= $type === 'nvme' ? 'NVMe' : 'SSD' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>
        تعداد آی‌پی
        <select name="ips" class="panel-field">
          <?php foreach ($ipOptions as $ips): ?>
            <option value="<?= $ips ?>" <?= $ips === $selectedIps ? 'selected' : '' ?>><?= PersianDate::digits((string)$ips) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
  </section>

  <aside class="custom-order-card custom-order-summary" aria-labelledby="custom-summary-title">
    <h2 id="custom-summary-title">خلاصهٔ سفارش</h2>
    <dl class="custom-order-details">
      <div><dt>گروه محصول</dt><dd><?= htmlspecialchars($group['name']) ?></dd></div>
      <?php if (empty($baseProduct['custom_only'])): ?>
        <div><dt>پلن پایه</dt><dd><?= htmlspecialchars($baseProduct['name']) ?></dd></div>
      <?php endif; ?>
    </dl>
    <dl class="custom-order-details custom-order-selection">
      <?php foreach ($fields as $name => $field): ?>
        <?php [$label, $unit] = $resources[$name]; ?>
        <div><dt><?= $label ?></dt><dd data-summary-resource="<?= $name ?>" data-unit="<?= $unit ?>"><?= PersianDate::digits((string)$field['value']) ?> <?= $unit ?></dd></div>
      <?php endforeach; ?>
      <div><dt>نوع دیسک</dt><dd data-summary-option="disk_type"><?= $diskType === 'nvme' ? 'NVMe' : 'SSD' ?></dd></div>
      <div><dt>تعداد آی‌پی</dt><dd data-summary-option="ips"><?= PersianDate::digits((string)$selectedIps) ?></dd></div>
    </dl>
    <label class="custom-order-cycle">
      دورهٔ پرداخت
      <select name="billing_cycle" class="panel-field">
        <?php foreach (PricingEngine::BILLING_CYCLES as $cycle => $info): ?>
          <option value="<?= htmlspecialchars($cycle) ?>"><?= htmlspecialchars($info['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="custom-order-total">
      <span>مبلغ دوره</span>
      <output data-quote-price aria-live="polite">در مرحلهٔ بعد محاسبه می‌شود.</output>
      <?php if (!empty($baseProduct['custom_only'])): ?>
        <small>هزینهٔ احتمالی گزینه‌های تحویل در بازبینی سفارش محاسبه می‌شود.</small>
      <?php endif; ?>
    </div>
    <p data-quote-status role="status" class="custom-order-status" hidden></p>
    <button data-quote-retry type="button" class="custom-order-retry" hidden>استعلام دوباره</button>
    <button type="submit" class="custom-order-submit">ادامه و بازبینی سفارش</button>
  </aside>
  <div class="custom-order-mobile" data-quote-mobile hidden>
    <a href="#custom-summary-title" class="custom-order-mobile-total">
      <span data-quote-period>مبلغ دوره</span>
      <strong data-quote-price>—</strong>
    </a>
    <button type="submit" class="custom-order-submit" disabled>ادامهٔ سفارش</button>
  </div>
</form>
<script src="/assets/resource-quote.js?v=4" defer></script>
