const productDefaultModule = document.getElementById('product-form').dataset.defaultModule;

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
  groupModal.scrollTop = 0;
  document.getElementById('group_id').value = '';
  document.getElementById('group_name').value = '';
  document.getElementById('group_slug').value = '';
  document.getElementById('group_headline').value = '';
  document.getElementById('group_allow_custom_specs').checked = false;
  toggleGroupCustomSpecs(false);
  document.getElementById('group_custom_pricing_template_id').value = '';
  document.getElementById('group_module').value = productDefaultModule;
  document.getElementById('group_server_id').value = '';
  document.getElementById('group_custom_preset_id').value = '';
  document.getElementById('group_custom_cancel_policy').value = '';
  loadGroupCustomSettings({});
  refreshGroupCustomFields();
  document.getElementById('group_sort_order').value = '0';
  document.getElementById('group_is_active').checked = true;
  document.getElementById('group-modal-title').innerText = 'ایجاد گروه محصول جدید';
  document.getElementById('modal-group').classList.remove('hidden');
}

function closeGroupModal() {
  document.getElementById('modal-group').classList.add('hidden');
}

function editGroup(g) {
  groupModal.scrollTop = 0;
  document.getElementById('group_id').value = g.id || '';
  document.getElementById('group_name').value = g.name || '';
  document.getElementById('group_slug').value = g.slug || '';
  document.getElementById('group_headline').value = g.headline || '';

  const allowCustom = !!parseInt(g.allow_custom_specs);
  document.getElementById('group_allow_custom_specs').checked = allowCustom;
  toggleGroupCustomSpecs(allowCustom);

  document.getElementById('group_custom_pricing_template_id').value = g.custom_pricing_template_id || '';
  document.getElementById('group_module').value = g.module || productDefaultModule;
  refreshGroupCustomFields();
  document.getElementById('group_server_id').value = g.server_id || '';
  document.getElementById('group_custom_preset_id').value = g.custom_preset_id || '';
  document.getElementById('group_custom_cancel_policy').value = g.custom_cancel_policy || '';
  loadGroupCustomSettings(typeof g.custom_settings === 'string' ? JSON.parse(g.custom_settings) : (g.custom_settings || {}), g.module);
  refreshGroupCustomFields();
  if (allowCustom && g.module === 'pterodactyl') document.getElementById('group-custom-module-settings').open = true;
  document.getElementById('group_sort_order').value = g.sort_order || 0;
  document.getElementById('group_is_active').checked = !!parseInt(g.is_active);

  document.getElementById('group-modal-title').innerText = 'ویرایش گروه: ' + g.name;
  document.getElementById('modal-group').classList.remove('hidden');
}

function toggleGroupCustomSpecs(allowed) {
  const box = document.getElementById('group-custom-template-box');
  if (box) {
    box.style.display = allowed ? 'block' : 'none';
    box.disabled = !allowed;
  }
  refreshGroupCustomFields();
  if (allowed && document.getElementById('group_module').value === 'pterodactyl') {
    document.getElementById('group-custom-module-settings').open = true;
  }
}

const groupModal = document.getElementById('modal-group');
const groupCustomSettings = groupModal.querySelectorAll('[data-custom-setting]');

function loadGroupCustomSettings(settings, selectedModule) {
  resetGamePanel();
  groupModal.querySelectorAll('details').forEach(details => { details.open = false; });
  groupCustomSettings.forEach(input => {
    const module = input.closest('[data-group-custom-module]')?.dataset.groupCustomModule;
    const values = module && module !== selectedModule ? {} : settings;
    input.value = input.dataset.customSetting.split('.').reduce((object, key) => object?.[key], values) ?? '';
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
    const legacy = input.previousElementSibling.value;
    input.min = input.step = 1;
    input.max = 65535;
    input.placeholder = unit * (legacy || 1);
    const unitLabel = input.dataset.buildInterval === 'cpu' ? 'هسته' : 'گیگابایت';
    const values = disk ? disks.map(type => {
      const base = type === 'ssd' ? input.dataset.ssd : input.dataset.unit;
      return type.toUpperCase() + ' ' + formatBuildNumber(input.value || base * (legacy || 1));
    }) : [formatBuildNumber(input.value || input.placeholder)];
    input.nextElementSibling.textContent = values.join('، ') + ' ' + unitLabel;
  });
}

const buildForm = groupModal.querySelector('form');
const buildPreview = document.getElementById('group-build-preview');
const baseSummary = document.getElementById('group-base-summary');
let buildTimer;
let buildRequest;

function previewGroup() {
  clearTimeout(buildTimer);
  buildRequest?.abort();
  if (document.getElementById('group-custom-template-box').disabled) return;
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
      if (result.name) {
        baseSummary.textContent = 'نمونه بر اساس پلن «' + result.name + '» است.';
      } else if (result.standalone) {
        baseSummary.textContent = 'سفارش مستقیماً از تنظیمات گروه ساخته می‌شود. گزینه‌های تحویل از ماژول سرور مقصد می‌آیند.';
      } else {
        baseSummary.textContent = 'این ماژول برای تحویل به یک پلن پایهٔ سازگار نیاز دارد.';
      }
      const examples = Object.entries(result.examples);
      const lines = examples.map(([type, {initial}]) =>
        type.toUpperCase() + ' · ' + formatBuildNumber(initial.cpu) + ' هسته، ' +
        formatBuildNumber(initial.ram_gb) + ' گیگابایت رم و ' + formatBuildNumber(initial.disk_gb) + ' گیگابایت دیسک'
      );
      const title = result.name || result.standalone ? 'منابع پیشنهادی فرم سفارش' : 'نمونهٔ منابع پس از اتصال پلن پایه';
      buildPreview.textContent = [title, ...lines].join('\n');
      updateIntervals(Object.keys(result.examples));
      const limits = examples[0]?.[1].limits ?? {};
      for (const [key, range] of Object.entries(limits)) {
        for (const edge of ['min', 'max', 'default']) {
          const input = buildForm.elements.namedItem('bounds[' + key + '][' + edge + ']');
          input.placeholder = edge === 'default' ? examples[0][1].initial[key] : range[edge];
        }
      }
      groupModal.querySelectorAll('[data-group-custom-module]:not([hidden]) [data-custom-setting]').forEach(input => {
        const key = input.dataset.customSetting.split('.')[1];
        let value = result.defaults[key];
        if (input.tagName === 'SELECT' && value != null) {
          const code = typeof value === 'boolean' ? String(Number(value)) : String(value);
          value = [...input.options].find(option => option.value === code)?.textContent;
        }
        const caption = input.closest('label').querySelector('[data-inherited]');
        caption.textContent = value == null || value === '' ? 'مقدار پایه تعیین نشده' : (result.standalone ? 'پیش‌فرض ماژول · ' : 'مقدار پلن · ') + value;
      });
    } catch (error) {
      if (signal.aborted) return;
      buildPreview.dataset.error = 'true';
      buildPreview.textContent = error instanceof SyntaxError || error instanceof TypeError
        ? 'دریافت پیش‌نمایش انجام نشد. اتصال و وضعیت ورود را بررسی کنید.' : error.message;
    }
  }, 250);
}

function refreshGroupCustomFields() {
  const group = document.getElementById('group_id').value;
  const module = document.getElementById('group_module').value;
  const server = document.getElementById('group_server_id');
  const preset = document.getElementById('group_custom_preset_id');
  for (const option of server.options) {
    option.hidden = option.disabled = !!option.value && option.dataset.module !== module;
  }
  if (server.selectedOptions[0]?.disabled) server.value = '';
  for (const option of preset.options) {
    const target = option.dataset.server === '0' ? server.value : option.dataset.server;
    option.hidden = option.disabled = !!option.value && (
      option.dataset.module !== module || option.dataset.group !== group || (server.value && target !== server.value)
    );
  }
  if (preset.selectedOptions[0]?.disabled) preset.value = '';
  let hasModuleFields = false;
  groupModal.querySelectorAll('[data-group-custom-module]').forEach(panel => {
    const enabled = panel.dataset.groupCustomModule === module;
    hasModuleFields ||= enabled;
    panel.style.display = enabled ? '' : 'none';
    panel.hidden = !enabled;
    panel.querySelectorAll('[data-custom-setting]').forEach(input => { input.disabled = !enabled; });
  });
  document.getElementById('group-custom-module-settings').hidden = !hasModuleFields;
  const slug = document.getElementById('group_slug').value.trim();
  const url = document.getElementById('group-custom-url');
  const link = document.getElementById('group-custom-open');
  const target = server.value || preset.selectedOptions[0]?.dataset.server;
  const valid = /^[a-z0-9_-]{1,100}$/i.test(slug);
  const path = '/client/store/custom' + (valid ? '/' + encodeURIComponent(slug) + (Number(target) > 0 ? '/' + target : '') : '');
  url.value = valid ? new URL(path, location.origin).href : '';
  link.href = path;
  link.hidden = !valid;
  previewGroup();
}

groupModal.addEventListener('input', event => {
  const input = event.target;
  const ratio = input.closest('[data-build-ratio]');
  if (ratio) syncRatio(ratio);
  if (input.hasAttribute('data-build-interval')) {
    input.previousElementSibling.value = '';
    input.nextElementSibling.textContent = '';
  }
  if (['group_module', 'group_server_id', 'group_custom_preset_id'].includes(input.id)) {
    resetGamePanel();
    baseSummary.textContent = '';
    groupModal.querySelectorAll('[data-inherited]').forEach(label => { label.textContent = ''; });
  }
  if (input.closest('.build-section')) previewGroup();
  if (['group_name', 'group_slug', 'group_module', 'group_server_id', 'group_custom_preset_id'].includes(event.target.id)) {
    refreshGroupCustomFields();
    if (document.getElementById('group_module').value === 'pterodactyl') {
      document.getElementById('group-custom-module-settings').open = true;
    }
  }
});

const gamePanel = groupModal.querySelector('[data-game-panel]');
let gameRequest;
function resetGamePanel() {
  gameRequest?.abort();
  gamePanel?.querySelectorAll('[data-game-status], [data-game-variables], [data-game-choices]').forEach(el => el.replaceChildren());
}

if (gamePanel) {
  const field = key => buildForm.elements.namedItem('module_overrides[pterodactyl][' + key + ']');
  const status = gamePanel.querySelector('[data-game-status]');
  const choices = gamePanel.querySelector('[data-game-choices]');
  const variables = gamePanel.querySelector('[data-game-variables]');
  const request = async (url, options = {}) => {
    gameRequest?.abort();
    gameRequest = new AbortController();
    const {signal} = gameRequest;
    const response = await fetch(url, {...options, signal, headers: {Accept: 'application/json'}});
    const data = await response.json();
    signal.throwIfAborted();
    if (!response.ok || !data.success) throw new Error(data.message || 'ارتباط با پنل ناموفق بود.');
    return data;
  };
  const report = error => {
    if (error.name !== 'AbortError') status.textContent = error instanceof SyntaxError || error instanceof TypeError
      ? 'پاسخ معتبری از پنل دریافت نشد.' : error.message;
  };
  function picker(title, items, selected, change) {
    const label = document.createElement('label');
    label.textContent = title;
    const select = document.createElement('select');
    select.className = 'panel-field w-full';
    select.add(new Option('انتخاب کنید', ''));
    for (const [value, name] of items) select.add(new Option(name, value));
    select.value = String(selected || '');
    select.onchange = () => {
      if (select.value) change(select.value);
      previewGroup();
    };
    label.append(select);
    choices.append(label);
    return label;
  }
  async function loadVariables(server, nest, egg) {
    variables.replaceChildren();
    status.textContent = 'در حال خواندن متغیرهای Egg…';
    const params = new URLSearchParams({server_id: server, nest_id: nest, egg_id: egg});
    const data = await request(gamePanel.dataset.gamePanel + '?' + params);
    status.textContent = 'متغیرهای Egg را بررسی کنید. تغییرات در کادر متغیرها ذخیره می‌شوند.';
    renderPteroVariables(variables, field('default_variables'), data.variables);
  }
  function renderPanel(data) {
    const selected = id => field(id).value;
    const assign = (id, value) => { field(id).value = value ?? ''; };
    let eggs, images;
    function showEgg(nest, egg, changed) {
      images?.remove();
      if (changed) {
        assign('egg_id', egg.id);
        assign('startup', egg.startup);
        assign('docker_image', egg.docker_image || egg.docker_images?.[0]);
      }
      const list = egg.docker_images || [];
      if (list.length) images = picker('ایمیج‌های Egg', list.map(v => [v, v]), selected('docker_image'), v => assign('docker_image', v));
      loadVariables(data.server_id, nest.id, egg.id).catch(report);
    }
    function showNest(nest, changed) {
      eggs?.remove();
      images?.remove();
      if (changed) {
        gameRequest?.abort();
        variables.replaceChildren();
        assign('nest_id', nest.id);
        for (const key of ['egg_id', 'docker_image', 'startup']) assign(key, '');
        status.textContent = 'Egg را انتخاب و متغیرهای قبلی را بازبینی کنید.';
      }
      const byId = id => nest.eggs.find(egg => String(egg.id) === id);
      eggs = picker('Egg', nest.eggs.map(e => [e.id, e.name]), selected('egg_id'), id => showEgg(nest, byId(id), true));
      const egg = byId(selected('egg_id'));
      if (egg) showEgg(nest, egg, false);
    }
    const byId = id => data.nests.find(n => String(n.id) === id);
    picker('موقعیت', data.locations.map(l => [l.id, l.short + ' · ' + l.id]), selected('location_id'), id => assign('location_id', id));
    picker('Nest', data.nests.map(n => [n.id, n.name]), selected('nest_id'), id => showNest(byId(id), true));
    status.textContent = 'پنل ' + data.server_name + ' · ' + data.nests.length + ' مجموعه و ' + data.locations.length + ' موقعیت';
    const nest = byId(selected('nest_id'));
    if (nest) showNest(nest, false);
  }
  gamePanel.querySelector('[data-game-load]').onclick = async () => {
    resetGamePanel();
    status.textContent = 'در حال دریافت از پنل…';
    try {
      const preview = await request(buildForm.dataset.preview, {method: 'POST', body: new FormData(buildForm)});
      if (!preview.server_id) throw new Error('سرور مقصد فعال انتخاب کنید.');
      renderPanel(await request(gamePanel.dataset.gamePanel + '?server_id=' + preview.server_id));
    } catch (error) { report(error); }
  };
  gamePanel.querySelector('[data-game-check]').onclick = async () => {
    const body = new FormData(buildForm);
    body.set('validate_delivery', '1');
    status.textContent = 'در حال بررسی تنظیمات…';
    try {
      await request(buildForm.dataset.preview, {method: 'POST', body});
      status.textContent = 'تنظیمات Egg و موقعیت تأیید شد. ظرفیت نود و پورت هنگام ساخت بررسی می‌شود.';
    } catch (error) { report(error); }
  };
  groupModal.addEventListener('input', ({target}) => {
    if (target.closest('[data-group-custom-module="pterodactyl"]') && target.hasAttribute('data-custom-setting')) {
      gameRequest?.abort();
      status.textContent = '';
      if (target === field('default_variables') && !variables.contains(document.activeElement)) variables.replaceChildren();
      if (['nest_id', 'egg_id', 'location_id', 'docker_image'].some(key => target === field(key))) resetGamePanel();
    }
  });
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

  document.getElementById('prod_module').value = productDefaultModule;
  onModuleChange(productDefaultModule);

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
  document.getElementById('prod_module').value = p.module || productDefaultModule;
  document.getElementById('prod_server_id').value = p.server_id || '';

  // سخت‌افزار
  document.getElementById('prod_cpu').value = p.default_cpu || 2;
  document.getElementById('prod_ram').value = p.default_ram_gb || 4;
  document.getElementById('prod_disk').value = p.default_disk_gb || 40;
  document.getElementById('prod_ips').value = p.default_ips || 1;
  document.getElementById('prod_sort_order').value = p.sort_order || 0;
  document.getElementById('prod_is_active').checked = !!parseInt(p.is_active);
  document.getElementById('prod_cancel_policy').value = p.cancel_policy || 'admin';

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
  onModuleChange(p.module || productDefaultModule);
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
