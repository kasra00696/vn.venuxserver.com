<?php
$pageTitle = 'مدیریت دپارتمان‌های تیکتینگ | پنل ادمین ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';

$departments = $departments ?? [];
$activeCount = count(array_filter($departments, fn($d) => !empty($d['is_active'])));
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
          مدیریت دپارتمان‌های تیکتینگ و پشتیبانی
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          تعریف، ویرایش و فعال‌سازی واحدهای پشتیبانی جهت تفکیک و دسته‌بندی تیکت‌های کاربران
        </p>
      </div>

      <button type="button" onclick="openNewDeptModal()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer self-start sm:self-auto">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
        <span>تعریف دپارتمان جدید</span>
      </button>
    </div>
  </div>

  <!-- Quick Stats -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">کل دپارتمان‌ها</span>
        <span class="text-lg font-black text-[var(--text-primary)] font-mono"><?= count($departments) ?> واحد</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">دپارتمان‌های فعال</span>
        <span class="text-lg font-black text-emerald-600 font-mono"><?= $activeCount ?> واحد آماده پذیرش</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">مشاهده سریع تیکت‌ها</span>
        <a href="/<?= $adminSlug ?>/tickets" class="text-xs font-bold text-[var(--accent-vivid)] hover:underline inline-flex items-center gap-1 mt-0.5">
          <span>ورود به مرکز تیکت‌ها</span>
          <span>&larr;</span>
        </a>
      </div>
    </div>
  </div>

  <!-- Departments Table -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <h3 class="text-xs font-bold text-[var(--text-primary)]">فهرست دپارتمان‌های پشتیبانی ثبت‌شده</h3>
      <span class="text-[10px] text-[var(--text-muted)] font-mono">مرتب‌سازی بر اساس الویت نمایش</span>
    </div>

    <?php if (empty($departments)): ?>
      <div class="py-12 text-center text-xs text-[var(--text-muted)] space-y-2">
        <p>هیچ دپارتمانی یافت نشد. دپارتمان جدیدی اضافه نمایید.</p>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">نام واحد پشتیبانی</th>
              <th class="pb-3">شناسه یکتا (Slug)</th>
              <th class="pb-3">توضیحات راهنما</th>
              <th class="pb-3">تیکت‌های فعال / کل</th>
              <th class="pb-3">ترتیب</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3 pl-2 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($departments as $d): ?>
              <?php $isActive = !empty($d['is_active']); ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-bold text-[var(--text-primary)] flex items-center gap-2">
                  <div class="w-8 h-8 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                  </div>
                  <span><?= htmlspecialchars($d['name']) ?></span>
                </td>

                <td class="py-3.5 font-mono text-[var(--accent-vivid)]">
                  <?= htmlspecialchars($d['slug']) ?>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)] text-[11px] max-w-xs truncate" title="<?= htmlspecialchars($d['description'] ?? '') ?>">
                  <?= htmlspecialchars($d['description'] ?: '---') ?>
                </td>

                <td class="py-3.5">
                  <a href="/<?= $adminSlug ?>/tickets?department=<?= urlencode($d['slug']) ?>" 
                     class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] font-mono text-[11px] text-[var(--text-primary)] transition-colors"
                     title="مشاهده تیکت‌های این دپارتمان">
                    <span class="font-bold text-amber-500"><?= (int)($d['active_tickets_count'] ?? 0) ?> باز</span>
                    <span class="text-[var(--text-muted)]">/</span>
                    <span><?= (int)($d['total_tickets_count'] ?? 0) ?> کل</span>
                  </a>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-muted)]">
                  <?= (int)($d['sort_order'] ?? 0) ?>
                </td>

                <td class="py-3.5">
                  <?php if ($isActive): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">فعال</span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">غیرفعال</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <div class="inline-flex items-center gap-1.5">
                    <button type="button" onclick="editDept(<?= htmlspecialchars(json_encode($d), ENT_QUOTES, 'UTF-8') ?>)" class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] text-xs font-semibold text-[var(--text-primary)] transition-colors cursor-pointer">
                      ویرایش
                    </button>
                    <form action="/<?= $adminSlug ?>/departments/delete" method="POST" onsubmit="return confirm('آیا از حذف دپارتمان «<?= htmlspecialchars($d['name']) ?>» اطمینان دارید؟');" class="inline">
      <?= \VnServer\Core\Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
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

<!-- Modal: Create / Edit Department -->
<div id="deptModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
  <div class="bg-[var(--bg-card)] border border-[var(--border-subtle)] rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl space-y-5 relative max-h-[90vh] overflow-y-auto">
    
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
        </div>
        <h3 id="deptModalTitle" class="text-sm font-bold text-[var(--text-primary)]">تعریف دپارتمان پشتیبانی جدید</h3>
      </div>
      <button type="button" onclick="closeDeptModal()" class="w-7 h-7 rounded-xl border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-primary)] cursor-pointer">
        &times;
      </button>
    </div>

    <form action="/<?= $adminSlug ?>/departments/save" method="POST" class="space-y-4 text-xs">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" id="dept_id" value="">

      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">نام دپارتمان (عنوان فارسی):</label>
        <input type="text" name="name" id="dept_name" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثلاً: پشتیبانی فنی، امور مالی، فروش..." required>
      </div>

      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">شناسه یکتا (Slug انگلیسی):</label>
        <input type="text" name="slug" id="dept_slug" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="tech, billing, cloud, sales...">
      </div>

      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">توضیحات و راهنمای کاربر هنگام انتخاب:</label>
        <textarea name="description" id="dept_description" rows="3" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="توضیح کوتاه درباره موضوعاتی که به این دپارتمان مرتبط است..."></textarea>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">ترتیب نمایش:</label>
          <input type="number" name="sort_order" id="dept_sort_order" value="0" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono focus:border-[var(--accent-vivid)] focus:outline-none">
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">وضعیت دپارتمان:</label>
          <label class="flex items-center gap-2 pt-2 cursor-pointer">
            <input type="checkbox" name="is_active" id="dept_is_active" value="1" checked class="w-4 h-4 rounded text-[var(--accent-vivid)]">
            <span class="font-semibold text-[var(--text-primary)]">فعال و قابل انتخاب</span>
          </label>
        </div>
      </div>

      <div class="flex items-center justify-end gap-2 pt-4 border-t border-[var(--border-subtle)]">
        <button type="button" onclick="closeDeptModal()" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">انصراف</button>
        <button type="submit" class="px-5 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white font-bold hover:opacity-90 cursor-pointer">ذخیره دپارتمان</button>
      </div>
    </form>

  </div>
</div>

<script>
function openNewDeptModal() {
  document.getElementById('deptModalTitle').textContent = 'تعریف دپارتمان پشتیبانی جدید';
  document.getElementById('dept_id').value = '';
  document.getElementById('dept_name').value = '';
  document.getElementById('dept_slug').value = '';
  document.getElementById('dept_description').value = '';
  document.getElementById('dept_sort_order').value = '0';
  document.getElementById('dept_is_active').checked = true;
  document.getElementById('deptModal').classList.remove('hidden');
}

function editDept(d) {
  document.getElementById('deptModalTitle').textContent = 'ویرایش دپارتمان ' + d.name;
  document.getElementById('dept_id').value = d.id;
  document.getElementById('dept_name').value = d.name;
  document.getElementById('dept_slug').value = d.slug;
  document.getElementById('dept_description').value = d.description || '';
  document.getElementById('dept_sort_order').value = d.sort_order || 0;
  document.getElementById('dept_is_active').checked = !!parseInt(d.is_active);
  document.getElementById('deptModal').classList.remove('hidden');
}

function closeDeptModal() {
  document.getElementById('deptModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
