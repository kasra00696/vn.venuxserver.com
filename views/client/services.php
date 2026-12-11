<?php
$pageTitle = 'سرویس‌ها و سرورهای من | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Header & Actions -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">سرویس‌ها و سرورهای من</h1>
      <p class="text-xs text-[var(--text-secondary)] mt-1">مشاهده و مدیریت سرورهای ابری KVM، گیم‌نودهای پتروداکتیل و وضعیت تمدید دوره</p>
    </div>

    <div class="flex items-center gap-2 self-end sm:self-auto">
      <a href="/client/store" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity flex items-center gap-1.5 shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
        <span>+ خرید و سفارش سرور جدید</span>
      </a>
    </div>
  </div>

  <!-- Services List / Table Container -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <?php if (empty($services)): ?>
      <div class="py-12 text-center space-y-4">
        <div class="w-14 h-14 rounded-3xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)]">
          <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)]">هنوز سروری در حساب شما ثبت نشده است</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1">جهت راه‌اندازی سرور اختصاصی ابری یا گیم‌سرور، پلن مورد نظرتان را انتخاب کنید.</p>
        </div>
        <div class="flex justify-center items-center gap-3 pt-2">
          <a href="/client/store" class="px-5 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            <span>خرید سرویس از فروشگاه</span>
          </a>
        </div>
      </div>
    <?php else: ?>
      <!-- Desktop Table View -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">نام سرور و شناسه</th>
              <th class="pb-3">پلن سخت‌افزاری</th>
              <th class="pb-3">آدرس IP اختصاصی</th>
              <th class="pb-3">سررسید بعدی</th>
              <th class="pb-3">نرخ تمدید ماهانه</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3 pl-2 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($services as $srv): ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2">
                  <a href="/client/services/<?= (int)$srv['id'] ?>" class="flex items-center gap-2.5 group">
                    <div class="w-8 h-8 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-center justify-center text-[var(--accent-vivid)] shrink-0 group-hover:border-[var(--accent-vivid)] transition-colors">
                      <?php if (($srv['category'] ?? '') === 'gameserver'): ?>
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                      <?php else: ?>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
                      <?php endif; ?>
                    </div>
                    <div>
                      <span class="font-bold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors block">
                        <?= htmlspecialchars($srv['server_name']) ?>
                      </span>
                      <span class="text-[10px] text-[var(--text-muted)] font-mono block">
                        <?= htmlspecialchars($srv['hostname'] ?? '') ?>
                      </span>
                    </div>
                  </a>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)] font-medium">
                  <?= htmlspecialchars($srv['product_name']) ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--accent-vivid)] font-bold">
                  <?= htmlspecialchars($srv['ip_address'] ?? 'در انتظار آی‌پی') ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-secondary)]">
                  <?= htmlspecialchars($srv['next_due_date']) ?>
                </td>

                <td class="py-3.5 font-mono font-bold text-emerald-600">
                  <?= number_format((int)($srv['current_monthly_rate_irr'] / 10)) ?> ت
                </td>

                <td class="py-3.5">
                  <?php if ($srv['status'] === 'active'): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                      فعال و آنلاین
                    </span>
                  <?php elseif ($srv['status'] === 'suspended'): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">
                      معلق (سررسید)
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">
                      در حال راه‌اندازی
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <a href="/client/services/<?= (int)$srv['id'] ?>" class="px-3 py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                    <span>مدیریت</span>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards View -->
      <div class="md:hidden space-y-3">
        <?php foreach ($services as $srv): ?>
          <div class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-3">
            <div class="flex items-center justify-between">
              <span class="font-bold text-xs text-[var(--text-primary)]"><?= htmlspecialchars($srv['server_name']) ?></span>
              <?php if ($srv['status'] === 'active'): ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">آنلاین</span>
              <?php else: ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20"><?= $srv['status'] === 'suspended' ? 'معلق' : 'در حال راه‌اندازی' ?></span>
              <?php endif; ?>
            </div>

            <div class="text-xs text-[var(--text-secondary)] space-y-1">
              <div class="flex justify-between">
                <span class="text-[var(--text-muted)]">پلن:</span>
                <span><?= htmlspecialchars($srv['product_name']) ?></span>
              </div>
              <div class="flex justify-between font-mono">
                <span class="text-[var(--text-muted)]">آی‌پی:</span>
                <span class="text-[var(--accent-vivid)] font-bold"><?= htmlspecialchars($srv['ip_address'] ?? 'در انتظار تخصیص') ?></span>
              </div>
              <div class="flex justify-between font-mono">
                <span class="text-[var(--text-muted)]">سررسید:</span>
                <span><?= htmlspecialchars($srv['next_due_date']) ?></span>
              </div>
              <div class="flex justify-between font-mono">
                <span class="text-[var(--text-muted)]">هزینه ماهانه:</span>
                <span class="font-bold text-emerald-600"><?= number_format((int)($srv['current_monthly_rate_irr'] / 10)) ?> ت</span>
              </div>
            </div>

            <div class="pt-2 border-t border-[var(--border-subtle)]">
              <a href="/client/services/<?= (int)$srv['id'] ?>" class="w-full py-2 rounded-xl bg-[var(--accent-vivid)] text-white font-bold text-xs flex items-center justify-center gap-1.5 shadow-sm">
                <span>مدیریت کنسول و ابزارها</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
