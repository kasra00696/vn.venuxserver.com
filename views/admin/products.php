<?php
$pageTitle = 'مدیریت گروه‌ها و محصولات | پنل ادمین ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';

$groups = $groups ?? [];
$products = $products ?? [];
$servers = $servers ?? [];
$pricingTemplates = $pricingTemplates ?? [];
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
          مدیریت جامع گروه‌ها و محصولات
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          دسته‌بندی، قیمت‌گذاری دوگانه (تمپلیت نرخ منابع یا دوره‌های دستی)، اتصال به ماژول‌ها و فعال‌سازی ساخت سرور اختصاصی
        </p>
      </div>

      <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
        <button type="button" onclick="openNewGroupModal()" class="px-3.5 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] flex items-center gap-1.5 shadow-sm transition-colors cursor-pointer">
          <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path><line x1="12" y1="11" x2="12" y2="17"></line><line x1="9" y1="14" x2="15" y2="14"></line></svg>
          <span>ایجاد گروه جدید</span>
        </button>
        <button type="button" onclick="openNewProductModal()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
          <span>تعریف محصول جدید</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Quick Stats Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-400 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">گروه‌های فعال محصول</span>
        <span class="text-lg font-black text-[var(--text-primary)] font-mono"><?= count($groups) ?> دسته</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-400 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">کل محصولات و پلن‌ها</span>
        <span class="text-lg font-black text-sky-400 font-mono"><?= count($products) ?> پلن فعال</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">سرورها و نودهای آماده ماژول</span>
        <span class="text-lg font-black text-emerald-400 font-mono"><?= count($servers) ?> نود سرور</span>
      </div>
    </div>
  </div>

  <!-- SECTION 1: مدیریت گروه‌های محصولات (Product Groups) -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-7 h-7 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
        </div>
        <h2 class="text-xs font-bold text-[var(--text-primary)]">۱. گروه‌ها و دسته‌بندی‌های خدمات (Product Groups)</h2>
      </div>
      <span class="text-[10px] text-[var(--text-muted)]">دسته‌بندی‌های نمایش داده شده در پرتال خرید مشتری</span>
    </div>

    <?php if (empty($groups)): ?>
      <div class="py-10 text-center text-xs text-[var(--text-muted)] space-y-2">
        <p>هنوز گروهی ساخته نشده است. برای نمایش دسته‌ها در بخش خرید، اولین گروه را ایجاد کنید.</p>
        <button type="button" onclick="openNewGroupModal()" class="px-4 py-1.5 rounded-xl bg-[var(--accent-vivid)] text-white text-xs font-bold">ساخت اولین گروه</button>
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($groups as $grp): ?>
          <div class="p-5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] transition-all space-y-3.5 flex flex-col justify-between">
            <div class="space-y-2.5">
              <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-2.5">
                  <div class="w-9 h-9 rounded-xl bg-purple-500/15 text-purple-400 flex items-center justify-center font-bold text-xs shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
                  </div>
                  <div>
                    <h4 class="text-xs font-extrabold text-[var(--text-primary)] leading-tight"><?= htmlspecialchars($grp['name']) ?></h4>
                    <span class="text-[10px] font-mono text-[var(--text-muted)]">/<?= htmlspecialchars($grp['slug']) ?></span>
                  </div>
                </div>

                <?= $grp['is_active'] ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">فعال</span>' : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">غیرفعال</span>' ?>
              </div>

              <?php if (!empty($grp['headline'])): ?>
                <p class="text-[11px] text-[var(--text-secondary)] line-clamp-2 leading-relaxed">
                  <?= htmlspecialchars($grp['headline']) ?>
                </p>
              <?php endif; ?>

              <!-- نشان امکان ساخت سرویس اختصاصی -->
              <div class="pt-1">
                <?php if (!empty($grp['allow_custom_specs'])): ?>
                  <div class="p-2 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-between text-[11px]">
                    <span class="font-bold text-amber-400 flex items-center gap-1.5">
                      <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping"></span>
                      <span>سرویس اختصاصی: فعال</span>
                    </span>
                    <span class="text-[10px] text-[var(--text-muted)] font-mono">
                      <?= htmlspecialchars($grp['custom_template_name'] ?? 'نرخ تمپلیت') ?>
                    </span>
                  </div>
                <?php else: ?>
                  <span class="text-[10px] text-[var(--text-muted)] block">ساخت سرور اختصاصی غیرفعال (فقط پلن‌های ثابت)</span>
                <?php endif; ?>
              </div>
            </div>

            <div class="pt-3 border-t border-[var(--border-subtle)] flex items-center justify-between text-xs">
              <span class="px-2.5 py-0.5 rounded-lg bg-[var(--bg-card)] border border-[var(--border-subtle)] font-mono text-[11px] text-[var(--text-muted)] font-bold">
                <?= (int)$grp['products_count'] ?> پلن متصل
              </span>

              <div class="flex items-center gap-1.5">
                <button type="button" onclick='editGroup(<?= json_encode($grp, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-[11px] font-bold text-[var(--text-primary)] hover:text-[var(--accent-vivid)] transition-colors cursor-pointer">
                  ویرایش
                </button>
                <form action="/<?= $adminSlug ?>/products/groups/delete" method="POST" onsubmit="return confirm('آیا از حذف این گروه اطمینان دارید؟ محصولات متصل به آن بدون گروه خواهند شد.');" class="inline">
      <?= \VnServer\Core\Csrf::field() ?>
                  <input type="hidden" name="id" value="<?= $grp['id'] ?>">
                  <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/20 bg-rose-500/10 hover:bg-rose-500 text-rose-400 hover:text-white text-[11px] font-bold transition-colors cursor-pointer">
                    حذف
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- SECTION 2: لیست محصولات و پلن‌ها (Products & Packages) -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-7 h-7 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
        </div>
        <h2 class="text-xs font-bold text-[var(--text-primary)]">۲. لیست محصولات و پلن‌های تعریف‌شده</h2>
      </div>
      <span class="text-[10px] text-[var(--text-muted)] font-mono">تعداد: <?= count($products) ?> محصول</span>
    </div>

    <div class="overflow-x-auto">
      <table role="table" class="panel-card-table products-table w-full text-right text-xs">
        <thead role="rowgroup">
          <tr role="row" class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
            <th role="columnheader" scope="col" class="pb-3 pr-2">ID</th>
            <th role="columnheader" scope="col" class="pb-3">نام پلن و آدرس</th>
            <th role="columnheader" scope="col" class="pb-3">گروه محصول</th>
            <th role="columnheader" scope="col" class="pb-3">ماژول و سرور</th>
            <th role="columnheader" scope="col" class="pb-3">مدل قیمت</th>
            <th role="columnheader" scope="col" class="pb-3">مبلغ ماهانه</th>
            <th role="columnheader" scope="col" class="pb-3">مشخصات سخت‌افزار</th>
            <th role="columnheader" scope="col" class="pb-3">وضعیت</th>
            <th role="columnheader" scope="col" class="pb-3 pl-2 text-left">عملیات</th>
          </tr>
        </thead>
        <tbody role="rowgroup" class="divide-y divide-[var(--border-subtle)]">
          <?php if (empty($products)): ?>
            <tr role="row">
              <td role="cell" colspan="9" class="py-8 text-center text-xs text-[var(--text-muted)]">هیچ محصولی ثبت نشده است. با زدن دکمه «تعریف محصول جدید» اولین پلن را بسازید.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($products as $p): ?>
              <tr role="row" class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td role="cell" data-label="شناسه" class="py-3.5 pr-2 font-mono text-[var(--text-muted)] text-[11px]">#<?= $p['id'] ?></td>
                
                <td role="cell" data-label="" class="py-3.5 font-bold text-[var(--text-primary)]">
                  <div><?= htmlspecialchars($p['name']) ?></div>
                  <div class="text-[10px] text-sky-400 font-mono">/order/<?= htmlspecialchars($p['slug']) ?></div>
                </td>

                <td role="cell" data-label="گروه محصول" class="py-3.5">
                  <?php if (!empty($p['group_name'])): ?>
                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-purple-500/10 text-purple-400 border border-purple-500/20">
                      <?= htmlspecialchars($p['group_name']) ?>
                    </span>
                  <?php else: ?>
                    <span class="text-[10px] text-[var(--text-muted)]">بدون دسته</span>
                  <?php endif; ?>
                </td>

                <td role="cell" data-label="ماژول و سرور" class="py-3.5">
                  <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-sky-500/10 text-sky-400 border border-sky-500/20 uppercase font-mono">
                    <?= htmlspecialchars($p['module']) ?>
                  </span>
                  <?php if (!empty($p['server_name'])): ?>
                    <div class="text-[10px] text-[var(--text-secondary)] mt-0.5 font-mono"><?= htmlspecialchars($p['server_name']) ?></div>
                  <?php endif; ?>
                </td>

                <td role="cell" data-label="مدل قیمت" class="py-3.5">
                  <?php if (!empty($p['is_free'])): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                      کاملاً رایگان
                    </span>
                  <?php elseif (($p['pricing_type'] ?? '') === 'template' && !empty($p['template_name'])): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/10 text-sky-400 border border-sky-500/20" title="<?= htmlspecialchars($p['template_name']) ?>">
                      تمپلیت: <?= htmlspecialchars($p['template_name']) ?>
                    </span>
                  <?php elseif (!empty($p['is_onetime'])): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">یک‌بار پرداخت</span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-500/10 text-slate-300 border border-slate-500/20">قیمت دوره‌ای دستی</span>
                  <?php endif; ?>
                </td>

                <td role="cell" data-label="مبلغ ماهانه" class="py-3.5 font-mono">
                  <?php if (!empty($p['is_free'])): ?>
                    <span class="font-extrabold text-emerald-400">رایگان (Free)</span>
                  <?php elseif (!empty($p['is_onetime'])): ?>
                    <span class="font-extrabold text-amber-400"><?= number_format((int)(($p['price_onetime_irr'] ?: $p['base_price_irr']) / 10)) ?> ت</span>
                  <?php else: ?>
                    <div class="font-extrabold text-emerald-400">
                      <?= number_format((int)((!empty($p['price_monthly_irr']) ? $p['price_monthly_irr'] : $p['base_price_irr']) / 10)) ?> تومان
                    </div>
                    <?php if (!empty($p['price_quarterly_irr'])): ?>
                      <div class="text-[10px] text-[var(--text-muted)]">۳ ماهه: <?= number_format((int)($p['price_quarterly_irr'] / 10)) ?> ت</div>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>

                <td role="cell" data-label="مشخصات سخت‌افزار" class="py-3.5 font-mono text-[var(--text-secondary)]">
                  <span><?= (int)$p['default_cpu'] ?> Core</span> / 
                  <span><?= (int)$p['default_ram_gb'] ?>G RAM</span> / 
                  <span><?= (int)$p['default_disk_gb'] ?>G <?= strtoupper($p['disk_type'] ?? 'NVME') ?></span>
                </td>

                <td role="cell" data-label="وضعیت" class="py-3.5">
                  <?= $p['is_active'] ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">فعال</span>' : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">غیرفعال</span>' ?>
                </td>

                <td role="cell" data-label="" class="py-3.5 pl-2 text-left">
                  <div class="flex items-center justify-end gap-1.5">
                    <button type="button" onclick='editProduct(<?= json_encode($p, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] font-bold hover:text-[var(--accent-vivid)] transition-colors cursor-pointer">
                      ویرایش
                    </button>
                    <form action="/<?= $adminSlug ?>/products/delete" method="POST" onsubmit="return confirm('آیا از حذف این پلن اطمینان دارید؟');" class="inline">
      <?= \VnServer\Core\Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= $p['id'] ?>">
                      <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/20 bg-rose-500/10 hover:bg-rose-500 text-rose-400 hover:text-white text-[11px] font-bold transition-colors cursor-pointer">
                        حذف
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL 1: ایجاد و ویرایش گروه محصولات (Group Modal)                         -->
<!-- ========================================================================= -->
<div id="modal-group" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
  <div class="p-6 sm:p-7 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-2xl w-full max-w-lg space-y-5 my-auto">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-xl bg-purple-500/15 text-purple-400 flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
        </div>
        <h3 id="group-modal-title" class="text-xs font-bold text-[var(--text-primary)]">ایجاد گروه محصول جدید</h3>
      </div>
      <button type="button" onclick="closeGroupModal()" class="w-7 h-7 rounded-xl border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-secondary)] hover:text-white">&times;</button>
    </div>

    <form action="/<?= $adminSlug ?>/products/groups/save" method="POST" class="space-y-4 text-xs">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" id="group_id" value="">

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div class="space-y-1">
          <label class="font-bold text-[var(--text-primary)] block">نام گروه محصول:</label>
          <input type="text" name="name" id="group_name" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: سرور مجازی ابری" required oninput="autoSlugifyGroup(this.value)">
        </div>

        <div class="space-y-1">
          <label class="font-bold text-[var(--text-primary)] block">شناسه یکتا (Slug):</label>
          <input type="text" name="slug" id="group_slug" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: cloud-vps" required>
        </div>
      </div>

      <div class="space-y-1">
        <label class="font-bold text-[var(--text-primary)] block">تیتر معرفی کوتاه (Headline):</label>
        <input type="text" name="headline" id="group_headline" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: زیرساخت ابری پرسرعت با منابع اختصاصی NVMe Gen4">
      </div>

      <!-- سوئیچ امکان ساخت سرور اختصاصی و سفارشی‌سازی منابع توسط کاربر -->
      <div class="p-4 rounded-2xl border border-amber-500/30 bg-amber-500/5 space-y-3">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
            </div>
            <div>
              <span class="font-bold text-xs text-amber-400 block">امکان ساخت سرویس اختصاصی توسط کاربر</span>
              <span class="text-[10px] text-[var(--text-secondary)]">کاربر در بخش خرید می‌تواند منابع دلخواه (هسته، رم، دیسک) را خودش انتخاب کند.</span>
            </div>
          </div>

          <label class="relative inline-flex items-center cursor-pointer select-none">
            <input type="checkbox" name="allow_custom_specs" id="group_allow_custom_specs" value="1" onchange="toggleGroupCustomSpecs(this.checked)" class="sr-only peer">
            <div class="w-10 h-5 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500"></div>
          </label>
        </div>

        <div id="group-custom-template-box" class="space-y-1.5 pt-2 border-t border-amber-500/20" style="display: none;">
          <label class="font-bold text-xs text-[var(--text-primary)] block">تمپلیت نرخ منابع جهت محاسبه قیمت سرور اختصاصی این گروه:</label>
          <select name="custom_pricing_template_id" id="group_custom_pricing_template_id" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
            <option value="">-- انتخاب تمپلیت نرخ منابع --</option>
            <?php foreach ($pricingTemplates as $t): ?>
              <option value="<?= $t['id'] ?>">
                <?= htmlspecialchars($t['name']) ?> (<?= !empty($t['is_free']) ? 'کاملاً رایگان' : 'هسته‌ای ' . number_format((int)(($t['rate_cpu_core_irr'] ?? 0) / 10)) . ' ت | رم ' . number_format((int)(($t['rate_ram_gb_irr'] ?? 0) / 10)) . ' ت' ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div class="space-y-1">
          <label class="font-bold text-[var(--text-primary)] block">ماژول پیش‌فرض این گروه:</label>
          <select name="module" id="group_module" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
<?php foreach (\VnServer\Core\ModuleRegistry::classes() as $moduleSlug => $moduleClass): ?>
              <option value="<?= htmlspecialchars($moduleSlug) ?>" data-http="<?= $moduleClass::HTTP_PORT ?>" data-https="<?= $moduleClass::HTTPS_PORT ?>" data-key="<?= htmlspecialchars($moduleClass::KEY_LABEL) ?>" data-secret="<?= htmlspecialchars($moduleClass::SECRET_LABEL) ?>"><?= htmlspecialchars($moduleClass::LABEL) ?></option>
            <?php endforeach; ?>
            <option value="none">سرویس دستی بدون اتوماسیون</option>
          </select>
        </div>

        <div class="space-y-1">
          <label class="font-bold text-[var(--text-primary)] block">ترتیب نمایش:</label>
          <input type="number" name="sort_order" id="group_sort_order" value="0" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono">
        </div>
      </div>

      <div class="flex items-center pt-2">
        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-[var(--text-primary)]">
          <input type="checkbox" name="is_active" id="group_is_active" value="1" checked class="rounded accent-[var(--accent-vivid)]">
          <span>این گروه در سایت و پرتال فروشگاه فعال و قابل رویت باشد</span>
        </label>
      </div>

      <div class="flex justify-end gap-2 pt-3 border-t border-[var(--border-subtle)]">
        <button type="button" onclick="closeGroupModal()" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-xs text-[var(--text-secondary)] hover:text-white cursor-pointer">انصراف</button>
        <button type="submit" class="px-5 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 cursor-pointer">ذخیره گروه</button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 2: ایجاد و ویرایش محصول و پلن (Product Modal)                        -->
<!-- ========================================================================= -->
<div id="modal-product" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
  <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-2xl w-full max-w-3xl space-y-5 my-auto max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-xl bg-sky-500/15 text-sky-400 flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
        </div>
        <h3 id="product-modal-title" class="text-xs font-bold text-[var(--text-primary)]">تعریف محصول و پلن جدید</h3>
      </div>
      <button type="button" onclick="closeProductModal()" class="w-7 h-7 rounded-xl border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-secondary)] hover:text-white">&times;</button>
    </div>

    <form action="/<?= $adminSlug ?>/products/save" method="POST" id="product-form" class="space-y-5 text-xs">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" id="prod_id" value="">

      <p id="product-save-error" role="alert" tabindex="-1" hidden class="rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 font-semibold text-rose-300"></p>

      <!-- STEP 1: نام، آدرس، گروه، ماژول و سرور -->
      <div class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-3">
        <h4 class="font-bold text-xs text-sky-400 flex items-center gap-1.5">
          <span>۱. مشخصات پایه، گروه و اتصال زیرساخت:</span>
        </h4>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">نام پلن / محصول:</label>
            <input type="text" name="name" id="prod_name" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: سرور مجازی ۱" required oninput="autoSlugifyProduct(this.value)">
          </div>

          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">شناسه یکتا (Slug):</label>
            <input type="text" name="slug" id="prod_slug" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: vps-1" required>
          </div>

          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">گروه محصول:</label>
            <select name="group_id" id="prod_group_id" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" required>
              <option value="">-- انتخاب گروه --</option>
              <?php foreach ($groups as $g): ?>
                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">ماژول اتوماسیون هاستینگ:</label>
            <select name="module" id="prod_module" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" onchange="onModuleChange(this.value)">
<?php foreach (\VnServer\Core\ModuleRegistry::classes() as $moduleSlug => $moduleClass): ?>
              <option value="<?= htmlspecialchars($moduleSlug) ?>" data-http="<?= $moduleClass::HTTP_PORT ?>" data-https="<?= $moduleClass::HTTPS_PORT ?>" data-key="<?= htmlspecialchars($moduleClass::KEY_LABEL) ?>" data-secret="<?= htmlspecialchars($moduleClass::SECRET_LABEL) ?>"><?= htmlspecialchars($moduleClass::LABEL) ?></option>
            <?php endforeach; ?>
              <option value="none">بدون اتوماسیون (سرویس دستی)</option>
            </select>
          </div>

          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">سرور یا نود مقصد:</label>
            <select name="server_id" id="prod_server_id" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
              <option value="">-- انتخاب سرور مقصد --</option>
              <?php foreach ($servers as $srv): ?>
                <option value="<?= $srv['id'] ?>" data-module="<?= htmlspecialchars($srv['module']) ?>">
                  <?= htmlspecialchars($srv['name']) ?> (<?= htmlspecialchars($srv['module']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <!-- MODULE CONFIGURATIONS (Loaded modularly from each module) -->
      <div id="module-configs-container" class="space-y-4">
        <?php
          foreach (\VnServer\Core\ModuleRegistry::classes() as $moduleClass) {
              echo (new $moduleClass())->renderProductConfigForm(['servers' => $servers, 'adminSlug' => $adminSlug]);
          }
        ?>
      </div>

      <!-- STEP 2: سیستم قیمت‌گذاری (سوئیچ رایگان، تمپلیت نرخ منابع، یا قیمت دستی ۱، ۳، ۶، ۱۲ ماهه) -->
      <div class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-3.5">
        <h4 class="font-bold text-xs text-emerald-400 flex items-center gap-1.5">
          <span>۲. سیستم قیمت‌گذاری (Pricing Engine):</span>
        </h4>

        <!-- سوئیچ پلن کاملاً رایگان -->
        <div class="p-3.5 rounded-xl border border-emerald-500/30 bg-emerald-500/5 flex items-center justify-between">
          <div>
            <span class="font-bold text-xs text-emerald-400 block">پلن کاملاً رایگان (Free Plan Switch)</span>
            <span class="text-[11px] text-[var(--text-secondary)]">ارائه این پلن بدون دریافت هزینه (۰ تومان) به عنوان سرویس هدیه یا تست</span>
          </div>

          <label class="relative inline-flex items-center cursor-pointer select-none">
            <input type="checkbox" name="is_free" id="prod_is_free" value="1" onchange="toggleProductFreeSwitch(this.checked)" class="sr-only peer">
            <div class="w-10 h-5 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
          </label>
        </div>

        <div id="pricing-options-box" class="space-y-3">
          <!-- دو انتخاب: تمپلیت نرخ منابع یا دوره‌ای دستی -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <label id="pricing-type-box-template" class="p-3 rounded-xl border-2 border-[var(--accent-vivid)] bg-[var(--bg-card)] flex items-start gap-2.5 cursor-pointer">
              <input type="radio" name="pricing_type" value="template" id="radio_template" checked onchange="switchPricingType('template')" class="mt-0.5 accent-[var(--accent-vivid)]">
              <div>
                <strong class="font-bold text-xs text-[var(--text-primary)] block">برداشتن از تمپلیت‌های نرخ منابع سخت‌افزار</strong>
                <span class="text-[10px] text-[var(--text-muted)]">محاسبه قیمت خودکار بر اساس نرخ هسته، رم و دیسک تمپلیت</span>
              </div>
            </label>

            <label id="pricing-type-box-manual" class="p-3 rounded-xl border-2 border-[var(--border-subtle)] bg-[var(--bg-card)] flex items-start gap-2.5 cursor-pointer">
              <input type="radio" name="pricing_type" value="manual" id="radio_manual" onchange="switchPricingType('manual')" class="mt-0.5 accent-[var(--accent-vivid)]">
              <div>
                <strong class="font-bold text-xs text-[var(--text-primary)] block">قیمت‌گذاری دوره‌ای دستی و اختصاصی</strong>
                <span class="text-[10px] text-[var(--text-muted)]">تعیین دستی قیمت ۱ ماهه، ۳ ماهه، ۶ ماهه، سالانه</span>
              </div>
            </label>
          </div>

          <!-- حالت الف: انتخاب تمپلیت نرخ منابع -->
          <div id="pricing-template-container" class="space-y-2">
            <div class="space-y-1">
              <label class="font-bold text-[var(--text-primary)] block">انتخاب تمپلیت نرخ منابع:</label>
              <select name="pricing_template_id" id="prod_pricing_template_id" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" onchange="previewTemplatePricesProd(this.value)">
                <option value="">-- انتخاب تمپلیت نرخ منابع سخت‌افزار --</option>
                <?php foreach ($pricingTemplates as $tmpl): ?>
                  <?php $isTmplFree = !empty($tmpl['is_free']); ?>
                  <option value="<?= $tmpl['id'] ?>" 
                    data-is-free="<?= $isTmplFree ? '1' : '0' ?>"
                    data-rate-cpu="<?= (int)($tmpl['rate_cpu_core_irr'] ?? 0) ?>"
                    data-rate-ram="<?= (int)($tmpl['rate_ram_gb_irr'] ?? 0) ?>"
                    data-rate-nvme="<?= (int)($tmpl['rate_disk_nvme_irr'] ?? 0) ?>"
                    data-rate-ssd="<?= (int)($tmpl['rate_disk_ssd_irr'] ?? 0) ?>"
                    data-rate-ip="<?= (int)($tmpl['rate_extra_ip_irr'] ?? 0) ?>"
                    data-base-fee="<?= (int)($tmpl['base_fee_irr'] ?? 0) ?>">
                    <?= htmlspecialchars($tmpl['name']) ?> (<?= $isTmplFree ? 'کاملاً رایگان' : 'CPU: ' . number_format((int)(($tmpl['rate_cpu_core_irr'] ?? 0) / 10)) . ' ت | RAM: ' . number_format((int)(($tmpl['rate_ram_gb_irr'] ?? 0) / 10)) . ' ت' ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div id="prod-template-preview-box" class="p-3 rounded-xl bg-sky-500/10 border border-sky-500/20 text-xs hidden">
              <div id="prod-template-preview-text"></div>
            </div>
          </div>

          <!-- حالت ب: تعیین دستی قیمت ۱، ۳، ۶، ۱۲ ماهه -->
          <div id="pricing-manual-container" class="space-y-2.5 hidden">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div class="space-y-1">
                <div class="flex items-center justify-between">
                  <label class="font-bold text-[var(--text-primary)] text-[11px]">۱ ماهه (ریال):</label>
                  <span id="label-toman-monthly" class="text-[10px] font-mono text-emerald-400 font-bold">۰ ت</span>
                </div>
                <input type="number" name="price_monthly_irr" id="prod_price_monthly" class="manual-price-input w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" data-target="label-toman-monthly" value="0">
              </div>

              <div class="space-y-1">
                <div class="flex items-center justify-between">
                  <label class="font-bold text-[var(--text-primary)] text-[11px]">۳ ماهه (ریال):</label>
                  <span id="label-toman-quarterly" class="text-[10px] font-mono text-emerald-400 font-bold">۰ ت</span>
                </div>
                <input type="number" name="price_quarterly_irr" id="prod_price_quarterly" class="manual-price-input w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" data-target="label-toman-quarterly" value="0">
              </div>

              <div class="space-y-1">
                <div class="flex items-center justify-between">
                  <label class="font-bold text-[var(--text-primary)] text-[11px]">۶ ماهه (ریال):</label>
                  <span id="label-toman-semiannual" class="text-[10px] font-mono text-emerald-400 font-bold">۰ ت</span>
                </div>
                <input type="number" name="price_semiannual_irr" id="prod_price_semiannual" class="manual-price-input w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" data-target="label-toman-semiannual" value="0">
              </div>

              <div class="space-y-1">
                <div class="flex items-center justify-between">
                  <label class="font-bold text-[var(--text-primary)] text-[11px]">۱۲ ماهه (ریال):</label>
                  <span id="label-toman-annual" class="text-[10px] font-mono text-emerald-400 font-bold">۰ ت</span>
                </div>
                <input type="number" name="price_annual_irr" id="prod_price_annual" class="manual-price-input w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" data-target="label-toman-annual" value="0">
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- STEP 3: مشخصات سخت‌افزاری (هسته CPU، رم، دیسک، آی‌پی) -->
      <div class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-3">
        <h4 class="font-bold text-xs text-amber-400 flex items-center gap-1.5">
          <span>۳. مشخصات سخت‌افزاری پلن:</span>
        </h4>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">هسته‌های CPU:</label>
            <input type="number" name="default_cpu" id="prod_cpu" value="2" min="1" max="64" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" oninput="updateLivePricePreview()">
          </div>

          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">حافظه RAM (GB):</label>
            <input type="number" name="default_ram_gb" id="prod_ram" value="4" min="1" max="256" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" oninput="updateLivePricePreview()">
          </div>

          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">فضای دیسک (GB):</label>
            <input type="number" name="default_disk_gb" id="prod_disk" value="40" min="5" max="2000" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" oninput="updateLivePricePreview()">
          </div>

          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">نوع دیسک:</label>
            <select name="disk_type" id="prod_disk_type" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" onchange="updateLivePricePreview()">
              <option value="nvme">NVMe Gen4</option>
              <option value="ssd">SSD SATA</option>
            </select>
          </div>

          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">تعداد آی‌پی:</label>
            <input type="number" name="default_ips" id="prod_ips" value="1" min="1" max="8" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" oninput="updateLivePricePreview()">
          </div>
        </div>

        <div class="space-y-1 pt-1">
          <label class="font-bold text-[var(--text-primary)] block">ویژگی‌های برجسته پلن (هر خط یک ویژگی):</label>
          <textarea name="features_raw" id="prod_features_raw" rows="2" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:outline-none" placeholder="پورت ۱۰ گیگابیت اختصاصی&#10;آنتی دیداس لایه ۳، ۴ و ۷&#10;تحویل خودکار زیر ۳۰ ثانیه"></textarea>
        </div>

        <div class="flex items-center justify-between pt-1">
          <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-[var(--text-primary)]">
            <input type="checkbox" name="is_active" id="prod_is_active" value="1" checked class="rounded accent-[var(--accent-vivid)]">
            <span>پلن در سایت فعال و قابل سفارش باشد</span>
          </label>

          <div class="flex items-center gap-2">
            <label class="text-[11px] text-[var(--text-muted)] font-bold">ترتیب نمایش:</label>
            <input type="number" name="sort_order" id="prod_sort_order" value="0" class="w-16 py-1 px-2 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono text-center">
          </div>
        </div>
      </div>

      <div class="flex justify-end gap-2 pt-3 border-t border-[var(--border-subtle)]">
        <button type="button" onclick="closeProductModal()" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-xs text-[var(--text-secondary)] hover:text-white cursor-pointer">انصراف</button>
        <button type="submit" id="product-submit-btn" class="px-5 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 cursor-pointer">ذخیره پلن</button>
      </div>
    </form>
  </div>
</div>

<script>
(() => {
  const form = document.getElementById('product-form');
  const alertBox = document.getElementById('product-save-error');
  const button = document.getElementById('product-submit-btn');
  form.addEventListener('reset', () => { alertBox.hidden = true; });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (button.disabled) return;
    alertBox.hidden = true;
    button.disabled = true;
    try {
      const response = await fetch(form.action, {
        method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'}
      });
      if (response.redirected) throw new Error('پاسخ ذخیره معتبر نبود. وضعیت ورود خود را بررسی کنید.');
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'ذخیرهٔ پلن انجام نشد.');
      window.location.assign(result.redirect);
    } catch (error) {
      alertBox.textContent = error instanceof SyntaxError ? 'سرور پاسخ معتبر برای ذخیرهٔ پلن برنگرداند.' : error.message;
      alertBox.hidden = false;
      alertBox.focus();
      alertBox.scrollIntoView({block: 'nearest'});
    } finally {
      button.disabled = false;
    }
  });
})();

function openNewGroupModal() {
  document.getElementById('group_id').value = '';
  document.getElementById('group_name').value = '';
  document.getElementById('group_slug').value = '';
  document.getElementById('group_headline').value = '';
  document.getElementById('group_allow_custom_specs').checked = false;
  toggleGroupCustomSpecs(false);
  document.getElementById('group_custom_pricing_template_id').value = '';
  document.getElementById('group_module').value = <?= json_encode(\VnServer\Core\ModuleRegistry::DEFAULT_MODULE) ?>;
  document.getElementById('group_sort_order').value = '0';
  document.getElementById('group_is_active').checked = true;
  document.getElementById('group-modal-title').innerText = 'ایجاد گروه محصول جدید';
  document.getElementById('modal-group').classList.remove('hidden');
}

function closeGroupModal() {
  document.getElementById('modal-group').classList.add('hidden');
}

function editGroup(g) {
  document.getElementById('group_id').value = g.id || '';
  document.getElementById('group_name').value = g.name || '';
  document.getElementById('group_slug').value = g.slug || '';
  document.getElementById('group_headline').value = g.headline || '';
  
  const allowCustom = !!parseInt(g.allow_custom_specs);
  document.getElementById('group_allow_custom_specs').checked = allowCustom;
  toggleGroupCustomSpecs(allowCustom);

  document.getElementById('group_custom_pricing_template_id').value = g.custom_pricing_template_id || '';
  document.getElementById('group_module').value = g.module || <?= json_encode(\VnServer\Core\ModuleRegistry::DEFAULT_MODULE) ?>;
  document.getElementById('group_sort_order').value = g.sort_order || 0;
  document.getElementById('group_is_active').checked = !!parseInt(g.is_active);

  document.getElementById('group-modal-title').innerText = 'ویرایش گروه: ' + g.name;
  document.getElementById('modal-group').classList.remove('hidden');
}

function toggleGroupCustomSpecs(allowed) {
  const box = document.getElementById('group-custom-template-box');
  if (box) {
    box.style.display = allowed ? 'block' : 'none';
  }
}

function autoSlugifyGroup(text) {
  const slugInput = document.getElementById('group_slug');
  if (slugInput && !slugInput.dataset.manualEdited) {
    slugInput.value = text.trim().toLowerCase().replace(/[\s\-_]+/g, '-').replace(/[^a-z0-9\-]/g, '');
  }
}

function autoSlugifyProduct(text) {
  const slugInput = document.getElementById('prod_slug');
  if (slugInput && !slugInput.dataset.manualEdited) {
    slugInput.value = text.trim().toLowerCase().replace(/[\s\-_]+/g, '-').replace(/[^a-z0-9\-]/g, '');
  }
}

function openNewProductModal() {
  document.getElementById('product-form').reset();
  document.getElementById('prod_id').value = '';
  document.getElementById('prod_is_free').checked = false;
  toggleProductFreeSwitch(false);

  document.getElementById('radio_template').checked = true;
  switchPricingType('template');
  document.getElementById('prod_pricing_template_id').value = '';
  document.getElementById('prod-template-preview-box').classList.add('hidden');

  updateAllManualTomanLabels();
  document.getElementById('product-modal-title').innerText = 'تعریف محصول و پلن جدید';
  document.getElementById('product-submit-btn').innerText = 'ذخیره پلن';

  // ریست فیلدهای پتروداکتیل
  onModuleChange(document.getElementById('prod_module').value || <?= json_encode(\VnServer\Core\ModuleRegistry::DEFAULT_MODULE) ?>);

  document.getElementById('modal-product').classList.remove('hidden');
}

function closeProductModal() {
  document.getElementById('modal-product').classList.add('hidden');
}

function editProduct(p) {
  document.getElementById('prod_id').value = p.id;
  document.getElementById('prod_name').value = p.name;
  document.getElementById('prod_slug').value = p.slug;
  document.getElementById('prod_group_id').value = p.group_id || '';
  document.getElementById('prod_module').value = p.module || <?= json_encode(\VnServer\Core\ModuleRegistry::DEFAULT_MODULE) ?>;
  document.getElementById('prod_server_id').value = p.server_id || '';

  // سخت‌افزار
  document.getElementById('prod_cpu').value = p.default_cpu || 2;
  document.getElementById('prod_ram').value = p.default_ram_gb || 4;
  document.getElementById('prod_disk').value = p.default_disk_gb || 40;
  document.getElementById('prod_disk_type').value = p.disk_type || 'nvme';
  document.getElementById('prod_ips').value = p.default_ips || 1;
  document.getElementById('prod_sort_order').value = p.sort_order || 0;
  document.getElementById('prod_is_active').checked = !!parseInt(p.is_active);

  // سوئیچ پلن رایگان
  const isFree = !!parseInt(p.is_free);
  document.getElementById('prod_is_free').checked = isFree;
  toggleProductFreeSwitch(isFree);

  // قیمت‌گذاری
  const isTemplate = (p.pricing_type === 'template' && p.pricing_template_id);
  if (isTemplate) {
    document.getElementById('radio_template').checked = true;
    document.getElementById('prod_pricing_template_id').value = p.pricing_template_id;
    switchPricingType('template');
    previewTemplatePricesProd(p.pricing_template_id);
  } else {
    document.getElementById('radio_manual').checked = true;
    document.getElementById('prod_price_monthly').value = p.price_monthly_irr || p.base_price_irr || 0;
    document.getElementById('prod_price_quarterly').value = p.price_quarterly_irr || 0;
    document.getElementById('prod_price_semiannual').value = p.price_semiannual_irr || 0;
    document.getElementById('prod_price_annual').value = p.price_annual_irr || 0;
    switchPricingType('manual');
    updateAllManualTomanLabels();
  }

  // ویژگی‌ها
  try {
    const feat = typeof p.features === 'string' ? JSON.parse(p.features) : (p.features || []);
    document.getElementById('prod_features_raw').value = Array.isArray(feat) ? feat.join('\n') : '';
  } catch(e) {
    document.getElementById('prod_features_raw').value = '';
  }

  // بارگذاری تنظیمات ماژول مربوطه
  onModuleChange(p.module || <?= json_encode(\VnServer\Core\ModuleRegistry::DEFAULT_MODULE) ?>);
  try {
    const mcfg = typeof p.module_config === 'string' ? JSON.parse(p.module_config) : (p.module_config || {});
    document.getElementById('module-config-' + p.module)?.dispatchEvent(new CustomEvent('module-config', { detail: mcfg }));
  } catch(e) {
    console.warn('Error parsing module config', e);
  }

  document.getElementById('product-modal-title').innerText = 'ویرایش پلن: ' + p.name;
  document.getElementById('product-submit-btn').innerText = 'بروزرسانی پلن';
  document.getElementById('modal-product').classList.remove('hidden');
}

function toggleProductFreeSwitch(isFree) {
  const box = document.getElementById('pricing-options-box');
  if (box) {
    if (isFree) {
      box.style.opacity = '0.35';
      box.style.pointerEvents = 'none';
    } else {
      box.style.opacity = '1';
      box.style.pointerEvents = 'auto';
    }
  }
}

function switchPricingType(type) {
  const tplBox = document.getElementById('pricing-template-container');
  const manBox = document.getElementById('pricing-manual-container');
  const radTpl = document.getElementById('pricing-type-box-template');
  const radMan = document.getElementById('pricing-type-box-manual');

  if (type === 'template') {
    tplBox.classList.remove('hidden');
    manBox.classList.add('hidden');
    radTpl.classList.add('border-[var(--accent-vivid)]');
    radTpl.classList.remove('border-[var(--border-subtle)]');
    radMan.classList.remove('border-[var(--accent-vivid)]');
    radMan.classList.add('border-[var(--border-subtle)]');
    const sel = document.getElementById('prod_pricing_template_id');
    if (sel && sel.value) previewTemplatePricesProd(sel.value);
  } else {
    tplBox.classList.add('hidden');
    manBox.classList.remove('hidden');
    radMan.classList.add('border-[var(--accent-vivid)]');
    radMan.classList.remove('border-[var(--border-subtle)]');
    radTpl.classList.remove('border-[var(--accent-vivid)]');
    radTpl.classList.add('border-[var(--border-subtle)]');
    updateAllManualTomanLabels();
  }
}

function previewTemplatePricesProd(tmplId) {
  const pBox = document.getElementById('prod-template-preview-box');
  const pText = document.getElementById('prod-template-preview-text');
  if (!pBox || !pText) return;
  if (!tmplId) {
    pBox.classList.add('hidden');
    return;
  }
  const select = document.getElementById('prod_pricing_template_id');
  const opt = select.querySelector('option[value="' + tmplId + '"]');
  if (!opt) return;

  const isFree = opt.getAttribute('data-is-free') === '1';
  if (isFree) {
    pText.innerHTML = '<span class="text-emerald-400 font-bold">✓ این تمپلیت کاملاً رایگان است. تمامی منابع این پلن با ۰ تومان محاسبه خواهند شد.</span>';
    pBox.classList.remove('hidden');
    return;
  }

  const rateCpu = parseInt(opt.getAttribute('data-rate-cpu')) || 0;
  const rateRam = parseInt(opt.getAttribute('data-rate-ram')) || 0;
  const rateNvme = parseInt(opt.getAttribute('data-rate-nvme')) || 0;
  const rateSsd = parseInt(opt.getAttribute('data-rate-ssd')) || 0;
  const baseFee = parseInt(opt.getAttribute('data-base-fee')) || 0;

  const cpu = parseInt(document.getElementById('prod_cpu')?.value || 2);
  const ram = parseInt(document.getElementById('prod_ram')?.value || 4);
  const disk = parseInt(document.getElementById('prod_disk')?.value || 40);
  const diskType = document.getElementById('prod_disk_type')?.value || 'nvme';
  const diskRate = (diskType === 'ssd') ? rateSsd : rateNvme;

  const monthlyIrr = baseFee + (cpu * rateCpu) + (ram * rateRam) + (disk * diskRate);
  const monthlyToman = Math.floor(monthlyIrr / 10);
  const quarterlyToman = Math.floor((monthlyIrr * 3 * 0.95) / 10);

  pText.innerHTML = `
    <div class="flex items-center gap-3 flex-wrap">
      <span>هسته CPU: <strong>${Number(Math.floor(rateCpu/10)).toLocaleString('fa-IR')} ت</strong></span>
      <span>هر گیگ رم: <strong>${Number(Math.floor(rateRam/10)).toLocaleString('fa-IR')} ت</strong></span>
      <span>دیسک: <strong>${Number(Math.floor(diskRate/10)).toLocaleString('fa-IR')} ت</strong></span>
      <span class="text-emerald-400 font-bold">برآورد ماهانه (${cpu} هسته، ${ram}GB رم): ${Number(monthlyToman).toLocaleString('fa-IR')} تومان</span>
    </div>
  `;
  pBox.classList.remove('hidden');
}

function updateLivePricePreview() {
  const sel = document.getElementById('prod_pricing_template_id');
  if (sel && sel.value) previewTemplatePricesProd(sel.value);
}

function updateAllManualTomanLabels() {
  document.querySelectorAll('.manual-price-input').forEach(input => {
    const targetId = input.getAttribute('data-target');
    const irr = parseInt(input.value) || 0;
    const toman = Math.floor(irr / 10);
    const el = document.getElementById(targetId);
    if (el) el.innerText = Number(toman).toLocaleString('fa-IR') + ' ت';
  });
}

document.querySelectorAll('.manual-price-input').forEach(input => {
  input.addEventListener('input', function() {
    const targetId = this.getAttribute('data-target');
    const irr = parseInt(this.value) || 0;
    const toman = Math.floor(irr / 10);
    const el = document.getElementById(targetId);
    if (el) el.innerText = Number(toman).toLocaleString('fa-IR') + ' ت';
  });
});

function onModuleChange(mod) {
  document.querySelectorAll('.module-config-box').forEach(el => el.style.display = 'none');
  const target = document.getElementById('module-config-' + mod);
  if (target) {
    target.style.display = 'block';
  }
}

</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
