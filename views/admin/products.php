<?php
$pageTitle = 'مدیریت گروه‌ها و محصولات | پنل ادمین ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';

$groups = $groups ?? [];
$products = $products ?? [];
$servers = $servers ?? [];
$pricingTemplates = $pricingTemplates ?? [];
$productsPath = '/' . $adminSlug . '/products';
$filterQuery = $filters ? '?' . http_build_query($filters) : '';
$groupNames = array_column($groups, 'name', 'id');
$reorderQuery = '?' . http_build_query(['page' => $page->number] + $filters);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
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
        <?php if (\VnServer\Core\ModuleRegistry::manageable()): ?>
        <button type="button" onclick="openNewProductModal()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
          <span>تعریف محصول جدید</span>
        </button>
        <?php else: ?>
          <p role="status">ماژول قابل مدیریت نصب نشده است.</p>
        <?php endif; ?>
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
        <span class="text-xs text-[var(--text-muted)] font-medium block">کل گروه‌های محصول</span>
        <span class="text-lg font-black text-[var(--text-primary)] font-mono"><?= count($groups) ?> دسته</span>
      </div>
    </div>

    <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-400 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
      </div>
      <div>
        <span class="text-xs text-[var(--text-muted)] font-medium block">کل محصولات و پلن‌ها</span>
        <span class="text-lg font-black text-sky-400 font-mono"><?= $totalProducts ?> محصول</span>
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

  <div id="product-groups" class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-7 h-7 rounded-xl bg-purple-500/10 text-purple-400 flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
        </div>
        <h2 class="text-sm font-bold text-[var(--text-primary)]">گروه‌های محصول</h2>
      </div>
      <span class="text-[10px] text-[var(--text-muted)]">دسته‌بندی‌های نمایش داده شده در پرتال خرید مشتری</span>
    </div>

    <?php if (empty($groups)): ?>
      <div class="py-10 text-center text-xs text-[var(--text-muted)] space-y-2">
        <p>هنوز گروهی ساخته نشده است. برای نمایش دسته‌ها در بخش خرید، اولین گروه را ایجاد کنید.</p>
        <button type="button" onclick="openNewGroupModal()" class="px-4 py-1.5 rounded-xl bg-[var(--accent-vivid)] text-white text-xs font-bold">ساخت اولین گروه</button>
      </div>
    <?php else: ?>
      <?php if (count($groups) > 1): ?>
        <form id="group-reorder-form" method="post" action="<?= $escape($productsPath . '/groups/reorder' . $reorderQuery) ?>">
          <?= \VnServer\Core\Csrf::field() ?>
          <input type="hidden" name="move" data-reorder-drop disabled>
        </form>
      <?php endif; ?>
      <div data-reorder-list="group-reorder-form" data-reorder-grid class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($groups as $index => $grp): ?>
          <div data-reorder-id="<?= (int)$grp['id'] ?>" class="p-5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] transition-all space-y-3.5 flex flex-col justify-between">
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

            <div class="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-2 text-xs">
              <?php if (count($groups) > 1): ?>
                <?php
                $reorderForm = 'group-reorder-form';
                $items = $groups;
                $item = $grp;
                require __DIR__ . '/partials/products/reorder-controls.php';
                ?>
              <?php endif; ?>
              <a href="<?= $escape($productsPath . '?group=' . (int)$grp['id'] . '#product-list') ?>"
                 <?= $groupFilter === (string)$grp['id'] ? 'aria-current="true"' : '' ?>
                 aria-label="مشاهدهٔ محصولات <?= $escape($grp['name']) ?>"
                 class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] font-bold text-[var(--accent-vivid)] hover:bg-[var(--bg-card)]">
                مشاهدهٔ محصولات (<?= (int)$grp['products_count'] ?>)
              </a>
              <?php if ($grp['is_active'] && $grp['allow_custom_specs'] && isset(\VnServer\Core\ModuleRegistry::classes()[$grp['module']])): ?>
                <a href="<?= $escape(\VnServer\Core\SalesCatalog::customUrl($grp['slug'], $grp['server_id'] ? (int)$grp['server_id'] : null)) ?>"
                   class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] font-bold text-[var(--accent-vivid)]">آدرس ساخت اختصاصی</a>
              <?php endif; ?>

              <div class="flex items-center gap-1.5">
                <button type="button" onclick='editGroup(<?= htmlspecialchars(json_encode($grp, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES) ?>)' class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-[11px] font-bold text-[var(--text-primary)] hover:text-[var(--accent-vivid)] transition-colors cursor-pointer">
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

  <section id="product-list" aria-labelledby="product-list-title" class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-7 h-7 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
        </div>
        <h2 id="product-list-title" class="text-sm font-bold text-[var(--text-primary)]">فهرست محصولات</h2>
      </div>
      <span class="text-xs text-[var(--text-secondary)] font-bold"><?= $resultCount ?> محصول<?= $filters ? ' از ' . $totalProducts : '' ?></span>
    </div>

    <form method="get" action="<?= $escape($productsPath . '#product-list') ?>"
          class="p-4 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] space-y-3">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs font-bold">
        <label class="min-w-0">
          گروه محصول
          <select id="product-group-filter" name="group" class="panel-field block w-full mt-1">
            <option value="">همهٔ گروه‌ها</option>
            <option value="ungrouped"<?= $groupFilter === 'ungrouped' ? ' selected' : '' ?>>بدون گروه</option>
            <?php foreach ($groups as $grp): ?>
              <option value="<?= (int)$grp['id'] ?>"<?= $groupFilter === (string)$grp['id'] ? ' selected' : '' ?>>
                <?= $escape($grp['name']) ?> (<?= (int)$grp['products_count'] ?>)
              </option>
            <?php endforeach; ?>
            <?php if ($groupFilter !== '' && $groupFilter !== 'ungrouped' && !isset($groupNames[$groupFilter])): ?>
              <option value="<?= $escape($groupFilter) ?>" selected>گروه یافت نشد</option>
            <?php endif; ?>
          </select>
        </label>
        <label class="min-w-0">
          جستجوی محصول
          <input type="search" name="q" value="<?= $escape($query) ?>" maxlength="100" placeholder="نام، آدرس یا شناسه" class="panel-field block w-full mt-1">
        </label>
        <label class="min-w-0">
          وضعیت
          <select name="status" class="panel-field block w-full mt-1">
            <option value="">همهٔ وضعیت‌ها</option>
            <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>فعال</option>
            <option value="inactive"<?= $statusFilter === 'inactive' ? ' selected' : '' ?>>غیرفعال</option>
          </select>
        </label>
      </div>
      <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="panel-button">نمایش محصولات</button>
        <?php if ($filters): ?>
          <a href="<?= $escape($productsPath . '#product-list') ?>" class="text-xs font-bold text-[var(--accent-vivid)] hover:underline">پاک کردن فیلترها</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if (!$products): ?>
      <p class="py-8 text-center text-sm text-[var(--text-secondary)]">
        <?= $resultCount ? 'در این صفحه محصولی وجود ندارد.' : ($filters ? 'محصولی با فیلترهای انتخاب‌شده پیدا نشد.' : 'هنوز هیچ محصولی ثبت نشده است.') ?>
      </p>
    <?php else: ?>
    <?php if (count($products) > 1): ?>
      <form id="product-reorder-form" method="post" action="<?= $escape($productsPath . '/reorder' . $reorderQuery) ?>">
        <?= \VnServer\Core\Csrf::field() ?>
        <input type="hidden" name="move" data-reorder-drop disabled>
      </form>
    <?php endif; ?>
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
        <tbody data-reorder-list="product-reorder-form" role="rowgroup" class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($products as $index => $p): ?>
              <tr role="row" data-reorder-id="<?= (int)$p['id'] ?>" class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td role="cell" data-label="شناسه" class="py-3.5 pr-2 font-mono text-[var(--text-muted)] text-[11px]">
                  <div class="flex items-center gap-1">
                    <?php if (count($products) > 1): ?>
                      <?php
                      $reorderForm = 'product-reorder-form';
                      $items = $products;
                      $item = $p;
                      require __DIR__ . '/partials/products/reorder-controls.php';
                      ?>
                    <?php endif; ?>
                    <span>#<?= (int)$p['id'] ?></span>
                  </div>
                </td>
                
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
                    <?= htmlspecialchars(\VnServer\Core\ModuleRegistry::label($p['module'])) ?>
                    <?php if (!isset(\VnServer\Core\ModuleRegistry::manageable()[$p['module']])): ?>
                      (ماژول مدیریت در دسترس نیست)
                    <?php endif; ?>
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
                  <span><?= (int)$p['default_cpu'] ?> Core <bdi><?= htmlspecialchars($p['cpu_model'] ?? '') ?></bdi></span> /
                  <span><?= (int)$p['default_ram_gb'] ?>G RAM <bdi><?= htmlspecialchars($p['ram_type'] ?? '') ?></bdi></span> /
                  <span><?= (int)$p['default_disk_gb'] ?>G <?= strtoupper($p['disk_type'] ?? '') ?></span>
                  <?php if ($portSpeed = \VnServer\Core\ModuleRegistry::PORT_SPEEDS[$p['port_speed_mbps'] ?? 0] ?? null): ?>
                    / <bdi title="سرعت پورت شبکه"><?= $portSpeed ?></bdi>
                  <?php endif; ?>
                </td>

                <td role="cell" data-label="وضعیت" class="py-3.5">
                  <?= $p['is_active'] ? '<span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">فعال</span>' : '<span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">غیرفعال</span>' ?>
                </td>

                <td role="cell" data-label="" class="py-3.5 pl-2 text-left">
                  <div class="flex items-center justify-end gap-1.5">
                    <button type="button" onclick='editProduct(<?= htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES) ?>)' class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] font-bold hover:text-[var(--accent-vivid)] transition-colors cursor-pointer">
                      ویرایش
                    </button>
                    <form action="<?= $escape($productsPath . '/delete' . $filterQuery) ?>" method="POST" onsubmit="return confirm('این پلن از فروشگاه و فهرست محصولات حذف می‌شود. سوابق سفارش‌ها و سرویس‌ها حفظ می‌شوند. ادامه می‌دهید؟');" class="inline">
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
        </tbody>
      </table>
    </div>
    <?php endif; ?>
    <?php
    $pagination = $page;
    $paginationKey = 'page';
    $paginationParams = $filters;
    $paginationLabel = 'صفحه‌بندی محصولات';
    $paginationFragment = '#product-list';
    require __DIR__ . '/../layout/pagination.php';
    ?>
  </section>

</div>

<?php require __DIR__ . '/partials/products/group-form.php'; ?>
<?php require __DIR__ . '/partials/products/product-form.php'; ?>
<script src="/assets/js/admin-products.js?v=15"></script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
