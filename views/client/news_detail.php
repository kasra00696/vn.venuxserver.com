<?php
use VnServer\Core\PersianDate;

$pageTitle = $pageTitle ?? ($article['title'] . ' | اخبار ونوکس');
require_once __DIR__ . '/layout/header.php';

$article = $article ?? [];
$recentNews = $recentNews ?? [];
?>

<div class="max-w-7xl mx-auto w-full space-y-6">

  <!-- Breadcrumb -->
  <div class="space-y-2">
    <div class="flex items-center gap-1.5 text-xs text-[var(--text-muted)]">
      <a href="/client" class="hover:text-[var(--accent-vivid)] transition-colors">پیشخوان</a>
      <span>/</span>
      <a href="/client/news" class="hover:text-[var(--accent-vivid)] transition-colors">اخبار و اطلاعیه‌ها</a>
      <span>/</span>
      <span class="text-[var(--text-primary)] truncate max-w-xs font-bold"><?= htmlspecialchars($article['title']) ?></span>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Article Content (Span 8) -->
    <main class="lg:col-span-8 p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-6">
      
      <!-- Article Header -->
      <header class="space-y-3 pb-5 border-b border-[var(--border-subtle)]">
        <div class="flex items-center gap-2 flex-wrap">
          <?php if (!empty($article['is_pinned'])): ?>
            <span class="px-2.5 py-0.5 vn-badge text-[10px] font-black bg-amber-500 text-slate-950 flex items-center gap-1">
              <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
              <span>اطلاعیه ویژه</span>
            </span>
          <?php endif; ?>

          <?php if ($article['category'] === 'update'): ?>
            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-sky-500/10 text-sky-600">به‌روزرسانی</span>
          <?php elseif ($article['category'] === 'maintenance'): ?>
            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-600">ارتقای زیرساخت</span>
          <?php elseif ($article['category'] === 'offer'): ?>
            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/10 text-emerald-600">جشنواره تخفیف</span>
          <?php else: ?>
            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-500/10 text-[var(--text-secondary)]">عمومی</span>
          <?php endif; ?>

          <span class="text-xs text-[var(--text-muted)] font-mono">
            تاریخ انتشار: <?= PersianDate::display($article['created_at']) ?>
          </span>

          <span class="text-xs text-[var(--text-muted)] font-mono flex items-center gap-1 mr-auto">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
            <span><?= number_format((int)($article['views_count'] ?? 0)) ?> بازدید</span>
          </span>
        </div>

        <h1 class="text-lg sm:text-2xl font-black text-[var(--text-primary)] leading-tight">
          <?= htmlspecialchars($article['title']) ?>
        </h1>
      </header>

      <!-- Full Body -->
      <div class="prose prose-sm max-w-none text-xs sm:text-sm text-[var(--text-secondary)] leading-relaxed space-y-4">
        <?= nl2br(htmlspecialchars($article['content'])) ?>
      </div>

      <!-- Footer Action -->
      <div class="pt-6 border-t border-[var(--border-subtle)] flex items-center justify-between">
        <a href="/client/news" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center gap-1.5">
          <span>&rarr;</span>
          <span>بازگشت به آرشیو اخبار</span>
        </a>

        <a href="/client/store" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity flex items-center gap-1.5 shadow-sm">
          <span>سفارش سرور جدید</span>
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
        </a>
      </div>

    </main>

    <!-- Sidebar: Other Recent News (Span 4) -->
    <aside class="lg:col-span-4 space-y-4">
      <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3">
        <div class="flex items-center gap-2 pb-3 border-b border-[var(--border-subtle)]">
          <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">سایر اطلاعیه‌ها</h3>
        </div>

        <?php if (empty($recentNews)): ?>
          <p class="text-xs text-[var(--text-muted)] py-3">اطلاعیه دیگری وجود ندارد.</p>
        <?php else: ?>
          <div class="space-y-2">
            <?php foreach ($recentNews as $rn): ?>
              <a href="/client/news/<?= (int)$rn['id'] ?>" class="block p-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] transition-colors group">
                <span class="text-[10px] text-[var(--text-muted)] font-mono block mb-0.5">
                  <?= PersianDate::display($rn['created_at']) ?>
                </span>
                <span class="text-xs font-bold text-[var(--text-primary)] group-hover:text-[var(--accent-vivid)] transition-colors line-clamp-2 block leading-snug">
                  <?= htmlspecialchars($rn['title']) ?>
                </span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Quick Support Box -->
      <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-2">
        <span class="text-xs font-bold text-[var(--text-primary)] block">نیاز به راهنمایی بیشتر دارید؟</span>
        <p class="text-[11px] text-[var(--text-secondary)] leading-relaxed">
          می‌توانید تیکت پشتیبانی ارسال کنید تا کارشناسان فنی پاسخگوی شما باشند.
        </p>
        <a href="/client/tickets/new" class="inline-flex items-center gap-1 text-xs font-bold text-[var(--accent-vivid)] hover:underline pt-1">
          <span>ارسال تیکت جدید</span>
          <span>&larr;</span>
        </a>
      </div>
    </aside>

  </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
