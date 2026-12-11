<?php
$pageTitle = 'مدیریت سیستم‌عامل‌ها و تمپلیت‌های سرور | پنل ادمین ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';

$osTemplates = $osTemplates ?? [];
$activeCount = count(array_filter($osTemplates, fn($o) => !empty($o['is_active'])));
$windowsCount = count(array_filter($osTemplates, fn($o) => ($o['family'] ?? '') === 'windows'));
$linuxCount = count(array_filter($osTemplates, fn($o) => ($o['family'] ?? '') === 'linux'));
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
          مدیریت سیستم‌عامل‌ها و تمپلیت‌های سرور (OS Templates)
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          تعیین، فعال‌سازی و افزودن توزیع‌های مجاز لینوکس و ویندوز سرور برای انتخاب کاربر هنگام خرید سرور مجازی و اختصاصی
        </p>
      </div>

      <button type="button" onclick="openNewOsModal()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer self-start sm:self-auto">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
        <span>افزودن سیستم‌عامل جدید</span>
      </button>
    </div>
  </div>

  <!-- Quick Stats -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-orange-500/10 text-orange-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">کل سیستم‌عامل‌ها</span>
        <span class="text-lg font-black text-[var(--text-primary)] font-mono"><?= count($osTemplates) ?> تمپلیت</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-blue-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">توزیع‌های ویندوز سرور</span>
        <span class="text-lg font-black text-blue-500 font-mono"><?= $windowsCount ?> نسخه ویندوز</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">وضعیت در صفحه خرید</span>
        <span class="text-lg font-black text-emerald-600 font-mono"><?= $activeCount ?> فعال جهت انتخاب</span>
      </div>
    </div>
  </div>

  <!-- OS Templates Table -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <h3 class="text-xs font-bold text-[var(--text-primary)]">فهرست سیستم‌عامل‌های تعریف‌شده سامانه</h3>
      <span class="text-[10px] text-[var(--text-muted)] font-mono">کاربر در هنگام خرید تنها سیستم‌عامل‌های «فعال» را مشاهده خواهد کرد</span>
    </div>

    <?php if (empty($osTemplates)): ?>
      <div class="py-12 text-center text-xs text-[var(--text-muted)] space-y-2">
        <p>هیچ سیستم‌عاملی ثبت نشده است.</p>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">نام سیستم‌عامل</th>
              <th class="pb-3">شناسه یکتا (Slug)</th>
              <th class="pb-3">خانواده (Family)</th>
              <th class="pb-3">نسخه / برچسب</th>
              <th class="pb-3">هزینه مازاد لایسنس</th>
              <th class="pb-3">ترتیب</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3 pl-2 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($osTemplates as $os): ?>
              <?php 
                $isActive = !empty($os['is_active']); 
                $isWindows = ($os['family'] ?? '') === 'windows';
                $extraToman = (int)(($os['price_extra_irr'] ?? 0) / 10);
              ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-bold text-[var(--text-primary)] flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-xl flex items-center justify-center font-black text-xs shrink-0 <?= $isWindows ? 'bg-blue-500/10 text-blue-500' : 'bg-orange-500/10 text-orange-500' ?>">
                    <?= htmlspecialchars($os['icon_letter'] ?: ($isWindows ? 'W' : 'U')) ?>
                  </div>
                  <div>
                    <span class="block"><?= htmlspecialchars($os['name']) ?></span>
                    <?php if (!empty($os['version'])): ?>
                      <span class="text-[10px] text-[var(--text-muted)] font-mono block">v<?= htmlspecialchars($os['version']) ?></span>
                    <?php endif; ?>
                  </div>
                </td>

                <td class="py-3.5 font-mono text-[var(--accent-vivid)]">
                  <?= htmlspecialchars($os['slug']) ?>
                </td>

                <td class="py-3.5">
                  <?php if ($isWindows): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">ویندوز</span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-500/10 text-orange-600 border border-orange-500/20">لینوکس</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)]">
                  <span class="px-2 py-0.5 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[11px] font-mono">
                    <?= htmlspecialchars($os['badge'] ?: 'Standard') ?>
                  </span>
                </td>

                <td class="py-3.5 font-mono">
                  <?php if ($extraToman > 0): ?>
                    <span class="text-[var(--text-primary)] font-bold"><?= number_format($extraToman) ?> ت</span>
                  <?php else: ?>
                    <span class="text-emerald-600 font-bold">رایگان (۰ تومان)</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-muted)]">
                  <?= (int)($os['sort_order'] ?? 0) ?>
                </td>

                <td class="py-3.5">
                  <?php if ($isActive): ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">فعال در خرید</span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">غیرفعال (مخفی)</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <div class="inline-flex items-center gap-1.5">
                    <button type="button" onclick="editOs(<?= htmlspecialchars(json_encode($os), ENT_QUOTES, 'UTF-8') ?>)" class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] hover:border-[var(--accent-vivid)] text-xs font-semibold text-[var(--text-primary)] transition-colors cursor-pointer">
                      ویرایش
                    </button>
                    <form action="/<?= $adminSlug ?>/os-templates/delete" method="POST" onsubmit="return confirm('آیا از حذف سیستم‌عامل «<?= htmlspecialchars($os['name']) ?>» اطمینان دارید؟');" class="inline">
      <?= \VnServer\Core\Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= (int)$os['id'] ?>">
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

<!-- Modal: Create / Edit OS Template -->
<div id="osModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
  <div class="bg-[var(--bg-card)] border border-[var(--border-subtle)] rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl space-y-5 relative max-h-[90vh] overflow-y-auto">
    
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        </div>
        <h3 id="osModalTitle" class="text-sm font-bold text-[var(--text-primary)]">تعریف سیستم‌عامل جدید</h3>
      </div>
      <button type="button" onclick="closeOsModal()" class="w-7 h-7 rounded-xl border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-primary)] cursor-pointer">
        &times;
      </button>
    </div>

    <form action="/<?= $adminSlug ?>/os-templates/save" method="POST" class="space-y-4 text-xs">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" id="os_id" value="">

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">نام نمایشی سیستم‌عامل:</label>
          <input type="text" name="name" id="os_name" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="Windows Server 2025, Ubuntu 24.04..." required>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">شناسه یکتا (Slug ماژول):</label>
          <input type="text" name="slug" id="os_slug" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="windows-2022, ubuntu-24.04...">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">خانواده سیستم‌عامل:</label>
          <select name="family" id="os_family" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)]">
            <option value="linux">Linux (لینوکس)</option>
            <option value="windows">Windows (ویندوز)</option>
            <option value="bsd">BSD</option>
            <option value="other">سایر</option>
          </select>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">نسخه سیستم‌عامل:</label>
          <input type="text" name="version" id="os_version" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono" placeholder="2022, 24.04, 12...">
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">برچسب یا ویرایش:</label>
          <input type="text" name="badge" id="os_badge" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)]" placeholder="Datacenter, LTS...">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">حرف آیکون (یک حرف):</label>
          <input type="text" name="icon_letter" id="os_icon_letter" maxlength="3" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-bold text-center" placeholder="W, U, D, A...">
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">هزینه مازاد لایسنس (ریال - اختیاری):</label>
          <input type="number" name="price_extra_irr" id="os_price_extra_irr" value="0" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono" placeholder="0 برای رایگان">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">ترتیب نمایش:</label>
          <input type="number" name="sort_order" id="os_sort_order" value="0" class="w-full py-2.5 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] font-mono focus:border-[var(--accent-vivid)] focus:outline-none">
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">وضعیت در صفحه خرید:</label>
          <label class="flex items-center gap-2 pt-2 cursor-pointer">
            <input type="checkbox" name="is_active" id="os_is_active" value="1" checked class="w-4 h-4 rounded text-[var(--accent-vivid)]">
            <span class="font-semibold text-[var(--text-primary)]">فعال جهت انتخاب خریدار</span>
          </label>
        </div>
      </div>

      <div class="flex items-center justify-end gap-2 pt-4 border-t border-[var(--border-subtle)]">
        <button type="button" onclick="closeOsModal()" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">انصراف</button>
        <button type="submit" class="px-5 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white font-bold hover:opacity-90 cursor-pointer">ذخیره سیستم‌عامل</button>
      </div>
    </form>

  </div>
</div>

<script>
function openNewOsModal() {
  document.getElementById('osModalTitle').textContent = 'تعریف سیستم‌عامل جدید';
  document.getElementById('os_id').value = '';
  document.getElementById('os_name').value = '';
  document.getElementById('os_slug').value = '';
  document.getElementById('os_family').value = 'linux';
  document.getElementById('os_version').value = '';
  document.getElementById('os_badge').value = 'Standard';
  document.getElementById('os_icon_letter').value = 'U';
  document.getElementById('os_price_extra_irr').value = '0';
  document.getElementById('os_sort_order').value = '0';
  document.getElementById('os_is_active').checked = true;
  document.getElementById('osModal').classList.remove('hidden');
}

function editOs(o) {
  document.getElementById('osModalTitle').textContent = 'ویرایش سیستم‌عامل ' + o.name;
  document.getElementById('os_id').value = o.id;
  document.getElementById('os_name').value = o.name;
  document.getElementById('os_slug').value = o.slug;
  document.getElementById('os_family').value = o.family || 'linux';
  document.getElementById('os_version').value = o.version || '';
  document.getElementById('os_badge').value = o.badge || '';
  document.getElementById('os_icon_letter').value = o.icon_letter || 'U';
  document.getElementById('os_price_extra_irr').value = o.price_extra_irr || 0;
  document.getElementById('os_sort_order').value = o.sort_order || 0;
  document.getElementById('os_is_active').checked = !!parseInt(o.is_active);
  document.getElementById('osModal').classList.remove('hidden');
}

function closeOsModal() {
  document.getElementById('osModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
