<?php
$pageTitle = $pageTitle ?? 'خرید سرویس جدید | پرتال ونوکس';
require_once __DIR__ . '/layout/header.php';

$groups = $groups ?? [];
$activeGroup = $activeGroup ?? null;
$products = $products ?? [];
$customTemplate = $customTemplate ?? null;
?>

<div class="max-w-7xl mx-auto w-full space-y-6">

  <!-- Breadcrumb & Top Bar -->
  <div class="space-y-2">
    <a href="/client" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به پیشخوان کاربری</span>
    </a>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          فروشگاه و خرید سرویس جدید
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          انتخاب و تحویل آنی سرورهای ابری KVM، گیم‌سرورهای پتروداکتیل و امکان ساخت سرور با منابع اختصاصی دلخواه
        </p>
      </div>

      <div class="flex items-center gap-2">
        <a href="/client/services" class="px-3.5 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center gap-1.5 shadow-sm">
          <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
          <span>سرورهای فعال من</span>
        </a>
      </div>
    </div>
  </div>

  <!-- Main Products Content (نمایش پلن‌ها و امکان ساخت سرور اختصاصی) -->
  <div class="w-full space-y-6">

      <!-- Active Category Header Card -->
      <?php if ($activeGroup): ?>
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="space-y-1">
            <div class="flex items-center gap-2">
              <h2 class="text-base sm:text-lg font-black text-[var(--text-primary)]">
                <?= htmlspecialchars($activeGroup['name']) ?>
              </h2>
            </div>
            <?php if (!empty($activeGroup['headline']) || !empty($activeGroup['description'])): ?>
              <p class="text-xs text-[var(--text-secondary)] leading-relaxed">
                <?= htmlspecialchars($activeGroup['headline'] ?: $activeGroup['description']) ?>
              </p>
            <?php endif; ?>
          </div>

          <?php if (!empty($activeGroup['allow_custom_specs'])): ?>
            <a href="/client/store/custom?group=<?= urlencode($activeGroup['slug'] ?: $activeGroup['id']) ?>" 
               class="px-4 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs transition-colors flex items-center gap-2 shadow-sm shrink-0 self-start sm:self-auto">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
              <span>سفارشی‌سازی سخت‌افزار</span>
            </a>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <!-- ======================================================================= -->
      <!-- 3. CUSTOM HARDWARE SERVER BUILDER CARD (کارت ساخت سرور اختصاصی)          -->
      <!-- ======================================================================= -->
      <?php if ($activeGroup && !empty($activeGroup['allow_custom_specs'])): ?>
        <div class="p-6 sm:p-7 rounded-3xl border-2 border-amber-500/40 bg-gradient-to-br from-[var(--bg-card)] via-[var(--bg-card)] to-amber-500/5 shadow-lg relative overflow-hidden space-y-5">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            
            <div class="space-y-2">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-[10px] font-black bg-amber-500 text-slate-950 shadow-sm flex items-center gap-1">
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                  <span>امکان ویژه: ساخت سرور اختصاصی</span>
                </span>
                <?php if ($customTemplate && !empty($customTemplate['is_free'])): ?>
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                    پلن کاملاً رایگان (Free Plan)
                  </span>
                <?php elseif ($customTemplate): ?>
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium text-[var(--text-muted)] border border-[var(--border-subtle)] bg-[var(--bg-surface)]">
                    الگوی نرخ: <?= htmlspecialchars($customTemplate['name']) ?>
                  </span>
                <?php endif; ?>
              </div>

              <h3 class="text-base sm:text-lg font-black text-[var(--text-primary)]">
                ساخت سرور اختصاصی و تعیین مشخصات سخت‌افزاری دلخواه
              </h3>

              <p class="text-xs text-[var(--text-secondary)] leading-relaxed max-w-2xl">
                اگر هیچ‌کدام از پلن‌های آماده بالا متناسب با پروژه شما نیست، می‌توانید هسته‌های CPU، حافظه رم DDR4/DDR5، فضای دیسک NVMe و تعداد آی‌پی را خودتان با اسلایدرهای اختصاصی تعیین کنید و فوراً سفارش دهید.
              </p>
            </div>

            <!-- CTA Button -->
            <div class="shrink-0 self-start md:self-center">
              <a href="/client/store/custom?group=<?= urlencode($activeGroup['slug'] ?: $activeGroup['id']) ?>" 
                 class="px-5 py-3 rounded-2xl bg-amber-500 hover:bg-amber-400 active:scale-95 text-slate-950 font-black text-xs transition-all flex items-center gap-2 shadow-lg shadow-amber-500/20 cursor-pointer">
                <span>ورود به سفارشی‌ساز سخت‌افزار</span>
                <span class="text-sm font-bold">&larr;</span>
              </a>
            </div>

          </div>

          <!-- Feature Specs Badges Preview -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t border-[var(--border-subtle)] text-xs text-[var(--text-secondary)]">
            <div class="p-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
              <span>۱ تا ۳۲ هسته CPU</span>
            </div>
            <div class="p-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
              <span>۱ تا ۶۴ گیگابایت رم</span>
            </div>
            <div class="p-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
              <span>دیسک فوق سریع NVMe</span>
            </div>
            <div class="p-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
              <span>تحویل آنی چنددقیقه‌ای</span>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- ======================================================================= -->
      <!-- 4. PRODUCTS / PLANS GRID (پلن‌های استاندارد مطابق نمونه WHMCS)           -->
      <!-- ======================================================================= -->
      <?php if (empty($products)): ?>
        <div class="p-12 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-center space-y-3">
          <div class="w-12 h-12 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)]">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
          </div>
          <h4 class="text-xs font-bold text-[var(--text-primary)]">در حال حاضر پلن آماده‌ای در این دسته ثبت نشده است</h4>
          <p class="text-[11px] text-[var(--text-secondary)]">می‌توانید از قابلیت ساخت سرور اختصاصی استفاده کرده یا از دسته‌بندی‌های دیگر دیدن فرمایید.</p>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          <?php foreach ($products as $p): ?>
            <?php
              $isFree = !empty($p['is_free']) || (!empty($p['template_is_free']) && $p['pricing_type'] === 'template');
              $monthlyToman = 0;
              if (!$isFree) {
                if ($p['pricing_type'] === 'template' && !empty($p['rate_cpu_core_irr'])) {
                  $calcCpu = (int)($p['default_cpu'] ?? 2) * (int)$p['rate_cpu_core_irr'];
                  $calcRam = (int)($p['default_ram_gb'] ?? 4) * (int)$p['rate_ram_gb_irr'];
                  $diskRate = ($p['disk_type'] === 'ssd') ? (int)($p['rate_disk_ssd_irr'] ?? 18000) : (int)($p['rate_disk_nvme_irr'] ?? 35000);
                  $calcDisk = (int)($p['default_disk_gb'] ?? 40) * $diskRate;
                  $monthlyIrr = (int)($p['base_fee_irr'] ?? 0) + $calcCpu + $calcRam + $calcDisk;
                  $monthlyToman = (int)floor($monthlyIrr / 10);
                } else {
                  $monthlyToman = (int)floor(((int)($p['price_monthly_irr'] ?? 0)) / 10);
                }
              }
            ?>
            <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between space-y-6 group">
              
              <!-- Card Top: Name & Price -->
              <div class="space-y-4">
                
                <!-- Product Name Header -->
                <div class="flex items-start justify-between gap-3">
                  <div>
                    <h3 class="text-sm font-black text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors">
                      <?= htmlspecialchars($p['name']) ?>
                    </h3>
                  </div>

                  <?php if ($isFree): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                      رایگان
                    </span>
                  <?php endif; ?>
                </div>

                <!-- Price Box -->
                <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-baseline justify-between">
                  <div>
                    <?php if ($isFree): ?>
                      <span class="text-base font-black text-emerald-600">۰ تومان</span>
                    <?php else: ?>
                      <span class="text-base font-black text-[var(--text-primary)] font-mono">
                        <?= number_format($monthlyToman) ?>
                      </span>
                      <span class="text-[10px] font-bold text-[var(--text-muted)] mr-1">تومان</span>
                      <span class="text-[10px] text-[var(--text-muted)] block mt-0.5">دوره پرداخت ماهانه</span>
                    <?php endif; ?>
                  </div>

                </div>

                <!-- Hardware Specifications List (مطابق دیزاین WHMCS نمونه) -->
                <div class="space-y-2 pt-2 border-t border-[var(--border-subtle)] text-xs">
                  
                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">قدرت پردازنده:</span>
                    <span class="font-bold text-[var(--text-primary)] font-mono"><?= (int)($p['default_cpu'] ?? 2) ?> هسته</span>
                  </div>

                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">میزان حافظه رم:</span>
                    <span class="font-bold text-[var(--text-primary)] font-mono"><?= (int)($p['default_ram_gb'] ?? 4) ?> گیگابایت</span>
                  </div>

                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">فضای هارد:</span>
                    <span class="font-bold text-[var(--text-primary)] font-mono">
                      <?= (int)($p['default_disk_gb'] ?? 40) ?> گیگ <?= strtoupper($p['disk_type'] ?? 'NVMe') ?>
                    </span>
                  </div>

                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">میزان ترافیک:</span>
                    <span class="font-bold text-emerald-600">نامحدود</span>
                  </div>

                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">فایروال Anti-DDoS:</span>
                    <span class="font-bold text-[var(--text-primary)]">دارد (فعال)</span>
                  </div>

                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)]">
                    <span class="text-[var(--text-muted)]">آدرس IP اختصاصی:</span>
                    <span class="font-bold text-[var(--text-primary)] font-mono"><?= (int)($p['default_ips'] ?? 1) ?> عدد IPv4</span>
                  </div>

                </div>

              </div>

              <!-- Card Bottom Action -->
              <div class="pt-2">
                <a href="/order/checkout?product_id=<?= (int)$p['id'] ?>&billing_cycle=monthly" 
                   class="w-full py-2.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] group-hover:bg-[var(--accent-vivid)] group-hover:text-white group-hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] flex items-center justify-center gap-2 transition-all duration-200">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                  <span>ثبت سفارش و راه‌اندازی</span>
                </a>
              </div>

            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>

  </div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
