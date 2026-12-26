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

<div class="catalog-admin max-w-7xl mx-auto w-full space-y-6">

  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <a href="/<?= $adminSlug ?>/config" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به مرکز پیکربندی</span>
    </a>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          محصولات و گروه‌ها
        </h1>
      </div>

      <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
        <button type="button" onclick="openNewGroupModal()" class="px-3.5 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] flex items-center gap-1.5 shadow-sm transition-colors cursor-pointer">
          <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path><line x1="12" y1="11" x2="12" y2="17"></line><line x1="9" y1="14" x2="15" y2="14"></line></svg>
          <span>گروه جدید</span>
        </button>
        <button type="button" onclick="openProductCopyPicker()" <?= $totalProducts ? '' : 'disabled' ?> class="px-3.5 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] hover:border-[var(--accent-vivid)] text-xs font-bold disabled:opacity-50">
          محصول جدید (کپی)
        </button>
        <button type="button" onclick="openNewProductModal()" class="px-4 py-2 rounded-2xl catalog-primary bg-[var(--accent-vivid)] text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
          <span>محصول جدید</span>
        </button>
      </div>
    </div>
  </div>

  <nav class="catalog-switch" aria-label="مدیریت فروشگاه">
    <a href="#product-list">محصولات <span><?= $totalProducts ?></span></a>
    <a href="#product-groups">گروه‌ها <span><?= count($groups) ?></span></a>
  </nav>

  <section id="product-groups" class="catalog-panel" aria-label="گروه‌های محصول">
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
      <div data-reorder-list="group-reorder-form">
        <?php foreach ($groups as $index => $grp): ?>
          <div data-reorder-id="<?= (int)$grp['id'] ?>" class="catalog-group">
            <div class="catalog-grip">
              <?php if (count($groups) > 1):
                  $reorderForm = 'group-reorder-form';
                  $items = $groups;
                  $item = $grp;
                  require __DIR__ . '/partials/products/reorder-controls.php';
              endif; ?>
            </div>
            <div class="catalog-name">
              <strong><?= $escape($grp['name']) ?></strong>
              <small><bdi><?= $escape($grp['slug']) ?></bdi>
                <?php if ($grp['allow_custom_specs']): ?>
                  · ساخت سفارشی <?= $grp['custom_config_ready'] ? 'فعال' : 'نیازمند تنظیم' ?>
                <?php endif; ?>
              </small>
            </div>
            <span class="catalog-status" data-active="<?= (int)$grp['is_active'] ?>"><?= $grp['is_active'] ? 'فعال' : 'غیرفعال' ?></span>
            <div class="catalog-group-actions">
              <a href="<?= $escape($productsPath . '?group=' . (int)$grp['id'] . '#product-list') ?>"
                 <?= $groupFilter === (string)$grp['id'] ? 'aria-current="true"' : '' ?>
                 aria-label="مشاهدهٔ محصولات <?= $escape($grp['name']) ?>"
                 class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] font-bold text-[var(--accent-vivid)] hover:bg-[var(--bg-card)]">
                <?= (int)$grp['products_count'] ?> محصول
              </a>
              <?php if ($grp['is_active'] && $grp['allow_custom_specs'] && isset(\VnServer\Core\ModuleRegistry::classes()[$grp['module']])): ?>
                <a href="<?= $escape(\VnServer\Core\SalesCatalog::customUrl($grp['slug'], $grp['server_id'] ? (int)$grp['server_id'] : null)) ?>"
                   class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] font-bold text-[var(--accent-vivid)]">سفارش سفارشی</a>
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
  </section>

  <section id="product-list" class="catalog-panel" aria-label="فهرست محصولات">
    <form method="get" action="<?= $escape($productsPath . '#product-list') ?>" class="catalog-filters">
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
        <button type="submit" class="panel-button">اعمال فیلتر</button>
        <?php if ($filters): ?>
          <a href="<?= $escape($productsPath . '#product-list') ?>" class="text-xs font-bold text-[var(--accent-vivid)] hover:underline">پاک کردن</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($filters): ?>
      <p class="catalog-results"><?= $resultCount ?> محصول از <?= $totalProducts ?></p>
    <?php endif; ?>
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
            <th role="columnheader" scope="col" class="pb-3 pr-2">ترتیب</th>
            <th role="columnheader" scope="col" class="pb-3">محصول</th>
            <th role="columnheader" scope="col" class="pb-3">گروه محصول</th>
            <th role="columnheader" scope="col" class="pb-3">ماژول و سرور</th>
            <th role="columnheader" scope="col" class="pb-3">قیمت</th>
            <th role="columnheader" scope="col" class="pb-3">وضعیت</th>
            <th role="columnheader" scope="col" class="pb-3 pl-2 text-left">عملیات</th>
          </tr>
        </thead>
        <tbody data-reorder-list="product-reorder-form" role="rowgroup" class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($products as $index => $p): ?>
              <tr role="row" data-reorder-id="<?= (int)$p['id'] ?>" class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td role="cell" data-label="" class="py-3.5 pr-2 font-mono text-[var(--text-muted)] text-[11px]">
                  <div class="flex items-center gap-1">
                    <?php if (count($products) > 1): ?>
                      <?php
                      $reorderForm = 'product-reorder-form';
                      $items = $products;
                      $item = $p;
                      require __DIR__ . '/partials/products/reorder-controls.php';
                      ?>
                    <?php endif; ?>

                  </div>
                </td>
                
                <td role="cell" data-label="" class="py-3.5 font-bold text-[var(--text-primary)]">
                  <strong><?= $escape($p['name']) ?></strong>
                  <details class="catalog-specs">
                    <summary>مشخصات · <bdi>#<?= (int)$p['id'] ?></bdi></summary>
                    <bdi>/order/<?= $escape($p['slug']) ?></bdi><br>
                    محافظت Anti-DDoS <?= \VnServer\Core\ModuleRegistry::antiDdosLabel($p) ?><br>
                    <?php if ($p['pricing_type'] === 'template' && !empty($p['template_name'])): ?>
                      الگوی قیمت‌گذاری <?= $escape($p['template_name']) ?><br>
                    <?php endif; ?>
                  <span><?= (int)$p['default_cpu'] ?> Core <bdi><?= htmlspecialchars($p['cpu_model'] ?? '') ?></bdi></span> /
                  <span><?= (int)$p['default_ram_gb'] ?>G RAM <bdi><?= htmlspecialchars($p['ram_type'] ?? '') ?></bdi></span> /
                  <span><?= (int)$p['default_disk_gb'] ?>G <?= strtoupper($p['disk_type'] ?? '') ?></span>
                  <?php if ($portSpeed = \VnServer\Core\ModuleRegistry::PORT_SPEEDS[$p['port_speed_mbps'] ?? 0] ?? null): ?>
                    / <bdi title="سرعت پورت شبکه"><?= $portSpeed ?></bdi>
                  <?php endif; ?>
                  </details>
                </td>
                <td role="cell" data-label="گروه محصول"><?= $escape($p['group_name'] ?? 'بدون گروه') ?></td>

                <td role="cell" data-label="ماژول و سرور" class="py-3.5">
                  <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-sky-500/10 text-sky-400 border border-sky-500/20 uppercase font-mono">
                    <?= htmlspecialchars(\VnServer\Core\ModuleRegistry::label($p['module'])) ?>
                    <?php if ($p['module'] !== 'manual' && !isset(\VnServer\Core\ModuleRegistry::manageable()[$p['module']])): ?>
                      (ماژول مدیریت در دسترس نیست)
                    <?php endif; ?>
                  </span>
                  <?php if (!empty($p['server_name'])): ?>
                    <div class="text-[10px] text-[var(--text-secondary)] mt-0.5 font-mono"><?= htmlspecialchars($p['server_name']) ?></div>
                  <?php endif; ?>
                </td>

                <td role="cell" data-label="قیمت">
                  <?php if (!empty($p['is_free'])): ?>
                    <span class="font-extrabold text-emerald-400">رایگان</span>
                  <?php elseif (!empty($p['is_onetime'])): ?>
                    <span class="font-extrabold text-amber-400"><?= number_format((int)(($p['price_onetime_irr'] ?: $p['base_price_irr']) / 10)) ?> تومان · یک‌باره</span>
                  <?php else: ?>
                    <div class="font-extrabold text-emerald-400">
                      <?= number_format((int)((!empty($p['price_monthly_irr']) ? $p['price_monthly_irr'] : $p['base_price_irr']) / 10)) ?> تومان در ماه
                    </div>
                    <?php if (!empty($p['price_quarterly_irr'])): ?>
                      <div class="text-[10px] text-[var(--text-muted)]">۳ ماهه: <?= number_format((int)($p['price_quarterly_irr'] / 10)) ?> ت</div>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>

                <td role="cell" data-label="وضعیت">
                  <span class="catalog-status" data-active="<?= (int)$p['is_active'] ?>"><?= $p['is_active'] ? 'فعال' : 'غیرفعال' ?></span>
                </td>

                <td role="cell" data-label="" class="py-3.5 pl-2 text-left">
                  <div class="flex items-center justify-end gap-1.5">
                    <button type="button" onclick='editProduct(<?= htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ENT_QUOTES) ?>)' class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] font-bold hover:text-[var(--accent-vivid)] transition-colors cursor-pointer">
                      ویرایش
                    </button>
                    <button type="button" onclick="openProductCopyPicker(<?= (int)$p['id'] ?>)" class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] font-bold hover:text-[var(--accent-vivid)] transition-colors cursor-pointer">
                      کپی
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
<dialog id="product-copy-picker" aria-labelledby="product-copy-title" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 text-[var(--text-primary)] backdrop:bg-black/60">
  <form id="product-copy-form" action="<?= $escape($productsPath . '/copy') ?>" class="space-y-4 text-xs">
    <h3 id="product-copy-title" class="font-bold">محصول جدید (کپی)</h3>
    <label for="product-copy-source" class="block font-bold">محصول مبنا</label>
    <select id="product-copy-source" name="source" required class="panel-field w-full">
      <option value="">انتخاب محصول</option>
      <?php foreach ($copySources as $source): ?>
        <option value="<?= (int)$source['id'] ?>"><?= $escape($source['name'] . ' · ' . ($groupNames[$source['group_id']] ?? 'بدون گروه') . ' · ' . $source['slug']) ?></option>
      <?php endforeach; ?>
    </select>
    <p id="product-copy-error" role="alert" hidden class="text-rose-400"></p>
    <div class="flex flex-wrap gap-2">
      <button type="submit" class="catalog-primary rounded-xl bg-[var(--accent-vivid)] px-4 py-2 font-bold disabled:opacity-50">پر کردن فرم</button>
      <button type="button" onclick="this.closest('dialog').close()" class="rounded-xl border border-[var(--border-subtle)] px-4 py-2">انصراف</button>
    </div>
  </form>
</dialog>
<script src="/assets/js/admin-products.js?v=21"></script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
