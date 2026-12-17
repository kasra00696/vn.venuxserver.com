<?php
$today = new DateTimeImmutable('today');
$persianDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
$serviceStatuses = [
  'active' => ['فعال', 'bg-emerald-500/10 service-card-active'],
  'pending' => ['در انتظار راه‌اندازی', 'bg-amber-500/10 service-card-warning'],
  'suspended' => ['معلق', 'bg-rose-500/10 service-card-suspended'],
];
?>

<style>
  .service-card-active { color: #047857; }
  .service-card-warning { color: #92400e; }
  .service-card-suspended { color: #be123c; }
  [data-theme="navy"] .service-card-active { color: #6ee7b7; }
  [data-theme="navy"] .service-card-warning { color: #fcd34d; }
  [data-theme="navy"] .service-card-suspended { color: #fda4af; }
</style>

<div class="grid gap-4" style="grid-template-columns: repeat(auto-fill, minmax(min(100%, 16rem), 1fr))">
  <?php foreach ($serviceCards as $svc): ?>
    <?php
    $serviceId = (int)$svc['id'];
    [$statusLabel, $statusClass] = $serviceStatuses[$svc['status']] ?? ['نامشخص', 'bg-[var(--bg-card)] text-[var(--text-secondary)]'];
    if (!empty($svc['pending_operation'])) {
        [$statusLabel, $statusClass] = ['در دست بررسی', 'bg-amber-500/10 service-card-warning'];
    }
    $ip = trim($svc['ip_address'] ?? '');
    $hostname = trim($svc['hostname'] ?? '');
    $name = trim($svc['server_name'] ?? '');
    $product = trim($svc['product_name'] ?? '') ?: 'سرویس';
    $isRecurring = !empty($svc['is_recurring']);
    $cycleLabel = \VnServer\Core\PricingEngine::BILLING_CYCLES[$svc['billing_cycle'] ?? '']['label'] ?? 'دورهٔ نامشخص';
    $dueDate = $isRecurring ? ($svc['next_due_date'] ?? '') : '';
    $due = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
    $days = $due && $due->format('Y-m-d') === $dueDate ? (int)$today->diff($due)->format('%r%a') : null;
    $dayCount = $days === null ? '' : strtr((string)abs($days), $persianDigits);
    $rate = $svc['current_monthly_rate_irr'] ?? null;
    ?>
    <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] transition-colors shadow-sm">
      <header class="p-4 border-b border-[var(--border-subtle)]">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
          <span class="text-xs text-[var(--text-secondary)]">سرویس <bdi dir="ltr">#<?= $serviceId ?></bdi></span>
          <span class="vn-badge px-2.5 py-1 text-xs font-bold <?= $statusClass ?>"><?= $statusLabel ?></span>
        </div>
        <h3 class="font-bold text-sm leading-relaxed text-[var(--text-primary)]" style="overflow-wrap: anywhere">
          <?= htmlspecialchars($name !== '' ? $name : $product) ?>
        </h3>
        <?php if ($name !== '' && $product !== $name): ?>
          <p class="mt-1 text-xs text-[var(--text-secondary)]" style="overflow-wrap: anywhere"><?= htmlspecialchars($product) ?></p>
        <?php endif; ?>
      </header>

      <dl class="flex-1 p-4 space-y-3 text-xs">
        <div class="flex flex-wrap items-baseline justify-between gap-2 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] px-3 py-2">
          <dt class="text-[var(--text-secondary)]">زمان تا تمدید</dt>
          <dd class="font-bold <?= $days !== null && $days <= 7 ? 'service-card-warning' : 'text-[var(--text-primary)]' ?>">
            <?php if ($days === null): ?>
              <?= $isRecurring ? 'ثبت نشده' : 'بدون تمدید دوره‌ای' ?>
            <?php elseif ($days === 0): ?>
              امروز
            <?php elseif ($days > 0): ?>
              <?= $dayCount ?> روز مانده
            <?php else: ?>
              <?= $dayCount ?> روز از موعد گذشته
            <?php endif; ?>
          </dd>
        </div>
        <div class="flex flex-wrap items-baseline justify-between gap-2">
          <dt class="text-[var(--text-secondary)]">آدرس آی‌پی</dt>
          <dd class="min-w-0 font-bold text-[var(--text-primary)]" style="overflow-wrap: anywhere">
            <?php if ($ip !== ''): ?>
              <bdi dir="ltr"><?= htmlspecialchars($ip) ?></bdi>
            <?php else: ?>
              تخصیص نیافته
            <?php endif; ?>
          </dd>
        </div>
        <?php if ($hostname !== ''): ?>
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <dt class="text-[var(--text-secondary)]">نام میزبان</dt>
            <dd class="min-w-0 text-[var(--text-primary)]" style="overflow-wrap: anywhere"><bdi dir="ltr"><?= htmlspecialchars($hostname) ?></bdi></dd>
          </div>
        <?php endif; ?>
        <?php if ($isRecurring): ?>
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <dt class="text-[var(--text-secondary)]">آخرین نرخ ماهانه</dt>
            <dd class="font-bold text-[var(--text-primary)]"><?= $rate > 0 ? number_format($rate / 10, $rate % 10 ? 1 : 0) . ' تومان' : 'ثبت نشده' ?></dd>
          </div>
        <?php endif; ?>
      </dl>

      <footer class="px-4 py-3 bg-[var(--bg-card)] border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs text-[var(--text-secondary)]"><?= $isRecurring ? htmlspecialchars($cycleLabel) : 'خرید یک‌باره' ?></span>
        <?php if (\VnServer\Core\ServiceCancellation::customerAllowed($svc)): ?>
          <a href="/client/services/<?= $serviceId ?>?cancel=1#cancel-service" class="service-card-suspended text-xs font-bold px-3 py-2 hover:underline">لغو سرویس</a>
        <?php endif; ?>
        <a href="/client/services/<?= $serviceId ?>" class="px-3 py-2 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] hover:bg-[var(--accent-vivid)] hover:text-white transition-colors text-xs font-bold flex items-center gap-1">
          <span><?= $svc['status'] === 'active' ? 'مدیریت سرویس' : 'جزئیات سرویس' ?><span class="sr-only"> شمارهٔ <?= $serviceId ?></span></span>
          <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
        </a>
      </footer>
    </article>
  <?php endforeach; ?>
</div>
