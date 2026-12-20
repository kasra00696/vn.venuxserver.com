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

    <form action="/<?= $adminSlug ?>/products/save<?= htmlspecialchars($filterQuery ?? '', ENT_QUOTES, 'UTF-8') ?>" method="POST" id="product-form" data-default-module="<?= htmlspecialchars(\VnServer\Core\ModuleRegistry::defaultSlug(), ENT_QUOTES, 'UTF-8') ?>" class="space-y-5 text-xs">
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
                <option value="<?= (int)$g['id'] ?>"<?= ($groupFilter ?? '') === (string)$g['id'] ? ' selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">ماژول اتوماسیون هاستینگ:</label>
            <select name="module" id="prod_module" required class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" onchange="onModuleChange(this.value)">
              <?php foreach (array_keys(\VnServer\Core\ModuleRegistry::manageable()) as $moduleSlug): ?>
              <option value="<?= htmlspecialchars($moduleSlug) ?>"><?= htmlspecialchars(\VnServer\Core\ModuleRegistry::label($moduleSlug)) ?></option>
            <?php endforeach; ?>
              <?php if (!\VnServer\Core\ModuleRegistry::manageable()): ?>
                <option value="">ماژول قابل مدیریت نصب نشده است</option>
              <?php endif; ?>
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
          foreach (\VnServer\Core\ModuleRegistry::manageable() as $moduleSlug => $moduleClass) {
              echo '<fieldset data-module-config="' . htmlspecialchars($moduleSlug) . '" disabled hidden>';
              echo (new $moduleClass())->renderProductConfigForm(['servers' => $servers, 'adminSlug' => $adminSlug, 'moduleSlug' => $moduleSlug]);
              echo '</fieldset>';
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
              <option value="nvme">NVMe</option>
              <option value="ssd">SSD</option>
            </select>
          </div>

          <div class="space-y-1">
            <label class="font-bold text-[var(--text-primary)] block">تعداد آی‌پی:</label>
            <input type="number" name="default_ips" id="prod_ips" value="1" min="1" max="8" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" oninput="updateLivePricePreview()">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <label for="prod_cpu_model" class="space-y-1 font-bold">
            <span class="block">مدل پردازنده</span>
            <input type="text" name="cpu_model" id="prod_cpu_model" dir="auto" maxlength="100" class="panel-field w-full" placeholder="AMD Ryzen 9 7950X">
          </label>
          <label for="prod_ram_type" class="space-y-1 font-bold">
            <span class="block">نوع حافظهٔ رم</span>
            <input type="text" name="ram_type" id="prod_ram_type" dir="auto" maxlength="100" class="panel-field w-full" placeholder="DDR5 ECC">
          </label>
        </div>

        <div class="space-y-1 pt-1">
          <label for="prod_cancel_policy" class="font-bold block">لغو سرویس</label>
          <select name="cancel_policy" id="prod_cancel_policy" class="panel-field w-full" required>
            <option value="admin">فقط مدیر</option>
            <option value="cancel">لغو توسط مشتری پس از فعال‌سازی، بدون بازپرداخت</option>
            <option value="refund">لغو توسط مشتری پس از فعال‌سازی، با بازپرداخت روزشمار</option>
          </select>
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
