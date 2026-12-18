<?php
use VnServer\Core\PersianDate;

$pageTitle = $pageTitle ?? 'اخبار و اطلاعیه‌های رسمی | پرتال مشتریان ونوکس';
require_once __DIR__ . '/layout/header.php';

$newsList = $newsList ?? [];
?>

<div class="max-w-7xl mx-auto w-full space-y-6">

  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <a href="/client" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به پیشخوان کاربری</span>
    </a>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          اخبار و اطلاعیه‌های رسمی ونوکس سرور
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          گزارش‌های وضعیت زیرساخت، بهینه‌سازی‌های شبکه، اطلاعیه‌های نگهداری دوره‌ای و جشنواره‌های تخفیف
        </p>
      </div>

      <div class="flex items-center gap-2">
        <a href="/client/store" class="px-3.5 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity flex items-center gap-1.5 shadow-sm">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
          <span>خرید سرویس جدید</span>
        </a>
      </div>
    </div>
  </div>

  <!-- News Cards List -->
  <?php if (empty($newsList)): ?>
    <div class="p-12 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-center space-y-3">
      <div class="w-12 h-12 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)]">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
      </div>
      <h3 class="text-xs font-bold text-[var(--text-primary)]">در حال حاضر اطلاعیه جدیدی منتشر نشده است</h3>
      <p class="text-[11px] text-[var(--text-secondary)]">کلیه اخبار و به‌روزرسانی‌های مهم سامانه در این بخش قرار می‌گیرد.</p>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <?php foreach ($newsList as $item): ?>
        <?php 
          $isPinned = !empty($item['is_pinned']);
        ?>
        <article class="p-6 rounded-3xl border <?= $isPinned ? 'border-amber-500/40 bg-gradient-to-br from-[var(--bg-card)] to-amber-500/5' : 'border-[var(--border-subtle)] bg-[var(--bg-card)]' ?> shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between space-y-4 group">
          
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-1.5">
                <?php if ($isPinned): ?>
                  <span class="px-2.5 py-0.5 vn-badge text-[10px] font-black bg-amber-500 text-slate-950 flex items-center gap-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    <span>اطلاعیه مهم</span>
                  </span>
                <?php endif; ?>

                <?php if ($item['category'] === 'update'): ?>
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-500/10 text-sky-600">به‌روزرسانی</span>
                <?php elseif ($item['category'] === 'maintenance'): ?>
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-600">ارتقای زیرساخت</span>
                <?php elseif ($item['category'] === 'offer'): ?>
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/10 text-emerald-600">جشنواره تخفیف</span>
                <?php else: ?>
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-500/10 text-[var(--text-secondary)]">عمومی</span>
                <?php endif; ?>
              </div>

              <span class="text-[10px] font-mono text-[var(--text-muted)]">
                <?= PersianDate::display($item['created_at']) ?>
              </span>
            </div>

            <div>
              <h2 class="text-sm sm:text-base font-black text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors leading-snug">
                <a href="/client/news/<?= (int)$item['id'] ?>">
                  <?= htmlspecialchars($item['title']) ?>
                </a>
              </h2>
              <p class="text-xs text-[var(--text-secondary)] mt-2 leading-relaxed line-clamp-3">
                <?= htmlspecialchars($item['excerpt'] ?: mb_substr(strip_tags($item['content']), 0, 160) . '...') ?>
              </p>
            </div>
          </div>

          <div class="pt-3 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs">
            <span class="text-[11px] text-[var(--text-muted)] font-mono flex items-center gap-1">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
              <span><?= number_format((int)($item['views_count'] ?? 0)) ?> بازدید</span>
            </span>

            <a href="/client/news/<?= (int)$item['id'] ?>" class="font-bold text-[var(--accent-vivid)] group-hover:translate-x-[-2px] transition-transform flex items-center gap-1">
              <span>مطالعه متن کامل</span>
              <span>&larr;</span>
            </a>
          </div>

        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
