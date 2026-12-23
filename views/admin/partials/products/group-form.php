<?php
use VnServer\Core\{Csrf, CustomBuild, ModuleRegistry};

$groupModules = ModuleRegistry::manageable();
$activeRates = array_column(array_filter($rates, static fn($rate) => !empty($rate['is_active'])), 'step_value', 'resource_key');
?>
<div id="modal-group" class="hidden" dir="rtl" role="dialog" aria-modal="true" aria-labelledby="group-modal-title">
  <form class="group-editor" action="/<?= $adminSlug ?>/products/groups/save" method="POST" data-preview="/<?= $adminSlug ?>/products/groups/preview">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" id="group_id">

    <header class="group-editor-header">
      <h3 id="group-modal-title">ایجاد گروه محصول جدید</h3>
      <button type="button" class="group-close" onclick="closeGroupModal()" aria-label="بستن فرم">&times;</button>
    </header>
    <div class="group-tabs" role="tablist" aria-label="بخش‌های تنظیمات گروه">
      <button type="button" role="tab" id="group-tab-general" aria-controls="group-panel-general" aria-selected="true">اطلاعات گروه</button>
      <button type="button" role="tab" id="group-tab-sales" aria-controls="group-panel-sales" aria-selected="false" tabindex="-1">فروش و منابع</button>
      <button type="button" role="tab" id="group-tab-delivery" aria-controls="group-panel-delivery" aria-selected="false" tabindex="-1">تحویل و شبکه</button>
    </div>

    <div class="group-editor-content">
      <section id="group-panel-general" role="tabpanel" aria-labelledby="group-tab-general" class="group-pane">
        <div class="group-card">
          <h4>معرفی گروه</h4>
          <div class="group-grid">
            <label for="group_name">نام گروه
              <input type="text" name="name" id="group_name" class="panel-field" required placeholder="سرور مجازی ابری">
            </label>
            <label for="group_slug">شناسهٔ آدرس
              <input type="text" name="slug" id="group_slug" dir="ltr" class="panel-field" pattern="[A-Za-z0-9_\-]{1,100}" required placeholder="cloud-vps">
            </label>
            <label class="group-wide" for="group_headline">تیتر معرفی
              <input type="text" name="headline" id="group_headline" class="panel-field">
            </label>
          </div>
        </div>

        <div class="group-card">
          <h4>نمایش در فروشگاه</h4>
          <div class="group-grid">
            <label class="group-toggle">
              <input type="checkbox" name="is_active" id="group_is_active" value="1" checked>
              گروه در فروشگاه نمایش داده شود
            </label>
          </div>
        </div>
      </section>

      <section id="group-panel-sales" role="tabpanel" aria-labelledby="group-tab-sales" class="group-pane" hidden>
        <div class="group-card">
          <label class="group-toggle group-sale-toggle">
            <input type="checkbox" name="allow_custom_specs" id="group_allow_custom_specs" value="1">
            <span><strong>فروش سرور سفارشی</strong><small>مشتری پردازنده، رم و فضای دیسک را انتخاب می‌کند.</small></span>
          </label>
        </div>
        <fieldset id="group-custom-template-box" class="group-pane" hidden disabled>
          <div class="group-card">
            <h4>تعرفه و شرایط فروش</h4>
            <div class="group-grid">
              <label for="group_custom_pricing_template_id">تعرفهٔ محاسبه قیمت
                <select name="custom_pricing_template_id" id="group_custom_pricing_template_id" class="panel-field" required>
                  <option value="">انتخاب تعرفه</option>
                  <?php foreach ($pricingTemplates as $template): ?>
                    <option value="<?= (int)$template['id'] ?>">
                      <?= htmlspecialchars($template['name']) ?>
                      <?php if (!empty($template['is_free'])): ?>
                        · رایگان
                      <?php else: ?>
                        · هسته <?= number_format(intdiv((int)($template['rate_cpu_core_irr'] ?? 0), 10)) ?> ت
                        · رم <?= number_format(intdiv((int)($template['rate_ram_gb_irr'] ?? 0), 10)) ?> ت
                      <?php endif; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <div class="group-wide">
                <label for="group-custom-url">آدرس سفارش سفارشی</label>
                <div class="group-order-link">
                  <input id="group-custom-url" type="text" dir="ltr" readonly class="panel-field">
                  <a id="group-custom-open" class="panel-button" href="/client/store/custom" target="_blank" rel="noopener" hidden>باز کردن</a>
                </div>
              </div>
            </div>
          </div>

          <section class="group-card build-section" aria-labelledby="group-resource-title">
            <div class="group-card-heading">
              <h4 id="group-resource-title">منابع قابل انتخاب مشتری</h4>
              <p>گام انتخاب فاصلهٔ بین دو گزینه است. مثلاً با حداقل ۲ و گام ۲، گزینه‌ها ۲، ۴، ۶ و به همین ترتیب هستند.</p>
              <p>گام فضای ذخیره‌سازی را مضربی از ۵ وارد کنید. مقدار صفر از گام سراسری دیسک استفاده می‌کند.</p>
            </div>
            <?php foreach (CustomBuild::RESOURCES as $key => [$label, $rateKey]): ?>
              <fieldset class="group-resource-row">
                <legend><?= htmlspecialchars($label) ?></legend>
                <div class="group-resource-values">
                  <?php foreach (['default' => 'مقدار آغازین', 'min' => 'حداقل', 'max' => 'حداکثر'] as $edge => $caption): ?>
                    <label><?= $caption ?>
                      <input class="panel-field" dir="ltr" type="number" min="1" max="65535" placeholder="خودکار"
                        data-custom-setting="bounds.<?= $key ?>.<?= $edge ?>" name="bounds[<?= $key ?>][<?= $edge ?>]">
                    </label>
                  <?php endforeach; ?>
                  <label>گام انتخاب
                    <input type="hidden" data-custom-setting="bounds.<?= $key ?>.step" name="bounds[<?= $key ?>][step]">
                    <input class="panel-field" type="number" dir="ltr" data-build-interval="<?= $key ?>" data-custom-setting="bounds.<?= $key ?>.interval" name="bounds[<?= $key ?>][interval]"
                      min="<?= $key === 'disk_gb' ? 0 : 1 ?>" step="<?= $key === 'disk_gb' ? 5 : 1 ?>" max="65535"
                      data-unit="<?= max(1, (int)($activeRates[$rateKey ?? 'disk_nvme_gb'] ?? 1)) ?>"
                      data-ssd="<?= max(1, (int)($activeRates['disk_ssd_gb'] ?? 1)) ?>">
                    <small></small>
                  </label>
                </div>
              </fieldset>
            <?php endforeach; ?>
            <div class="build-preview" role="status" id="group-build-preview"></div>
          </section>

          <details class="group-card build-section">
            <summary>قواعد ترکیب منابع</summary>
            <p>مثلاً با نسبت ثابت ۴ گیگابایت رم به ازای هر هسته، انتخاب ۲ هسته به ۸ گیگابایت رم نیاز دارد.</p>
            <?php foreach (['ram_cpu' => 'رم برای هر هسته', 'disk_cpu' => 'دیسک برای هر هسته', 'disk_ram' => 'دیسک برای هر گیگابایت رم'] as $key => $label): ?>
              <fieldset class="group-resource-row" data-build-ratio="<?= $key ?>">
                <legend><?= $label ?> (گیگابایت)</legend>
                <div class="group-ratio-values">
                  <label>نوع رابطه
                    <select class="panel-field" data-ratio-mode>
                      <option value="off">مستقل</option>
                      <option value="fixed">ثابت</option>
                      <option value="range">بازهٔ دلخواه</option>
                    </select>
                  </label>
                  <?php foreach (['min' => 'حداقل', 'max' => 'حداکثر'] as $edge => $caption): ?>
                    <label><span><?= $caption ?></span>
                      <input class="panel-field" type="number" dir="ltr" min="1" max="65535" placeholder="آزاد"
                        data-custom-setting="ratios.<?= $key ?>.<?= $edge ?>" name="ratios[<?= $key ?>][<?= $edge ?>]">
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>
            <?php endforeach; ?>
          </details>
        </fieldset>
        <div class="group-card group-grid">
          <label for="group_custom_cancel_policy">لغو همهٔ سرویس‌های گروه
            <select name="custom_cancel_policy" id="group_custom_cancel_policy" class="panel-field">
              <option value="admin">فقط مدیر</option>
              <option value="cancel">لغو توسط مشتری بدون بازپرداخت</option>
              <option value="refund">لغو توسط مشتری با بازپرداخت روزشمار</option>
            </select>
          </label>
          <label class="group-toggle">
            <input id="group_allow_resize" name="allow_resize" type="checkbox" value="1">
            <span><strong>تغییر منابع پس از خرید</strong><small>نیازمند فروش سفارشی است. کاهش پردازنده و رم فقط با لغو همراه بازپرداخت مجاز است. دیسک فقط افزایش می‌یابد.</small></span>
          </label>
        </div>
      </section>

      <section id="group-panel-delivery" role="tabpanel" aria-labelledby="group-tab-delivery" class="group-pane" hidden>
        <div class="group-card">
          <h4>زیرساخت تحویل</h4>
          <div class="group-grid">
            <label for="group_module">ماژول
              <select name="module" id="group_module" class="panel-field" required>
                <?php foreach (array_keys($groupModules) as $moduleSlug): ?>
                  <option value="<?= htmlspecialchars($moduleSlug) ?>"><?= htmlspecialchars(ModuleRegistry::label($moduleSlug)) ?></option>
                <?php endforeach; ?>
                <option value="none">سرویس دستی</option>
              </select>
            </label>
            <label for="group_server_id">سرور مقصد
              <select name="server_id" id="group_server_id" class="panel-field">
                <option value="">انتخاب سرور</option>
                <?php foreach ($servers as $server): ?>
                  <?php if ($server['status'] !== 'active') continue; ?>
                  <option value="<?= (int)$server['id'] ?>" data-module="<?= htmlspecialchars($server['module']) ?>"><?= htmlspecialchars($server['name']) ?> · <?= (int)$server['id'] ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
        </div>

        <p id="group-delivery-warning" class="group-notice" role="status" hidden>تنظیمات تحویل کامل نیست. سرور مقصد و گزینه‌های ماژول را بررسی و گروه را ذخیره کنید.</p>
        <div class="group-card group-delivery-empty" id="group-delivery-empty">
          <p>برای نمایش تنظیمات ماژول، فروش سرور سفارشی را فعال کنید.</p>
          <button type="button" class="panel-button" data-open-group-tab="sales">رفتن به فروش و منابع</button>
        </div>
        <p id="group-delivery-no-module" class="group-notice" hidden>یک ماژول سازگار با سفارش سفارشی انتخاب کنید.</p>
        <fieldset id="group-custom-module-settings" class="group-pane" hidden disabled>
          <?php foreach ($groupModules as $moduleSlug => $driverClass): ?>
            <?php if (!$driverClass::supportsStandaloneCustomBuild()) continue; ?>
            <fieldset data-group-module-config="<?= htmlspecialchars($moduleSlug) ?>" hidden disabled>
              <?= (new $driverClass())->renderProductConfigForm(compact('servers', 'adminSlug', 'moduleSlug') + ['custom' => true]) ?>
            </fieldset>
          <?php endforeach; ?>
          <div class="group-delivery-actions">
            <button type="button" class="panel-button" id="group-check-delivery">بررسی تنظیمات تحویل</button>
            <p role="status" id="group-delivery-status"></p>
          </div>
        </fieldset>
      </section>
    </div>

    <footer class="group-editor-footer">
      <button type="button" class="panel-button" onclick="closeGroupModal()">انصراف</button>
      <button type="submit" class="group-save">ذخیره گروه</button>
    </footer>
  </form>
</div>
