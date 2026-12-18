<?php
use VnServer\Core\CustomBuild;

$diskType = isset($diskOptions[$baseProduct['disk_type'] ?? '']) ? $baseProduct['disk_type'] : array_key_first($diskOptions);
$fields = $diskOptions[$diskType] ?? [];
$ipOptions = $baseProduct ? CustomBuild::ipOptions($baseProduct, $rates) : [];
?>
<?php if (!$fields): ?>
  <p class="text-[var(--text-secondary)]">سفارش سفارشی در حال حاضر در دسترس نیست.</p>
  <a class="font-bold text-[var(--accent-vivid)]" href="/client/store">مشاهدهٔ پلن‌های فعال</a>
<?php else: ?>
  <form data-resource-quote method="get" action="/order/checkout" class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 space-y-5">
    <input type="hidden" name="product" value="<?= htmlspecialchars($baseProduct['slug']) ?>">
    <input type="hidden" name="is_custom" value="1">
    <input type="hidden" name="custom_server_id" value="<?= (int)$baseProduct['server_id'] ?>">
    <p class="text-sm text-[var(--text-secondary)]"><?= htmlspecialchars($baseProduct['name']) ?></p>
    <?php if ($ratios): ?>
      <ul class="space-y-1 text-xs text-[var(--text-secondary)]">
        <?php foreach ($ratios as $key => $range): ?>
          <li><?= CustomBuild::RATIOS[$key][0] ?>
            <?= isset($range['min']) ? ' · حداقل ' . \VnServer\Core\PersianDate::digits((string)$range['min']) : '' ?>
            <?= isset($range['max']) ? ' · حداکثر ' . \VnServer\Core\PersianDate::digits((string)$range['max']) : '' ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <div class="grid gap-4 sm:grid-cols-2">
      <?php foreach ($fields as $name => $field): ?>
        <label class="block text-sm font-bold space-y-1">
          <span><?= $field['label'] ?></span>
          <input class="panel-field w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-2" type="number" dir="ltr"
                 name="<?= $name ?>" min="<?= $field['min'] ?>" max="<?= $field['max'] ?>" step="<?= $field['step'] ?>" value="<?= $field['value'] ?>" required>
        </label>
      <?php endforeach; ?>
      <label class="block text-sm font-bold space-y-1">
        <span>نوع دیسک</span>
        <select name="disk_type" data-disk-options="<?= htmlspecialchars(json_encode($diskOptions, JSON_THROW_ON_ERROR)) ?>" class="panel-field w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-2">
          <?php foreach (array_keys($diskOptions) as $type): ?>
            <option value="<?= $type ?>" <?= $type === $diskType ? 'selected' : '' ?>><?= $type === 'nvme' ? 'NVMe' : 'SSD' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="block text-sm font-bold space-y-1">
        <span>تعداد آی‌پی</span>
        <select name="ips" class="panel-field w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-2">
          <?php foreach ($ipOptions as $ips): ?>
            <option value="<?= $ips ?>" <?= $ips === (int)$baseProduct['default_ips'] ? 'selected' : '' ?>><?= $ips ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="block text-sm font-bold space-y-1">
        <span>دورهٔ پرداخت</span>
        <select name="billing_cycle" class="panel-field w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-2">
          <?php foreach (\VnServer\Core\PricingEngine::BILLING_CYCLES as $cycle => $info): ?>
            <option value="<?= htmlspecialchars($cycle) ?>"><?= htmlspecialchars($info['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <p data-quote-price role="status" class="text-sm font-bold text-[var(--text-primary)]"></p>
    <p data-quote-adjustments role="status" class="text-sm text-[var(--text-secondary)]"></p>
    <div class="flex flex-wrap gap-3">
      <button data-quote-retry type="button" hidden class="rounded-xl border border-[var(--border-subtle)] px-4 py-2 text-sm font-bold">استعلام دوباره</button>
      <button type="submit" class="rounded-xl bg-[var(--accent-vivid)] px-4 py-2 text-sm font-bold text-white disabled:opacity-50">بازبینی و تأیید سفارش</button>
    </div>
  </form>
  <script src="/assets/resource-quote.js?v=2" defer></script>
<?php endif; ?>
