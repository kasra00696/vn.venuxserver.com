<?php
$fields = [];
$diskOptions = [];
$ipOptions = [];
if ($baseProduct) {
    foreach ([
        'cpu' => ['پردازنده (هسته)', 'cpu_core', 1, 32, 'min_cpu', 'max_cpu', 'default_cpu'],
        'ram_gb' => ['حافظه (گیگابایت)', 'ram_gb', 1, 64, 'min_ram_gb', 'max_ram_gb', 'default_ram_gb'],
        'nvme' => ['فضای ذخیره‌سازی (گیگابایت)', 'disk_nvme_gb', 10, 1000, 'min_disk_gb', 'max_disk_gb', 'default_disk_gb'],
        'ssd' => ['فضای ذخیره‌سازی (گیگابایت)', 'disk_ssd_gb', 10, 1000, 'min_disk_gb', 'max_disk_gb', 'default_disk_gb'],
    ] as $name => [$label, $rateKey, $minimum, $maximum, $minKey, $maxKey, $defaultKey]) {
        $rate = $rates[$rateKey] ?? [];
        $minimum = (int)($baseProduct[$minKey] ?? $minimum);
        $maximum = (int)($baseProduct[$maxKey] ?? $maximum);
        $step = max(1, (int)($rate['step_value'] ?? 1));
        $origin = (int)($rate['min_value'] ?? 0);
        $min = $origin + (int)ceil(max(0, max(1, $minimum) - $origin) / $step) * $step;
        $max = min($maximum, (int)($rate['max_value'] ?? $maximum));
        if ($min > $max) {
            continue;
        }
        $value = $min + intdiv(max(0, min($max, (int)$baseProduct[$defaultKey]) - $min), $step) * $step;
        $field = compact('label', 'min', 'max', 'step', 'value');
        if (in_array($name, ['nvme', 'ssd'], true)) {
            $diskOptions[$name] = $field;
        } else {
            $fields[$name] = $field;
        }
    }
    $ipOptions = [1];
    $ipRate = $rates['extra_ip'] ?? [];
    $ipStart = (int)($ipRate['min_value'] ?? 0);
    $ipStep = max(1, (int)($ipRate['step_value'] ?? 1));
    for ($extra = $ipStart; $extra <= min(7, (int)($ipRate['max_value'] ?? 7)); $extra += $ipStep) {
        if ($extra > 0) {
            $ipOptions[] = $extra + 1;
        }
    }
    $diskType = isset($diskOptions[$baseProduct['disk_type']]) ? $baseProduct['disk_type'] : array_key_first($diskOptions);
    if ($diskType && count($fields) === 2) {
        $fields['disk_gb'] = $diskOptions[$diskType];
    } else {
        $fields = [];
    }
}
?>
<?php if (!$fields): ?>
  <p class="text-[var(--text-secondary)]">سفارش سفارشی در حال حاضر در دسترس نیست.</p>
  <a class="font-bold text-[var(--accent-vivid)]" href="/configure#servers">مشاهدهٔ پلن‌های فعال</a>
<?php else: ?>
  <form data-resource-quote method="get" action="/order/checkout" class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 space-y-5">
    <input type="hidden" name="product" value="<?= htmlspecialchars($baseProduct['slug']) ?>">
    <input type="hidden" name="is_custom" value="1">
    <p class="text-sm text-[var(--text-secondary)]"><?= htmlspecialchars($baseProduct['name']) ?></p>
    <div class="grid gap-4 sm:grid-cols-2">
      <?php foreach ($fields as $name => $field): ?>
        <label class="block text-sm font-bold space-y-1">
          <span><?= $field['label'] ?></span>
          <input class="panel-field w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-2" type="number" dir="ltr"
                 name="<?= $name ?>" min="<?= $field['min'] ?>" max="<?= $field['max'] ?>" step="<?= $name === 'ips' ? 1 : $field['step'] ?>" value="<?= $field['value'] ?>" required>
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
    <div class="flex flex-wrap gap-3">
      <button data-quote-retry type="button" hidden class="rounded-xl border border-[var(--border-subtle)] px-4 py-2 text-sm font-bold">استعلام دوباره</button>
      <button type="submit" class="rounded-xl bg-[var(--accent-vivid)] px-4 py-2 text-sm font-bold text-white disabled:opacity-50">بازبینی و تأیید سفارش</button>
    </div>
  </form>
  <script src="/assets/resource-quote.js" defer></script>
<?php endif; ?>
