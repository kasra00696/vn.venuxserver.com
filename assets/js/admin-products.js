const productDefaultModule = document.getElementById('product-form').dataset.defaultModule;

function showCatalogSection() {
  const active = location.hash === '#product-groups' ? '#product-groups' : '#product-list';
  for (const link of document.querySelectorAll('.catalog-switch a')) {
    if (link.hash === active) link.setAttribute('aria-current', 'page');
    else link.removeAttribute('aria-current');
  }
}
window.addEventListener('hashchange', showCatalogSection);
showCatalogSection();

document.getElementById('product-group-filter')?.addEventListener('change', event => {
  event.currentTarget.form.requestSubmit();
});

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
      const current = new URL(window.location.href);
      const destination = new URL(result.redirect, current);
      closeProductModal();
      if (destination.origin === current.origin && destination.pathname === current.pathname && destination.search === current.search) {
        // A fragment-only navigation leaves the current product list in place.
        window.history.replaceState(window.history.state, '', destination);
        window.location.reload();
      } else {
        window.location.assign(destination);
      }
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
  buildForm.reset();
  document.getElementById('group-delivery-warning').hidden = true;
  document.getElementById('group_id').value = '';
  document.getElementById('group_name').value = '';
  const slugInput = document.getElementById('group_slug');
  slugInput.value = '';
  delete slugInput.dataset.manualEdited;
  document.getElementById('group_headline').value = '';
  document.getElementById('group_allow_custom_specs').checked = false;
  toggleGroupCustomSpecs(false);
  document.getElementById('group_custom_pricing_template_id').value = '';
  document.getElementById('group_module').value = productDefaultModule;
  document.getElementById('group_server_id').value = '';
  document.getElementById('group_custom_cancel_policy').value = 'admin';
  document.getElementById('group_allow_resize').checked = false;
  loadGroupCustomSettings({});
  refreshGroupCustomFields();
  document.getElementById('group_is_active').checked = true;
  document.getElementById('group-modal-title').innerText = 'ایجاد گروه محصول جدید';
  showGroupModal();
}

function closeGroupModal() {
  groupModal.classList.add('hidden');
  clearTimeout(buildTimer);
  buildRequest?.abort();
  groupEditorTrigger?.focus();
}

function editGroup(g) {
  buildForm.reset();
  document.getElementById('group-delivery-warning').hidden = !parseInt(g.allow_custom_specs) || Boolean(g.custom_config_ready && Number(g.custom_config_ready) && g.server_id);
  document.getElementById('group_id').value = g.id || '';
  document.getElementById('group_name').value = g.name || '';
  const slugInput = document.getElementById('group_slug');
  slugInput.value = g.slug || '';
  slugInput.dataset.manualEdited = 'true';
  document.getElementById('group_headline').value = g.headline || '';

  const allowCustom = !!parseInt(g.allow_custom_specs);
  document.getElementById('group_allow_custom_specs').checked = allowCustom;
  toggleGroupCustomSpecs(allowCustom);

  document.getElementById('group_custom_pricing_template_id').value = g.custom_pricing_template_id || '';
  document.getElementById('group_module').value = g.module || productDefaultModule;
  refreshGroupCustomFields();
  document.getElementById('group_server_id').value = g.server_id || '';
  document.getElementById('group_custom_cancel_policy').value = g.custom_cancel_policy || 'admin';
  document.getElementById('group_allow_resize').checked = Number(g.allow_resize) === 1;
  loadGroupCustomSettings(typeof g.custom_settings === 'string' ? JSON.parse(g.custom_settings) : (g.custom_settings || {}));
  refreshGroupCustomFields();
  const config = typeof g.custom_delivery_config === 'string' ? JSON.parse(g.custom_delivery_config) : (g.custom_delivery_config || {});
  document.getElementById('group-module-config-' + g.module)?.dispatchEvent(new CustomEvent('module-config', {detail: config}));
  document.getElementById('group_is_active').checked = !!parseInt(g.is_active);

  document.getElementById('group-modal-title').innerText = 'ویرایش گروه: ' + g.name;
  showGroupModal();
}

function toggleGroupCustomSpecs(allowed) {
  const sales = document.getElementById('group-custom-template-box');
  document.getElementById('group_allow_resize').disabled = !allowed;
  sales.hidden = sales.disabled = !allowed;
  document.getElementById('group-delivery-empty').hidden = allowed;
  refreshGroupCustomFields();
}

const groupModal = document.getElementById('modal-group');
const groupCustomSettings = groupModal.querySelectorAll('[data-custom-setting]');

function loadGroupCustomSettings(settings) {
  groupModal.querySelectorAll('details').forEach(details => { details.open = false; });
  groupCustomSettings.forEach(input => {
    input.value = input.dataset.customSetting.split('.').reduce((object, key) => object?.[key], settings) ?? '';
  });
  groupModal.querySelectorAll('[data-build-ratio]').forEach(row => {
    const range = settings.ratios?.[row.dataset.buildRatio];
    const selector = row.querySelector('select');
    selector.value = !range ? 'off' : range.min === range.max ? 'fixed' : 'range';
    syncRatio(row);
  });
  updateIntervals([]);
}

function syncRatio(row) {
  const mode = row.querySelector('select').value;
  const [low, high] = row.querySelectorAll('input');
  low.disabled = high.disabled = mode === 'off';
  low.closest('label').hidden = mode === 'off';
  high.closest('label').hidden = mode !== 'range';
  low.closest('label').querySelector('span').textContent = mode === 'fixed' ? 'مقدار ثابت' : 'حداقل';
  low.required = mode === 'fixed';
  if (mode === 'fixed') high.value = low.value;
}

const formatBuildNumber = value => Number(value).toLocaleString('fa-IR');

function updateIntervals(disks) {
  groupModal.querySelectorAll('[data-build-interval]').forEach(input => {
    const disk = input.dataset.buildInterval === 'disk_gb';
    const unit = Number(disk && disks[0] === 'ssd' ? input.dataset.ssd : input.dataset.unit);
    const automatic = disk && input.value === '0';
    const legacy = automatic ? 1 : input.previousElementSibling.value;
    input.placeholder = unit * (legacy || 1);
    const unitLabel = input.dataset.buildInterval === 'cpu' ? 'هسته' : 'گیگابایت';
    const values = disk ? disks.map(type => {
      const base = type === 'ssd' ? input.dataset.ssd : input.dataset.unit;
      return type.toUpperCase() + ' ' + formatBuildNumber(automatic ? base : input.value || base * (legacy || 1));
    }) : [formatBuildNumber(input.value || input.placeholder)];
    input.nextElementSibling.textContent = values.join('، ') + ' ' + unitLabel;
  });
}

const buildForm = groupModal.querySelector('form');
const buildPreview = document.getElementById('group-build-preview');
const editorContent = groupModal.querySelector('.group-editor-content');
const groupTabs = [...groupModal.querySelectorAll('[role="tab"]')];
let groupEditorTrigger;
let revealingInvalidField = false;

function selectGroupTab(tab, focus = false) {
  for (const button of groupTabs) {
    const selected = button === tab;
    button.setAttribute('aria-selected', String(selected));
    button.tabIndex = selected ? 0 : -1;
    document.getElementById(button.getAttribute('aria-controls')).hidden = !selected;
  }
  editorContent.scrollTop = 0;
  if (focus) tab.focus();
}

function showGroupModal() {
  groupEditorTrigger = document.activeElement;
  deliveryStatus.textContent = '';
  groupModal.classList.remove('hidden');
  selectGroupTab(groupTabs[0]);
  document.getElementById('group_name').focus();
}

groupModal.addEventListener('click', event => {
  const tab = event.target.closest('[role="tab"]');
  const jump = event.target.closest('[data-open-group-tab]');
  if (tab) selectGroupTab(tab);
  if (jump) selectGroupTab(document.getElementById('group-tab-' + jump.dataset.openGroupTab), true);
});

groupModal.addEventListener('keydown', event => {
  if (event.key === 'Escape') {
    event.preventDefault();
    closeGroupModal();
    return;
  }
  const index = groupTabs.indexOf(event.target);
  if (index >= 0 && ['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) {
    event.preventDefault();
    const last = groupTabs.length - 1;
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? last
      : (index + (event.key === 'ArrowLeft' ? 1 : last)) % groupTabs.length;
    selectGroupTab(groupTabs[next], true);
  }
  if (event.key === 'Tab') {
    const controls = [...buildForm.querySelectorAll('button, input, select, textarea, a[href]')]
      .filter(el => el.tabIndex >= 0 && !el.matches(':disabled') && el.getClientRects().length);
    const first = controls[0];
    const last = controls.at(-1);
    if ((event.shiftKey && event.target === first) || (!event.shiftKey && event.target === last)) {
      event.preventDefault();
      (event.shiftKey ? last : first).focus();
    }
  }
});

buildForm.addEventListener('invalid', event => {
  if (revealingInvalidField) return;
  revealingInvalidField = true;
  const field = event.target;
  const pane = field.closest('[role="tabpanel"]');
  const tab = pane && document.getElementById(pane.getAttribute('aria-labelledby'));
  const details = field.closest('details');
  if (details) details.open = true;
  if (tab) selectGroupTab(tab);
  setTimeout(() => { revealingInvalidField = false; }, 0);
}, true);
let buildTimer;
let buildRequest;

function previewGroup() {
  clearTimeout(buildTimer);
  buildRequest?.abort();
  if (document.getElementById('group-custom-template-box').disabled) return;
  if (!document.getElementById('group_server_id').value) {
    buildPreview.dataset.error = 'false';
    buildPreview.textContent = 'برای پیش‌نمایش، سرور مقصد را در بخش «تحویل و شبکه» انتخاب کنید.';
    return;
  }
  buildPreview.dataset.error = 'false';
  buildPreview.textContent = 'در حال بررسی منابع…';
  const invalid = buildForm.querySelector('.build-section input:invalid');
  if (invalid) {
    buildPreview.textContent = invalid.required && !invalid.value ? 'برای رابطهٔ ثابت، مقدار را وارد کنید.' : 'مقدار واردشده را در محدودهٔ مجاز انتخاب کنید.';
    buildPreview.dataset.error = 'true';
    return;
  }
  buildTimer = setTimeout(async () => {
    buildRequest = new AbortController();
    const {signal} = buildRequest;
    try {
      const response = await fetch(buildForm.dataset.preview, {
        method: 'POST', headers: {Accept: 'application/json'}, body: new FormData(buildForm), signal
      });
      const result = await response.json();
      if (signal.aborted) return;
      if (!response.ok || !result.success) throw new Error(result.message || 'پیش‌نمایش در دسترس نیست.');
      const examples = Object.entries(result.examples);
      const lines = examples.map(([type, {initial}]) =>
        type.toUpperCase() + ' · ' + formatBuildNumber(initial.cpu) + ' هسته، ' +
        formatBuildNumber(initial.ram_gb) + ' گیگابایت رم و ' + formatBuildNumber(initial.disk_gb) + ' گیگابایت دیسک'
      );
      const title = 'منابع پیشنهادی فرم سفارش';
      buildPreview.textContent = [title, ...lines].join('\n');
      updateIntervals(Object.keys(result.examples));
      const limits = examples[0]?.[1].limits ?? {};
      for (const [key, range] of Object.entries(limits)) {
        for (const edge of ['min', 'max', 'default']) {
          const input = buildForm.elements.namedItem('bounds[' + key + '][' + edge + ']');
          input.placeholder = edge === 'default' ? examples[0][1].initial[key] : range[edge];
        }
      }

    } catch (error) {
      if (signal.aborted) return;
      buildPreview.dataset.error = 'true';
      buildPreview.textContent = error instanceof SyntaxError || error instanceof TypeError
        ? 'دریافت پیش‌نمایش انجام نشد. اتصال و وضعیت ورود را بررسی کنید.' : error.message;
    }
  }, 250);
}

function refreshGroupCustomFields() {
  const module = document.getElementById('group_module').value;
  const server = document.getElementById('group_server_id');
  for (const option of server.options) {
    option.hidden = option.disabled = !!option.value && option.dataset.module !== module;
  }
  if (server.selectedOptions[0]?.disabled) server.value = '';
  let hasModuleForm = false;
  groupModal.querySelectorAll('[data-group-module-config]').forEach(panel => {
    const enabled = panel.dataset.groupModuleConfig === module;
    panel.hidden = panel.disabled = !enabled;
    hasModuleForm ||= enabled;
  });
  const customEnabled = document.getElementById('group_allow_custom_specs').checked;
  const deliveryFields = document.getElementById('group-custom-module-settings');
  deliveryFields.hidden = deliveryFields.disabled = !customEnabled || !hasModuleForm;
  document.getElementById('group-delivery-no-module').hidden = !customEnabled || hasModuleForm;
  server.required = customEnabled;
  const slug = document.getElementById('group_slug').value.trim();
  const url = document.getElementById('group-custom-url');
  const link = document.getElementById('group-custom-open');
  const target = server.value;
  const valid = /^[a-z0-9_-]{1,100}$/i.test(slug);
  const path = '/client/store/custom' + (valid ? '/' + encodeURIComponent(slug) + (Number(target) > 0 ? '/' + target : '') : '');
  url.value = valid ? new URL(path, location.origin).href : '';
  link.href = path;
  link.hidden = !valid;
  previewGroup();
}

groupModal.addEventListener('input', event => {
  const input = event.target;
  if (input.id === 'group_allow_custom_specs') toggleGroupCustomSpecs(input.checked);
  if (input.id === 'group_name') autoSlugifyGroup(input.value);
  if (input.id === 'group_slug') input.dataset.manualEdited = 'true';
  const ratio = input.closest('[data-build-ratio]');
  if (ratio) syncRatio(ratio);
  if (input.hasAttribute('data-build-interval')) {
    input.previousElementSibling.value = '';
    input.nextElementSibling.textContent = '';
  }
  if (input.closest('#group-panel-delivery')) deliveryStatus.textContent = '';
  if (input.closest('.build-section')) previewGroup();
  if (['group_name', 'group_slug', 'group_module', 'group_server_id'].includes(event.target.id)) {
    refreshGroupCustomFields();
  }
});

const deliveryStatus = document.getElementById('group-delivery-status');
document.getElementById('group-check-delivery').addEventListener('click', async event => {
  const button = event.currentTarget;
  const body = new FormData(buildForm);
  body.set('validate_delivery', '1');
  button.disabled = true;
  deliveryStatus.textContent = 'در حال بررسی تنظیمات تحویل…';
  try {
    const response = await fetch(buildForm.dataset.preview, {method: 'POST', body, headers: {Accept: 'application/json'}});
    const result = await response.json();
    deliveryStatus.textContent = result.success ? 'تنظیمات تحویل تأیید شد.' : result.message;
  } catch {
    deliveryStatus.textContent = 'پاسخ معتبری دریافت نشد.';
  } finally {
    button.disabled = false;
  }
});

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
  delete document.getElementById('prod_slug').dataset.manualEdited;
  document.getElementById('prod_group_id').required = true;
  const selectedGroup = document.getElementById('product-group-filter').value;
  if (/^[1-9]\d*$/.test(selectedGroup)) {
    document.getElementById('prod_group_id').value = selectedGroup;
  }
  document.getElementById('prod_id').value = '';
  document.getElementById('prod_copy_source_id').value = '';
  document.getElementById('prod_is_free').checked = false;
  toggleProductFreeSwitch(false);

  document.getElementById('radio_template').checked = true;
  switchPricingType('template');
  document.getElementById('prod_pricing_template_id').value = '';
  document.getElementById('prod-template-preview-box').classList.add('hidden');

  updateAllManualTomanLabels();
  document.getElementById('product-modal-title').innerText = 'تعریف محصول و پلن جدید';
  document.getElementById('product-submit-btn').innerText = 'ذخیره پلن';

  const moduleSelect = document.getElementById('prod_module');
  moduleSelect.value = productDefaultModule;
  if (!moduleSelect.value) moduleSelect.value = 'manual';
  onModuleChange(moduleSelect.value);

  document.getElementById('modal-product').classList.remove('hidden');
}

function closeProductModal() {
  document.getElementById('modal-product').classList.add('hidden');
  document.getElementById('module-configs-container').open = false;
  document.querySelector('#modal-product > div').scrollTop = 0;
}

const productCopyPicker = document.getElementById('product-copy-picker');
const productCopyForm = document.getElementById('product-copy-form');
let productCopyRequest;

function openProductCopyPicker(sourceId) {
  productCopyRequest?.abort();
  productCopyForm.reset();
  document.getElementById('product-copy-error').hidden = true;
  const source = document.getElementById('product-copy-source');
  source.value = sourceId ?? '';
  productCopyPicker.showModal();
  if (sourceId) productCopyForm.requestSubmit();
}

productCopyPicker.addEventListener('close', () => {
  if (!productCopyPicker.open) productCopyRequest?.abort();
});

productCopyForm.addEventListener('submit', async event => {
  event.preventDefault();
  productCopyRequest?.abort();
  const request = new AbortController();
  productCopyRequest = request;
  const button = productCopyForm.querySelector('button[type="submit"]');
  const source = document.getElementById('product-copy-source');
  const errorBox = document.getElementById('product-copy-error');
  const url = new URL(productCopyForm.action);
  url.searchParams.set('source', source.value);
  source.disabled = button.disabled = true;
  errorBox.hidden = true;
  try {
    const response = await fetch(url, {headers: {Accept: 'application/json'}, signal: request.signal});
    const result = await response.json();
    if (!response.ok || !result.product) throw new Error(result.message || 'بارگذاری محصول مبنا انجام نشد.');
    if (request.signal.aborted || !productCopyPicker.open) return;
    populateProductForm(result.product, result.slug);
    productCopyPicker.close();
    const name = document.getElementById('prod_name');
    name.focus();
    name.select();
  } catch (error) {
    if (request.signal.aborted || !productCopyPicker.open) return;
    errorBox.textContent = error instanceof SyntaxError ? 'پاسخ بارگذاری معتبر نبود. وضعیت ورود خود را بررسی کنید.' : error.message;
    errorBox.hidden = false;
  } finally {
    if (productCopyRequest === request) {
      productCopyRequest = null;
      source.disabled = button.disabled = false;
    }
  }
});

function editProduct(product) {
  populateProductForm(product);
}

function populateProductForm(p, copySlug = '') {
  const isCopy = Boolean(copySlug);
  document.getElementById('product-form').reset();
  document.getElementById('prod_id').value = isCopy ? '' : p.id;
  document.getElementById('prod_copy_source_id').value = isCopy ? p.id : '';
  document.getElementById('prod_name').value = p.name;
  const slugInput = document.getElementById('prod_slug');
  slugInput.value = copySlug || p.slug;
  slugInput.dataset.manualEdited = 'true';
  const group = document.getElementById('prod_group_id');
  group.value = p.group_id || '';
  group.required = !isCopy || Boolean(p.group_id);
  document.getElementById('prod_module').value = p.module || productDefaultModule;
  document.getElementById('prod_server_id').value = p.server_id || '';

  // سخت‌افزار
  document.getElementById('prod_cpu').value = p.default_cpu || 2;
  document.getElementById('prod_ram').value = p.default_ram_gb || 4;
  document.getElementById('prod_disk').value = p.default_disk_gb || 40;
  document.getElementById('prod_ips').value = p.default_ips || 1;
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
    document.getElementById('prod_price_monthly').value = isCopy
      ? (p.price_monthly_irr ?? 0)
      : (p.price_monthly_irr || p.base_price_irr || 0);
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
  onModuleChange(p.module || productDefaultModule);
  try {
    const mcfg = typeof p.module_config === 'string' ? JSON.parse(p.module_config) : (p.module_config || {});
    document.getElementById('module-config-' + p.module)?.dispatchEvent(new CustomEvent('module-config', { detail: mcfg }));
  } catch(e) {
    console.warn('Error parsing module config', e);
  }

  document.getElementById('product-modal-title').innerText = isCopy ? 'محصول جدید (کپی)' : 'ویرایش پلن: ' + p.name;
  document.getElementById('product-submit-btn').innerText = isCopy ? 'ثبت محصول جدید' : 'بروزرسانی پلن';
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
  const server = document.getElementById('prod_server_id');
  const target = server.value ? server.selectedOptions[0] : [...server.options].find(option =>
    option.dataset.active === '1' && option.dataset.module === document.getElementById('prod_module').value);
  const diskType = target?.dataset.disk;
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
  const server = document.getElementById('prod_server_id');
  server.required = mod === 'manual';
  document.getElementById('module-configs-container').hidden = mod === 'manual';
  for (const option of server.options) {
    option.hidden = option.disabled = Boolean(option.value) && option.dataset.module !== mod;
  }
  if (server.selectedOptions[0]?.disabled) server.value = '';
  updateLivePricePreview();
  document.querySelectorAll('[data-module-config]').forEach(panel => {
    panel.disabled = panel.hidden = panel.dataset.moduleConfig !== mod;
  });
  const target = document.getElementById('module-config-' + mod);
  if (target) {
    target.style.display = 'block';
  }
}

for (const rows of document.querySelectorAll('[data-reorder-list]')) {
  const form = document.getElementById(rows.dataset.reorderList);
  if (!form) continue;
  const dropInput = form.querySelector('[data-reorder-drop]');
  let draggedRow;
  let markedRow;

  function clearDropMark() {
    if (markedRow) markedRow.style.boxShadow = '';
    markedRow = null;
  }

  function dropSide(event, row) {
    const bounds = row.getBoundingClientRect();
    return event.clientY < bounds.top + bounds.height / 2 ? 'top' : 'bottom';
  }

  rows.addEventListener('dragstart', event => {
    const grip = event.target.closest('[data-reorder-grip]');
    if (!grip) return;
    draggedRow = grip.closest('[data-reorder-id]');
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', draggedRow.dataset.reorderId);
    draggedRow.style.opacity = '0.55';
  });

  rows.addEventListener('dragover', event => {
    const target = event.target.closest('[data-reorder-id]');
    if (!draggedRow || !target || target === draggedRow) {
      clearDropMark();
      return;
    }
    event.preventDefault();
    event.dataTransfer.dropEffect = 'move';
    if (markedRow !== target) clearDropMark();
    markedRow = target;
    const offset = dropSide(event, target) === 'top' ? '0 2px' : '0 -2px';
    target.style.boxShadow = `inset ${offset} var(--accent-vivid)`;
  });

  rows.addEventListener('dragleave', event => {
    if (!rows.contains(event.relatedTarget)) clearDropMark();
  });

  rows.addEventListener('drop', event => {
    const target = event.target.closest('[data-reorder-id]');
    if (!draggedRow || !target || target === draggedRow) return;
    event.preventDefault();
    const side = dropSide(event, target);
    const position = side === 'top' ? 'before' : 'after';
    dropInput.disabled = false;
    dropInput.value = `${draggedRow.dataset.reorderId}:${target.dataset.reorderId}:${position}`;
    form.requestSubmit();
    dropInput.disabled = true;
  });

  rows.addEventListener('dragend', () => {
    if (draggedRow) draggedRow.style.opacity = '';
    draggedRow = null;
    clearDropMark();
  });
}
