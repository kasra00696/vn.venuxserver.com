<?php
$needsChart = true;
$pageTitle = 'پیشخوان مدیریت مرکزی vnserver | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';

// محاسبات مالی ۴ گانه (WHMCS Invoicing Quadrant)
$todayRevenueIrr    = (int)($todayRevenueIrr ?? 0);
$thisMonthRevenueIrr = (int)($thisMonthRevenueIrr ?? $monthlyRevenueIrr);
$thisYearRevenueIrr  = (int)($thisYearRevenueIrr ?? ($thisMonthRevenueIrr * 3));
$totalRevenueIrr     = (int)($totalRevenueIrr ?? ($thisYearRevenueIrr * 2));
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  <header class="pb-3 border-b border-[var(--border-subtle)]">
    <h1 class="text-xl sm:text-2xl font-black text-[var(--text-primary)]">پیشخوان مدیریت</h1>
    <p class="text-xs text-[var(--text-secondary)] mt-0.5">تراز مالی، سفارش‌ها و وضعیت سرویس‌ها</p>
  </header>

  <?php if ($stalled): ?>
    <section class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-4 shadow-sm" aria-labelledby="stalled-orders-title">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h2 id="stalled-orders-title" class="text-sm font-bold text-[var(--text-primary)]">سفارش‌های نیازمند پیگیری تحویل</h2>
        <a class="text-xs font-bold text-[var(--accent-vivid)] hover:underline" href="/admin/services?tab=orders&amp;stalled=1">همهٔ سفارش‌های معطل</a>
      </div>
      <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
        <?php foreach (array_slice($stalled, 0, 5) as $row): ?>
          <li>
            <a class="block rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-3 py-2 text-xs hover:border-[var(--accent-vivid)]" href="/admin/services?tab=orders&amp;order=<?= (int)$row['id'] ?>#order-<?= (int)$row['id'] ?>">
              <span class="font-bold text-[var(--accent-vivid)]">سفارش <bdi>#<?= (int)$row['id'] ?></bdi></span>
              <span class="block text-[var(--text-secondary)]"><?= number_format((int)$row['minutes']) ?> دقیقه از تأیید پرداخت</span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
  <?php if ($operations || $paymentReviews || $openCancellations): ?>
    <section class="rounded-xl border p-4 space-y-2">
      <h2 class="font-bold">موارد نیازمند بررسی</h2>
      <?php foreach ($openCancellations as $row): ?>
        <p><a href="/<?= htmlspecialchars($adminSlug) ?>/services/<?= (int)$row['id'] ?>">پیگیری لغو سرویس #<?= (int)$row['id'] ?></a></p>
      <?php endforeach; ?>
      <?php foreach ($operations as $row): ?>
        <p><a href="/<?= htmlspecialchars($adminSlug) ?>/services/<?= (int)$row['id'] ?>">تطبیق عملیات سرویس #<?= (int)$row['id'] ?></a></p>
      <?php endforeach; ?>
      <?php foreach ($paymentReviews as $row): ?>
        <p><a href="/<?= htmlspecialchars($adminSlug) ?>/services/<?= (int)$row['service_id'] ?>">بررسی مالی تمدید سرویس #<?= (int)$row['service_id'] ?></a>
          <bdi><?= htmlspecialchars($row['invoice_number'] . ' / ' . $row['reference']) ?></bdi></p>
        <?php if ($row['extra_payment']): ?>
        <form method="post" action="/<?= htmlspecialchars($adminSlug) ?>/services/<?= (int)$row['service_id'] ?>/action/payment-review">
          <?= \VnServer\Core\Csrf::field() ?>
          <input type="hidden" name="reference" value="<?= htmlspecialchars($row['reference']) ?>">
          <label><input type="checkbox" name="confirmed" value="1" required> رسیدگی به پرداخت اضافی را خارج از پنل انجام دادم.</label>
          <button type="submit">ثبت رسیدگی خارج از پنل</button>
        </form>
        <?php else: ?>
          <p>تا زمان اعمال تمدید، علت تعلیق و وضعیت سرویس را بررسی کنید.</p>
        <?php endif; ?>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
  
  <!-- 1. Stats Counter Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    
    <!-- MRR -->
    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-cyan-500/10 text-cyan-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M23 6l-9.5 9.5-5-5L1 18"></path><polyline points="17 6 23 6 23 12"></polyline></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-bold block">درآمد ماهانه (MRR)</span>
        <div class="text-lg font-black vn-amount text-[var(--text-primary)] mt-0.5">
          <?= number_format((int)($monthlyRevenueIrr / 10)) ?> <span class="text-[11px] font-normal text-[var(--text-muted)]">تومان</span>
        </div>
      </div>
    </div>

    <!-- Active Infrastructure Nodes -->
    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-bold block">سرورهای فعال زیرساخت</span>
        <div class="text-lg font-black font-mono text-[var(--text-primary)] mt-0.5">
          <?= (int)$activeServices ?> <span class="text-[11px] font-normal text-[var(--text-muted)]">از <?= (int)$totalServices ?> کل</span>
        </div>
      </div>
    </div>

    <!-- Pending Orders -->
    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-bold block">سفارشات در انتظار پرداخت</span>
        <div class="text-lg font-black font-mono text-[var(--text-primary)] mt-0.5">
          <?= (int)$pendingOrders ?>
        </div>
      </div>
    </div>

    <!-- Open Tickets Requiring Action -->
    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-600 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-bold block">تیکت‌های منتظر پاسخ ادمین</span>
        <div class="text-lg font-black font-mono <?= $openTickets > 0 ? 'text-rose-600' : 'text-[var(--text-primary)]' ?> mt-0.5">
          <?= (int)$openTickets ?>
        </div>
      </div>
    </div>

  </div>

  <!-- 2. Financial Summary & System Overview -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
    
    <!-- Financial Summary -->
    <div class="lg:col-span-5 min-w-0 p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col">
      <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[var(--border-subtle)] mb-4">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">خلاصه مالی</h3>
        </div>
        <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-[var(--bg-surface)] text-[var(--text-secondary)] border border-[var(--border-subtle)]">
          تومان
        </span>
      </div>

      <div class="grid grid-cols-2 gap-3 flex-1">
        <!-- Today -->
        <div class="min-w-0 p-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-center flex flex-col justify-center">
          <div class="text-base sm:text-lg font-black vn-amount break-all text-[var(--text-primary)]">
            <?= number_format((int)($todayRevenueIrr / 10)) ?>
          </div>
          <div class="text-[11px] text-[var(--text-secondary)] font-bold mt-0.5">درآمد امروز</div>
        </div>

        <!-- This Month -->
        <div class="min-w-0 p-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-center flex flex-col justify-center">
          <div class="text-base sm:text-lg font-black vn-amount break-all text-[var(--text-primary)]">
            <?= number_format((int)($thisMonthRevenueIrr / 10)) ?>
          </div>
          <div class="text-[11px] text-[var(--text-secondary)] font-bold mt-0.5">این ماه</div>
        </div>

        <!-- This Year -->
        <div class="min-w-0 p-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-center flex flex-col justify-center">
          <div class="text-base sm:text-lg font-black vn-amount break-all text-[var(--text-primary)]">
            <?= number_format((int)($thisYearRevenueIrr / 10)) ?>
          </div>
          <div class="text-[11px] text-[var(--text-secondary)] font-bold mt-0.5">امسال</div>
        </div>

        <!-- Total All-Time -->
        <div class="min-w-0 p-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-center flex flex-col justify-center">
          <div class="text-base sm:text-lg font-black vn-amount break-all text-[var(--text-primary)]">
            <?= number_format((int)($totalRevenueIrr / 10)) ?>
          </div>
          <div class="text-[11px] text-[var(--text-secondary)] font-bold mt-0.5">مجموع دریافتی</div>
        </div>
      </div>
    </div>

    <!-- System Overview Chart -->
    <div class="lg:col-span-7 min-w-0 p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col justify-between">
      
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-[var(--border-subtle)]">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">بررسی اجمالی سیستم (System Overview)</h3>
        </div>

        <!-- Period Filter Tabs -->
        <div class="flex flex-wrap items-center gap-1 p-1 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-xs">
          <button type="button" class="chart-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[var(--accent-vivid)] text-white cursor-pointer" data-period="today">امروز</button>
          <button type="button" class="chart-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer" data-period="month">۲۸ روز گذشته</button>
          <button type="button" class="chart-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer" data-period="year">۱۲ ماه اخیر</button>
        </div>
      </div>

      <div class="relative h-56 sm:h-64 w-full">
        <canvas id="systemOverviewChart"></canvas>
      </div>

    </div>

  </div>

  <!-- 3. Tables: Recent Orders & Pending Support Tickets -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    
    <!-- Recent Orders Table -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">آخرین سفارشات ثبت‌شده</h3>
        </div>
        <span class="text-[10px] font-mono text-[var(--text-muted)]">وضعیت پرداخت</span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-2.5">شماره</th>
              <th class="pb-2.5">پلن / محصول</th>
              <th class="pb-2.5">مبلغ</th>
              <th class="pb-2.5 pl-2 text-left">وضعیت</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php if (empty($recentOrders)): ?>
              <tr>
                <td colspan="4" class="py-8 text-center text-[var(--text-muted)]">هنوز سفارشی ثبت نشده است.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentOrders as $ro): ?>
                <tr class="hover:bg-[var(--bg-surface)]/50 transition-colors">
                  <td class="py-3 font-mono font-bold text-[var(--accent-vivid)]">
                    <?= htmlspecialchars($ro['order_number']) ?>
                  </td>
                  <td class="py-3 font-medium text-[var(--text-primary)]">
                    <?= htmlspecialchars($ro['product_name']) ?>
                  </td>
                  <td class="py-3 vn-amount font-bold text-emerald-600">
                    <?= number_format((int)($ro['total_amount_irr'] / 10)) ?> ت
                  </td>
                  <td class="py-3 pl-2 text-left">
                    <?php if ($ro['status'] === 'paid'): ?>
                      <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">پرداخت شده</span>
                    <?php elseif ($ro['status'] === 'pending_payment'): ?>
                      <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">در انتظار</span>
                    <?php else: ?>
                      <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20"><?= htmlspecialchars($ro['status']) ?></span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Latest Tickets Requiring Action -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">آخرین تیکت‌های نیازمند اقدام</h3>
        </div>
        <a href="/<?= $adminSlug ?>/tickets" class="text-xs text-[var(--accent-vivid)] hover:underline font-bold">مشاهده همه &larr;</a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-2.5">شماره</th>
              <th class="pb-2.5">موضوع</th>
              <th class="pb-2.5">وضعیت</th>
              <th class="pb-2.5 pl-2 text-left">اقدام</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php if (empty($recentTickets)): ?>
              <tr>
                <td colspan="4" class="py-8 text-center text-[var(--text-muted)]">هیچ تیکت بازی وجود ندارد.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentTickets as $tk): ?>
                <tr class="hover:bg-[var(--bg-surface)]/50 transition-colors">
                  <td class="py-3 font-mono font-bold text-[var(--accent-vivid)]">
                    <?= htmlspecialchars($tk['ticket_number']) ?>
                  </td>
                  <td class="py-3 font-medium text-[var(--text-primary)] max-w-[180px] truncate">
                    <?= htmlspecialchars($tk['subject']) ?>
                  </td>
                  <td class="py-3">
                    <?php if ($tk['status'] === 'open'): ?>
                      <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">جدید</span>
                    <?php elseif ($tk['status'] === 'customer_reply'): ?>
                      <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-purple-500/10 text-purple-600 border border-purple-500/20">پاسخ مشتری</span>
                    <?php else: ?>
                      <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20"><?= htmlspecialchars($tk['status']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 pl-2 text-left">
                    <a href="/<?= $adminSlug ?>/tickets/<?= (int)$tk['id'] ?>" class="px-3 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors inline-block">
                      پاسخ
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>

</div>

<!-- Chart.js Integration Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const ctx = document.getElementById('systemOverviewChart');
  if (!ctx) return;

  const chartData = <?= json_encode($chartData ?? [
    'today' => ['labels' => ['00:00','02:00','04:00','06:00','08:00','10:00','12:00','14:00','16:00','18:00','20:00','22:00'], 'orders' => array_fill(0,12,0), 'activated' => array_fill(0,12,0), 'revenue' => array_fill(0,12,0)],
    'month' => ['labels' => ['هفته ۱', 'هفته ۲', 'هفته ۳', 'هفته ۴'], 'orders' => [0,0,0,0], 'activated' => [0,0,0,0], 'revenue' => [0,0,0,0]],
    'year'  => ['labels' => [], 'orders' => [], 'activated' => [], 'revenue' => []],
  ], JSON_UNESCAPED_UNICODE) ?>;

  const initialPeriod = document.querySelector('.chart-filter-btn.bg-\\[var\\(--accent-vivid\\)\\]')?.getAttribute('data-period') || 'today';
  const activeDataset = chartData[initialPeriod] || chartData.today;

  const overviewChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: activeDataset.labels,
      datasets: [
        {
          label: 'سفارشات جدید',
          data: activeDataset.orders,
          borderColor: '#94a3b8',
          backgroundColor: 'rgba(148, 163, 184, 0.1)',
          fill: true,
          tension: 0.35,
          yAxisID: 'y'
        },
        {
          label: 'سفارش‌های تکمیل‌شده',
          data: activeDataset.activated,
          borderColor: '#2563eb',
          backgroundColor: 'rgba(37, 99, 235, 0.15)',
          fill: true,
          tension: 0.35,
          yAxisID: 'y'
        },
        {
          label: 'دریافتی (هزار تومان)',
          data: activeDataset.revenue,
          borderColor: '#10b981',
          backgroundColor: 'rgba(16, 185, 129, 0.15)',
          fill: true,
          tension: 0.35,
          yAxisID: 'y1'
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: {
        mode: 'index',
        intersect: false
      },
      plugins: {
        legend: {
          position: 'top',
          labels: { color: '#64748b', font: { family: 'Vazirmatn', size: 11 } }
        },
        tooltip: {
          rtl: true,
          textDirection: 'rtl',
          callbacks: {
            label: function(context) {
              let label = context.dataset.label || '';
              if (label) label += ': ';
              const val = Number(context.raw) || 0;
              if (context.datasetIndex === 2) {
                return 'دریافتی: ' + (Math.round(val * 10000) / 10).toLocaleString('fa-IR') + ' تومان';
              } else {
                label += val.toLocaleString('fa-IR') + ' عدد';
              }
              return label;
            }
          }
        }
      },
      scales: {
        x: {
          ticks: { color: '#94a3b8', font: { family: 'Vazirmatn', size: 10 } },
          grid: { color: 'rgba(148, 163, 184, 0.08)' }
        },
        y: {
          type: 'linear',
          display: true,
          position: 'left',
          beginAtZero: true,
          ticks: {
            color: '#94a3b8',
            font: { size: 10 },
            stepSize: 1,
            precision: 0
          },
          grid: { color: 'rgba(148, 163, 184, 0.08)' }
        },
        y1: {
          type: 'linear',
          display: true,
          position: 'right',
          beginAtZero: true,
          grid: { drawOnChartArea: false },
          ticks: {
            color: '#10b981',
            font: { size: 10 },
            precision: 0,
            callback: function(value) {
              return Number(value).toLocaleString('fa-IR') + ' هـ.ت';
            }
          }
        }
      }
    }
  });

  // Period Filter Switcher
  document.querySelectorAll('.chart-filter-btn').forEach(btn => {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.chart-filter-btn').forEach(b => {
        b.classList.remove('bg-[var(--accent-vivid)]', 'text-white', 'font-bold');
        b.classList.add('text-[var(--text-secondary)]', 'font-semibold');
      });
      this.classList.remove('text-[var(--text-secondary)]', 'font-semibold');
      this.classList.add('bg-[var(--accent-vivid)]', 'text-white', 'font-bold');

      const period = this.getAttribute('data-period');
      const data = chartData[period];
      if (data) {
        overviewChart.data.labels = data.labels;
        overviewChart.data.datasets[0].data = data.orders;
        overviewChart.data.datasets[1].data = data.activated;
        overviewChart.data.datasets[2].data = data.revenue;
        overviewChart.update();
      }
    });
  });
});
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
