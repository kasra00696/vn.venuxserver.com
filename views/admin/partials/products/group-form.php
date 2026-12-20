<!-- ========================================================================= -->
<!-- MODAL 1: ایجاد و ویرایش گروه محصولات (Group Modal)                         -->
<!-- ========================================================================= -->
<div id="modal-group" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
  <div class="p-6 sm:p-7 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-2xl w-full max-w-3xl space-y-5 my-auto">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-xl bg-purple-500/15 text-purple-400 flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
        </div>
        <h3 id="group-modal-title" class="text-xs font-bold text-[var(--text-primary)]">ایجاد گروه محصول جدید</h3>
      </div>
      <button type="button" onclick="closeGroupModal()" class="w-7 h-7 rounded-xl border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-secondary)] hover:text-white">&times;</button>
    </div>

    <form action="/<?= $adminSlug ?>/products/groups/save" method="POST" class="space-y-4 text-xs" data-preview="/<?= $adminSlug ?>/products/groups/preview">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" id="group_id" value="">

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div class="space-y-1">
          <label class="font-bold text-[var(--text-primary)] block">نام گروه محصول:</label>
          <input type="text" name="name" id="group_name" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: سرور مجازی ابری" required oninput="autoSlugifyGroup(this.value)">
        </div>

        <div class="space-y-1">
          <label class="font-bold text-[var(--text-primary)] block">شناسه یکتا (Slug):</label>
          <input type="text" name="slug" id="group_slug" dir="ltr" pattern="[A-Za-z0-9_\-]{1,100}" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="cloud-vps" required>
        </div>
      </div>

      <div class="space-y-1">
        <label class="font-bold text-[var(--text-primary)] block">تیتر معرفی کوتاه (Headline):</label>
        <input type="text" name="headline" id="group_headline" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs focus:border-[var(--accent-vivid)] focus:outline-none" placeholder="مثال: زیرساخت ابری پرسرعت با منابع اختصاصی NVMe Gen4">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div class="space-y-1">
          <label class="font-bold text-[var(--text-primary)] block">ماژول پیش‌فرض این گروه:</label>
          <select name="module" id="group_module" required class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
            <?php foreach (array_keys(\VnServer\Core\ModuleRegistry::manageable()) as $moduleSlug): ?>
              <option value="<?= htmlspecialchars($moduleSlug) ?>"><?= htmlspecialchars(\VnServer\Core\ModuleRegistry::label($moduleSlug)) ?></option>
            <?php endforeach; ?>
            <option value="none">سرویس دستی بدون اتوماسیون</option>
          </select>
        </div>

        <div class="space-y-1">
          <label class="block font-bold" for="group_server_id">سرور مقصد گروه</label>
          <select name="server_id" id="group_server_id" class="panel-field w-full">
            <option value="">سرور تعیین‌شده در پلن پایه</option>
            <?php foreach ($servers as $srv): ?>
              <?php if ($srv['status'] === 'active'): ?>
                <option value="<?= (int)$srv['id'] ?>" data-module="<?= htmlspecialchars($srv['module']) ?>"><?= htmlspecialchars($srv['name']) ?> · <?= (int)$srv['id'] ?></option>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>

        </div>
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

        <fieldset id="group-custom-template-box" class="space-y-3 pt-2 border-t border-amber-500/20" style="display: none;" disabled>
          <label class="font-bold text-xs text-[var(--text-primary)] block">تعرفهٔ محاسبهٔ قیمت</label>
          <select name="custom_pricing_template_id" id="group_custom_pricing_template_id" required class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
            <option value="">-- انتخاب تمپلیت نرخ منابع --</option>
            <?php foreach ($pricingTemplates as $t): ?>
              <option value="<?= $t['id'] ?>">
                <?= htmlspecialchars($t['name']) ?> (<?= !empty($t['is_free']) ? 'کاملاً رایگان' : 'هسته‌ای ' . number_format((int)(($t['rate_cpu_core_irr'] ?? 0) / 10)) . ' ت | رم ' . number_format((int)(($t['rate_ram_gb_irr'] ?? 0) / 10)) . ' ت' ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <label for="group_custom_preset_id" class="font-bold block">تنظیمات اولیه را از کدام پلن بگیریم؟</label>
          <select name="custom_preset_id" id="group_custom_preset_id" class="panel-field w-full">
            <option value="">انتخاب خودکار برای هر سرور</option>
            <?php foreach ($customPresets as $preset): ?>
              <option value="<?= (int)$preset['id'] ?>" data-group="<?= (int)$preset['group_id'] ?>" data-module="<?= htmlspecialchars($preset['module']) ?>" data-server="<?= (int)$preset['server_id'] ?>">
                <?= htmlspecialchars($preset['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <p class="text-[var(--text-secondary)]"><span id="group-base-summary"></span> مقادیر زیر فقط برای سفارش‌های اختصاصی این گروه ذخیره می‌شوند.</p>
          <label for="group_custom_cancel_policy" class="font-bold block">لغو سرویس سفارشی</label>
          <select name="custom_cancel_policy" id="group_custom_cancel_policy" class="panel-field w-full">
            <option value="">طبق تنظیم محصول</option>
            <option value="admin">فقط مدیر</option>
            <option value="cancel">لغو توسط مشتری پس از فعال‌سازی، بدون بازپرداخت</option>
            <option value="refund">لغو توسط مشتری پس از فعال‌سازی، با بازپرداخت روزشمار</option>
          </select>
          <label for="group-custom-url" class="font-bold block">آدرس ساخت سرویس اختصاصی</label>
          <div class="flex flex-wrap items-center gap-2">
            <input id="group-custom-url" type="text" dir="ltr" readonly class="panel-field grow min-w-0">
            <a id="group-custom-open" class="text-[var(--accent-vivid)] font-bold" href="/client/store/custom" target="_blank" rel="noopener">باز کردن</a>
          </div>

          <section class="build-section">
            <h4>مشتری با چه منابعی شروع کند؟</h4>
            <p>مقدار شروع را وارد کنید. برای استفاده از مقدار پلن پایه، خانه را خالی بگذارید.</p>
            <div class="build-defaults">
              <?php foreach (\VnServer\Core\CustomBuild::RESOURCES as $key => [$label]): ?>
                <label><?= $label ?>
                  <input type="number" min="1" max="65535" dir="ltr" class="panel-field" placeholder="از پلن"
                    data-custom-setting="bounds.<?= $key ?>.default" name="bounds[<?= $key ?>][default]">
                </label>
              <?php endforeach; ?>
            </div>
            <div class="build-preview" role="status" id="group-build-preview"></div>
          </section>
          <details class="build-section">
            <summary>مشتری چقدر می‌تواند منابع را تغییر دهد؟</summary>
            <p>مثلاً برای انتخاب ۲، ۴ و ۶ هسته، کمترین مقدار را ۲، بیشترین را ۶ و فاصله را ۲ بگذارید.</p>
            <?php
              $activeRates = array_column(array_filter($rates, static fn($rate) => !empty($rate['is_active'])), 'step_value', 'resource_key');
            ?>
            <?php foreach (\VnServer\Core\CustomBuild::RESOURCES as $key => [$label, $rateKey]): ?>
              <fieldset class="build-range">
                <legend><?= $label ?></legend>
                <?php foreach (['min' => 'کمترین', 'max' => 'بیشترین'] as $edge => $caption): ?>
                  <label><?= $caption ?><input class="panel-field" dir="ltr" type="number" min="1" max="65535" placeholder="خودکار"
                    data-custom-setting="bounds.<?= $key ?>.<?= $edge ?>" name="bounds[<?= $key ?>][<?= $edge ?>]"></label>
                <?php endforeach; ?>
                <label>فاصلهٔ انتخاب‌ها
                  <input type="hidden" data-custom-setting="bounds.<?= $key ?>.step" name="bounds[<?= $key ?>][step]">
                  <input class="panel-field" type="number" dir="ltr" data-build-interval="<?= $key ?>" data-custom-setting="bounds.<?= $key ?>.interval" name="bounds[<?= $key ?>][interval]"
                    data-unit="<?= max(1, (int)($activeRates[$rateKey ?? 'disk_nvme_gb'] ?? 1)) ?>"
                    data-ssd="<?= max(1, (int)($activeRates['disk_ssd_gb'] ?? 1)) ?>">
                  <small></small>
                </label>
              </fieldset>
            <?php endforeach; ?>
          </details>
          <details class="build-section">
            <summary>با تغییر یک منبع، بقیه چطور تغییر کنند؟</summary>
            <p>با انتخاب «ثابت» و ۴ گیگابایت رم برای هر هسته، ۲ هسته با ۸ گیگابایت رم همراه می‌شود. اگر مشتری رم را به ۱۶ برساند، پردازنده هم به ۴ هسته می‌رسد.</p>
            <?php foreach (['ram_cpu' => 'رم برای هر هسته', 'disk_cpu' => 'دیسک برای هر هسته', 'disk_ram' => 'دیسک برای هر گیگابایت رم'] as $key => $label): ?>
              <fieldset class="build-range" data-build-ratio="<?= $key ?>">
                <legend><?= $label ?> (گیگابایت)</legend>
                <label>نوع رابطه
                  <select class="panel-field" data-ratio-mode>
                    <option value="off">مستقل</option>
                    <option value="fixed">ثابت</option>
                    <option value="range">بازهٔ دلخواه</option>
                  </select>
                </label>
                <?php foreach (['min' => 'حداقل', 'max' => 'حداکثر'] as $edge => $caption): ?>
                  <label><span><?= $caption ?></span><input class="panel-field" type="number" dir="ltr" min="1" max="65535" placeholder="آزاد"
                    data-custom-setting="ratios.<?= $key ?>.<?= $edge ?>" name="ratios[<?= $key ?>][<?= $edge ?>]"></label>
                <?php endforeach; ?>
              </fieldset>
            <?php endforeach; ?>
          </details>
          <details id="group-custom-module-settings" class="build-section">
            <summary>تنظیمات سرور هنگام تحویل</summary>
            <p>پیش‌فرض ماژول یا مقدار پلن زیر هر گزینه نمایش داده می‌شود. فقط گزینه‌هایی را وارد کنید که می‌خواهید تغییر کنند.</p>
            <?php foreach (\VnServer\Core\ModuleRegistry::manageable() as $moduleSlug => $driverClass): ?>
              <?php if (!$driverClass::customBuildFields()) continue; ?>
              <div data-group-custom-module="<?= htmlspecialchars($moduleSlug) ?>" class="build-options" hidden>
                <?php if ($moduleSlug === 'pterodactyl'): ?>
                  <div style="grid-column:1/-1" data-game-panel="/<?= htmlspecialchars($adminSlug) ?>/modules/pterodactyl/<?= \VnServer\Modules\Pterodactyl\Admin::LIVE_ENDPOINT ?>">
                    <p>منابع از سفارش مشتری گرفته می‌شوند. برای گروه بدون پلن، Nest، Egg و موقعیت را مشخص کنید.</p>
                    <button type="button" class="panel-button" data-game-load>دریافت از پنل مقصد</button>
                    <button type="button" class="panel-button" data-game-check>بررسی تنظیمات تحویل</button>
                    <p role="status" data-game-status></p>
                    <div data-game-choices></div>
                    <div data-game-variables></div>
                  </div>
                <?php endif; ?>
                <?php foreach ($driverClass::customBuildFields() as $key => [$label, $type, $min, $max]): ?>
                  <?php if (in_array($key, ['network_type', 'max_customer_ips'], true)): ?>
                    <h4 style="grid-column:1/-1">تنظیمات شبکه</h4>
                  <?php endif; ?>
                  <?php $fieldName = 'module_overrides[' . $moduleSlug . '][' . $key . ']'; ?>
                  <label<?= $type === 'textarea' || $key === 'startup' ? ' style="grid-column:1/-1"' : '' ?>><?= htmlspecialchars($label) ?>
                    <?php if ($type === 'select'): ?>
                      <select class="panel-field w-full" name="<?= htmlspecialchars($fieldName) ?>" data-custom-setting="module_overrides.<?= htmlspecialchars($key) ?>">
                        <option value="">پیش‌فرض</option>
                        <?php foreach ($driverClass::customBuildFields()[$key][4] as $value => $title): ?>
                          <option value="<?= htmlspecialchars((string)$value) ?>"><?= htmlspecialchars($title) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php elseif ($type === 'textarea'): ?>
                      <textarea class="panel-field w-full" dir="ltr" rows="5" spellcheck="false" maxlength="<?= $max ?>" placeholder="NAME=value" name="<?= htmlspecialchars($fieldName) ?>" data-custom-setting="module_overrides.<?= htmlspecialchars($key) ?>"></textarea>
                    <?php else: ?>
                      <input placeholder="پیش‌فرض" data-custom-setting="module_overrides.<?= htmlspecialchars($key) ?>" class="panel-field w-full" dir="ltr" type="<?= htmlspecialchars($type) ?>"
                        <?= $type === 'number' ? "min=\"$min\" max=\"$max\" step=\"1\"" : "maxlength=\"$max\"" ?>
                        name="<?= htmlspecialchars($fieldName) ?>">
                    <?php endif; ?>
                    <small data-inherited></small>
                    <small><?= htmlspecialchars($driverClass::customBuildHints()[$key] ?? '') ?></small>
                  </label>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </details>
        </fieldset>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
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
