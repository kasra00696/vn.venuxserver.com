<?php
$pageTitle = 'مدیریت نرخ منابع و تمپلیت‌های قیمت‌گذاری | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';
$rates = $rates ?? [];
$pricingTemplates = $pricingTemplates ?? [];
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <a href="/<?= $adminSlug ?>/config" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به مرکز پیکربندی</span>
    </a>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          مدیریت تمپلیت‌های نرخ منابع سخت‌افزار و نرخ روز
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          تعریف الگوهای نرخ سخت‌افزاری (قیمت هر هسته پردازنده، حافظه رم، دیسک، آی‌پی و سوئیچ پلن رایگان با نام نمایشی دلخواه)
        </p>
      </div>

      <button type="button" onclick="togglePricingTemplateForm()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer self-start sm:self-auto">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
        <span>ایجاد تمپلیت نرخ جدید</span>
      </button>
    </div>
  </div>

  <!-- Pricing Template Create / Edit Form (Collapsible) -->
  <div id="pricing-template-form-box" class="hidden p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-xl space-y-5">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-7 h-7 rounded-xl bg-[var(--accent-vivid)]/10 text-[var(--accent-vivid)] flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        </div>
        <h3 id="tmpl-form-title" class="text-xs font-bold text-[var(--text-primary)]">تعریف تمپلیت نرخ منابع جدید</h3>
      </div>
      <button type="button" onclick="togglePricingTemplateForm()" class="px-3 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">بستن</button>
    </div>

    <form action="/<?= $adminSlug ?>/pricing-templates/save" method="POST" class="space-y-5 text-xs">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" id="tmpl-id" value="">

      <!-- Row 1: نام نمایشی شخصی‌سازی‌شده و شناسه -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">نام نمایشی تمپلیت (کاملاً دلخواه و شخصی‌سازی):</label>
          <input type="text" name="name" id="tmpl-name" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثلاً: تمپلیت سرور مجازی اقتصادی، تمپلیت گیم‌سرور حرفه‌ای..." required>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">شناسه یکتا (Slug):</label>
          <input type="text" name="slug" id="tmpl-slug" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: vps-economy" required>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">ترتیب نمایش:</label>
          <input type="number" name="sort_order" id="tmpl-sort" value="0" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono">
        </div>
      </div>

      <!-- Row 2: سوئیچ پلن کاملاً رایگان (Free Plan Switch) -->
      <div class="p-4 rounded-2xl border border-emerald-500/30 bg-emerald-500/5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
          </div>
          <div>
            <span class="font-black text-xs text-emerald-400 block">سوئیچ پلن کاملاً رایگان (Free Plan Toggle)</span>
            <span class="text-[11px] text-[var(--text-secondary)]">با فعال کردن این سوئیچ، تمامی منابع این تمپلیت بدون هزینه (۰ تومان) برای کاربر محاسبه می‌گردند.</span>
          </div>
        </div>

        <label class="relative inline-flex items-center cursor-pointer select-none shrink-0">
          <input type="checkbox" name="is_free" id="tmpl-is-free" value="1" onchange="toggleFreeTemplateSwitch(this.checked)" class="sr-only peer">
          <div class="w-11 h-6 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
          <span id="tmpl-free-status-badge" class="mr-2 text-xs font-bold text-slate-400 peer-checked:text-emerald-400">پلن پولی</span>
        </label>
      </div>

      <!-- Row 3: نرخ منابع سخت‌افزاری به ازای هر واحد -->
      <div id="tmpl-rates-container" class="space-y-4 pt-1">
        <div class="flex items-center justify-between">
          <h4 class="font-bold text-xs text-[var(--text-primary)] flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 20h9M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
            <span>نرخ هر واحد منبع سخت‌افزار (محاسبه خودکار ماهانه و اسلایدرها):</span>
          </h4>
          <span class="text-[10px] text-[var(--text-muted)]">مبالغ را به ریال وارد کنید؛ معادل تومان بی‌درنگ نشان داده می‌شود</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <!-- نرخ هر هسته پردازنده (CPU) -->
          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2">
            <div class="flex items-center justify-between">
              <label class="font-bold text-[var(--text-primary)] text-xs">نرخ هر هسته CPU (ریال):</label>
              <span id="badge-cpu" class="text-[11px] font-mono font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-lg border border-emerald-500/20">۲۰,۰۰۰ تومان</span>
            </div>
            <input type="number" name="rate_cpu_core_irr" id="tmpl-rate-cpu" value="200000" class="rate-tmpl-input w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono text-xs focus:border-[var(--accent-vivid)] focus:outline-none" data-target="badge-cpu" placeholder="مثال: 200000 (۲۰ هزار تومان)">
            <span class="text-[10px] text-[var(--text-muted)] block">مثلاً ۲۰ هزار تومن در سرور مجازی اقتصادی</span>
          </div>

          <!-- نرخ هر گیگابایت RAM -->
          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2">
            <div class="flex items-center justify-between">
              <label class="font-bold text-[var(--text-primary)] text-xs">نرخ هر گیگابایت RAM (ریال):</label>
              <span id="badge-ram" class="text-[11px] font-mono font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-lg border border-emerald-500/20">۱۵,۰۰۰ تومان</span>
            </div>
            <input type="number" name="rate_ram_gb_irr" id="tmpl-rate-ram" value="150000" class="rate-tmpl-input w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono text-xs focus:border-[var(--accent-vivid)] focus:outline-none" data-target="badge-ram" placeholder="مثال: 150000">
            <span class="text-[10px] text-[var(--text-muted)] block">قیمت ۱ گیگابایت رم DDR4/DDR5</span>
          </div>

          <!-- نرخ هر گیگابایت دیسک NVMe -->
          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2">
            <div class="flex items-center justify-between">
              <label class="font-bold text-[var(--text-primary)] text-xs">نرخ هر گیگ دیسک NVMe (ریال):</label>
              <span id="badge-nvme" class="text-[11px] font-mono font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-lg border border-emerald-500/20">۲,۰۰۰ تومان</span>
            </div>
            <input type="number" name="rate_disk_nvme_irr" id="tmpl-rate-nvme" value="20000" class="rate-tmpl-input w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono text-xs focus:border-[var(--accent-vivid)] focus:outline-none" data-target="badge-nvme" placeholder="مثال: 20000">
            <span class="text-[10px] text-[var(--text-muted)] block">هارد فوق‌سریع NVMe Gen4</span>
          </div>

          <!-- نرخ هر گیگابایت دیسک SSD -->
          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2">
            <div class="flex items-center justify-between">
              <label class="font-bold text-[var(--text-primary)] text-xs">نرخ هر گیگ دیسک SSD (ریال):</label>
              <span id="badge-ssd" class="text-[11px] font-mono font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-lg border border-emerald-500/20">۱,۰۰۰ تومان</span>
            </div>
            <input type="number" name="rate_disk_ssd_irr" id="tmpl-rate-ssd" value="10000" class="rate-tmpl-input w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono text-xs focus:border-[var(--accent-vivid)] focus:outline-none" data-target="badge-ssd" placeholder="مثال: 10000">
            <span class="text-[10px] text-[var(--text-muted)] block">حافظه استاندارد SSD SATA</span>
          </div>

          <!-- نرخ هر آی‌پی اختصاصی اضافی -->
          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2">
            <div class="flex items-center justify-between">
              <label class="font-bold text-[var(--text-primary)] text-xs">نرخ هر آی‌پی اضافی (ریال):</label>
              <span id="badge-ip" class="text-[11px] font-mono font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-lg border border-emerald-500/20">۴۰,۰۰۰ تومان</span>
            </div>
            <input type="number" name="rate_extra_ip_irr" id="tmpl-rate-ip" value="400000" class="rate-tmpl-input w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono text-xs focus:border-[var(--accent-vivid)] focus:outline-none" data-target="badge-ip" placeholder="مثال: 400000">
            <span class="text-[10px] text-[var(--text-muted)] block">آدرس IPv4 اختصاصی</span>
          </div>

          <!-- هزینه پایه ماهانه / Setup Fee -->
          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2">
            <div class="flex items-center justify-between">
              <label class="font-bold text-[var(--text-primary)] text-xs">هزینه پایه ماهانه / Base (ریال):</label>
              <span id="badge-base" class="text-[11px] font-mono font-bold text-slate-400 bg-slate-500/10 px-2 py-0.5 rounded-lg border border-slate-500/20">۰ تومان</span>
            </div>
            <input type="number" name="base_fee_irr" id="tmpl-base-fee" value="0" class="rate-tmpl-input w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono text-xs focus:border-[var(--accent-vivid)] focus:outline-none" data-target="badge-base" placeholder="۰">
            <span class="text-[10px] text-[var(--text-muted)] block">هزینه ثابت راه‌اندازی یا پایه</span>
          </div>
        </div>
      </div>

      <!-- Row 4: توضیحات و وضعیت -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">توضیحات معرفی تمپلیت:</label>
          <input type="text" name="description" id="tmpl-desc" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" placeholder="توضیح کوتاه جهت راهنمایی ادمین در انتخاب تمپلیت">
        </div>

        <div class="flex items-center pt-6">
          <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-[var(--text-primary)]">
            <input type="checkbox" name="is_active" id="tmpl-active" value="1" checked class="rounded accent-[var(--accent-vivid)]">
            <span>تمپلیت فعال و آماده استفاده در محصولات باشد</span>
          </label>
        </div>
      </div>

      <!-- Submit & Cancel Buttons -->
      <div class="flex justify-end gap-2 pt-4 border-t border-[var(--border-subtle)]">
        <button type="button" onclick="togglePricingTemplateForm()" class="px-4 py-2.5 rounded-2xl border border-[var(--border-subtle)] text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">انصراف</button>
        <button type="submit" class="px-6 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
          <span id="tmpl-btn-text">ذخیره تمپلیت نرخ</span>
        </button>
      </div>
    </form>
  </div>

  <!-- SECTION 1: Pricing Templates Table -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        <h3 class="text-xs font-bold text-[var(--text-primary)]">تمپلیت‌های نرخ منابع سخت‌افزاری (Hardware Rate Templates)</h3>
      </div>
      <span class="text-[10px] font-mono text-[var(--text-muted)]">تعداد: <?= count($pricingTemplates) ?> تمپلیت</span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-right text-xs">
        <thead>
          <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
            <th class="pb-3 pr-2">ID</th>
            <th class="pb-3">نام نمایشی تمپلیت</th>
            <th class="pb-3">نوع پلن</th>
            <th class="pb-3">نرخ هر هسته CPU</th>
            <th class="pb-3">نرخ هر گیگ RAM</th>
            <th class="pb-3">دیسک (NVMe / SSD)</th>
            <th class="pb-3">هر آی‌پی</th>
            <th class="pb-3">هزینه پایه</th>
            <th class="pb-3">محصولات</th>
            <th class="pb-3">وضعیت</th>
            <th class="pb-3 pl-2 text-left">عملیات</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border-subtle)]">
          <?php if (empty($pricingTemplates)): ?>
            <tr>
              <td colspan="11" class="py-8 text-center text-xs text-[var(--text-muted)]">هیچ تمپلیت نرخی تعریف نشده است.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($pricingTemplates as $t): ?>
              <?php $isFree = !empty($t['is_free']); ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-mono text-[var(--text-muted)] text-[11px]">#<?= $t['id'] ?></td>
                
                <!-- نام نمایشی و اسلاگ -->
                <td class="py-3.5 font-bold text-[var(--text-primary)]">
                  <div><?= htmlspecialchars($t['name']) ?></div>
                  <div class="text-[10px] text-[var(--text-muted)] font-mono">/<?= htmlspecialchars($t['slug']) ?></div>
                  <?php if (!empty($t['description'])): ?>
                    <div class="text-[10px] text-[var(--text-secondary)] mt-0.5"><?= htmlspecialchars($t['description']) ?></div>
                  <?php endif; ?>
                </td>

                <!-- سوئیچ / وضعیت رایگان بودن -->
                <td class="py-3.5">
                  <?php if ($isFree): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center gap-1 w-max">
                      <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                      <span>کاملاً رایگان (Free)</span>
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-sky-500/10 text-sky-400 border border-sky-500/20 w-max block">
                      نرخ منابع
                    </span>
                  <?php endif; ?>
                </td>

                <!-- نرخ هر هسته CPU -->
                <td class="py-3.5 font-mono font-bold">
                  <?php if ($isFree): ?>
                    <span class="text-emerald-400">رایگان (۰ ت)</span>
                  <?php else: ?>
                    <span class="text-emerald-500"><?= number_format((int)(($t['rate_cpu_core_irr'] ?? 0) / 10)) ?> ت</span>
                  <?php endif; ?>
                </td>

                <!-- نرخ هر گیگ RAM -->
                <td class="py-3.5 font-mono font-bold">
                  <?php if ($isFree): ?>
                    <span class="text-emerald-400">رایگان</span>
                  <?php else: ?>
                    <span class="text-[var(--text-secondary)]"><?= number_format((int)(($t['rate_ram_gb_irr'] ?? 0) / 10)) ?> ت</span>
                  <?php endif; ?>
                </td>

                <!-- دیسک NVMe / SSD -->
                <td class="py-3.5 font-mono text-[var(--text-secondary)]">
                  <?php if ($isFree): ?>
                    <span class="text-emerald-400">رایگان</span>
                  <?php else: ?>
                    <span><?= number_format((int)(($t['rate_disk_nvme_irr'] ?? 0) / 10)) ?></span> / 
                    <span class="text-[var(--text-muted)]"><?= number_format((int)(($t['rate_disk_ssd_irr'] ?? 0) / 10)) ?> ت</span>
                  <?php endif; ?>
                </td>

                <!-- هر آی‌پی اضافی -->
                <td class="py-3.5 font-mono text-[var(--text-secondary)]">
                  <?php if ($isFree): ?>
                    <span class="text-emerald-400">رایگان</span>
                  <?php else: ?>
                    <?= number_format((int)(($t['rate_extra_ip_irr'] ?? 0) / 10)) ?> ت
                  <?php endif; ?>
                </td>

                <!-- هزینه پایه -->
                <td class="py-3.5 font-mono text-[var(--text-muted)]">
                  <?php if ($isFree || empty($t['base_fee_irr'])): ?>
                    <span>۰ ت</span>
                  <?php else: ?>
                    <?= number_format((int)($t['base_fee_irr'] / 10)) ?> ت
                  <?php endif; ?>
                </td>

                <!-- محصولات متصل -->
                <td class="py-3.5 font-mono text-[var(--text-muted)]">
                  <span class="px-2 py-0.5 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[11px] font-bold">
                    <?= (int)$t['products_count'] ?> پلن
                  </span>
                </td>

                <!-- وضعیت فعال بودن -->
                <td class="py-3.5">
                  <?= $t['is_active'] ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">فعال</span>' : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">غیرفعال</span>' ?>
                </td>

                <!-- دکمه‌های عملیات -->
                <td class="py-3.5 pl-2 text-left">
                  <div class="flex items-center justify-end gap-1.5">
                    <button type="button" onclick='editPricingTemplate(<?= json_encode($t, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] font-bold hover:text-[var(--accent-vivid)] transition-colors cursor-pointer">
                      ویرایش
                    </button>
                    <form action="/<?= $adminSlug ?>/pricing-templates/delete" method="POST" onsubmit="return confirm('آیا از حذف این تمپلیت نرخ اطمینان دارید؟ قالب متصل به محصول یا گروه حذف نمی‌شود.');" class="inline">
      <?= \VnServer\Core\Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= $t['id'] ?>">
                      <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500 text-rose-400 hover:text-white text-[11px] font-bold transition-colors cursor-pointer">
                        حذف
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
function togglePricingTemplateForm() {
  const box = document.getElementById('pricing-template-form-box');
  box.classList.toggle('hidden');
  if (!box.classList.contains('hidden')) {
    document.getElementById('tmpl-id').value = '';
    document.getElementById('tmpl-name').value = '';
    document.getElementById('tmpl-slug').value = '';
    document.getElementById('tmpl-desc').value = '';
    document.getElementById('tmpl-sort').value = '0';
    document.getElementById('tmpl-is-free').checked = false;
    toggleFreeTemplateSwitch(false);

    document.getElementById('tmpl-rate-cpu').value = '200000';
    document.getElementById('tmpl-rate-ram').value = '150000';
    document.getElementById('tmpl-rate-nvme').value = '20000';
    document.getElementById('tmpl-rate-ssd').value = '10000';
    document.getElementById('tmpl-rate-ip').value = '400000';
    document.getElementById('tmpl-base-fee').value = '0';
    document.getElementById('tmpl-active').checked = true;

    updateAllTemplateTomanBadges();

    document.getElementById('tmpl-form-title').innerText = 'تعریف تمپلیت نرخ منابع جدید';
    document.getElementById('tmpl-btn-text').innerText = 'ذخیره تمپلیت نرخ';
    box.scrollIntoView({ behavior: 'smooth' });
  }
}

function toggleFreeTemplateSwitch(isFree) {
  const container = document.getElementById('tmpl-rates-container');
  const badge = document.getElementById('tmpl-free-status-badge');
  if (isFree) {
    badge.innerText = 'پلن کاملاً رایگان (Free)';
    badge.classList.remove('text-slate-400');
    badge.classList.add('text-emerald-400');
    container.style.opacity = '0.35';
    container.style.pointerEvents = 'none';
  } else {
    badge.innerText = 'پلن پولی (نرخ منابع)';
    badge.classList.remove('text-emerald-400');
    badge.classList.add('text-slate-400');
    container.style.opacity = '1';
    container.style.pointerEvents = 'auto';
  }
}

function editPricingTemplate(tmpl) {
  const box = document.getElementById('pricing-template-form-box');
  box.classList.remove('hidden');

  document.getElementById('tmpl-id').value = tmpl.id || '';
  document.getElementById('tmpl-name').value = tmpl.name || '';
  document.getElementById('tmpl-slug').value = tmpl.slug || '';
  document.getElementById('tmpl-desc').value = tmpl.description || '';
  document.getElementById('tmpl-sort').value = tmpl.sort_order || 0;

  const isFree = !!parseInt(tmpl.is_free);
  document.getElementById('tmpl-is-free').checked = isFree;
  toggleFreeTemplateSwitch(isFree);

  document.getElementById('tmpl-rate-cpu').value = tmpl.rate_cpu_core_irr || 0;
  document.getElementById('tmpl-rate-ram').value = tmpl.rate_ram_gb_irr || 0;
  document.getElementById('tmpl-rate-nvme').value = tmpl.rate_disk_nvme_irr || 0;
  document.getElementById('tmpl-rate-ssd').value = tmpl.rate_disk_ssd_irr || 0;
  document.getElementById('tmpl-rate-ip').value = tmpl.rate_extra_ip_irr || 0;
  document.getElementById('tmpl-base-fee').value = tmpl.base_fee_irr || 0;
  document.getElementById('tmpl-active').checked = !!parseInt(tmpl.is_active);

  updateAllTemplateTomanBadges();

  document.getElementById('tmpl-form-title').innerText = 'ویرایش تمپلیت: ' + tmpl.name;
  document.getElementById('tmpl-btn-text').innerText = 'بروزرسانی تمپلیت نرخ';
  box.scrollIntoView({ behavior: 'smooth' });
}

function updateAllTemplateTomanBadges() {
  document.querySelectorAll('.rate-tmpl-input').forEach(input => {
    const targetId = input.getAttribute('data-target');
    const irr = parseInt(input.value) || 0;
    const toman = Math.floor(irr / 10);
    const el = document.getElementById(targetId);
    if (el) {
      el.innerText = Number(toman).toLocaleString('fa-IR') + ' تومان';
    }
  });
}

document.querySelectorAll('.rate-tmpl-input').forEach(input => {
  input.addEventListener('input', function () {
    const targetId = this.getAttribute('data-target');
    const irr = parseInt(this.value) || 0;
    const toman = Math.floor(irr / 10);
    const el = document.getElementById(targetId);
    if (el) {
      el.innerText = Number(toman).toLocaleString('fa-IR') + ' تومان';
    }
  });
});
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
