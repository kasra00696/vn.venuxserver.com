<?php
$pageTitle = 'سرویس‌ها و سرورهای من | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Header & Actions -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">سرویس‌ها و سرورهای من</h1>
      <p class="text-xs text-[var(--text-secondary)] mt-1">زمان تمدید، وضعیت و مشخصات اتصال سرویس‌ها</p>
    </div>

    <div class="flex items-center gap-2 self-end sm:self-auto">
      <a href="/client/store" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity flex items-center gap-1.5 shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
        <span>خرید سرویس جدید</span>
      </a>
    </div>
  </div>

  <?php if ($cancelSuccess): ?>
    <p role="status" class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-4 text-sm"><?= htmlspecialchars($cancelSuccess) ?></p>
  <?php endif; ?>

  <?php if (empty($services)): ?>
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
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
    </div>
  <?php else: ?>
    <?php
    $serviceCards = $services;
    require __DIR__ . '/partials/service_cards.php';
    ?>
  <?php endif; ?>

</div>

<?php
$pagination = $window;
$paginationKey = 'page';
$paginationLabel = 'صفحه‌بندی';
$paginationParams = [];
require dirname(__DIR__) . '/layout/pagination.php';
require_once __DIR__ . '/layout/footer.php'; ?>
