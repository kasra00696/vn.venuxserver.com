<?php
$pageTitle = 'صورتحساب‌ها و فاکتورها | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">صورتحساب‌ها و فاکتورها</h1>
      <p class="text-xs text-[var(--text-secondary)] mt-1">تاریخچه تراکنش‌های مالی، فاکتورهای دوره‌ای تمدید سرورها و پرداخت‌های درگاه بانکی</p>
    </div>

    <!-- Titanium Obsidian Balance Mini-Card -->
    <div class="p-3.5 px-5 rounded-2xl bg-[var(--bg-surface)] text-[var(--text-primary)] border border-[var(--border-subtle)] flex items-center gap-3 self-end sm:self-auto">
      <div>
        <span class="text-[10px] text-[var(--text-secondary)] block">موجودی کیف پول:</span>
        <span class="text-sm font-black font-mono text-white"><?= number_format($balanceToman) ?> تومان</span>
      </div>
      <a href="/client/wallet/topup" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-bold transition-colors">
        شارژ حساب
      </a>
    </div>
  </div>

  <?php require __DIR__ . '/partials/order-tracking.php'; ?>

  <!-- Invoices Table Container -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <form method="get" class="mb-4 flex flex-wrap items-end gap-3">
      <label class="block text-sm">وضعیت فاکتور
        <select name="status" class="block rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-3 py-2">
          <?php foreach (['' => 'همه', 'paid' => 'پرداخت شده', 'unpaid' => 'پرداخت نشده', 'cancelled' => 'لغو شده', 'refunded' => 'بازپرداخت شده'] as $value => $label): ?>
            <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button type="submit" class="rounded-xl border border-[var(--border-subtle)] px-4 py-2 text-sm font-bold">اعمال فیلتر</button>
    </form>
    <?php if (empty($invoices)): ?>
      <div class="py-12 text-center space-y-4">
        <div class="w-14 h-14 rounded-3xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)]">
          <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)]">هیچ فاکتوری در حساب کاربری شما یافت نشد</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1">کلیه فاکتورهای صادره جهت خرید و تمدید سرویس در این بخش ثبت خواهند شد.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">شماره فاکتور</th>
              <th class="pb-3">شرح سرویس</th>
              <th class="pb-3">سرور مرتبط</th>
              <th class="pb-3">مبلغ فاکتور</th>
              <th class="pb-3">تاریخ سررسید</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3 pl-2">روش پرداخت</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($invoices as $inv): ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-mono font-bold text-[var(--accent-vivid)]">
                  <?= htmlspecialchars($inv['invoice_number']) ?>
                </td>

                <td class="py-3.5 font-bold text-[var(--text-primary)]">
                  <?= htmlspecialchars($inv['description']) ?>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)]">
                  <?= htmlspecialchars($inv['server_name'] ?? '---') ?>
                </td>

                <td class="py-3.5 font-mono font-extrabold text-emerald-600">
                  <?= number_format((int)($inv['amount_irr'] / 10)) ?> تومان
                </td>

                <td class="py-3.5 font-mono text-[var(--text-secondary)]">
                  <?= htmlspecialchars($inv['due_date']) ?>
                </td>

                <td class="py-3.5">
                  <?php if ($inv['status'] === 'paid'): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                      پرداخت شده
                    </span>
                  <?php elseif ($inv['status'] === 'unpaid'): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">
                      پرداخت نشده
                    </span>
                    <?php if ($inv['type'] === 'renewal' && in_array($inv['service_status'], ['active', 'suspended'], true) && $inv['due_date'] === $inv['next_due_date'] && (int)$inv['amount_irr'] >= 10000 && (int)$inv['amount_irr'] % 10 === 0): ?>
                      <form method="post" action="/client/invoices/<?= (int)$inv['id'] ?>/pay" class="mt-2">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['renewal_csrf']) ?>">
                        <button type="submit" class="font-bold text-[var(--accent-vivid)]">پرداخت تمدید</button>
                      </form>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">
                      <?= match ($inv['status']) {
                          'cancelled' => 'لغو شده',
                          'refunded' => 'بازپرداخت شده',
                          default => 'نامشخص',
                      } ?>
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 pl-2 text-[var(--text-secondary)] text-[11px]">
                  <?php if ($inv['payment_method'] === 'wallet'): ?>
                    <span class="px-2 py-0.5 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] font-bold text-[var(--text-primary)]">کیف پول ونوکس</span>
                  <?php elseif ($inv['payment_method'] === 'gateway'): ?>
                    <span class="px-2 py-0.5 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] font-bold text-[var(--text-primary)]">درگاه بانکی</span>
                  <?php elseif ($inv['payment_method'] === 'free'): ?>
                    <span>بدون پرداخت</span>
                  <?php else: ?>
                    <span>---</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <?php
    $pagination = $page;
    $paginationKey = 'page';
    $paginationLabel = 'صفحه‌بندی فاکتورها';
    $paginationParams = ['orders_page' => $orderPage->number, 'status' => $status];
    require dirname(__DIR__) . '/layout/pagination.php';
    ?>
  </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
