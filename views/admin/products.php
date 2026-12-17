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

                <?= $grp['is_active'] ? '<span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">فعال</span>' : '<span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">غیرفعال</span>' ?>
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
                    <span class="px-2 py-0.5 vn-badge text-[10px] font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                      کاملاً رایگان
                    </span>
                  <?php elseif (($p['pricing_type'] ?? '') === 'template' && !empty($p['template_name'])): ?>
                    <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-sky-500/10 text-sky-400 border border-sky-500/20" title="<?= htmlspecialchars($p['template_name']) ?>">
                      تمپلیت: <?= htmlspecialchars($p['template_name']) ?>
                    </span>
                  <?php elseif (!empty($p['is_onetime'])): ?>
                    <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">یک‌بار پرداخت</span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-slate-500/10 text-slate-300 border border-slate-500/20">قیمت دوره‌ای دستی</span>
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
                  <?= $p['is_active'] ? '<span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">فعال</span>' : '<span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">غیرفعال</span>' ?>
                </td>

                <td role="cell" data-label="" class="py-3.5 pl-2 text-left">
                  <div class="flex items-center justify-end gap-1.5">
                    <button type="button" onclick='editProduct(<?= json_encode($p, JSON_UNESCAPED_UNICODE) ?>)' class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] font-bold hover:text-[var(--accent-vivid)] transition-colors cursor-pointer">
                      ویرایش
                    </button>
                    <form action="/<?= $adminSlug ?>/products/delete" method="POST" onsubmit="return confirm('این پلن از فروشگاه و فهرست محصولات حذف می‌شود. سوابق سفارش‌ها و سرویس‌ها حفظ می‌شوند. ادامه می‌دهید؟');" class="inline">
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

<?php require __DIR__ . '/partials/products/group-form.php'; ?>
<?php require __DIR__ . '/partials/products/product-form.php'; ?>
<script src="/assets/js/admin-products.js?v=2"></script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
