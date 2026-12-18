<?php
use VnServer\Core\PersianDate;

$pageTitle = 'مدیریت اخبار و اطلاعیه‌ها | پنل ادمین ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';

$newsList = $newsList ?? [];
$publishedCount = count(array_filter($newsList, fn($n) => !empty($n['is_published'])));
$pinnedCount = count(array_filter($newsList, fn($n) => !empty($n['is_pinned'])));
$totalViews = array_sum(array_column($newsList, 'views_count'));
?>

<div class="max-w-7xl mx-auto w-full space-y-6">

  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <a href="/<?= $adminSlug ?><?= $isFullAdmin ? '' : '/tickets' ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span><?= $isFullAdmin ? 'بازگشت به پیشخوان ادمین' : 'بازگشت به تیکت‌ها' ?></span>
    </a>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          <?= $isFullAdmin ? 'مدیریت اخبار و اطلاعیه‌های رسمی' : 'مدیریت اخبار و اطلاعیه‌های من' ?>
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          انتشار گزارش‌های فنی، اعلام تخفیف‌ها و اطلاعیه‌های نگهداری زیرساخت جهت نمایش به کاربران
        </p>
      </div>

      <div class="flex items-center gap-2">
        <a href="/client/news" target="_blank" class="px-3.5 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center gap-1.5 shadow-sm">
          <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
          <span>مشاهده پرتال اخبار</span>
        </a>
        <button type="button" onclick="openNewNewsModal()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
          <span>انتشار خبر جدید</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Quick Stats -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">کل اخبار و اطلاعیه‌ها</span>
        <span class="text-lg font-black text-[var(--text-primary)] font-mono"><?= count($newsList) ?> مورد</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">مجموع بازدید کاربران</span>
        <span class="text-lg font-black text-emerald-600 font-mono"><?= number_format($totalViews) ?> بازدید</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">اطلاعیه‌های ویژه و پین‌شده</span>
        <span class="text-lg font-black text-amber-600 font-mono"><?= $pinnedCount ?> اطلاعیه مهم</span>
      </div>
    </div>
  </div>

  <!-- News Table -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <h3 class="text-xs font-bold text-[var(--text-primary)]">فهرست اطلاعیه‌ها و مقالات</h3>
      <span class="text-[10px] text-[var(--text-muted)] font-mono">نمایش به ترتیب سنجاق و تاریخ انتشار</span>
    </div>

    <?php if (empty($newsList)): ?>
      <div class="py-12 text-center text-xs text-[var(--text-muted)] space-y-2">
        <p>هنوز خبری ثبت نشده است. با دکمه بالا اولین اطلاعیه را منتشر کنید.</p>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">عنوان اطلاعیه</th>
              <th class="pb-3">دسته‌بندی</th>
              <th class="pb-3">خلاصه متن</th>
              <th class="pb-3">بازدید</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3">تاریخ انتشار</th>
              <th class="pb-3 pl-2 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($newsList as $n): ?>
              <?php 
                $isPinned = !empty($n['is_pinned']);
                $isPublished = !empty($n['is_published']);
              ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-bold text-[var(--text-primary)] max-w-sm">
                  <div class="flex items-center gap-2">
                    <?php if ($isPinned): ?>
                      <span class="px-2 py-0.5 vn-badge text-[9px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20 shrink-0">
                        مهم / سنجاق
                      </span>
                    <?php endif; ?>
                    <a href="/client/news/<?= (int)$n['id'] ?>" target="_blank" class="hover:text-[var(--accent-vivid)] transition-colors truncate block" title="<?= htmlspecialchars($n['title']) ?>">
                      <?= htmlspecialchars($n['title']) ?>
                    </a>
                  </div>
                </td>

                <td class="py-3.5">
                  <?php if ($n['category'] === 'update'): ?>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-500/10 text-sky-600">به‌روزرسانی</span>
                  <?php elseif ($n['category'] === 'maintenance'): ?>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-600">ارتقای زیرساخت</span>
                  <?php elseif ($n['category'] === 'offer'): ?>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/10 text-emerald-600">تخفیف ویژه</span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-500/10 text-[var(--text-secondary)]">عمومی</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)] text-[11px] max-w-xs truncate" title="<?= htmlspecialchars($n['excerpt'] ?? '') ?>">
                  <?= htmlspecialchars($n['excerpt'] ?: '---') ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-muted)]">
                  <?= number_format((int)($n['views_count'] ?? 0)) ?>
                </td>

                <td class="py-3.5">
                  <?php if ($isPublished): ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">منتشر شده</span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-slate-500/10 text-[var(--text-muted)] border border-slate-500/20">پیش‌نویس</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-muted)] text-[11px]">
                  <?= PersianDate::display($n['created_at']) ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <div class="inline-flex items-center gap-1.5">
                    <button type="button" onclick="editNews(<?= htmlspecialchars(json_encode($n), ENT_QUOTES, 'UTF-8') ?>)" class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] text-xs font-semibold text-[var(--text-primary)] transition-colors cursor-pointer">
                      ویرایش
                    </button>
                    <form action="/<?= $adminSlug ?>/news/delete" method="POST" onsubmit="return confirm('آیا از حذف این اطلاعیه اطمینان دارید؟');" class="inline">
      <?= \VnServer\Core\Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                      <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/30 text-rose-600 hover:bg-rose-500/10 text-xs font-semibold transition-colors cursor-pointer">
                        حذف
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<!-- Modal: Create / Edit News Article -->
<div id="newsModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
  <div class="bg-[var(--bg-card)] border border-[var(--border-subtle)] rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl space-y-5 relative max-h-[90vh] overflow-y-auto">
    
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
        </div>
        <h3 id="newsModalTitle" class="text-sm font-bold text-[var(--text-primary)]">انتشار اطلاعیه یا خبر جدید</h3>
      </div>
      <button type="button" onclick="closeNewsModal()" class="w-7 h-7 rounded-xl border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-primary)] cursor-pointer">
        &times;
      </button>
    </div>

    <form action="/<?= $adminSlug ?>/news/save" method="POST" class="space-y-4 text-xs">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" id="news_id" value="">

      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">عنوان خبر / اطلاعیه:</label>
        <input type="text" name="title" id="news_title" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: راه‌اندازی سرورهای ابری نسل ۴ با حافظه NVMe Gen4..." required>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">شناسه یکتا (Slug پیوند):</label>
          <input type="text" name="slug" id="news_slug" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="اختیاری - خودکار ساخته می‌شود">
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">دسته‌بندی موضوعی:</label>
          <select name="category" id="news_category" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)]">
            <option value="general">عمومی و اطلاعیه</option>
            <option value="update">به‌روزرسانی و امکانات تازه</option>
            <option value="maintenance">ارتقای زیرساخت و نگهداری شبکه</option>
            <option value="offer">جشنواره و تخفیف‌های ویژه</option>
          </select>
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">خلاصه کوتاه خبر (Excerpt):</label>
        <input type="text" name="excerpt" id="news_excerpt" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="یک یا دو خط خلاصه برای نمایش در لیست و کارت‌ها...">
      </div>

      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">متن کامل خبر / اطلاعیه:</label>
        <textarea name="content" id="news_content" rows="6" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] focus:border-[var(--accent-vivid)] focus:outline-none leading-relaxed" placeholder="شرح کامل گزارش فنی، اطلاعیه یا جزئیات تخفیف..." required></textarea>
      </div>

      <div class="grid grid-cols-2 gap-4 pt-1">
        <label class="flex items-center gap-2 cursor-pointer p-2.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
          <input type="checkbox" name="is_pinned" id="news_is_pinned" value="1" class="w-4 h-4 rounded text-amber-500">
          <div>
            <span class="font-bold text-[var(--text-primary)] block">سنجاق / اطلاعیه ویژه</span>
            <span class="text-[10px] text-[var(--text-muted)] block">نمایش در صدر اخبار با نشان طلایی</span>
          </div>
        </label>

        <label class="flex items-center gap-2 cursor-pointer p-2.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
          <input type="checkbox" name="is_published" id="news_is_published" value="1" checked class="w-4 h-4 rounded text-emerald-600">
          <div>
            <span class="font-bold text-[var(--text-primary)] block">وضعیت انتشار عمومی</span>
            <span class="text-[10px] text-[var(--text-muted)] block">بلافاصله برای کاربران قابل مشاهده باشد</span>
          </div>
        </label>
      </div>

      <div class="flex items-center justify-end gap-2 pt-4 border-t border-[var(--border-subtle)]">
        <button type="button" onclick="closeNewsModal()" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">انصراف</button>
        <button type="submit" class="px-5 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white font-bold hover:opacity-90 cursor-pointer">ذخیره و انتشار خبر</button>
      </div>
    </form>

  </div>
</div>

<script>
function openNewNewsModal() {
  document.getElementById('newsModalTitle').textContent = 'انتشار خبر یا اطلاعیه جدید';
  document.getElementById('news_id').value = '';
  document.getElementById('news_title').value = '';
  document.getElementById('news_slug').value = '';
  document.getElementById('news_category').value = 'general';
  document.getElementById('news_excerpt').value = '';
  document.getElementById('news_content').value = '';
  document.getElementById('news_is_pinned').checked = false;
  document.getElementById('news_is_published').checked = true;
  document.getElementById('newsModal').classList.remove('hidden');
}

function editNews(n) {
  document.getElementById('newsModalTitle').textContent = 'ویرایش خبر ' + n.title;
  document.getElementById('news_id').value = n.id;
  document.getElementById('news_title').value = n.title;
  document.getElementById('news_slug').value = n.slug;
  document.getElementById('news_category').value = n.category || 'general';
  document.getElementById('news_excerpt').value = n.excerpt || '';
  document.getElementById('news_content').value = n.content || '';
  document.getElementById('news_is_pinned').checked = !!parseInt(n.is_pinned);
  document.getElementById('news_is_published').checked = !!parseInt(n.is_published);
  document.getElementById('newsModal').classList.remove('hidden');
}

function closeNewsModal() {
  document.getElementById('newsModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
