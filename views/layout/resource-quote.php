<?php
use VnServer\Core\CustomBuild;
use VnServer\Core\PersianDate;
use VnServer\Core\PricingEngine;

$diskType = $baseProduct['disk_type'];
$network = CustomBuild::network($baseProduct);
$portCount = ($network['type'] ?? null) === 'port' ? $network['default'] : null;
$ipLabel = ($network['type'] ?? null) === 'ip' ? 'تعداد آی‌پی اختصاصی' : 'تعداد آی‌پی';
$ipOptions = CustomBuild::ipOptions($baseProduct, $rates);
$defaultIps = (int)$baseProduct['default_ips'];
$selectedIps = in_array($defaultIps, $ipOptions, true) ? $defaultIps : $ipOptions[0];
$resources = [
    'cpu' => ['پردازنده', 'هسته'],
    'ram_gb' => ['حافظهٔ رم', 'گیگابایت'],
    'disk_gb' => ['فضای دیسک', 'گیگابایت'],
];
?>
<form data-resource-quote method="post" action="/order/process" class="custom-order-form">
  <?= \VnServer\Core\Csrf::field() ?>
  <input type="hidden" name="product_id" value="<?= (int)$baseProduct['id'] ?>">
  <input type="hidden" name="checkout_key" value="">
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
          <small id="custom-range-<?= $name ?>">
            <?= PersianDate::digits((string)$field['min']) ?><?= $field['min'] !== $field['max'] ? ' تا ' . PersianDate::digits((string)$field['max']) : '' ?> <?= $unit ?>
          </small>
        </div>
      <?php endforeach; ?>
    </div>
    <p data-quote-adjustments role="status" class="custom-order-adjustments" hidden></p>
    <div class="custom-order-options">
      <?php if ($portCount !== null): ?>
      <input type="hidden" name="ips" value="1">
      <label>تعداد پورت
        <?php if ($network['min'] < $network['max']): ?>
        <select name="ports" class="panel-field">
          <?php for ($count = $network['min']; $count <= $network['max']; $count++): ?>
            <option value="<?= $count ?>" <?= $count === $portCount ? 'selected' : '' ?>><?= PersianDate::digits((string)$count) ?></option>
          <?php endfor; ?>
        </select>
        <?php else: ?>
        <input type="hidden" name="ports" value="<?= $portCount ?>">
        <input class="panel-field" data-port-count readonly value="<?= PersianDate::digits((string)$portCount) ?>">
        <?php endif; ?>
      </label>
      <?php else: ?>
      <label>
        <?= $ipLabel ?>
        <select name="ips" class="panel-field">
          <?php foreach ($ipOptions as $ips): ?>
            <option value="<?= $ips ?>" <?= $ips === $selectedIps ? 'selected' : '' ?>><?= PersianDate::digits((string)$ips) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php endif; ?>
    </div>
    <section class="custom-order-delivery" aria-labelledby="custom-delivery-title">
      <h2 id="custom-delivery-title">تنظیمات تحویل</h2>
      <label for="custom-server-name">نام سرور در پنل
        <input class="panel-field" id="custom-server-name" name="server_name" value="سرور من" maxlength="150" required>
      </label>
      <?php if ($needsHostname): ?>
      <label for="custom-hostname">نام میزبان
        <input class="panel-field" id="custom-hostname" name="hostname" dir="ltr" spellcheck="false"
               value="vm-<?= bin2hex(random_bytes(6)) ?>.venuxserver.com" maxlength="150" required>
      </label>
      <?php endif; ?>
      <label data-os-field hidden>سیستم‌عامل
        <select class="panel-field" name="os_template" disabled></select>
      </label>
    </section>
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
      <?php foreach (['cpu_model' => 'مدل پردازنده', 'ram_type' => 'نوع رم'] as $key => $title): ?>
        <div><dt><?= $title ?></dt><dd dir="auto" data-hardware="<?= $key ?>"><?= htmlspecialchars($baseProduct[$key] ?? '—') ?></dd></div>
      <?php endforeach; ?>
      <div><dt>نوع دیسک</dt><dd data-summary-disk><?= ['ssd' => 'SSD', 'nvme' => 'NVMe'][$diskType] ?? '—' ?></dd></div>
      <?php if ($portCount !== null): ?>
      <div><dt>تعداد پورت</dt><dd <?= $network['min'] < $network['max'] ? 'data-summary-option="ports"' : 'data-summary-ports' ?>><?= PersianDate::digits((string)$portCount) ?></dd></div>
      <?php else: ?>
      <div><dt><?= $ipLabel ?></dt><dd data-summary-option="ips"><?= PersianDate::digits((string)$selectedIps) ?></dd></div>
      <?php endif; ?>
    </dl>
    <label class="custom-order-cycle">
      دورهٔ پرداخت
      <select name="billing_cycle" class="panel-field">
        <?php foreach (PricingEngine::BILLING_CYCLES as $cycle => $info): ?>
          <option value="<?= htmlspecialchars($cycle) ?>"><?= htmlspecialchars($info['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label for="custom-coupon">کد تخفیف (اختیاری)
      <input class="panel-field" id="custom-coupon" name="coupon_code" dir="ltr" maxlength="50" autocomplete="off" spellcheck="false">
    </label>
    <div class="custom-order-total">
      <span>مبلغ قابل پرداخت</span>
      <output data-quote-price aria-live="polite">در حال استعلام قیمت…</output>
      <small data-quote-discount hidden></small>
      <small data-quote-payment hidden></small>
    </div>
    <p data-quote-status role="status" class="custom-order-status" hidden></p>
    <button data-quote-retry type="button" class="custom-order-retry" hidden>استعلام دوباره</button>
    <button type="submit" class="custom-order-submit" disabled>خرید</button>
  </aside>
  <div class="custom-order-mobile" data-quote-mobile hidden>
    <a href="#custom-summary-title" class="custom-order-mobile-total">
      <span data-quote-period>مبلغ دوره</span>
      <strong data-quote-price>—</strong>
    </a>
    <button type="submit" class="custom-order-submit" disabled>خرید</button>
  </div>
</form>
<script src="/assets/resource-quote.js?v=9" defer></script>
