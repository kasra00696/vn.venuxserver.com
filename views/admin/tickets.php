<?php
use VnServer\Core\PersianDate;

$pageTitle = 'مدیریت تیکت‌های پشتیبانی | پنل ادمین';
require __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';

$departments = $departments ?? [];
$currentDept = $deptFilter;
$currentStatus = $statusFilter;
$filters = ['department' => $deptFilter, 'status' => $statusFilter, 'q' => $search, 'customer' => $customerId ?: ''];
$paginationParams = array_filter($filters, static fn($value) => $value !== '');
$ticketUrl = static function (array $changes) use ($filters, $adminSlug): string {
    $query = http_build_query(array_filter($changes + $filters, static fn($value) => $value !== ''));
    return htmlspecialchars('/' . $adminSlug . '/tickets' . ($query === '' ? '' : '?' . $query));
};

// ساخت نگاشت نام دپارتمان‌ها
$deptMap = [];
foreach ($departments as $d) {
    $deptMap[$d['slug']] = $d['name'];
}
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <?php if ($isFullAdmin): ?>
    <a href="/<?= $adminSlug ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به پیشخوان ادمین</span>
    </a>
    <?php endif; ?>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          مرکز مدیریت تیکت‌های پشتیبانی
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          <?= !$isFullAdmin && !$departments
              ? 'هنوز دپارتمانی به حساب شما اختصاص داده نشده است.'
              : 'پاسخگویی به مشتریان، فیلتر تفکیک‌شده بر اساس دپارتمان و اعلان پیامک خودکار' ?>
        </p>
      </div>

      <?php if ($isFullAdmin): ?>
      <div class="flex items-center gap-2">
        <a href="/<?= $adminSlug ?>/departments" class="px-3.5 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center gap-1.5 shadow-sm">
          <svg class="w-4 h-4 text-sky-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
          <span>مدیریت دپارتمان‌ها</span>
        </a>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Filters Container (Status + Departments) -->
  <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    
    <form method="get" class="flex flex-wrap items-end gap-3">
      <input type="hidden" name="department" value="<?= htmlspecialchars($deptFilter) ?>">
      <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
      <label class="grow min-w-48 text-xs font-bold">شماره تیکت، موضوع یا نام سرور
        <input type="search" class="panel-field" name="q" maxlength="100" value="<?= htmlspecialchars($search) ?>">
      </label>
      <label class="text-xs font-bold">شناسه مشتری
        <input class="panel-field" type="number" min="1" name="customer" value="<?= $customerId ?: '' ?>">
      </label>
      <button class="panel-button">جستجو</button>
    </form>
    <!-- Filter Row 1: تفکیک بر اساس دپارتمان (Department Filter) -->
    <div class="space-y-2">
      <div class="flex items-center justify-between">
        <span class="text-xs font-bold text-[var(--text-primary)] flex items-center gap-1.5">
          <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
          <span>فیلتر بر اساس دپارتمان:</span>
        </span>
        <?php if ($paginationParams): ?>
          <a href="/<?= $adminSlug ?>/tickets" class="text-[11px] font-bold text-rose-500 hover:underline">
            &times; پاکسازی همه فیلترها
          </a>
        <?php endif; ?>
      </div>

      <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <a href="<?= $ticketUrl(['department' => '']) ?>"
           class="px-3 py-1.5 rounded-xl border transition-colors <?= empty($currentDept) ? 'bg-[var(--accent-vivid)] text-white border-[var(--accent-vivid)] font-bold shadow-sm' : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' ?>">
          همه دپارتمان‌ها
        </a>

        <?php foreach ($departments as $dept): ?>
          <?php 
            $isDeptActive = ($currentDept === $dept['slug']); 
          ?>
          <a href="<?= $ticketUrl(['department' => $dept['slug']]) ?>"
             class="px-3 py-1.5 rounded-xl border transition-colors flex items-center gap-1.5 <?= $isDeptActive ? 'bg-[var(--accent-vivid)] text-white border-[var(--accent-vivid)] font-bold shadow-sm' : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:border-[var(--accent-vivid)]' ?>">
            <span><?= htmlspecialchars($dept['name']) ?></span>
            <?php if (!empty($dept['active_count'])): ?>
              <span class="px-1.5 py-0.2 vn-badge text-[10px] <?= $isDeptActive ? 'bg-white/20 text-white' : 'bg-amber-500/10 text-amber-600 font-bold' ?>">
                <?= (int)$dept['active_count'] ?>
              </span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Filter Row 2: تفکیک بر اساس وضعیت تیکت (Status Filter) -->
    <div class="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center gap-2 text-xs">
      <span class="text-xs text-[var(--text-muted)] font-bold ml-1">وضعیت:</span>
      
      <?php 
        $makeStatusUrl = static fn(string $status) => $ticketUrl(['status' => $status]);
      ?>

      <a href="<?= $makeStatusUrl('') ?>" class="px-2.5 py-1 rounded-lg border transition-colors <?= empty($currentStatus) ? 'bg-[var(--text-primary)] text-[var(--bg-card)] font-bold' : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?>">همه وضعیت‌ها</a>
      <a href="<?= $makeStatusUrl('open') ?>" class="px-2.5 py-1 rounded-lg border transition-colors <?= $currentStatus === 'open' ? 'bg-blue-600 text-white font-bold' : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-blue-600' ?>">جدید / در انتظار</a>
      <a href="<?= $makeStatusUrl('customer_reply') ?>" class="px-2.5 py-1 rounded-lg border transition-colors <?= $currentStatus === 'customer_reply' ? 'bg-purple-600 text-white font-bold' : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-purple-600' ?>">پاسخ مشتری</a>
      <a href="<?= $makeStatusUrl('answered') ?>" class="px-2.5 py-1 rounded-lg border transition-colors <?= $currentStatus === 'answered' ? 'bg-emerald-600 text-white font-bold' : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-emerald-600' ?>">پاسخ داده شده</a>
      <a href="<?= $makeStatusUrl('closed') ?>" class="px-2.5 py-1 rounded-lg border transition-colors <?= $currentStatus === 'closed' ? 'bg-slate-700 text-white font-bold' : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-muted)]' ?>">بسته شده</a>
    </div>

  </div>

  <!-- Tickets List Table -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <?php if (empty($tickets)): ?>
      <div class="py-12 text-center text-xs text-[var(--text-muted)] space-y-2">
        <div class="w-12 h-12 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)]">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
        </div>
        <p class="font-bold text-[var(--text-primary)]">هیچ تیکتی با این فیلتر یافت نشد.</p>
        <p class="text-[11px]">می‌توانید فیلتر دپارتمان یا وضعیت را تغییر دهید.</p>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[48rem] text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">شماره تیکت</th>
              <th class="pb-3">شناسه مشتری</th>
              <th class="pb-3">موضوع درخواست</th>
              <th class="pb-3">دپارتمان</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3">تاریخ به‌روزرسانی</th>
              <th class="pb-3 pl-2 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($tickets as $tk): ?>
              <?php 
                $deptDisplayName = $deptMap[$tk['department']] ?? $tk['department'];
              ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-mono font-bold text-[var(--accent-vivid)]">
                  <a href="/<?= $adminSlug ?>/tickets/<?= (int)$tk['id'] ?>" class="hover:underline">
                    <?= htmlspecialchars($tk['ticket_number']) ?>
                  </a>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-muted)]">
                  #<?= (int)$tk['user_id'] ?>
                </td>

                <td class="py-3.5 font-bold">
                  <a href="/<?= $adminSlug ?>/tickets/<?= (int)$tk['id'] ?>" class="text-[var(--text-primary)] hover:text-[var(--accent-vivid)] transition-colors">
                    <?= htmlspecialchars($tk['subject']) ?>
                  </a>
                </td>

                <td class="py-3.5">
                  <a href="<?= $ticketUrl(['department' => $tk['department']]) ?>" class="px-2 py-0.5 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors inline-block text-[11px]">
                    <?= htmlspecialchars($deptDisplayName) ?>
                  </a>
                </td>

                <td class="py-3.5">
                  <?php if ($tk['status'] === 'open'): ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">جدید</span>
                  <?php elseif ($tk['status'] === 'customer_reply'): ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-purple-500/10 text-purple-600 border border-purple-500/20">پاسخ مشتری</span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20"><?= htmlspecialchars($tk['status']) ?></span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-muted)] text-[11px]">
                  <?= PersianDate::display($tk['updated_at'], 'H:i:s') ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <a href="/<?= $adminSlug ?>/tickets/<?= (int)$tk['id'] ?>" class="px-3 py-1.5 rounded-xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity inline-flex items-center gap-1.5 shadow-sm">
                    <span>پاسخ</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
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
require dirname(__DIR__) . '/layout/pagination.php';
require __DIR__ . '/layout/footer.php'; ?>
