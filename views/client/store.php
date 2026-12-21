<?php
$pageTitle = $pageTitle ?? 'خرید سرویس جدید | پرتال ونوکس';
require_once __DIR__ . '/layout/header.php';

$groups = $groups ?? [];
$activeGroup = $activeGroup ?? null;
$products = $products ?? [];
$customOrderUrl = $customOrderUrl ?? null;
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
          پلن‌های موجود را مقایسه کنید یا برای گروه‌های دارای سفارش سفارشی، منابع سرور را انتخاب کنید.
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

          <?php if ($customOrderUrl): ?>
            <a href="<?= htmlspecialchars($customOrderUrl) ?>"
               class="px-4 py-2.5 rounded-xl bg-[var(--accent-vivid)] text-white font-bold text-sm hover:brightness-110 transition-colors inline-flex items-center gap-2 shrink-0 self-end sm:self-auto">
              <span>ساخت سرور سفارشی</span>
              <span aria-hidden="true">←</span>
            </a>
          <?php endif; ?>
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
          <p class="text-[11px] text-[var(--text-secondary)]"><?= $customOrderUrl ? 'برای انتخاب منابع دلخواه، از دکمهٔ ساخت سرور سفارشی استفاده کنید.' : 'برای دیدن پلن‌های دیگر، گروه دیگری را انتخاب کنید.' ?></p>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          <?php foreach ($products as $p): ?>
            <?php
              $isFree = $p['store_price']['is_free'];
              $monthlyToman = $p['store_price']['total_toman'];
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
                    <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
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
                      <span class="text-base font-black text-[var(--text-primary)] vn-amount">
                        <?= number_format($monthlyToman) ?>
                      </span>
                      <span class="text-[10px] font-bold text-[var(--text-muted)] mr-1">تومان</span>
                      <span class="text-[10px] text-[var(--text-muted)] block mt-0.5"><?= !empty($p['is_onetime']) ? 'پرداخت یک‌باره' : 'دوره پرداخت ماهانه' ?></span>
                    <?php endif; ?>
                  </div>

                </div>

                <!-- Hardware Specifications List (مطابق دیزاین WHMCS نمونه) -->
                <div class="space-y-2 pt-2 border-t border-[var(--border-subtle)] text-xs">
                  
                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">قدرت پردازنده:</span>
                    <span class="font-bold text-[var(--text-primary)] font-mono"><?= (int)($p['default_cpu'] ?? 2) ?> هسته <bdi><?= htmlspecialchars($p['cpu_model'] ?? '') ?></bdi></span>
                  </div>

                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">میزان حافظه رم:</span>
                    <span class="font-bold text-[var(--text-primary)] font-mono"><?= (int)($p['default_ram_gb'] ?? 4) ?> گیگابایت <bdi><?= htmlspecialchars($p['ram_type'] ?? '') ?></bdi></span>
                  </div>

                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">فضای هارد:</span>
                    <span class="font-bold text-[var(--text-primary)] font-mono">
                      <?= (int)($p['default_disk_gb'] ?? 40) ?> گیگ <?= ['ssd' => 'SSD', 'nvme' => 'NVMe'][$p['disk_type']] ?? '' ?>
                    </span>
                  </div>

                  <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                    <span class="text-[var(--text-muted)]">میزان ترافیک:</span>
                    <span class="font-bold text-emerald-600">نامحدود</span>
                  </div>
                  <?php if ($portSpeed = \VnServer\Core\ModuleRegistry::PORT_SPEEDS[$p['port_speed_mbps'] ?? 0] ?? null): ?>
                    <div class="flex items-center justify-between py-1 text-[var(--text-secondary)] border-b border-[var(--border-subtle)]/50">
                      <span class="text-[var(--text-muted)]">سرعت پورت شبکه</span>
                      <bdi class="font-bold text-[var(--text-primary)] font-mono"><?= $portSpeed ?></bdi>
                    </div>
                  <?php endif; ?>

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
                <a href="<?= htmlspecialchars(\VnServer\Core\SalesCatalog::checkoutUrl($p)) ?>"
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
