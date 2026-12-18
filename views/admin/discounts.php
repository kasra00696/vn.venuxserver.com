<?php
use VnServer\Core\PersianDate;

$pageTitle = 'مدیریت کوپن‌های تخفیف | پنل ادمین';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';
$discounts = $discounts ?? [];
$products  = $products ?? [];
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
          مدیریت کوپن‌های تخفیف (Discount Coupons)
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          تعریف کدهای تخفیف درصدی و مبلغ ثابت با امکان انتخاب سرویس، اعمال سقف تخفیف، شرط سفارش اول و حذف
        </p>
      </div>

      <button type="button" onclick="toggleNewDiscountForm()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer self-start sm:self-auto">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
        <span>ایجاد کوپن تخفیف جدید</span>
      </button>
    </div>
  </div>

  <!-- New Discount Form (Collapsible) -->
  <div id="new-discount-card" class="hidden p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-lg space-y-5">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <h3 class="text-xs font-bold text-[var(--text-primary)]">تعریف کد تخفیف جدید</h3>
      <button type="button" onclick="toggleNewDiscountForm()" class="px-3 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">بستن</button>
    </div>

    <form action="/<?= $adminSlug ?>/discounts/save" method="POST" class="space-y-4 text-xs">
      <?= \VnServer\Core\Csrf::field() ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">کد کوپن (Coupon Code):</label>
          <input type="text" name="code" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs uppercase font-mono" placeholder="مثال: VENUX20" required>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">نوع تخفیف:</label>
          <select name="type" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
            <option value="percent">درصدی (%)</option>
            <option value="fixed">مبلغ ثابت (ریال)</option>
          </select>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">مقدار (درصد یا ریال):</label>
          <input type="number" name="value" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="مثال: 20 برای ۲۰٪" required>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">سقف حداکثر تخفیف (ریال):</label>
          <input type="number" name="max_discount_irr" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="اختیاری">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-center">
        <!-- انتخاب سرویس / محصول -->
        <div class="space-y-1.5">
          <label for="coupon-product" class="font-bold text-[var(--text-primary)] block">محصول یا سرویس مجاز</label>
          <select id="coupon-product" name="product_id" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
            <option value="">همه سرویس‌ها و پکیج‌ها (عمومی)</option>
            <?php if (!empty($products)): ?>
              <optgroup label="محصولات و پلن‌ها">
                <?php foreach ($products as $p): ?>
                  <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['category']) ?>)</option>
                <?php endforeach; ?>
              </optgroup>
            <?php endif; ?>
            <?php if (!empty($customProducts)): ?>
              <optgroup label="فقط سفارش سفارشی">
                <?php foreach ($customProducts as $p): ?>
                  <option value="custom:<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['group_name'] . (empty($p['custom_only']) ? ' · ' . $p['name'] : '')) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endif; ?>
          </select>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">حداقل مبلغ سفارش (ریال):</label>
          <input type="number" name="min_order_irr" value="0" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono">
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">سقف دفعات استفاده:</label>
          <input type="number" name="usage_limit" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="مثال: 100">
        </div>

        <div class="space-y-1.5">
          <label for="valid-until-persian" class="font-bold text-[var(--text-primary)] block">تاریخ انقضا (شمسی)</label>
          <input id="valid-until-persian" type="text" name="valid_until_persian" dir="ltr" maxlength="10" placeholder="۱۴۰۵/۱۲/۲۹" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono">
        </div>
      </div>

      <div class="pt-2">
        <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-[var(--text-primary)]">
          <input type="checkbox" name="first_order_only" value="1" class="rounded accent-[var(--accent-vivid)]">
          <span>فقط مختص اولین سفارش کاربر جدید</span>
        </label>
      </div>

      <div class="flex justify-end gap-2 pt-3 border-t border-[var(--border-subtle)]">
        <button type="button" onclick="toggleNewDiscountForm()" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">انصراف</button>
        <button type="submit" class="px-6 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
          <span>ذخیره کوپن</span>
        </button>
      </div>
    </form>
  </div>

  <!-- Discounts Table Container -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line></svg>
        <h3 class="text-xs font-bold text-[var(--text-primary)]">لیست کوپن‌های تعریف‌شده</h3>
      </div>
      <span class="text-[10px] font-mono text-[var(--text-muted)]">تعداد: <?= count($discounts) ?> کد</span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-right text-xs">
        <thead>
          <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
            <th class="pb-3 pr-2">کد کوپن</th>
            <th class="pb-3">نوع تخفیف</th>
            <th class="pb-3">مقدار</th>
            <th class="pb-3">سرویس مجاز</th>
            <th class="pb-3">سقف تخفیف (تومان)</th>
            <th class="pb-3">سفارش اول؟</th>
            <th class="pb-3">دفعات مصرف</th>
            <th class="pb-3">اعتبار</th>
            <th class="pb-3">وضعیت</th>
            <th class="pb-3 pl-2 text-left">عملیات</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border-subtle)]">
          <?php if (empty($discounts)): ?>
            <tr>
              <td colspan="10" class="py-8 text-center text-xs text-[var(--text-muted)]">هیچ کد تخفیفی تاکنون ثبت نشده است.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($discounts as $d): ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-mono font-black text-sm text-[var(--accent-vivid)]">
                  <?= htmlspecialchars($d['code']) ?>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)]">
                  <?= $d['type'] === 'percent' ? 'درصدی' : 'مبلغ ثابت' ?>
                </td>

                <td class="py-3.5 font-bold font-mono text-[var(--text-primary)]">
                  <?= $d['type'] === 'percent' ? ($d['value'] . '٪') : number_format((int)($d['value'] / 10)) . ' تومان' ?>
                </td>

                <td class="py-3.5">
                  <?php if (!empty($d['product_id'])): ?>
                    <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">
                      <?= htmlspecialchars($d['product_name'] ?? ('سرویس #' . $d['product_id'])) ?>
                      <?= !empty($d['custom_order_only']) ? ' · فقط سفارشی' : '' ?>
                    </span>
                  <?php else: ?>
                    <span class="text-[var(--text-muted)] text-[11px]">همه سرویس‌ها</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-secondary)]">
                  <?= $d['max_discount_irr'] ? number_format((int)($d['max_discount_irr'] / 10)) . ' تومان' : 'نامحدود' ?>
                </td>

                <td class="py-3.5">
                  <?= $d['first_order_only'] ? '<span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">سفارش ۱</span>' : '<span class="text-[var(--text-muted)]">خیر</span>' ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-primary)]">
                  <?= (int)$d['times_used'] ?> <?= $d['usage_limit'] ? "از {$d['usage_limit']}" : '' ?>
                </td>

                <td class="py-3.5 font-mono text-[var(--text-muted)] text-[11px]">
                  <?= $d['valid_until'] ? PersianDate::display($d['valid_until']) : 'نامحدود' ?>
                </td>

                <td class="py-3.5">
                  <?php if ($d['is_active']): ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">فعال</span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">غیرفعال</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <form action="/<?= $adminSlug ?>/discounts/delete" method="POST" onsubmit="return confirm('آیا از حذف کد تخفیف «<?= htmlspecialchars($d['code']) ?>» اطمینان کامل دارید؟');" class="inline">
      <?= \VnServer\Core\Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500 text-rose-600 hover:text-white text-[11px] font-bold transition-colors cursor-pointer" title="حذف کد تخفیف">
                      حذف
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
function toggleNewDiscountForm() {
  const card = document.getElementById('new-discount-card');
  card.classList.toggle('hidden');
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
