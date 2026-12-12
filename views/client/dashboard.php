<?php
$pageTitle = 'پیشخوان و نمای کلی | پرتال مشتریان ونوکس';
require_once __DIR__ . '/layout/header.php';

$displayName = $currentUser['display_name'] ?? $currentUser['username'] ?? 'مشتری گرامی';
$balanceToman = (int)(($currentUser['balance_irr'] ?? 0) / 10);
$today = new DateTimeImmutable('today');
$serviceStatuses = [
  'active' => ['فعال', 'bg-emerald-500/10 dashboard-service-active'],
  'pending' => ['در انتظار راه‌اندازی', 'bg-amber-500/10 dashboard-service-warning'],
  'suspended' => ['معلق', 'bg-rose-500/10 dashboard-service-suspended'],
];
?>

<style>
  .dashboard-service-active { color: #047857; }
  .dashboard-service-warning { color: #92400e; }
  .dashboard-service-suspended { color: #be123c; }
  [data-theme="navy"] .dashboard-service-active { color: #6ee7b7; }
  [data-theme="navy"] .dashboard-service-warning { color: #fcd34d; }
  [data-theme="navy"] .dashboard-service-suspended { color: #fda4af; }
</style>

<div class="max-w-7xl mx-auto w-full space-y-8">
  
  <!-- ========================================================================= -->
  <!-- 1. TOP STAT CARDS (سه کارت افقی با الهام دقیق از ساختار اکسینو)              -->
  <!-- ========================================================================= -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-5 sm:gap-6">
    
    <!-- Card 1: سرویس‌ها -->
    <div class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 sm:p-6 flex items-center justify-between shadow-sm hover:border-[var(--accent-vivid)] transition-all group relative overflow-hidden">
      <div class="flex items-center gap-4">
        <!-- Colored Icon Container -->
        <div class="w-13 h-13 sm:w-14 sm:h-14 rounded-2xl bg-sky-500/10 text-sky-500 border border-sky-500/20 flex items-center justify-center shrink-0 shadow-sm">
          <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <rect x="2" y="2" width="20" height="8" rx="2"></rect>
            <rect x="2" y="14" width="20" height="8" rx="2"></rect>
            <line x1="6" y1="6" x2="6.01" y2="6"></line>
            <line x1="6" y1="18" x2="6.01" y2="18"></line>
          </svg>
        </div>
        <div>
          <span class="text-xs font-bold text-[var(--text-secondary)] block">سرویس‌های من</span>
          <div class="flex items-baseline gap-1.5 mt-0.5">
            <span class="text-2xl sm:text-3xl font-black font-mono text-[var(--text-primary)]">
              <?= (int)$servicesCount ?>
            </span>
            <span class="text-xs font-bold text-[var(--text-muted)]">سرور فعال</span>
          </div>
          <span class="text-[10px] text-emerald-600 font-semibold mt-1 flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
            وضعیت شبکه: آنلاین ۱۰۰٪
          </span>
        </div>
      </div>

      <!-- Arrow Action Button (←) -->
      <a href="/client/services" title="مشاهده و مدیریت سرویس‌ها" class="w-11 h-11 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] group-hover:bg-[var(--accent-vivid)] group-hover:text-white group-hover:border-[var(--accent-vivid)] flex items-center justify-center text-[var(--text-secondary)] transition-all cursor-pointer shadow-sm shrink-0">
        <svg class="w-5 h-5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
        </svg>
      </a>
    </div>

    <!-- Card 2: تیکت‌ها -->
    <div class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 sm:p-6 flex items-center justify-between shadow-sm hover:border-amber-500/60 transition-all group relative overflow-hidden">
      <div class="flex items-center gap-4">
        <!-- Colored Icon Container -->
        <div class="w-13 h-13 sm:w-14 sm:h-14 rounded-2xl bg-amber-500/10 text-amber-500 border border-amber-500/20 flex items-center justify-center shrink-0 shadow-sm">
          <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
          </svg>
        </div>
        <div>
          <span class="text-xs font-bold text-[var(--text-secondary)] block">تیکت‌های من</span>
          <div class="flex items-baseline gap-1.5 mt-0.5">
            <span class="text-2xl sm:text-3xl font-black font-mono text-[var(--text-primary)]">
              <?= (int)$ticketsCount ?>
            </span>
            <span class="text-xs font-bold text-[var(--text-muted)]">تیکت باز</span>
          </div>
          <span class="text-[10px] text-[var(--text-muted)] font-semibold mt-1 block">
            <?= $ticketsCount > 0 ? 'در انتظار بررسی کارشناس' : 'پشتیبانی ۲۴ ساعته VIP' ?>
          </span>
        </div>
      </div>

      <!-- Arrow Action Button (←) -->
      <a href="/client/tickets" title="مشاهده تیکت‌ها" class="w-11 h-11 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] group-hover:bg-amber-500 group-hover:text-white group-hover:border-amber-500 flex items-center justify-center text-[var(--text-secondary)] transition-all cursor-pointer shadow-sm shrink-0">
        <svg class="w-5 h-5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
        </svg>
      </a>
    </div>

    <!-- Card 3: پرداخت‌ها -->
    <div class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 sm:p-6 flex items-center justify-between shadow-sm hover:border-emerald-500/60 transition-all group relative overflow-hidden">
      <div class="flex items-center gap-4">
        <!-- Colored Icon Container -->
        <div class="w-13 h-13 sm:w-14 sm:h-14 rounded-2xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 flex items-center justify-center shrink-0 shadow-sm">
          <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
            <line x1="1" y1="10" x2="23" y2="10"></line>
          </svg>
        </div>
        <div>
          <span class="text-xs font-bold text-[var(--text-secondary)] block">پرداخت‌ها و کیف پول</span>
          <div class="flex items-baseline gap-1 mt-0.5">
            <span class="text-2xl sm:text-3xl font-black font-mono text-[var(--text-primary)]">
              <?= number_format($balanceToman) ?>
            </span>
            <span class="text-xs font-bold text-[var(--text-muted)]">تومان</span>
          </div>
          <span class="text-[10px] <?= $unpaidInvoicesCount > 0 ? 'text-rose-500 font-bold' : 'text-emerald-600 font-semibold' ?> mt-1 block">
            <?= $unpaidInvoicesCount > 0 ? ($unpaidInvoicesCount . ' فاکتور منتظر پرداخت') : 'اعتبار فعال جهت تمدید' ?>
          </span>
        </div>
      </div>

      <!-- Arrow Action Button (←) -->
      <a href="/client/invoices" title="مشاهده صورتحساب‌ها و فاکتورها" class="w-11 h-11 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] group-hover:bg-emerald-600 group-hover:text-white group-hover:border-emerald-600 flex items-center justify-center text-[var(--text-secondary)] transition-all cursor-pointer shadow-sm shrink-0">
        <svg class="w-5 h-5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
        </svg>
      </a>
    </div>

  </div>

  <!-- ========================================================================= -->
  <!-- 2. بخش سرویس‌ها (سرویس‌ها و سرورهای در حال اجرای شما)                       -->
  <!-- ========================================================================= -->
  <section aria-labelledby="dashboard-services-title" class="p-4 sm:p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-5">
    
    <!-- Section Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <rect x="2" y="2" width="20" height="8" rx="2"></rect>
            <rect x="2" y="14" width="20" height="8" rx="2"></rect>
            <line x1="6" y1="6" x2="6.01" y2="6"></line>
            <line x1="6" y1="18" x2="6.01" y2="18"></line>
          </svg>
        </div>
        <div>
          <h2 id="dashboard-services-title" class="text-sm sm:text-base font-bold text-[var(--text-primary)]">
            سرویس‌ها و سرورهای شما
          </h2>
          <span class="text-xs text-[var(--text-secondary)]">وضعیت، مشخصات اتصال و سررسید سرویس‌های اخیر</span>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex flex-wrap items-center gap-2.5">
        <a href="/client/services" class="px-3.5 py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors flex items-center gap-1.5">
          <span>مشاهده همه سرویس‌ها</span>
          <span>&larr;</span>
        </a>
        <a href="/client/store" class="px-3.5 py-1.5 rounded-xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity flex items-center gap-1 shadow-sm">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
          <span>خرید سرویس جدید</span>
        </a>
      </div>
    </div>

    <!-- Services Content -->
    <?php if (!empty($recentServices)): ?>
      <div class="grid gap-4" style="grid-template-columns: repeat(auto-fill, minmax(min(100%, 16rem), 1fr))">
        <?php foreach ($recentServices as $svc): ?>
          <?php
          $serviceId = (int)$svc['id'];
          [$statusLabel, $statusClass] = $serviceStatuses[$svc['status']] ?? ['نامشخص', 'bg-[var(--bg-card)] text-[var(--text-secondary)]'];
          $connection = trim($svc['ip_address'] ?? '') ?: trim($svc['hostname'] ?? '');
          $isRecurring = !empty($svc['is_recurring']);
          $cycleLabel = \VnServer\Core\PricingEngine::BILLING_CYCLES[$svc['billing_cycle'] ?? '']['label'] ?? 'دورهٔ نامشخص';
          $dueDate = $isRecurring ? ($svc['next_due_date'] ?? '') : '';
          $due = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
          $hasDueDate = $due && $due->format('Y-m-d') === $dueDate;
          $days = $hasDueDate ? (int)$today->diff($due)->format('%r%a') : null;
          $rate = $svc['current_monthly_rate_irr'] ?? null;
          ?>
          <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] transition-colors shadow-sm">
            <header class="p-4 border-b border-[var(--border-subtle)]">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <span class="text-xs text-[var(--text-secondary)]">سرویس <bdi dir="ltr">#<?= $serviceId ?></bdi></span>
                <span class="rounded-full px-2.5 py-1 text-xs font-bold <?= $statusClass ?>"><?= $statusLabel ?></span>
              </div>
              <h3 class="font-bold text-sm leading-relaxed text-[var(--text-primary)]" style="overflow-wrap: anywhere">
                <?= htmlspecialchars(trim($svc['product_name'] ?? '') ?: 'سرویس') ?>
              </h3>
            </header>

            <dl class="flex-1 p-4 space-y-3 text-xs">
              <div class="flex flex-wrap items-baseline justify-between gap-2">
                <dt class="text-[var(--text-secondary)]">آی‌پی / میزبان</dt>
                <dd class="min-w-0 font-bold text-[var(--text-primary)]" style="overflow-wrap: anywhere">
                  <?= $connection !== '' ? '<bdi dir="ltr">' . htmlspecialchars($connection) . '</bdi>' : 'تخصیص نیافته' ?>
                </dd>
              </div>
              <div class="flex flex-wrap items-baseline justify-between gap-2">
                <dt class="text-[var(--text-secondary)]">سررسید تمدید</dt>
                <dd class="text-left">
                  <?php if ($hasDueDate): ?>
                    <time dir="ltr" datetime="<?= htmlspecialchars($dueDate) ?>" class="font-bold text-[var(--text-primary)]"><?= htmlspecialchars($dueDate) ?></time>
                    <?php if ($svc['status'] !== 'pending'): ?>
                      <span class="block mt-1 <?= $days <= 7 ? 'dashboard-service-warning' : 'text-[var(--text-secondary)]' ?>">
                        <?= $days > 0 ? $days . ' روز مانده' : ($days === 0 ? 'سررسید امروز' : abs($days) . ' روز از سررسید گذشته') ?>
                      </span>
                    <?php endif; ?>
                  <?php else: ?>
                    <?= $isRecurring ? 'ثبت نشده' : 'بدون تمدید دوره‌ای' ?>
                  <?php endif; ?>
                </dd>
              </div>
              <?php if ($isRecurring): ?>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                  <dt class="text-[var(--text-secondary)]">آخرین نرخ ماهانه</dt>
                  <dd class="font-bold text-[var(--text-primary)]"><?= $rate > 0 ? number_format($rate / 10, $rate % 10 ? 1 : 0) . ' تومان' : 'ثبت نشده' ?></dd>
                </div>
              <?php endif; ?>
            </dl>

            <footer class="px-4 py-3 bg-[var(--bg-card)] border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-2">
              <span class="text-xs text-[var(--text-secondary)]"><?= $isRecurring ? htmlspecialchars($cycleLabel) : 'خرید یک‌باره' ?></span>
              <a href="/client/services/<?= $serviceId ?>" class="px-3 py-2 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] hover:bg-[var(--accent-vivid)] hover:text-white transition-colors text-xs font-bold flex items-center gap-1">
                <span><?= $svc['status'] === 'active' ? 'مدیریت سرویس' : 'جزئیات سرویس' ?><span class="sr-only"> شمارهٔ <?= $serviceId ?></span></span>
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
              </a>
            </footer>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <!-- Empty State مطابق ساختار اکسینو -->
      <div class="py-10 text-center space-y-3">
        <div class="w-16 h-16 rounded-3xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)] shadow-inner">
          <svg class="w-8 h-8 opacity-60" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <rect x="2" y="2" width="20" height="8" rx="2"></rect>
            <rect x="2" y="14" width="20" height="8" rx="2"></rect>
            <line x1="6" y1="6" x2="6.01" y2="6"></line>
            <line x1="6" y1="18" x2="6.01" y2="18"></line>
          </svg>
        </div>
        <div>
          <h3 class="text-sm font-black text-[var(--text-primary)]">موردی برای نمایش نیست!</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1">هنوز سرویسی برای نمایش در پیشخوان ندارید.</p>
        </div>
        <div class="pt-2">
          <a href="/client/store" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
            <span>مشاهدهٔ سرویس‌های قابل خرید</span>
          </a>
        </div>
      </div>
    <?php endif; ?>

  </section>

  <!-- ========================================================================= -->
  <!-- 3. بخش آخرین تیکت‌ها (مطابق دقیق دیزاین مرجع اکسینو با هدر و دکمه صورتی/ویوید) -->
  <!-- ========================================================================= -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-5">
    
    <!-- Section Header -->
    <div class="flex items-center justify-between pb-4 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-500 border border-amber-500/20 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
          </svg>
        </div>
        <div>
          <h2 class="text-sm sm:text-base font-bold text-[var(--text-primary)]">
            آخرین تیکت‌ها
          </h2>
          <span class="text-xs text-[var(--text-muted)]">آخرین گفتگوهای شما با پشتیبانی</span>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center gap-2.5">
        <a href="/client/tickets" class="px-3.5 py-1.5 rounded-xl bg-pink-500/10 hover:bg-pink-500/20 text-pink-600 dark:text-pink-400 border border-pink-500/20 text-xs font-bold transition-colors">
          مشاهده همه
        </a>
        <a href="/client/tickets/new" class="hidden sm:inline-flex px-3.5 py-1.5 rounded-xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity items-center gap-1 shadow-sm">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
          <span>تیکت جدید</span>
        </a>
      </div>
    </div>

    <!-- Tickets Content -->
    <?php if (!empty($recentTickets)): ?>
      <div class="overflow-x-auto -mx-2 sm:mx-0">
        <table class="w-full text-right text-xs min-w-[550px]">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2 font-bold">شماره تیکت</th>
              <th class="pb-3 font-bold">موضوع درخواست</th>
              <th class="pb-3 font-bold">دپارتمان</th>
              <th class="pb-3 font-bold">وضعیت</th>
              <th class="pb-3 font-bold">آخرین بروزرسانی</th>
              <th class="pb-3 pl-2 text-left font-bold">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($recentTickets as $tk): ?>
              <tr class="hover:bg-[var(--bg-surface)]/70 transition-colors">
                <td class="py-3.5 pr-2 font-mono font-bold">
                  <a href="/client/tickets/<?= (int)$tk['id'] ?>" class="text-[var(--accent-vivid)] hover:underline">
                    <?= htmlspecialchars($tk['ticket_number']) ?>
                  </a>
                </td>

                <td class="py-3.5 font-bold">
                  <a href="/client/tickets/<?= (int)$tk['id'] ?>" class="text-[var(--text-primary)] hover:text-[var(--accent-vivid)] transition-colors line-clamp-1 max-w-[240px]">
                    <?= htmlspecialchars($tk['subject']) ?>
                  </a>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)]">
                  <?= htmlspecialchars($tk['department'] ?? 'پشتیبانی عمومی') ?>
                </td>

                <td class="py-3.5">
                  <?php if ($tk['status'] === 'answered'): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                      پاسخ داده شده
                    </span>
                  <?php elseif ($tk['status'] === 'open'): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">
                      در انتظار پاسخ
                    </span>
                  <?php elseif ($tk['status'] === 'customer_reply'): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">
                      پاسخ مشتری
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-500/10 text-[var(--text-muted)] border border-slate-500/20">
                      بسته شده
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 text-[var(--text-muted)] font-mono text-[11px]">
                  <?= htmlspecialchars(substr($tk['updated_at'] ?? $tk['created_at'], 0, 16)) ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <a href="/client/tickets/<?= (int)$tk['id'] ?>" class="px-3 py-1 rounded-xl bg-[var(--bg-surface)] hover:bg-[var(--accent-vivid)] hover:text-white border border-[var(--border-subtle)] text-[11px] font-bold text-[var(--text-secondary)] transition-colors inline-flex items-center gap-1">
                    <span>مشاهده</span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <!-- Empty State دقیقا مشابه اسکرین‌شات اکسینو -->
      <div class="py-12 text-center space-y-3">
        <div class="w-16 h-16 rounded-3xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)] shadow-inner">
          <svg class="w-8 h-8 opacity-60" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
          </svg>
        </div>
        <div>
          <h3 class="text-sm font-black text-[var(--text-primary)]">موردی برای نمایش نیست!</h3>
          <p class="text-xs text-[var(--text-muted)] mt-1">هنوز تیکتی در این بخش ثبت نشده است.</p>
        </div>
        <div class="pt-2">
          <a href="/client/tickets/new" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
            <span>ارسال اولین تیکت پشتیبانی</span>
          </a>
        </div>
      </div>
    <?php endif; ?>

  </div>

  <!-- ========================================================================= -->
  <!-- 4. بخش اخبار و اطلاعیه‌های مهم                                            -->
  <!-- ========================================================================= -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-5">
    
    <!-- Section Header -->
    <div class="flex items-center justify-between pb-4 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-500 border border-indigo-500/20 flex items-center justify-center shrink-0">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path>
          </svg>
        </div>
        <div>
          <h2 class="text-sm sm:text-base font-bold text-[var(--text-primary)]">
            آخرین اخبار و اطلاعیه‌های مهم ونوکس
          </h2>
          <span class="text-xs text-[var(--text-muted)]">اطلاع‌رسانی‌های رسمی ارتقای زیرساخت، تخفیف‌ها و نگهداری شبکه</span>
        </div>
      </div>

      <a href="/client/news" class="px-3.5 py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors inline-flex items-center gap-1.5">
        <span>مشاهده همه اخبار</span>
        <span>&larr;</span>
      </a>
    </div>

    <!-- News Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <?php if (!empty($latestNews)): ?>
        <?php foreach ($latestNews as $n): ?>
          <a href="/client/news/<?= (int)$n['id'] ?>" class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] transition-all space-y-2.5 block group shadow-sm">
            <div class="flex items-center justify-between">
              <?php if (!empty($n['is_pinned'])): ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 font-mono">سنجاق شده</span>
              <?php elseif ($n['category'] === 'update'): ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/10 text-sky-600 font-mono">ارتقای زیرساخت</span>
              <?php elseif ($n['category'] === 'offer'): ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 font-mono">تخفیف ویژه</span>
              <?php else: ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-500/10 text-[var(--text-secondary)] font-mono">اطلاعیه رسمی</span>
              <?php endif; ?>
              <span class="text-[10px] font-mono text-[var(--text-muted)]"><?= htmlspecialchars(substr($n['created_at'], 0, 10)) ?></span>
            </div>
            <h3 class="text-xs font-bold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors line-clamp-2 leading-snug">
              <?= htmlspecialchars($n['title']) ?>
            </h3>
            <p class="text-[11px] text-[var(--text-secondary)] leading-relaxed line-clamp-2">
              <?= htmlspecialchars($n['excerpt'] ?: mb_substr(strip_tags($n['content']), 0, 120) . '...') ?>
            </p>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-xs text-[var(--text-muted)] py-6 col-span-3 text-center">در حال حاضر اطلاعیه جدیدی منتشر نشده است.</p>
      <?php endif; ?>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
