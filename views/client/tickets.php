<?php
$pageTitle = 'تیکت‌های پشتیبانی | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Header & Actions -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">سامانه پشتیبانی و تیکتینگ</h1>
      <p class="text-xs text-[var(--text-secondary)] mt-1">ارتباط مستقیم و ۲۴ ساعته با کارشناسان فنی گیم‌سرور، سرور ابری و مالی</p>
    </div>

    <a href="/client/tickets/new" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity self-end sm:self-auto">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
      <span>ارسال تیکت جدید</span>
    </a>
  </div>

  <!-- Tickets Table Container -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <?php if (empty($tickets)): ?>
      <div class="py-12 text-center space-y-4">
        <div class="w-14 h-14 rounded-3xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)]">
          <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-[var(--text-primary)]">هنوز تیکتی در حساب کاربری شما ثبت نشده است</h3>
          <p class="text-xs text-[var(--text-secondary)] mt-1">در صورت بروز هرگونه سوال یا نیاز به پشتیبانی، یک تیکت جدید ارسال نمایید.</p>
        </div>
        <div class="pt-2">
          <a href="/client/tickets/new" class="px-5 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity inline-flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
            <span>ایجاد اولین تیکت پشتیبانی</span>
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">شماره تیکت</th>
              <th class="pb-3">موضوع درخواست</th>
              <th class="pb-3">دپارتمان</th>
              <th class="pb-3">سرویس مرتبط</th>
              <th class="pb-3">اولویت</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3">آخرین بروزرسانی</th>
              <th class="pb-3 pl-2 text-left">مشاهده</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($tickets as $tk): ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-mono font-bold">
                  <a href="/client/tickets/<?= (int)$tk['id'] ?>" class="text-[var(--accent-vivid)] hover:underline">
                    <?= htmlspecialchars($tk['ticket_number']) ?>
                  </a>
                </td>

                <td class="py-3.5 font-bold">
                  <a href="/client/tickets/<?= (int)$tk['id'] ?>" class="text-[var(--text-primary)] hover:text-[var(--accent-vivid)] transition-colors">
                    <?= htmlspecialchars($tk['subject']) ?>
                  </a>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)]">
                  <?= htmlspecialchars($tk['department_name'] ?? $tk['department']) ?>
                </td>

                <td class="py-3.5 text-[var(--text-muted)]">
                  <?= htmlspecialchars($tk['server_name'] ?? '---') ?>
                </td>

                <td class="py-3.5">
                  <?php if ($tk['priority'] === 'urgent'): ?>
                    <span class="text-rose-600 font-bold">فوری</span>
                  <?php elseif ($tk['priority'] === 'high'): ?>
                    <span class="text-amber-600 font-bold">بالا</span>
                  <?php elseif ($tk['priority'] === 'low'): ?>
                    <span class="text-[var(--text-muted)]">کم</span>
                  <?php else: ?>
                    <span class="text-[var(--text-secondary)]">معمولی</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5">
                  <?php if ($tk['status'] === 'answered'): ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                      پاسخ کارشناس
                    </span>
                  <?php elseif ($tk['status'] === 'open'): ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">
                      در انتظار پاسخ
                    </span>
                  <?php elseif ($tk['status'] === 'customer_reply'): ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-purple-500/10 text-purple-600 border border-purple-500/20">
                      پاسخ مشتری
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-slate-500/10 text-slate-500 border border-slate-500/20">
                      بسته شده
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-muted)] text-[11px]">
                  <?= htmlspecialchars($tk['updated_at']) ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <a href="/client/tickets/<?= (int)$tk['id'] ?>" class="px-3 py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors inline-flex items-center gap-1">
                    <span>مشاهده و پاسخ</span>
                    <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<?php
$pagination = $window;
$paginationKey = 'page';
$paginationLabel = 'صفحه‌بندی';
$paginationParams = [];
require dirname(__DIR__) . '/layout/pagination.php';
require_once __DIR__ . '/layout/footer.php'; ?>
