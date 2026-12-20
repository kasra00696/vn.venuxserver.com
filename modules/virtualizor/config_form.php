<?php
/**
 * Virtualizor Module Configuration Form (WHMCS Style)
 * این فرم به صورت ماژولار توسط VirtualizorModule لود می‌شود.
 */
?>
<div id="<?= $prefix ?>module-config-<?= htmlspecialchars($moduleSlug) ?>" class="module-config-box p-5 rounded-3xl bg-sky-950/20 border-2 border-sky-500/30 space-y-4" role="group">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-sky-500/20 gap-2">
    <div class="flex items-center gap-2">
      <div class="w-8 h-8 rounded-xl bg-sky-500/20 text-sky-400 flex items-center justify-center font-bold text-sm">
        🖥️
      </div>
      <div>
        <h4 class="font-bold text-xs text-sky-300">تنظیمات ماژول ویرچوالیزور (Virtualizor Cloud VPS - WHMCS Engine)</h4>
        <span class="text-[10px] text-[var(--text-muted)]">پیکربندی هوشمند پلن‌ها، سیستم‌عامل‌ها، منابع سخت‌افزاری اختصاصی KVM و وب‌کنسول VNC</span>
      </div>
    </div>

    <!-- دکمه استعلام زنده -->
    <button type="button" id="<?= $prefix ?>btn-fetch-virt-live" data-module-action="fetchLiveVirtualizorData" class="px-3.5 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-[11px] font-bold flex items-center gap-1.5 transition-all shadow-sm cursor-pointer shrink-0">
      <svg id="<?= $prefix ?>icon-virt-sync" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
      <span id="<?= $prefix ?>text-virt-sync">استعلام زنده Plans و OS از سرور</span>
    </button>
  </div>

  <!-- پیام وضعیت استعلام زنده -->
  <div id="<?= $prefix ?>virt-live-status-box" class="p-2.5 rounded-xl text-[11px] hidden"></div>

  <!-- ۱. نوع مجازی‌ساز، پلن و سیستم‌عامل -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
    <div class="space-y-1">
      <label class="font-bold text-[var(--text-primary)] text-[11px]">نوع مجازی‌ساز (Virtualization):</label>
      <select name="virt_type" id="<?= $prefix ?>virt_type" data-module-action="renderVirtualizorOsOptions" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-sky-500/30 text-[var(--text-primary)] text-xs">
        <option value="kvm" selected>KVM (تضمین ۱۰۰٪ منابع کاملاً اختصاصی)</option>
        <option value="lxc">LXC Container (کانتینر سبک)</option>
        <option value="xen">XenServer</option>
      </select>
    </div>

    <?php if (!$custom): ?>
    <div class="space-y-1">
      <div class="flex items-center justify-between">
        <label class="font-bold text-[var(--text-primary)] text-[11px]">پلن ویرچوالیزور (Plan):</label>
        <button type="button" data-module-action="toggleManualVirtIds" class="text-[10px] text-sky-400 hover:underline cursor-pointer">ورود دستی</button>
      </div>
      <select name="virt_plan_select" id="<?= $prefix ?>virt_plan_select" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-sky-500/30 text-[var(--text-primary)] text-xs" data-module-action="onVirtualizorPlanSelected">
        <option value="">-- پلن را انتخاب کنید یا استعلام زنده بزنید --</option>
        <option value="1" data-cores="2" data-ram="4096" data-space="50">پلن پیش‌فرض ۱ (2 Cores, 4GB RAM, 50GB Disk)</option>
        <option value="2" data-cores="4" data-ram="8192" data-space="80">پلن پیش‌فرض ۲ (4 Cores, 8GB RAM, 80GB Disk)</option>
        <option value="custom">-- ورود دستی شناسه --</option>
      </select>
      <input type="text" name="virt_plan_id" id="<?= $prefix ?>virt_plan_id" value="" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-sky-500/30 text-[var(--text-primary)] text-xs font-mono hidden" placeholder="Plan ID یا نام پلن">
    </div>
    <?php endif; ?>

    <div class="space-y-1">
      <label class="font-bold text-[var(--text-primary)] text-[11px]">سیستم‌عامل پیش‌فرض (OS Template):</label>
      <select name="virt_os_select" id="<?= $prefix ?>virt_os_select" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-sky-500/30 text-[var(--text-primary)] text-xs" data-module-action="onVirtualizorOsSelected">
        <option value="ubuntu-22.04" selected>Ubuntu 22.04 LTS (Jammy)</option>
        <option value="ubuntu-24.04">Ubuntu 24.04 LTS (Noble)</option>
        <option value="debian-12">Debian 12 (Bookworm)</option>
        <option value="almalinux-9">AlmaLinux 9 (Enterprise)</option>
        <option value="windows-2022">Windows Server 2022 Standard</option>
        <option value="custom">-- ورود دستی شناسه OS --</option>
      </select>
      <input type="text" name="virt_os_template" id="<?= $prefix ?>virt_os_template" value="ubuntu-22.04" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-card)] border border-sky-500/30 text-[var(--text-primary)] text-xs font-mono hidden" placeholder="مثال: ubuntu-22.04">
    </div>
  </div>

  <!-- ۲. منابع سخت‌افزاری اختصاصی سرور مجازی (Cores, RAM, Swap, Disk, Storage) -->
  <div class="p-3.5 rounded-2xl bg-[var(--bg-card)] border border-[var(--border-subtle)] space-y-3">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold text-amber-400">سقف منابع سخت‌افزاری KVM (Hardware Limits):</span>
    <?php if (!$custom): ?>
      <button type="button" data-module-action="syncVirtResourcesFromPlan" class="text-[10px] text-sky-400 hover:underline flex items-center gap-1 cursor-pointer">
        <span>همگام‌سازی خودکار با فیلدهای سخت‌افزار پلن</span>
        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
      </button>
    <?php endif; ?>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
    <?php if (!$custom): ?>
      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">هسته‌های CPU (Cores):</label>
        <input type="number" name="virt_cores" id="<?= $prefix ?>virt_cores" value="2" min="1" max="64" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="2">
        <span class="text-[9px] text-[var(--text-muted)] block">تعداد هسته‌های اختصاصی</span>
      </div>
    <?php endif; ?>

    <?php if (!$custom): ?>
      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">حافظه RAM (MB):</label>
        <input type="number" name="virt_ram_mb" id="<?= $prefix ?>virt_ram_mb" value="4096" min="512" max="262144" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="4096">
        <span class="text-[9px] text-[var(--text-muted)] block">حافظه رم بر حسب MB</span>
      </div>
    <?php endif; ?>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">Swap (MB):</label>
        <input type="number" name="virt_swap_mb" id="<?= $prefix ?>virt_swap_mb" value="0" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="0">
        <span class="text-[9px] text-[var(--text-muted)] block">حافظه سواپ لینوکس</span>
      </div>

    <?php if (!$custom): ?>
      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">فضای دیسک (GB):</label>
        <input type="number" name="virt_space_gb" id="<?= $prefix ?>virt_space_gb" value="50" min="5" max="4000" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="50">
        <span class="text-[9px] text-[var(--text-muted)] block">فضای دیسک بر حسب گیگابایت</span>
      </div>
    <?php endif; ?>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">محل ذخیره (Storage):</label>
        <input type="text" name="virt_storage" id="<?= $prefix ?>virt_storage" value="" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="پیش‌فرض سرور">
        <span class="text-[9px] text-[var(--text-muted)] block">نام دیتواستور یا استورج</span>
      </div>
    </div>
  </div>

  <!-- ۳. شبکه، ترافیک، آی‌پی و سرعت پورت -->
  <div class="p-3.5 rounded-2xl bg-[var(--bg-card)] border border-[var(--border-subtle)] space-y-3">
    <span class="text-xs font-bold text-sky-400 block">شبکه، ترافیک ماهانه و پهنای باند:</span>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">تعداد آی‌پی اختصاصی (IPv4):</label>
        <input type="number" name="virt_ips" id="<?= $prefix ?>virt_ips" value="1" min="1" max="16" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="1">
        <span class="text-[9px] text-[var(--text-muted)] block"><?= $custom ? 'تعداد اولیه در فرم سفارش' : 'تعداد آی‌پی‌های ثابت' ?></span>
      </div>
      <?php if ($custom): ?>
      <div class="space-y-1">
        <label>سقف آی‌پی قابل انتخاب مشتری
          <input type="number" name="virt_max_customer_ips" id="<?= $prefix ?>virt_max_customer_ips" min="1" max="8" value="1" required class="panel-field w-full">
        </label>
        <small>برای یک آی‌پی ثابت، عدد ۱ را وارد کنید.</small>
      </div>
      <?php endif; ?>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">سقف ترافیک ماهانه (Bandwidth GB):</label>
        <input type="number" name="virt_bandwidth_gb" id="<?= $prefix ?>virt_bandwidth_gb" value="5000" min="0" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="5000">
        <span class="text-[9px] text-[var(--text-muted)] block">۰ برای نامحدود</span>
      </div>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">سرعت پورت شبکه (Port Speed):</label>
        <select name="virt_speed_mbps" id="<?= $prefix ?>virt_speed_mbps" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
          <option value="1000" selected>1 Gbps (۱ گیگابیت اختصاصی)</option>
          <option value="10000">10 Gbps (۱۰ گیگابیت فوق‌سریع)</option>
          <option value="100">100 Mbps</option>
        </select>
      </div>

      <div class="space-y-1">
        <label class="text-[11px] font-bold text-[var(--text-primary)] block">وزن پردازنده (CPU Weight %):</label>
        <input type="number" name="virt_cpu_percent" id="<?= $prefix ?>virt_cpu_percent" value="100" min="1" max="1000" class="w-full py-1.5 px-2.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="100">
        <span class="text-[9px] text-[var(--text-muted)] block">اولویت CPU پردازنده</span>
      </div>
    </div>
  </div>

  <!-- ۴. دسترسی‌ها و قابلیت‌های کاربر در پرتال -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] cursor-pointer text-xs font-bold text-[var(--text-primary)]">
      <input type="checkbox" name="virt_vnc" id="<?= $prefix ?>virt_vnc" value="1" checked class="rounded accent-sky-500">
      <span>فعال‌سازی کنسول وب تصویری (VNC HTML5)</span>
    </label>

    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] cursor-pointer text-xs font-bold text-[var(--text-primary)]">
      <input type="checkbox" name="virt_allow_reinstall" id="<?= $prefix ?>virt_allow_reinstall" value="1" checked class="rounded accent-sky-500">
      <span>امکان تعویض سیستم‌عامل توسط مشتری</span>
    </label>

    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-[var(--bg-card)] border border-[var(--border-subtle)] cursor-pointer text-xs font-bold text-[var(--text-primary)]">
      <input type="checkbox" name="virt_allow_backups" id="<?= $prefix ?>virt_allow_backups" value="1" checked class="rounded accent-sky-500">
      <span>امکان بکاپ و اسنپ‌شات توسط مشتری</span>
    </label>
  </div>
</div>

<details class="rounded-xl border border-[var(--border-subtle)] p-3 text-xs">
  <summary class="cursor-pointer font-bold">تنظیم دستی قالب سیستم‌عامل</summary>
  <p class="mt-2">هنگام ذخیرهٔ پلن فعال، قالب‌های نود از Virtualizor خوانده می‌شوند. برای موارد بدون تطبیق یکتا، شناسه را از استعلام زنده بردارید و به صورت slug:ID وارد کنید.</p>
  <label class="mt-2 block">نگاشت دستی
    <textarea name="virt_os_map" id="<?= $prefix ?>virt_os_map" class="panel-field mt-1 font-mono" rows="3" placeholder="ubuntu-22.04:123"></textarea>
  </label>
</details>

<script>
(() => {
  const prefix = <?= json_encode($prefix, JSON_HEX_TAG) ?>;
  const root = document.getElementById(prefix + 'module-config-' + <?= json_encode($moduleSlug, JSON_HEX_TAG) ?>);
  const field = id => root.querySelector('#' + prefix + id);
  const server = document.getElementById(<?= json_encode($custom ? 'group_server_id' : 'prod_server_id', JSON_HEX_TAG) ?>);

const virtModuleSlug = <?= json_encode($moduleSlug, JSON_HEX_TAG) ?>;
const virtModuleEndpoint = <?= json_encode($moduleEndpoint, JSON_HEX_TAG) ?>;
let virtPlansData = [];
let virtOsData = [];

function toggleManualVirtIds() {
  const pInput = field('virt_plan_id');
  const osInput = field('virt_os_template');
  if (pInput && osInput) {
    const isHidden = pInput.classList.contains('hidden');
    if (isHidden) {
      pInput.classList.remove('hidden');
      osInput.classList.remove('hidden');
    } else {
      pInput.classList.add('hidden');
      osInput.classList.add('hidden');
    }
  }
}

function syncVirtResourcesFromPlan() {
  const cpu = parseInt(document.getElementById('prod_cpu')?.value || 2);
  const ram = parseInt(document.getElementById('prod_ram')?.value || 4);
  const disk = parseInt(document.getElementById('prod_disk')?.value || 40);
  const ips = parseInt(document.getElementById('prod_ips')?.value || 1);

  field('virt_cores').value = cpu;
  field('virt_ram_mb').value = ram * 1024;
  field('virt_space_gb').value = disk;
  field('virt_ips').value = ips;

  const statusBox = field('virt-live-status-box');
  if (statusBox) {
    statusBox.className = 'p-2.5 rounded-xl text-[11px] bg-amber-500/10 border border-amber-500/20 text-amber-300 block';
    statusBox.innerText = `✓ مقادیر سرور ابری KVM با منابع پلن همگام شدند (${cpu} هسته، ${ram * 1024}MB رم، ${disk}GB دیسک).`;
  }
}

function onVirtualizorPlanSelected(selectEl) {
  const planVal = selectEl.value;
  field('virt_plan_id').value = planVal;

  const opt = selectEl.options[selectEl.selectedIndex];
  if (opt) {
    const cores = opt.getAttribute('data-cores');
    const ram = opt.getAttribute('data-ram');
    const space = opt.getAttribute('data-space');
    if (cores) field('virt_cores').value = cores;
    if (ram) field('virt_ram_mb').value = ram;
    if (space) field('virt_space_gb').value = space;
  }
}

function onVirtualizorOsSelected(selectEl) {
  const osVal = selectEl.value;
  field('virt_os_template').value = osVal;
}

function renderVirtualizorOsOptions() {
  const select = field('virt_os_select');
  const input = field('virt_os_template');
  const virt = field('virt_type').value;
  const templates = virtOsData.filter(os => os.virt === virt);
  select.replaceChildren(new Option('-- انتخاب سیستم‌عامل --', ''));
  templates.forEach(os => select.add(new Option(os.name, os.id)));
  select.value = templates.some(os => String(os.id) === input.value) ? input.value : '';
  if (!select.value && templates.length) {
    select.value = String(templates[0].id);
    onVirtualizorOsSelected(select);
  }
}

let liveLookup;

function fetchLiveVirtualizorData() {
  const serverId = server?.value || '';
  const btn = field('btn-fetch-virt-live');
  const txt = field('text-virt-sync');
  const icon = field('icon-virt-sync');
  const statusBox = field('virt-live-status-box');

  if (prefix && !serverId) {
    statusBox.classList.remove('hidden');
    statusBox.textContent = 'ابتدا سرور مقصد را انتخاب کنید.';
    return;
  }
  liveLookup?.abort();
  const request = new AbortController();
  liveLookup = request;

  if (btn) btn.disabled = true;
  if (txt) txt.innerText = 'در حال استعلام از سرور ویرچوالیزور...';
  if (icon) icon.classList.add('animate-spin');

  const adminSlug = '<?= !empty($adminSlug) ? $adminSlug : (defined("ADMIN_SLUG") ? ADMIN_SLUG : "vx-manage-x79") ?>';
  const url = `/${adminSlug}/modules/${virtModuleSlug}/${virtModuleEndpoint}?server_id=${serverId}`;

  fetch(url, {signal: request.signal, headers: { 'Accept': 'application/json' } })
    .then(r => r.json())
    .then(res => {
      if (request.signal.aborted || serverId !== (server?.value || '') || root.closest('fieldset')?.disabled) return;
      if (!res.success) {
        if (statusBox) {
          statusBox.className = 'p-2.5 rounded-xl text-[11px] bg-rose-500/10 border border-rose-500/20 text-rose-300 block';
          statusBox.textContent = `⚠️ ${res.message || 'خطا در ارتباط با سرور ویرچوالیزور'}. (می‌توانید مقادیر را دستی وارد کنید)`;
        }
        return;
      }

      virtPlansData = res.plans || [];
      virtOsData = res.ostemplates || [];

      // پر کردن سلکتور پلن‌ها
      const planSelect = field('virt_plan_select');
      if (planSelect && virtPlansData.length > 0) {
        planSelect.innerHTML = '<option value="">-- انتخاب پلن سرور مجازی --</option>';
        virtPlansData.forEach(p => {
          const opt = document.createElement('option');
          opt.value = p.id;
          opt.innerText = `${p.name} (Cores: ${p.cores || '2'}, RAM: ${p.ram || '4096'}MB, Disk: ${p.space || '50'}GB)`;
          opt.setAttribute('data-cores', p.cores || '2');
          opt.setAttribute('data-ram', p.ram || '4096');
          opt.setAttribute('data-space', p.space || '50');
          planSelect.appendChild(opt);
        });
        const customOpt = document.createElement('option');
        customOpt.value = 'custom';
        customOpt.innerText = '-- ورود دستی شناسه --';
        planSelect.appendChild(customOpt);
      }

      // پر کردن سلکتور سیستم‌عامل‌ها
      renderVirtualizorOsOptions();

      // پر کردن استورج
      if (!field('virt_storage').value && res.storage?.length) {
        field('virt_storage').value = res.storage[0].name || '';
      }

      if (statusBox) {
        statusBox.className = 'p-2.5 rounded-xl text-[11px] bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 block';
        statusBox.textContent = `✓ استعلام زنده با موفقیت انجام شد: ${virtPlansData.length} پلن و ${virtOsData.length} سیستم‌عامل از سرور ${res.server_name || ''} دریافت شد.`;
      }
    })
    .catch(err => {
      if (request.signal.aborted || serverId !== (server?.value || '') || root.closest('fieldset')?.disabled) return;
      if (statusBox) {
        statusBox.className = 'p-2.5 rounded-xl text-[11px] bg-rose-500/10 border border-rose-500/20 text-rose-300 block';
        statusBox.innerText = 'خطای ارتباط با سرور ویرچوالیزور: ' + err.message;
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
  const menus = [field('virt_plan_select'), field('virt_os_select')];
  const defaults = menus.map(menu => [...menu.options].map(option => option.cloneNode(true)));
  const button = field('btn-fetch-virt-live');
  const text = field('text-virt-sync');
  const initialText = text.textContent;

  function resetProductLookup() {
    liveLookup?.abort();
    liveLookup = null;
    button.disabled = false;
    text.textContent = initialText;
    field('icon-virt-sync').classList.remove('animate-spin');
    field('virt-live-status-box').classList.add('hidden');
    virtPlansData = [];
    virtOsData = [];
    for (const [index, menu] of menus.entries()) {
      menu.replaceChildren(...defaults[index].map(option => option.cloneNode(true)));
    }
  }

  server.addEventListener('change', () => {
    resetProductLookup();
    if (server.value && !root.closest('[data-module-config]')?.disabled) fetchLiveVirtualizorData();
  });
  root.closest('form')?.addEventListener('reset', resetProductLookup);
  root.addEventListener('module-config', resetProductLookup);
}

root.addEventListener('module-config', event => loadVirtualizorConfig(event.detail));
function loadVirtualizorConfig(mcfg) {
  field('virt_os_map').value = Object.entries(mcfg.os_map_overrides || mcfg.os_map || {}).map(([slug, id]) => slug + ':' + id).join('\n');
  if (!mcfg) return;
  if (mcfg.virt_type) field('virt_type').value = mcfg.virt_type;
  if (field('virt_plan_id') && mcfg.plan_id) {
    field('virt_plan_id').value = mcfg.plan_id;
    const opt = [...field('virt_plan_select').options].find(option => option.value === String(mcfg.plan_id));
    if (opt) field('virt_plan_select').value = mcfg.plan_id;
  }
  if (mcfg.os_template) {
    field('virt_os_template').value = mcfg.os_template;
    const opt = [...field('virt_os_select').options].find(option => option.value === String(mcfg.os_template));
    if (opt) field('virt_os_select').value = mcfg.os_template;
  }
  if (field('virt_cores') && mcfg.cores !== undefined) field('virt_cores').value = mcfg.cores;
  if (field('virt_ram_mb') && mcfg.ram_mb !== undefined) field('virt_ram_mb').value = mcfg.ram_mb;
  if (mcfg.swap_mb !== undefined) field('virt_swap_mb').value = mcfg.swap_mb;
  if (field('virt_space_gb') && mcfg.space_gb !== undefined) field('virt_space_gb').value = mcfg.space_gb;
  if (mcfg.storage !== undefined) field('virt_storage').value = mcfg.storage;
  if (field('virt_max_customer_ips')) field('virt_max_customer_ips').value = mcfg.max_customer_ips ?? 8;
  if (mcfg.ips !== undefined) field('virt_ips').value = mcfg.ips;
  if (mcfg.bandwidth_gb !== undefined) field('virt_bandwidth_gb').value = mcfg.bandwidth_gb;
  if (mcfg.speed_mbps !== undefined) field('virt_speed_mbps').value = mcfg.speed_mbps;
  if (mcfg.cpu_percent !== undefined) field('virt_cpu_percent').value = mcfg.cpu_percent;
  if (mcfg.vnc !== undefined) field('virt_vnc').checked = !!mcfg.vnc;
  if (mcfg.allow_reinstall !== undefined) field('virt_allow_reinstall').checked = !!mcfg.allow_reinstall;
  if (mcfg.allow_backups !== undefined) field('virt_allow_backups').checked = !!mcfg.allow_backups;
}
  root.querySelector('[data-module-action=fetchLiveVirtualizorData]')?.addEventListener('click', event => fetchLiveVirtualizorData());
  root.querySelector('[data-module-action=renderVirtualizorOsOptions]')?.addEventListener('change', event => renderVirtualizorOsOptions());
  root.querySelector('[data-module-action=toggleManualVirtIds]')?.addEventListener('click', event => toggleManualVirtIds());
  root.querySelector('[data-module-action=onVirtualizorPlanSelected]')?.addEventListener('change', event => onVirtualizorPlanSelected(event.currentTarget));
  root.querySelector('[data-module-action=onVirtualizorOsSelected]')?.addEventListener('change', event => onVirtualizorOsSelected(event.currentTarget));
  root.querySelector('[data-module-action=syncVirtResourcesFromPlan]')?.addEventListener('click', event => syncVirtResourcesFromPlan());
})();
</script>
