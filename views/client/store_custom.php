<?php
$pageTitle = $pageTitle ?? 'سفارشی‌سازی و ساخت سرور اختصاصی | پرتال ونوکس';
require_once __DIR__ . '/layout/header.php';

$group = $group ?? [];
$baseProduct = $baseProduct ?? [];
$isFreeTemplate = !empty($group['template_is_free']);

// استخراج نرخ‌های هر واحد به ریال و تبدیل به تومان
$rateCpuIrr      = (int)($group['rate_cpu_core_irr'] ?? 200000);
$rateRamIrr      = (int)($group['rate_ram_gb_irr'] ?? 150000);
$rateDiskNvmeIrr = (int)($group['rate_disk_nvme_irr'] ?? 20000);
$rateDiskSsdIrr  = (int)($group['rate_disk_ssd_irr'] ?? 10000);
$rateIpIrr       = (int)($group['rate_extra_ip_irr'] ?? 400000);
$baseFeeIrr      = (int)($group['base_fee_irr'] ?? 0);

$rateCpuToman      = (int)($rateCpuIrr / 10);
$rateRamToman      = (int)($rateRamIrr / 10);
$rateDiskNvmeToman = (int)($rateDiskNvmeIrr / 10);
$rateDiskSsdToman  = (int)($rateDiskSsdIrr / 10);
$rateIpToman       = (int)($rateIpIrr / 10);
$baseFeeToman      = (int)($baseFeeIrr / 10);

$productId = (int)($baseProduct['id'] ?? 1);
$templateId = (int)($group['custom_pricing_template_id'] ?? 0);
?>

<div class="max-w-7xl mx-auto w-full space-y-6">

  <!-- Breadcrumb & Top Bar -->
  <div class="space-y-2">
    <a href="/client/store?group=<?= urlencode($group['slug'] ?: $group['id']) ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به محصولات دسته «<?= htmlspecialchars($group['name']) ?>»</span>
    </a>
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2">
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-500 text-slate-950">
            سفارشی‌ساز ابری
          </span>
          <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
            ساخت سرور اختصاصی و تعیین مشخصات سخت‌افزاری
          </h1>
        </div>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          گروه زیرساخت: <strong class="text-[var(--text-primary)]"><?= htmlspecialchars($group['name']) ?></strong> 
          <?php if (!empty($group['template_name'])): ?>
            &bull; الگوی نرخ: <span class="font-mono text-[var(--accent-vivid)]"><?= htmlspecialchars($group['template_name']) ?></span>
          <?php endif; ?>
        </p>
      </div>

      <?php if ($isFreeTemplate): ?>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
          پلن کاملاً رایگان (Free Server)
        </span>
      <?php endif; ?>
    </div>
  </div>

  <!-- Form for Ordering Custom Server -->
  <form action="/order/checkout" method="GET" id="custom-server-form">
    <input type="hidden" name="product_id" value="<?= $productId ?>">
    <input type="hidden" name="is_custom" value="1">
    <input type="hidden" name="pricing_template_id" value="<?= $templateId ?>">

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- ======================================================================= -->
      <!-- 1. SLIDERS & SPECIFICATIONS (ستون راست: تنظیمات سخت‌افزاری)              -->
      <!-- ======================================================================= -->
      <div class="lg:col-span-8 space-y-6">

        <!-- CPU Cores Slider -->
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"></rect><rect x="9" y="9" width="6" height="6"></rect><line x1="9" y1="1" x2="9" y2="4"></line><line x1="15" y1="1" x2="15" y2="4"></line><line x1="9" y1="20" x2="9" y2="23"></line><line x1="15" y1="20" x2="15" y2="23"></line><line x1="20" y1="9" x2="23" y2="9"></line><line x1="20" y1="14" x2="23" y2="14"></line><line x1="1" y1="9" x2="4" y2="9"></line><line x1="1" y1="14" x2="4" y2="14"></line></svg>
              </div>
              <div>
                <label for="cpu-range" class="text-sm font-black text-[var(--text-primary)] block">تعداد هسته‌های پردازنده (CPU Cores)</label>
                <span class="text-xs text-[var(--text-secondary)]">پردازنده قدرتمند با فرکانس بالای ۳.۸ گیگاهرتز</span>
              </div>
            </div>
            
            <div class="text-left">
              <span id="cpu-badge" class="px-3.5 py-1 rounded-2xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-mono font-black text-sm border border-[var(--accent-vivid)]/20">
                2 Core
              </span>
              <?php if (!$isFreeTemplate): ?>
                <span class="block text-[10px] text-[var(--text-muted)] mt-1">هر هسته: <?= number_format($rateCpuToman) ?> ت/ماه</span>
              <?php endif; ?>
            </div>
          </div>

          <div class="pt-2">
            <input type="range" name="cpu" id="cpu-range" min="1" max="32" step="1" value="2" 
                   oninput="updateCustomCalculations()"
                   class="w-full h-2 bg-[var(--bg-surface)] rounded-lg appearance-none cursor-pointer accent-[var(--accent-vivid)]">
            <div class="flex justify-between text-[10px] text-[var(--text-muted)] font-mono mt-1.5">
              <span>۱ هسته</span>
              <span>۴ هسته</span>
              <span>۸ هسته</span>
              <span>۱۶ هسته</span>
              <span>۳۲ هسته</span>
            </div>
          </div>
        </div>

        <!-- RAM Memory Slider -->
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 19v-3M10 19v-3M14 19v-3M18 19v-3M6 8V5M10 8V5M14 8V5M18 8V5M2 11h20v2H2z"></path></svg>
              </div>
              <div>
                <label for="ram-range" class="text-sm font-black text-[var(--text-primary)] block">میزان حافظه رم (RAM DDR4/DDR5)</label>
                <span class="text-xs text-[var(--text-secondary)]">حافظه رم پرسرعت ECC ثبت‌شده با پهنای باند بالا</span>
              </div>
            </div>

            <div class="text-left">
              <span id="ram-badge" class="px-3.5 py-1 rounded-2xl bg-indigo-500/10 text-indigo-600 font-mono font-black text-sm border border-indigo-500/20">
                4 GB
              </span>
              <?php if (!$isFreeTemplate): ?>
                <span class="block text-[10px] text-[var(--text-muted)] mt-1">هر گیگ: <?= number_format($rateRamToman) ?> ت/ماه</span>
              <?php endif; ?>
            </div>
          </div>

          <div class="pt-2">
            <input type="range" name="ram_gb" id="ram-range" min="1" max="64" step="1" value="4" 
                   oninput="updateCustomCalculations()"
                   class="w-full h-2 bg-[var(--bg-surface)] rounded-lg appearance-none cursor-pointer accent-indigo-600">
            <div class="flex justify-between text-[10px] text-[var(--text-muted)] font-mono mt-1.5">
              <span>۱ گیگ</span>
              <span>۸ گیگ</span>
              <span>۱۶ گیگ</span>
              <span>۳۲ گیگ</span>
              <span>۶۴ گیگ</span>
            </div>
          </div>
        </div>

        <!-- Disk Storage Slider & Type Selection -->
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="22" y1="12" x2="2" y2="12"></line><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path><line x1="6" y1="16" x2="6.01" y2="16"></line><line x1="10" y1="16" x2="10.01" y2="16"></line></svg>
              </div>
              <div>
                <label for="disk-range" class="text-sm font-black text-[var(--text-primary)] block">فضای دیسک و ذخیره‌سازی</label>
                <span class="text-xs text-[var(--text-secondary)]">انتخاب ظرفیت هارد بر حسب گیگابایت</span>
              </div>
            </div>

            <!-- Disk Type Radio Pill -->
            <div class="flex items-center gap-1.5 p-1 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] self-start sm:self-auto">
              <label class="cursor-pointer">
                <input type="radio" name="disk_type" value="nvme" checked onchange="updateCustomCalculations()" class="sr-only peer">
                <span class="px-3 py-1 rounded-xl text-xs font-bold block transition-colors peer-checked:bg-[var(--accent-vivid)] peer-checked:text-white text-[var(--text-secondary)]">
                  NVMe Gen4
                </span>
              </label>
              <label class="cursor-pointer">
                <input type="radio" name="disk_type" value="ssd" onchange="updateCustomCalculations()" class="sr-only peer">
                <span class="px-3 py-1 rounded-xl text-xs font-bold block transition-colors peer-checked:bg-[var(--accent-vivid)] peer-checked:text-white text-[var(--text-secondary)]">
                  SSD SATA
                </span>
              </label>
            </div>
          </div>

          <div class="flex items-center justify-between">
            <span id="disk-badge" class="px-3.5 py-1 rounded-2xl bg-emerald-500/10 text-emerald-600 font-mono font-black text-sm border border-emerald-500/20">
              50 GB NVMe
            </span>
            <?php if (!$isFreeTemplate): ?>
              <span id="disk-rate-hint" class="text-[10px] text-[var(--text-muted)] font-mono">
                هر گیگ NVMe: <?= number_format($rateDiskNvmeToman) ?> ت/ماه
              </span>
            <?php endif; ?>
          </div>

          <div class="pt-1">
            <input type="range" name="disk_gb" id="disk-range" min="20" max="1000" step="10" value="50" 
                   oninput="updateCustomCalculations()"
                   class="w-full h-2 bg-[var(--bg-surface)] rounded-lg appearance-none cursor-pointer accent-emerald-600">
            <div class="flex justify-between text-[10px] text-[var(--text-muted)] font-mono mt-1.5">
              <span>۲۰ گیگ</span>
              <span>۱۰۰ گیگ</span>
              <span>۲۵۰ گیگ</span>
              <span>۵۰۰ گیگ</span>
              <span>۱۰۰۰ گیگ</span>
            </div>
          </div>
        </div>

        <!-- IP Address Selector -->
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
              </div>
              <div>
                <label class="text-sm font-black text-[var(--text-primary)] block">تعداد آدرس‌های IP اختصاصی (IPv4)</label>
                <span class="text-xs text-[var(--text-secondary)]">یک آدرس IP رایگان همراه با سرور ارائه می‌شود</span>
              </div>
            </div>

            <span id="ips-badge" class="px-3.5 py-1 rounded-2xl bg-purple-500/10 text-purple-600 font-mono font-black text-sm border border-purple-500/20">
              1 IPv4
            </span>
          </div>

          <div class="grid grid-cols-4 sm:grid-cols-8 gap-2 pt-1">
            <?php for ($i = 1; $i <= 8; $i++): ?>
              <label class="cursor-pointer">
                <input type="radio" name="ips" value="<?= $i ?>" <?= $i === 1 ? 'checked' : '' ?> onchange="updateCustomCalculations()" class="sr-only peer">
                <div class="py-2.5 text-center rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] peer-checked:border-[var(--accent-vivid)] peer-checked:bg-[var(--accent-vivid)] peer-checked:text-white transition-all text-xs font-black">
                  <?= $i ?> IP
                </div>
              </label>
            <?php endfor; ?>
          </div>
        </div>

        <!-- Operating System (OS Template) Selector -->
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
          <div>
            <h3 class="text-sm font-black text-[var(--text-primary)]">سیستم‌عامل سرور (OS Template)</h3>
            <p class="text-xs text-[var(--text-secondary)] mt-0.5">سیستم‌عامل به صورت خودکار و در چند ثانیه روی سرور شما نصب و راه‌اندازی می‌گردد.</p>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <?php if (!empty($osTemplates)): ?>
              <?php foreach ($osTemplates as $idx => $os): ?>
                <?php 
                  $isWin = ($os['family'] ?? '') === 'windows';
                  $bgLetter = $isWin ? 'bg-blue-500/10 text-blue-500' : 'bg-orange-500/10 text-orange-500';
                  if ($os['family'] === 'linux' && strpos($os['slug'], 'deb') !== false) $bgLetter = 'bg-rose-500/10 text-rose-500';
                  if ($os['family'] === 'linux' && (strpos($os['slug'], 'alma') !== false || strpos($os['slug'], 'cent') !== false)) $bgLetter = 'bg-cyan-500/10 text-cyan-500';
                ?>
                <label class="cursor-pointer">
                  <input type="radio" name="os_template" value="<?= htmlspecialchars($os['slug']) ?>" <?= $idx === 0 ? 'checked' : '' ?> class="sr-only peer">
                  <div class="p-3.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] peer-checked:border-[var(--accent-vivid)] peer-checked:ring-2 peer-checked:ring-[var(--accent-vivid)]/20 transition-all flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl <?= $bgLetter ?> flex items-center justify-center font-black text-xs shrink-0">
                      <?= htmlspecialchars($os['icon_letter'] ?: ($isWin ? 'W' : 'U')) ?>
                    </div>
                    <div class="truncate">
                      <span class="font-bold text-xs block text-[var(--text-primary)] truncate"><?= htmlspecialchars($os['name']) ?></span>
                      <span class="text-[10px] text-[var(--text-muted)] block truncate"><?= htmlspecialchars($os['badge'] ?: ($isWin ? 'Windows Server' : 'Linux 64-bit')) ?></span>
                    </div>
                  </div>
                </label>
              <?php endforeach; ?>
            <?php else: ?>
              <label class="cursor-pointer">
                <input type="radio" name="os_template" value="ubuntu-22.04" checked class="sr-only peer">
                <div class="p-3.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] peer-checked:border-[var(--accent-vivid)] peer-checked:ring-2 peer-checked:ring-[var(--accent-vivid)]/20 transition-all flex items-center gap-3">
                  <div class="w-8 h-8 rounded-xl bg-orange-500/10 text-orange-500 flex items-center justify-center font-black text-xs shrink-0">U</div>
                  <div class="truncate">
                    <span class="font-bold text-xs block text-[var(--text-primary)]">Ubuntu 22.04</span>
                    <span class="text-[10px] text-[var(--text-muted)] block">LTS 64-bit</span>
                  </div>
                </div>
              </label>

              <label class="cursor-pointer">
                <input type="radio" name="os_template" value="windows-2022" class="sr-only peer">
                <div class="p-3.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] peer-checked:border-[var(--accent-vivid)] peer-checked:ring-2 peer-checked:ring-[var(--accent-vivid)]/20 transition-all flex items-center gap-3">
                  <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center font-black text-xs shrink-0">W</div>
                  <div class="truncate">
                    <span class="font-bold text-xs block text-[var(--text-primary)]">Windows 2022</span>
                    <span class="text-[10px] text-[var(--text-muted)] block">Server Standard</span>
                  </div>
                </div>
              </label>
            <?php endif; ?>
          </div>
        </div>

      </div>

      <!-- ======================================================================= -->
      <!-- 2. STICKY LIVE PRICING & ORDER SUMMARY (ستون چپ: فاکتور زنده قیمت)       -->
      <!-- ======================================================================= -->
      <div class="lg:col-span-4 sticky top-20 space-y-4">
        
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-xl space-y-5">
          
          <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
            <h3 class="text-xs font-black text-[var(--text-primary)]">خلاصه مشخصات و قیمت زنده</h3>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-mono">
              Live Rate
            </span>
          </div>

          <!-- Billing Cycle Selection Tabs -->
          <div class="space-y-1.5">
            <label class="text-xs font-bold text-[var(--text-primary)] block">دوره پرداخت صورتحساب:</label>
            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
              <label class="cursor-pointer">
                <input type="radio" name="billing_cycle" value="monthly" checked onchange="updateCustomCalculations()" class="sr-only peer">
                <div class="py-1.5 text-center text-xs font-bold rounded-xl peer-checked:bg-[var(--accent-vivid)] peer-checked:text-white text-[var(--text-secondary)] transition-colors">
                  ماهانه
                </div>
              </label>
              <label class="cursor-pointer">
                <input type="radio" name="billing_cycle" value="quarterly" onchange="updateCustomCalculations()" class="sr-only peer">
                <div class="py-1.5 text-center text-xs font-bold rounded-xl peer-checked:bg-[var(--accent-vivid)] peer-checked:text-white text-[var(--text-secondary)] transition-colors">
                  ۳ ماهه (۵٪-)
                </div>
              </label>
              <label class="cursor-pointer">
                <input type="radio" name="billing_cycle" value="semi_annually" onchange="updateCustomCalculations()" class="sr-only peer">
                <div class="py-1.5 text-center text-xs font-bold rounded-xl peer-checked:bg-[var(--accent-vivid)] peer-checked:text-white text-[var(--text-secondary)] transition-colors">
                  ۶ ماهه (۱۰٪-)
                </div>
              </label>
              <label class="cursor-pointer">
                <input type="radio" name="billing_cycle" value="annually" onchange="updateCustomCalculations()" class="sr-only peer">
                <div class="py-1.5 text-center text-xs font-bold rounded-xl peer-checked:bg-[var(--accent-vivid)] peer-checked:text-white text-[var(--text-secondary)] transition-colors">
                  سالانه (۱۵٪-)
                </div>
              </label>
            </div>
          </div>

          <!-- Specifications Breakdown List -->
          <div class="space-y-2.5 pt-2 text-xs">
            <div class="flex items-center justify-between text-[var(--text-secondary)]">
              <span>پردازنده:</span>
              <span id="sum-cpu" class="font-bold text-[var(--text-primary)] font-mono">2 هسته</span>
            </div>
            <div class="flex items-center justify-between text-[var(--text-secondary)]">
              <span>حافظه رم:</span>
              <span id="sum-ram" class="font-bold text-[var(--text-primary)] font-mono">4 گیگابایت</span>
            </div>
            <div class="flex items-center justify-between text-[var(--text-secondary)]">
              <span>فضای هارد:</span>
              <span id="sum-disk" class="font-bold text-[var(--text-primary)] font-mono">50 GB NVMe</span>
            </div>
            <div class="flex items-center justify-between text-[var(--text-secondary)]">
              <span>آدرس IP اختصاصی:</span>
              <span id="sum-ips" class="font-bold text-[var(--text-primary)] font-mono">1 عدد IPv4</span>
            </div>
            <div class="flex items-center justify-between text-[var(--text-secondary)]">
              <span>ترافیک ماهانه:</span>
              <span class="font-bold text-emerald-600">نامحدود (Fair Usage)</span>
            </div>
          </div>

          <!-- Price Calculation Box -->
          <div class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2">
            <div class="flex items-baseline justify-between">
              <span class="text-xs text-[var(--text-muted)]">مبلغ نهایی قابل پرداخت:</span>
              <div class="text-left">
                <?php if ($isFreeTemplate): ?>
                  <span class="text-xl font-black text-emerald-600 block">رایگان (۰ تومان)</span>
                <?php else: ?>
                  <div class="flex items-baseline gap-1">
                    <span id="final-price-toman" class="text-xl sm:text-2xl font-black text-[var(--text-primary)] font-mono">0</span>
                    <span class="text-xs font-bold text-[var(--text-muted)]">تومان</span>
                  </div>
                  <span id="cycle-label" class="text-[10px] text-[var(--text-muted)] block mt-0.5">برای دوره ۱ ماهه</span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Checkout Button -->
          <button type="submit" 
                  class="w-full py-3.5 rounded-2xl bg-[var(--accent-vivid)] hover:opacity-95 active:scale-95 text-white font-black text-xs transition-all flex items-center justify-center gap-2 shadow-lg shadow-[var(--accent-vivid)]/20 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>ثبت سفارش و رفتن به تسویه‌حساب</span>
          </button>

          <p class="text-[10px] text-center text-[var(--text-muted)] leading-relaxed">
            سرور شما به صورت خودکار بلافاصله پس از پرداخت یا تایید فاکتور در چند دقیقه تحویل داده خواهد شد.
          </p>

        </div>

      </div>

    </div>
  </form>

</div>

<script>
// مقادیر نرخ منابع به تومان
const isFreeTemplate = <?= $isFreeTemplate ? 'true' : 'false' ?>;
const rateCpuToman = <?= (int)$rateCpuToman ?>;
const rateRamToman = <?= (int)$rateRamToman ?>;
const rateDiskNvmeToman = <?= (int)$rateDiskNvmeToman ?>;
const rateDiskSsdToman = <?= (int)$rateDiskSsdToman ?>;
const rateIpToman = <?= (int)$rateIpToman ?>;
const baseFeeToman = <?= (int)$baseFeeToman ?>;

const cycleMultipliers = {
  'monthly': { months: 1, discount: 0, label: 'دوره ماهانه' },
  'quarterly': { months: 3, discount: 0.05, label: 'دوره ۳ ماهه (۵٪ تخفیف)' },
  'semi_annually': { months: 6, discount: 0.10, label: 'دوره ۶ ماهه (۱۰٪ تخفیف)' },
  'annually': { months: 12, discount: 0.15, label: 'دوره سالانه (۱۵٪ تخفیف)' }
};

function updateCustomCalculations() {
  const cpu = parseInt(document.getElementById('cpu-range').value) || 1;
  const ram = parseInt(document.getElementById('ram-range').value) || 1;
  const disk = parseInt(document.getElementById('disk-range').value) || 20;
  
  const diskTypeRadio = document.querySelector('input[name="disk_type"]:checked');
  const diskType = diskTypeRadio ? diskTypeRadio.value : 'nvme';

  const ipsRadio = document.querySelector('input[name="ips"]:checked');
  const ips = ipsRadio ? parseInt(ipsRadio.value) : 1;

  const cycleRadio = document.querySelector('input[name="billing_cycle"]:checked');
  const cycle = cycleRadio ? cycleRadio.value : 'monthly';

  // به‌روزرسانی نشانگرها
  document.getElementById('cpu-badge').textContent = cpu + ' Core';
  document.getElementById('ram-badge').textContent = ram + ' GB';
  document.getElementById('disk-badge').textContent = disk + ' GB ' + (diskType === 'nvme' ? 'NVMe' : 'SSD');
  document.getElementById('ips-badge').textContent = ips + ' IPv4';

  const diskHint = document.getElementById('disk-rate-hint');
  if (diskHint) {
    const rate = diskType === 'nvme' ? rateDiskNvmeToman : rateDiskSsdToman;
    diskHint.textContent = 'هر گیگ ' + (diskType === 'nvme' ? 'NVMe' : 'SSD') + ': ' + rate.toLocaleString('fa-IR') + ' ت/ماه';
  }

  // خلاصه فاکتور
  document.getElementById('sum-cpu').textContent = cpu + ' هسته پردازنده';
  document.getElementById('sum-ram').textContent = ram + ' گیگابایت DDR4/DDR5';
  document.getElementById('sum-disk').textContent = disk + ' GB ' + (diskType === 'nvme' ? 'NVMe Gen4' : 'SSD');
  document.getElementById('sum-ips').textContent = ips + ' عدد IPv4 اختصاصی';

  if (!isFreeTemplate) {
    const diskRate = (diskType === 'nvme') ? rateDiskNvmeToman : rateDiskSsdToman;
    const extraIps = Math.max(0, ips - 1);

    const monthlyTotal = baseFeeToman + (cpu * rateCpuToman) + (ram * rateRamToman) + (disk * diskRate) + (extraIps * rateIpToman);
    
    const cycleData = cycleMultipliers[cycle] || cycleMultipliers['monthly'];
    const subtotal = monthlyTotal * cycleData.months;
    const discountAmount = Math.floor(subtotal * cycleData.discount);
    const finalAmount = Math.max(0, subtotal - discountAmount);

    const finalEl = document.getElementById('final-price-toman');
    if (finalEl) {
      finalEl.textContent = finalAmount.toLocaleString('fa-IR');
    }
    const cycleEl = document.getElementById('cycle-label');
    if (cycleEl) {
      cycleEl.textContent = 'برای ' + cycleData.label;
    }
  }
}

// مقداردهی اولیه به محض بارگذاری
document.addEventListener('DOMContentLoaded', () => {
  updateCustomCalculations();
});
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
