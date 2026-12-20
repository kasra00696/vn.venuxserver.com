<?php
/**
 * Pterodactyl Module Configuration Form (WHMCS Style)
 * این فرم به صورت ماژولار توسط PterodactylModule لود می‌شود.
 */
?>
<div id="<?= $prefix ?>module-config-<?= htmlspecialchars($moduleSlug) ?>" class="module-config-box p-5 rounded-3xl bg-purple-950/20 border-2 border-purple-500/30 space-y-4" role="group">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-purple-500/20 gap-2">
    <div class="flex items-center gap-2">
      <div class="w-8 h-8 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center font-bold text-sm">
        🎮
      </div>
      <div>
        <h4 class="font-bold text-xs text-purple-300">تنظیمات ماژول پتروداکتیل (Pterodactyl Automation - WHMCS Engine)</h4>
        <span class="text-[10px] text-[var(--text-muted)]">پیکربندی هوشمند Nest، Egg، پورت‌های اشتراکی، رنج پورت، منابع و محدودیت‌ها</span>
      </div>
    </div>

    <!-- دکمه استعلام زنده -->
    <button type="button" id="<?= $prefix ?>btn-fetch-ptero-live" data-module-action="fetchLivePterodactylData" class="px-3.5 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-[11px] font-bold flex items-center gap-1.5 transition-all shadow-sm cursor-pointer shrink-0">
      <svg id="<?= $prefix ?>icon-ptero-sync" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
      <span id="<?= $prefix ?>text-ptero-sync">استعلام زنده Nests و Eggs از سرور</span>
    </button>
  </div>

  <!-- پیام وضعیت استعلام زنده -->
  <div id="<?= $prefix ?>ptero-live-status-box" class="p-2.5 rounded-xl text-[11px] hidden"></div>

  <!-- ۱. Nest & Egg Selection -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div class="space-y-1">
      <div class="flex items-center justify-between">
        <label class="font-bold text-[var(--text-primary)] text-[11px]">مجموعه بازی (Nest):</label>
        <button type="button" data-module-action="toggleManualPteroIds" class="text-[10px] text-purple-400 hover:underline cursor-pointer">سوئیچ ورود دستی/لیست</button>
      </div>
      <select name="ptero_nest_select" id="<?= $prefix ?>ptero_nest_select" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-purple-500/30 text-[var(--text-primary)] text-xs" data-module-action="onNestSelected">
        <option value="1">Minecraft (شناسه ۱)</option>
        <option value="2">Source Engine (شناسه ۲)</option>
        <option value="3">Voice Servers (شناسه ۳)</option>
        <option value="4">Rust (شناسه ۴)</option>
        <option value="custom">-- ورود دستی شناسه --</option>
      </select>
      <input type="number" name="ptero_nest_id" id="<?= $prefix ?>ptero_nest_id" value="<?= $custom ? '' : '1' ?>" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-purple-500/30 text-[var(--text-primary)] text-xs font-mono hidden" placeholder="Nest ID عددی">
    </div>

    <div class="space-y-1">
      <label class="font-bold text-[var(--text-primary)] text-[11px]">کانفیگ بازی / اگ (Egg):</label>
      <select name="ptero_egg_select" id="<?= $prefix ?>ptero_egg_select" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-purple-500/30 text-[var(--text-primary)] text-xs" data-module-action="onEggSelected">
        <option value="2" data-docker="ghcr.io/pterodactyl/yolks:java_21" data-startup="java -Xms128M -jar {{SERVER_JARFILE}}">Paper Minecraft (شناسه ۲)</option>
        <option value="1" data-docker="ghcr.io/pterodactyl/yolks:java_17" data-startup="java -Xms128M -jar {{SERVER_JARFILE}}">BungeeCord (شناسه ۱)</option>
        <option value="custom">-- ورود دستی شناسه --</option>
      </select>
      <input type="number" name="ptero_egg_id" id="<?= $prefix ?>ptero_egg_id" value="<?= $custom ? '' : '2' ?>" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-purple-500/30 text-[var(--text-primary)] text-xs font-mono hidden" placeholder="Egg ID عددی">
    </div>
  </div>

  <!-- ۲. ایمیج داکر و استارتاپ کامند -->
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div class="space-y-1">
      <label class="font-bold text-[var(--text-primary)] text-[11px]">ایمیج داکر (Docker Image):</label>
      <input type="text" name="ptero_docker_image" id="<?= $prefix ?>ptero_docker_image" list="<?= $prefix ?>ptero_docker_images" value="<?= $custom ? '' : 'ghcr.io/pterodactyl/yolks:java_21' ?>" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="ghcr.io/pterodactyl/yolks:java_21">
      <datalist id="<?= $prefix ?>ptero_docker_images"></datalist>
    </div>

    <div class="space-y-1">
      <label class="font-bold text-[var(--text-primary)] text-[11px]">دستور راه‌اندازی (Startup Command):</label>
      <input type="text" name="ptero_startup" id="<?= $prefix ?>ptero_startup" value="<?= $custom ? '' : 'java -Xms128M -XX:MaxRAMPercentage=95.0 -jar {{SERVER_JARFILE}}' ?>" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="java -Xms128M -jar {{SERVER_JARFILE}}">
    </div>
  </div>

  <!-- ۳. محدودیت‌های منابع اختصاصی پتروداکتیل -->
  <div class="p-3.5 rounded-2xl bg-[var(--bg-card)] border border-[var(--border-subtle)] space-y-3">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold text-amber-400">سقف منابع در پتروداکتیل (Resource Limits):</span>
    <?php if (!$custom): ?>
      <button type="button" data-module-action="syncPteroResourcesFromPlan" class="text-[10px] text-sky-400 hover:underline flex items-center gap-1 cursor-pointer">
        <span>همگام‌سازی خودکار با فیلدهای سخت‌افزار پلن</span>
        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
      </button>
    <?php endif; ?>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
    <?php if (!$custom): ?>
      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">(%) CPU Limit:</label>
        <input type="number" name="ptero_cpu_limit" id="<?= $prefix ?>ptero_cpu_limit" value="200" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="200">
        <span class="text-[9px] text-[var(--text-muted)] block">۲۰۰ = ۲ هسته (۰=نامحدود)</span>
      </div>
    <?php endif; ?>

    <?php if (!$custom): ?>
      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">Memory (MB):</label>
        <input type="number" name="ptero_memory_mb" id="<?= $prefix ?>ptero_memory_mb" value="4096" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="4096">
        <span class="text-[9px] text-[var(--text-muted)] block">حافظه رم بر حسب MB</span>
      </div>
    <?php endif; ?>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">Swap (MB):</label>
        <input type="number" name="ptero_swap_mb" id="<?= $prefix ?>ptero_swap_mb" value="0" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="0">
        <span class="text-[9px] text-[var(--text-muted)] block">۰ برای غیرفعال</span>
      </div>

    <?php if (!$custom): ?>
      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">Disk Space (MB):</label>
        <input type="number" name="ptero_disk_mb" id="<?= $prefix ?>ptero_disk_mb" value="40960" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="40960">
        <span class="text-[9px] text-[var(--text-muted)] block">فضای هارد بر حسب MB</span>
      </div>
    <?php endif; ?>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">Block IO Weight:</label>
        <input type="number" name="ptero_io_weight" id="<?= $prefix ?>ptero_io_weight" value="500" min="10" max="1000" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="500">
        <span class="text-[9px] text-[var(--text-muted)] block">بین ۱۰ الی ۱۰۰۰</span>
      </div>
    </div>
  </div>

  <!-- ۴. شبکه، تخصیص پورت‌ها و آی‌پی اشتراکی/اختصاصی (هم رندوم هم رنج) -->
  <div class="p-3.5 rounded-2xl bg-[var(--bg-card)] border border-[var(--border-subtle)] space-y-3">
    <span class="text-xs font-bold text-cyan-400 block">شبکه، پورت‌ها و آی‌پی (Networking & Allocations):</span>

    <?php if ($custom): ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <label>نوع تخصیص در سفارش
        <select name="ptero_network_type" id="<?= $prefix ?>ptero_network_type" class="panel-field w-full">
          <option value="port">پورت</option>
          <option value="ip">یک آی‌پی اختصاصی</option>
        </select>
      </label>
      <label>سقف پورت قابل انتخاب مشتری
        <input type="number" name="ptero_max_customer_ports" id="<?= $prefix ?>ptero_max_customer_ports" min="0" max="100" value="0" required class="panel-field w-full">
        <small>صفر یعنی تعداد پورت ثابت است.</small>
      </label>
    </div>
    <?php endif; ?>
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">نوع آی‌پی (IP Allocation):</label>
        <select name="ptero_dedicated_ip" id="<?= $prefix ?>ptero_dedicated_ip" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
          <option value="0">آی‌پی اشتراکی (Shared IP - پیش‌فرض گیم)</option>
          <option value="1">آی‌پی اختصاصی (Dedicated IP)</option>
        </select>
      </div>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">تعداد پورت‌ها (Total Allocations):</label>
        <input type="number" name="ptero_allocations" id="<?= $prefix ?>ptero_allocations" min="1" max="100" value="2" required class="panel-field w-full">
      </div>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">انتخاب پورت (Port Selection):</label>
        <select name="ptero_port_range_mode" id="<?= $prefix ?>ptero_port_range_mode" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" data-module-action="togglePortRangeInput">
          <option value="random">پورت رندوم از استخر نود (Random)</option>
          <option value="range">محدوده پورت مشخص (Specific Range)</option>
        </select>
      </div>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">لوکیشن سرور (Location ID):</label>
        <select name="ptero_location_id" id="<?= $prefix ?>ptero_location_id" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
          <?php if ($custom): ?><option value="">موقعیت را از پنل انتخاب کنید</option><?php else: ?><option value="1">لوکیشن ۱ (پیش‌فرض)</option><?php endif; ?>
        </select>
      </div>
    </div>

    <!-- فیلد رنج پورت -->
    <div id="<?= $prefix ?>ptero-port-range-container" class="space-y-1 hidden">
      <label class="text-[11px] font-bold text-[var(--text-primary)] block">محدوده پورت مجاز (Ports Ranges):</label>
      <input type="text" name="ptero_port_ranges" id="<?= $prefix ?>ptero_port_ranges" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="مثال: 25565-25600 یا 25565,25570,25580">
      <span class="text-[9px] text-[var(--text-muted)]">پورت‌ها را با خط تیره (بازه) یا کاما جدا کنید.</span>
    </div>
  </div>

  <!-- ۵. دیتابیس، بکاپ، OOM Killer و متغیرهای محیطی -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
    <div class="space-y-1">
      <label class="text-[11px] font-bold text-[var(--text-primary)] block">سقف دیتابیس (Databases):</label>
      <input type="number" name="ptero_databases" id="<?= $prefix ?>ptero_databases" value="1" min="0" max="20" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono">
    </div>

    <div class="space-y-1">
      <label class="text-[11px] font-bold text-[var(--text-primary)] block">سقف بکاپ (Backups):</label>
      <input type="number" name="ptero_backups" id="<?= $prefix ?>ptero_backups" value="2" min="0" max="50" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono">
    </div>

    <div class="space-y-1">
      <label class="text-[11px] font-bold text-[var(--text-primary)] block">الگوی نام سرور (Server Name):</label>
      <input type="text" name="ptero_server_name_tpl" id="<?= $prefix ?>ptero_server_name_tpl" value="<?= $custom ? '{name}' : 'Venux Game #{id}' ?>" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" placeholder="Venux Game #{id}">
    </div>
  </div>

  <div class="space-y-1">
    <label class="text-[11px] font-bold text-[var(--text-primary)] block">متغیرهای پیش‌فرض محیطی (Default Variables):</label>
    <textarea name="ptero_default_variables" id="<?= $prefix ?>ptero_default_variables" rows="2" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono focus:outline-none" placeholder="NAME=value"></textarea>
    <div id="<?= $prefix ?>ptero-egg-variables" class="mt-2 space-y-2 text-xs" aria-live="polite"></div>
    <span class="text-[9px] text-[var(--text-muted)]">هر خط یک متغیر به صورت KEY=VALUE یا فرمت JSON</span>
  </div>

  <div class="pt-1 flex items-center">
    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-[var(--text-primary)]">
      <input type="checkbox" name="ptero_disable_oom_killer" id="<?= $prefix ?>ptero_disable_oom_killer" value="1" class="rounded accent-purple-500">
      <span>غیرفعال‌سازی کشنده حافظه (Disable OOM Killer)</span>
    </label>
  </div>
</div>

<script>
(() => {
  const prefix = <?= json_encode($prefix, JSON_HEX_TAG) ?>;
  const root = document.getElementById(prefix + 'module-config-' + <?= json_encode($moduleSlug, JSON_HEX_TAG) ?>);
  const field = id => root.querySelector('#' + prefix + id);
  const isCustom = Boolean(prefix);
  const server = document.getElementById(<?= json_encode($custom ? 'group_server_id' : 'prod_server_id', JSON_HEX_TAG) ?>);

const pteroModuleSlug = <?= json_encode($moduleSlug, JSON_HEX_TAG) ?>;
const pteroModuleEndpoint = <?= json_encode($moduleEndpoint, JSON_HEX_TAG) ?>;
let pteroNestsData = [];

function togglePortRangeInput(mode) {
  const box = field('ptero-port-range-container');
  if (box) {
    box.style.display = (mode === 'range') ? 'block' : 'none';
  }
}

function toggleManualPteroIds() {
  const nInput = field('ptero_nest_id');
  const eInput = field('ptero_egg_id');
  if (nInput && eInput) {
    const isHidden = nInput.classList.contains('hidden');
    if (isHidden) {
      nInput.classList.remove('hidden');
      eInput.classList.remove('hidden');
    } else {
      nInput.classList.add('hidden');
      eInput.classList.add('hidden');
    }
  }
}

function syncPteroResourcesFromPlan() {
  const cpu = parseInt(document.getElementById('prod_cpu')?.value || 2);
  const ram = parseInt(document.getElementById('prod_ram')?.value || 4);
  const disk = parseInt(document.getElementById('prod_disk')?.value || 40);

  field('ptero_cpu_limit').value = cpu * 100;
  field('ptero_memory_mb').value = ram * 1024;
  field('ptero_disk_mb').value = disk * 1024;

  const statusBox = field('ptero-live-status-box');
  if (statusBox) {
    statusBox.className = 'p-2.5 rounded-xl text-[11px] bg-amber-500/10 border border-amber-500/20 text-amber-300 block';
    statusBox.innerText = `✓ مقادیر پتروداکتیل با منابع پلن همگام شدند (${cpu * 100}% پردازنده، ${ram * 1024}MB رم، ${disk * 1024}MB دیسک).`;
  }
}

function onNestSelected(nestId) {
  const previousNest = field('ptero_nest_id').value;
  if (nestId === 'custom') { toggleManualPteroIds(); return; }
  field('ptero_nest_id').value = nestId;
  const eggSelect = field('ptero_egg_select');
  if (!eggSelect) return;

  if (pteroNestsData && pteroNestsData.length > 0) {
    const nestObj = pteroNestsData.find(n => String(n.id) === String(nestId));
    if (nestObj && nestObj.eggs && nestObj.eggs.length > 0) {
      eggSelect.innerHTML = '';
      nestObj.eggs.forEach(egg => {
        const opt = document.createElement('option');
        opt.value = egg.id;
        opt.innerText = `${egg.name} (شناسه ${egg.id})`;
        opt.setAttribute('data-docker', egg.docker_image || '');
        opt.setAttribute('data-startup', egg.startup || '');
        eggSelect.appendChild(opt);
      });
      const previousEgg = field('ptero_egg_id').value;
      if (previousNest === nestId && [...eggSelect.options].some(option => option.value === previousEgg)) {
        eggSelect.value = previousEgg;
        onEggSelected(eggSelect);
      } else {
        onEggSelected(eggSelect);
      }
      return;
    }
  }

  if (nestId === '1') {
    eggSelect.innerHTML = `
      <option value="2" data-docker="ghcr.io/pterodactyl/yolks:java_21" data-startup="java -Xms128M -jar {{SERVER_JARFILE}}">Paper (ماینکرفت ۲۱)</option>
      <option value="1" data-docker="ghcr.io/pterodactyl/yolks:java_17" data-startup="java -Xms128M -jar {{SERVER_JARFILE}}">BungeeCord</option>
      <option value="custom">-- ورود دستی شناسه --</option>
    `;
    onEggSelected(eggSelect);
  } else if (nestId === '2') {
    eggSelect.innerHTML = `
      <option value="5" data-docker="ghcr.io/pterodactyl/games:source" data-startup="./srcds_run -game csgo -console">CS:GO / Source</option>
      <option value="custom">-- ورود دستی شناسه --</option>
    `;
    onEggSelected(eggSelect);
  }
}

function onEggSelected(selectEl) {
  const eggId = selectEl.value;
  if (eggId === 'custom') { toggleManualPteroIds(); return; }
  const changed = field('ptero_egg_id').value !== eggId;
  field('ptero_egg_id').value = eggId;
  if (changed) field('ptero_default_variables').value = '';

  const egg = pteroNestsData.find(nest => String(nest.id) === field('ptero_nest_id').value)
    ?.eggs.find(item => String(item.id) === eggId);
  field('ptero_docker_images').replaceChildren(...(egg?.docker_images || []).map(image => new Option(image)));
  const opt = selectEl.options[selectEl.selectedIndex];
  if (opt) {
    const docker = opt.getAttribute('data-docker') || egg?.docker_images?.[0];
    const startup = opt.getAttribute('data-startup');
    if (changed) {
      field('ptero_docker_image').value = docker || '';
      field('ptero_startup').value = startup || '';
    }
  }
  loadPteroEggVariables();
}

function renderPteroVariables(panel, raw, variables) {
  const readOverrides = () => {
    const parsed = Object.create(null);
    if (raw.value.trim().startsWith('{')) return JSON.parse(raw.value);
    for (const line of raw.value.split(/\r?\n/)) {
      const separator = line.indexOf('=');
      if (separator > 0) parsed[line.slice(0, separator).trim()] = line.slice(separator + 1).trim();
    }
    return parsed;
  };
  for (const variable of variables) {
    const key = variable.env_variable;
    const label = document.createElement('label');
    label.className = 'block';
    label.textContent = (variable.name || key) + ' (' + key + ')';
    const input = document.createElement('input');
    input.type = 'text';
    input.dir = 'ltr';
    input.className = 'panel-field block w-full';
    input.placeholder = variable.default_value ?? '';
    input.value = readOverrides()[key] ?? '';
    const hint = document.createElement('small');
    const updateHint = () => {
      const rules = (variable.rules || '').split('|');
      const value = input.value.trim() || String(variable.default_value ?? '');
      const missing = rules.includes('required') && !value;
      const choices = rules.find(rule => rule.startsWith('in:'));
      const invalid = Boolean(value && ((choices && !choices.slice(3).split(',').includes(value))
        || (rules.includes('integer') && !/^[+-]?\d+$/.test(value))));
      input.setAttribute('aria-invalid', String(missing || invalid));
      hint.textContent = missing ? 'مقدار الزامی است.' : invalid ? 'مقدار با قواعد Egg سازگار نیست.' : (variable.rules || '');
    };
    input.addEventListener('input', updateHint);
    input.addEventListener('input', () => {
      const values = readOverrides();
      if (input.value.trim() === '') delete values[key];
      else values[key] = input.value.trim();
      raw.value = JSON.stringify(values);
      raw.dispatchEvent(new Event('input', {bubbles: true}));
    });
    updateHint();
    label.append(input, hint);
    panel.append(label);
  }
}

let eggVariablesRequest = 0;
async function loadPteroEggVariables() {
  const request = ++eggVariablesRequest;
  const panel = field('ptero-egg-variables');
  const serverId = server?.value;
  const nest = field('ptero_nest_id').value;
  const egg = field('ptero_egg_id').value;
  panel.replaceChildren();
  if (!serverId || !nest || !egg) return;
  panel.textContent = 'در حال دریافت متغیرهای Egg…';
  const query = new URLSearchParams({server_id: serverId, nest_id: nest, egg_id: egg});
  const slug = '<?= !empty($adminSlug) ? $adminSlug : (defined("ADMIN_SLUG") ? ADMIN_SLUG : "vx-manage-x79") ?>';
  try {
    const response = await fetch('/' + slug + '/modules/' + pteroModuleSlug + '/' + pteroModuleEndpoint + '?' + query);
    const data = await response.json();
    if (request !== eggVariablesRequest) return;
    if (!data.success) throw new Error(data.message || 'خواندن متغیرهای Egg ناموفق بود.');
    panel.replaceChildren();
    const raw = field('ptero_default_variables');
    renderPteroVariables(panel, raw, data.variables);
  } catch (error) {
    if (request === eggVariablesRequest) panel.textContent = error.message;
  }
}

if (isCustom) server?.addEventListener('change', loadPteroEggVariables);
field('ptero_egg_id')?.addEventListener('change', loadPteroEggVariables);
field('ptero_nest_id')?.addEventListener('change', loadPteroEggVariables);

let liveLookup;

function fetchLivePterodactylData() {
  const serverId = server?.value || '';
  const btn = field('btn-fetch-ptero-live');
  const txt = field('text-ptero-sync');
  const icon = field('icon-ptero-sync');
  const statusBox = field('ptero-live-status-box');

  if (isCustom && !serverId) {
    statusBox.classList.remove('hidden');
    statusBox.textContent = 'ابتدا سرور مقصد را انتخاب کنید.';
    return;
  }
  liveLookup?.abort();
  const request = new AbortController();
  liveLookup = request;

  if (btn) btn.disabled = true;
  if (txt) txt.innerText = 'در حال استعلام از سرور پتروداکتیل...';
  if (icon) icon.classList.add('animate-spin');

  const adminSlug = '<?= !empty($adminSlug) ? $adminSlug : (defined("ADMIN_SLUG") ? ADMIN_SLUG : "vx-manage-x79") ?>';
  const url = `/${adminSlug}/modules/${pteroModuleSlug}/${pteroModuleEndpoint}?server_id=${serverId}`;

  fetch(url, {signal: request.signal, headers: { 'Accept': 'application/json' } })
    .then(r => r.json())
    .then(res => {
      if (request.signal.aborted || serverId !== (server?.value || '') || root.closest('fieldset')?.disabled) return;
      if (!res.success) {
        if (statusBox) {
          statusBox.className = 'p-2.5 rounded-xl text-[11px] bg-rose-500/10 border border-rose-500/20 text-rose-300 block';
          statusBox.textContent = `⚠️ ${res.message || 'خطا در ارتباط با سرور پتروداکتیل'}. (می‌توانید شناسه‌ها را دستی وارد کنید)`;
        }
        return;
      }

      pteroNestsData = res.nests || [];

      const nestSelect = field('ptero_nest_select');
      if (nestSelect && pteroNestsData.length > 0) {
        const currentNest = field('ptero_nest_id').value;
        nestSelect.replaceChildren(new Option('Nest را انتخاب کنید', ''));
        pteroNestsData.forEach(nest => {
          const opt = document.createElement('option');
          opt.value = nest.id;
          opt.innerText = `${nest.name} (شناسه ${nest.id} - ${nest.eggs?.length || 0} اگ)`;
          nestSelect.appendChild(opt);
        });
        const customOpt = document.createElement('option');
        customOpt.value = 'custom';
        customOpt.innerText = '-- ورود دستی شناسه --';
        nestSelect.appendChild(customOpt);

        if ([...nestSelect.options].some(option => option.value === currentNest) && currentNest) {
          nestSelect.value = currentNest;
          onNestSelected(currentNest);
        }
      }

      const locSelect = field('ptero_location_id');
      if (locSelect && res.locations && res.locations.length > 0) {
        const currentLocation = locSelect.value;
        locSelect.replaceChildren(new Option('موقعیت را انتخاب کنید', ''));
        res.locations.forEach(loc => {
          const opt = document.createElement('option');
          opt.value = loc.id;
          opt.innerText = `${loc.long || loc.short} (ID: ${loc.id})`;
          locSelect.appendChild(opt);
        });
        locSelect.value = [...locSelect.options].some(option => option.value === currentLocation) ? currentLocation : '';
      }

      if (statusBox) {
        statusBox.className = 'p-2.5 rounded-xl text-[11px] bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 block';
        statusBox.textContent = `✓ استعلام زنده با موفقیت انجام شد: ${pteroNestsData.length} مجموعه بازی (Nest) و ${res.locations?.length || 0} لوکیشن از سرور ${res.server_name || ''} دریافت شد.`;
      }
    })
    .catch(err => {
      if (request.signal.aborted || serverId !== (server?.value || '') || root.closest('fieldset')?.disabled) return;
      if (statusBox) {
        statusBox.className = 'p-2.5 rounded-xl text-[11px] bg-rose-500/10 border border-rose-500/20 text-rose-300 block';
        statusBox.innerText = 'خطای شبکه در برقراری ارتباط با پتروداکتیل: ' + err.message;
      }
    })
    .finally(() => {
      if (liveLookup !== request) return;
      liveLookup = null;
      btn.disabled = false;
      txt.textContent = 'استعلام مجدد زنده';
      icon.classList.remove('animate-spin');
    });
}

if (!prefix && server) {
  const menus = [field('ptero_nest_select'), field('ptero_egg_select'), field('ptero_location_id')];
  const defaults = menus.map(menu => [...menu.options].map(option => option.cloneNode(true)));
  const button = field('btn-fetch-ptero-live');
  const text = field('text-ptero-sync');
  const initialText = text.textContent;

  function resetProductLookup() {
    liveLookup?.abort();
    liveLookup = null;
    button.disabled = false;
    text.textContent = initialText;
    field('icon-ptero-sync').classList.remove('animate-spin');
    field('ptero-live-status-box').classList.add('hidden');
    pteroNestsData = [];
    for (const [index, menu] of menus.entries()) {
      menu.replaceChildren(...defaults[index].map(option => option.cloneNode(true)));
    }
    ++eggVariablesRequest;
    field('ptero-egg-variables').replaceChildren();
    field('ptero_docker_images').replaceChildren();
  }

  server.addEventListener('change', () => {
    resetProductLookup();
    if (server.value && !root.closest('[data-module-config]')?.disabled) fetchLivePterodactylData();
  });
  root.closest('form')?.addEventListener('reset', resetProductLookup);
  root.addEventListener('module-config', resetProductLookup);
}

root.addEventListener('module-config', event => loadPterodactylConfig(event.detail));
function loadPterodactylConfig(mcfg) {
  if (!mcfg) return;
  ++eggVariablesRequest;
  field('ptero-egg-variables').replaceChildren();
  if (mcfg.nest_id) {
    field('ptero_nest_id').value = mcfg.nest_id;
    const opt = [...field('ptero_nest_select').options].find(option => option.value === String(mcfg.nest_id));
    if (opt) field('ptero_nest_select').value = mcfg.nest_id;
  }
  if (mcfg.egg_id) {
    field('ptero_egg_id').value = mcfg.egg_id;
    const opt = [...field('ptero_egg_select').options].find(option => option.value === String(mcfg.egg_id));
    if (opt) field('ptero_egg_select').value = mcfg.egg_id;
  }
  if (field('ptero_cpu_limit') && mcfg.cpu_limit !== undefined) field('ptero_cpu_limit').value = mcfg.cpu_limit;
  if (field('ptero_memory_mb') && mcfg.memory_mb !== undefined) field('ptero_memory_mb').value = mcfg.memory_mb;
  if (mcfg.swap_mb !== undefined) field('ptero_swap_mb').value = mcfg.swap_mb;
  if (field('ptero_disk_mb') && mcfg.disk_mb !== undefined) field('ptero_disk_mb').value = mcfg.disk_mb;
  if (mcfg.io_weight !== undefined) field('ptero_io_weight').value = mcfg.io_weight;
  if (mcfg.docker_image !== undefined) field('ptero_docker_image').value = mcfg.docker_image;
  if (mcfg.startup !== undefined) field('ptero_startup').value = mcfg.startup;
  if (mcfg.location_id) {
    const location = field('ptero_location_id');
    if (![...location.options].some(option => option.value === String(mcfg.location_id))) {
      location.add(new Option(String(mcfg.location_id), mcfg.location_id));
    }
    location.value = mcfg.location_id;
  }
  if (field('ptero_network_type')) {
    field('ptero_network_type').value = mcfg.network_type || 'port';
    field('ptero_max_customer_ports').value = mcfg.max_customer_ports ?? 0;
  }
  if (mcfg.dedicated_ip !== undefined) field('ptero_dedicated_ip').value = mcfg.dedicated_ip ? '1' : '0';
  if (mcfg.allocations) field('ptero_allocations').value = mcfg.allocations;
  if (mcfg.port_range_mode) {
    field('ptero_port_range_mode').value = mcfg.port_range_mode;
    togglePortRangeInput(mcfg.port_range_mode);
  }
  if (mcfg.port_ranges) field('ptero_port_ranges').value = mcfg.port_ranges;
  if (mcfg.databases !== undefined) field('ptero_databases').value = mcfg.databases;
  if (mcfg.backups !== undefined) field('ptero_backups').value = mcfg.backups;
  if (mcfg.disable_oom_killer !== undefined) field('ptero_disable_oom_killer').checked = !!mcfg.disable_oom_killer;
  field('ptero_default_variables').value = mcfg.default_variables || '';
  loadPteroEggVariables();
  if (mcfg.server_name_tpl !== undefined) field('ptero_server_name_tpl').value = mcfg.server_name_tpl;
}
  root.querySelector('[data-module-action=fetchLivePterodactylData]')?.addEventListener('click', event => fetchLivePterodactylData());
  root.querySelector('[data-module-action=toggleManualPteroIds]')?.addEventListener('click', event => toggleManualPteroIds());
  root.querySelector('[data-module-action=onNestSelected]')?.addEventListener('change', event => onNestSelected(event.currentTarget.value));
  root.querySelector('[data-module-action=onEggSelected]')?.addEventListener('change', event => onEggSelected(event.currentTarget));
  root.querySelector('[data-module-action=syncPteroResourcesFromPlan]')?.addEventListener('click', event => syncPteroResourcesFromPlan());
  root.querySelector('[data-module-action=togglePortRangeInput]')?.addEventListener('change', event => togglePortRangeInput(event.currentTarget.value));
})();
</script>
