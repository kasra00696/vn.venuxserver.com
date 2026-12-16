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
