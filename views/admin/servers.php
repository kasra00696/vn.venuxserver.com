<?php
use VnServer\Core\PersianDate;
use VnServer\Core\ModuleRegistry;

$serverModules = ModuleRegistry::manageable();

$pageTitle = 'مدیریت سرورها و نودهای ماژول | پنل ادمین';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';

$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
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
          مدیریت سرورها، نودها و تست اتصال API
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          مدیریت سرورهای دستی و پنل‌های متصل به API
        </p>
      </div>

      <button type="button" onclick="openNewServerModal()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer self-start sm:self-auto">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
        <span>افزودن سرور / نود جدید</span>
      </button>
    </div>
  </div>

  <?php if ($flashSuccess): ?>
    <div class="p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 text-xs font-bold flex items-center gap-2">
      <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
      <span><?= htmlspecialchars($flashSuccess) ?></span>
    </div>
  <?php endif; ?>

  <?php if ($flashError): ?>
    <div class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-600 text-xs font-bold flex items-center gap-2">
      <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
      <span><?= htmlspecialchars($flashError) ?></span>
    </div>
  <?php endif; ?>

  <!-- Add/Edit Server Form Card (Collapsible) -->
  <div id="new-server-form" class="hidden p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-lg space-y-5">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        <h3 class="text-xs font-bold text-[var(--text-primary)]" id="server-form-title">تعریف مشخصات سرور و اعتبارنامه‌های API</h3>
      </div>
      <button type="button" onclick="closeServerModal()" class="px-3 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">بستن فرم</button>
    </div>

    <form action="/<?= $adminSlug ?>/servers/save" method="POST" id="server-add-form" class="space-y-4 text-xs">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="server_id" id="srv-id" value="">

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">نام نمایشی سرور / نود:</label>
          <input type="text" name="name" id="srv-name" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" placeholder="مثال: نود شمارهٔ ۱" required>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">نوع سرور:</label>
          <select name="module" id="srv-module-select" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs" onchange="adjustDefaultPorts()">
            <?php foreach ($serverModules as $moduleSlug => $moduleClass): ?>
              <option value="<?= htmlspecialchars($moduleSlug) ?>" data-requires-secret="<?= ModuleRegistry::adminClass($moduleSlug)::REQUIRES_SECRET ? '1' : '0' ?>" data-http="<?= $moduleClass::HTTP_PORT ?>" data-https="<?= $moduleClass::HTTPS_PORT ?>" data-key="<?= htmlspecialchars($moduleClass::KEY_LABEL) ?>" data-secret="<?= htmlspecialchars($moduleClass::SECRET_LABEL) ?>"><?= htmlspecialchars(\VnServer\Core\ModuleRegistry::label($moduleSlug)) ?></option>
            <?php endforeach; ?>
            <option value="manual">سرور دستی</option>
          </select>
        </div>

        <div class="space-y-1.5 hidden" data-manual-server>
          <label for="srv-manual-location" class="font-bold block">لوکیشن (اختیاری)</label>
          <input type="text" name="manual_location" id="srv-manual-location" class="panel-field w-full" dir="auto" maxlength="100">
        </div>
        <div class="space-y-1.5 hidden" data-manual-server>
          <label for="srv-manual-status" class="font-bold block">وضعیت سرور</label>
          <select name="manual_status" id="srv-manual-status" class="panel-field w-full">
            <option value="active">فعال</option>
            <option value="disabled">غیرفعال</option>
          </select>
        </div>

        <div class="space-y-1.5" data-server-connection>
          <label class="font-bold text-[var(--text-primary)] block">آدرس دامنه یا آی‌پی پنل (Hostname / IP):</label>
          <input type="text" name="hostname" id="srv-hostname" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="panel.venuxserver.com یا IP" required>
        </div>

        <div class="space-y-1.5" data-server-connection>
          <label class="font-bold text-[var(--text-primary)] block">پورت اتصال (Port):</label>
          <input type="number" name="port" id="srv-port" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" required>
        </div>

        <div class="space-y-1.5" data-server-connection>
          <label class="font-bold text-[var(--text-primary)] block">پروتکل امن (SSL / HTTPS):</label>
          <select name="is_ssl" id="srv-ssl" onchange="syncModulePort()" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs">
            <option value="1" selected>HTTPS (فعال و امن - توصیه‌شده)</option>
            <option value="0">HTTP (بدون SSL)</option>
          </select>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">سقف ظرفیت اکانت‌ها:</label>
          <input type="number" name="max_accounts" id="srv-max-accounts" value="100" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono">
        </div>
        <div class="space-y-1.5">
          <label for="srv-custom-disk-type" class="font-bold text-[var(--text-primary)] block">نوع دیسک</label>
          <select name="custom_disk_type" id="srv-custom-disk-type" class="panel-field w-full" required>
            <option value="" disabled selected>نوع دیسک را انتخاب کنید</option>
            <option value="ssd">SSD</option>
            <option value="nvme">NVMe</option>
          </select>
        </div>
        <div class="space-y-1.5">
          <label for="srv-cpu_model" class="font-bold text-[var(--text-primary)] block">مدل پردازنده (CPU)</label>
          <input type="text" name="cpu_model" id="srv-cpu_model" maxlength="100" dir="auto" class="panel-field w-full" placeholder="AMD Ryzen 9 7950X">
        </div>
        <div class="space-y-1.5">
          <label for="srv-ram_type" class="font-bold text-[var(--text-primary)] block">نوع حافظهٔ رم (RAM)</label>
          <input type="text" name="ram_type" id="srv-ram_type" maxlength="100" dir="auto" class="panel-field w-full" placeholder="DDR4 ECC">
        </div>
        <div class="space-y-1.5">
          <label for="srv-port-speed" class="font-bold text-[var(--text-primary)] block">سرعت پورت شبکه</label>
          <select name="port_speed_mbps" id="srv-port-speed" class="panel-field w-full">
            <option value="">تنظیم‌نشده</option>
            <?php foreach (ModuleRegistry::PORT_SPEEDS as $speed => $label): ?>
              <option value="<?= $speed ?>"><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="space-y-1.5">
          <label for="srv-anti-ddos" class="font-bold text-[var(--text-primary)] block">محافظت Anti-DDoS</label>
          <select name="anti_ddos" id="srv-anti-ddos" class="panel-field w-full">
            <?php foreach (ModuleRegistry::ANTI_DDOS_LABELS as $value => $label): ?>
              <option value="<?= $value ?>"><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-server-connection>
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block" id="lbl-api-key">کلید API (API Key / Client ID):</label>
          <input type="text" name="api_key" id="srv-api-key" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="کلید API صادرشده از پنل" required>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block" id="lbl-api-secret">
            گذرواژه API (API Password / Secret Token):
            <span id="api-secret-hint" class="font-normal text-[10px] text-[var(--text-muted)] mr-1"></span>
          </label>
          <input type="password" name="api_secret" id="srv-api-secret" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] text-xs font-mono" placeholder="رمز یا سکرت کلید API">
        </div>
      </div>

      <div id="srv-panel-origin-row" class="space-y-1.5" hidden>
        <label for="srv-panel-origin" class="block font-bold">آدرس HTTPS پنل کاربر (اختیاری)</label>
        <input type="url" name="panel_origin" id="srv-panel-origin" class="panel-field w-full" dir="ltr"
               placeholder="https://panel.example.com" maxlength="265">
        <p class="text-xs text-[var(--text-muted)]">لینک پنل اختصاصی با آدرس همین سرور ساخته می‌شود. اگر پنل کاربر دامنهٔ جداگانه دارد، آدرس امن آن را بدون مسیر وارد کنید.</p>
      </div>

      <!-- Live Test Result Box -->
      <div id="live-test-result" class="hidden p-3.5 rounded-2xl text-xs"></div>

      <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-[var(--border-subtle)]">
        <button type="button" id="btn-live-test" onclick="performFormLiveTest()" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center gap-1.5 cursor-pointer">
          <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
          <span>تست اتصال زنده قبل از ذخیره</span>
        </button>

        <div class="flex items-center gap-2">
          <button type="button" onclick="closeServerModal()" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] cursor-pointer">انصراف</button>
          <button type="submit" id="btn-submit-server" class="px-6 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span id="btn-submit-server-text">ثبت و ذخیره سرور</span>
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- Configured Servers List -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <div class="flex items-center gap-2">
        <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        <h3 class="text-xs font-bold text-[var(--text-primary)]">سرورها و نودهای ثبت‌شده در vnserver</h3>
      </div>
      <span class="text-[10px] font-mono text-[var(--text-muted)]">تعداد: <?= count($servers) ?> نود</span>
    </div>

    <?php if (empty($servers)): ?>
      <div class="py-12 text-center space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] mx-auto flex items-center justify-center text-[var(--text-muted)]">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
        </div>
        <h4 class="text-sm font-bold text-[var(--text-primary)]">هنوز سروری تعریف نشده است</h4>
        <button type="button" onclick="openNewServerModal()" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 inline-flex items-center gap-1.5 shadow-sm">
          <span>افزودن اولین سرور</span>
        </button>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">ID</th>
              <th class="pb-3">نام سرور / نود</th>
              <th class="pb-3">ماژول</th>
              <th class="pb-3">آدرس پنل یا لوکیشن</th>
              <th class="pb-3">سرویس‌ها و ظرفیت</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3 pl-2 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($servers as $srv): 
              $hasServices = ((int)($srv['services_count'] ?? 0) > 0);
              $hasProducts = ((int)($srv['products_count'] ?? 0) > 0);
              $isLocked = $hasServices || $hasProducts || $srv['groups_count'] > 0;
            ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors" id="server-row-<?= (int)$srv['id'] ?>">
                <td class="py-3.5 pr-2 font-mono font-bold text-[var(--text-muted)]">
                  #<?= (int)$srv['id'] ?>
                </td>

                <td class="py-3.5">
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-[var(--text-primary)]"><?= htmlspecialchars($srv['name']) ?></span>
                    <?php if ($isLocked): ?>
                      <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-amber-500/10 text-amber-500 border border-amber-500/20" title="سرور دارای سرویس یا محصول متصل است">
                        🔒 متصل به زیرساخت
                      </span>
                    <?php endif; ?>
                  </div>
                  <?php $models = array_filter([
                      $srv['cpu_model'], $srv['ram_type'], ['ssd' => 'SSD', 'nvme' => 'NVMe'][$srv['custom_disk_type'] ?? ''] ?? null,
                      ModuleRegistry::PORT_SPEEDS[$srv['port_speed_mbps'] ?? 0] ?? null,
                      'Anti-DDoS ' . ModuleRegistry::antiDdosLabel($srv),
                  ]); ?>
                  <?php if ($models): ?>
                    <bdi class="text-xs text-[var(--text-secondary)] block mt-1 break-words"><?= htmlspecialchars(implode(' · ', $models)) ?></bdi>
                  <?php endif; ?>
                  <span class="text-[10px] text-[var(--text-muted)] font-mono block mt-0.5">ثبت: <?= PersianDate::display($srv['created_at'], 'H:i:s') ?></span>
                </td>

                <td class="py-3.5">
                  <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-cyan-500/10 text-cyan-600 border border-cyan-500/20">
                    <?= htmlspecialchars(ModuleRegistry::label($srv['module'])) ?>
                  </span>
                </td>

                <td class="py-3.5 font-mono text-[var(--accent-vivid)] font-bold">
                  <?php if ($srv['module'] === 'manual'): ?>
                    <?= htmlspecialchars($srv['hostname'] ?: '—') ?>
                  <?php else: ?>
                    <?= $srv['is_ssl'] ? 'https://' : 'http://' ?><?= htmlspecialchars($srv['hostname']) ?>:<?= (int)$srv['port'] ?>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)]">
                  <div class="flex flex-col gap-0.5 font-mono text-[11px]">
                    <?php if ($srv['module'] === 'manual'): ?>
                      <span>سقف ظرفیت فروش <?= (int)$srv['max_accounts'] ?></span>
                    <?php else: ?>
                      <span>ظرفیت: <strong><?= (int)$srv['current_accounts'] ?></strong> / <?= (int)$srv['max_accounts'] ?></span>
                    <?php endif; ?>
                    <span class="text-[10px] text-[var(--text-muted)] font-sans">
                      <?= (int)($srv['services_count'] ?? 0) ?> سرویس | <?= (int)$srv['products_count'] ?> پلن | <?= (int)$srv['groups_count'] ?> گروه
                    </span>
                  </div>
                </td>

                <td class="py-3.5" id="ping-status-<?= (int)$srv['id'] ?>">
                  <?php if ($srv['module'] === 'manual'): ?>
                    <?= $srv['status'] === 'active' ? 'فعال' : 'غیرفعال' ?>
                  <?php elseif ($srv['last_ping_ms'] !== null): ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                      آنلاین (<?= (int)$srv['last_ping_ms'] ?>ms)
                    </span>
                  <?php else: ?>
                    <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">
                      هنوز تست نشده
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <div class="flex items-center justify-end gap-1.5">
                    
                    <?php if ($srv['module'] !== 'manual' && !isset($serverModules[$srv['module']])): ?>
                      <span role="status">ماژول مدیریت در دسترس نیست</span>
                    <?php else: ?>
                    <button type="button" 
                            class="px-3 py-1 rounded-xl border border-sky-500/30 bg-sky-500/10 hover:bg-sky-500 text-sky-400 hover:text-white text-xs font-bold transition-colors cursor-pointer flex items-center gap-1"
                            onclick='editServer(<?= json_encode(array_diff_key($srv, ['api_secret' => true, 'api_key' => true]), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>)'>
                      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                      <span>ویرایش</span>
                    </button>

                    <!-- Ping Test Button -->
                    <?php if ($srv['module'] !== 'manual'): ?>
                    <button type="button" class="px-3 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors cursor-pointer" id="btn-test-<?= (int)$srv['id'] ?>" onclick="testServerConnection(<?= (int)$srv['id'] ?>)">
                      تست اتصال
                    </button>
                    <?php endif; ?>

                    <?php endif; ?>
                    <!-- Delete Button or Lock Indicator -->
                    <?php if ($isLocked): ?>
                      <button type="button" 
                              onclick="alert('امکان حذف این سرور وجود ندارد!\nدلیل: <?= (int)($srv['services_count'] ?? 0) ?> سرویس، <?= (int)$srv['groups_count'] ?> گروه و <?= (int)$srv['products_count'] ?> محصول به این سرور متصل هستند.');"
                              class="px-2.5 py-1 rounded-xl border border-slate-700 bg-slate-800/60 text-slate-400 text-xs font-bold cursor-pointer flex items-center gap-1 opacity-70 hover:opacity-100" 
                              title="سرور دارای سرویس فعال است و غیرقابل حذف می‌باشد">
                        <svg class="w-3 h-3 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        <span>قفل</span>
                      </button>
                    <?php else: ?>
                      <form action="/<?= $adminSlug ?>/servers/delete" method="POST" class="inline" onsubmit="return confirm('آیا از حذف این سرور اطمینان دارید؟');">
      <?= \VnServer\Core\Csrf::field() ?>
                        <input type="hidden" name="server_id" value="<?= (int)$srv['id'] ?>">
                        <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500 text-rose-600 hover:text-white text-xs font-bold transition-colors cursor-pointer" title="حذف سرور">
                          حذف
                        </button>
                      </form>
                    <?php endif; ?>

                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<script>
function openNewServerModal() {
  document.getElementById('srv-panel-origin').value = '';
  document.getElementById('srv-id').value = '';
  document.getElementById('srv-name').value = '';
  document.getElementById('srv-module-select').value = <?= json_encode($serverModules ? ModuleRegistry::defaultSlug() : 'manual') ?>;
  document.getElementById('srv-manual-location').value = '';
  document.getElementById('srv-manual-status').value = 'active';
  document.getElementById('srv-hostname').value = '';
  document.getElementById('srv-ssl').value = '1';
  document.getElementById('srv-max-accounts').value = '100';
  document.getElementById('srv-custom-disk-type').value = '';
  document.getElementById('srv-cpu_model').value = '';
  document.getElementById('srv-ram_type').value = '';
  document.getElementById('srv-port-speed').value = '';
  document.getElementById('srv-anti-ddos').value = '';
  document.getElementById('srv-api-key').value = '';
  document.getElementById('srv-api-secret').value = '';
  adjustDefaultPorts();
  
  document.getElementById('server-form-title').innerText = 'تعریف مشخصات سرور';
  document.getElementById('btn-submit-server-text').innerText = 'ثبت و ذخیره سرور';
  document.getElementById('live-test-result').classList.add('hidden');

  const el = document.getElementById('new-server-form');
  el.classList.remove('hidden');
  el.scrollIntoView({ behavior: 'smooth' });
}

function editServer(srv) {
  document.getElementById('srv-panel-origin').value = srv.panel_origin || '';
  document.getElementById('srv-id').value = srv.id;
  document.getElementById('srv-name').value = srv.name || '';
  document.getElementById('srv-module-select').value = srv.module || <?= json_encode(\VnServer\Core\ModuleRegistry::defaultSlug()) ?>;
  document.getElementById('srv-manual-location').value = srv.module === 'manual' ? srv.hostname : '';
  document.getElementById('srv-manual-status').value = srv.status === 'disabled' ? 'disabled' : 'active';
  adjustDefaultPorts();
  document.getElementById('srv-hostname').value = srv.hostname || '';
  document.getElementById('srv-port').value = srv.port;
  document.getElementById('srv-ssl').value = (srv.is_ssl == 1) ? '1' : '0';
  document.getElementById('srv-max-accounts').value = srv.max_accounts || '100';
  document.getElementById('srv-custom-disk-type').value = srv.custom_disk_type || '';
  document.getElementById('srv-cpu_model').value = srv.cpu_model || '';
  document.getElementById('srv-ram_type').value = srv.ram_type || '';
  document.getElementById('srv-port-speed').value = srv.port_speed_mbps ?? '';
  document.getElementById('srv-anti-ddos').value = srv.anti_ddos ?? '';
  document.getElementById('srv-api-key').value = '';
  document.getElementById('srv-api-secret').value = '';
  document.getElementById('srv-api-secret').required = false;
  document.getElementById('srv-api-secret').placeholder = 'در صورت عدم تغییر، خالی بگذارید';
  document.getElementById('api-secret-hint').innerText = '(در صورت عدم تغییر خالی بگذارید)';

  document.getElementById('server-form-title').innerText = 'ویرایش مشخصات سرور #' + srv.id + ' (' + srv.name + ')';
  document.getElementById('btn-submit-server-text').innerText = 'ذخیره تغییرات سرور';
  document.getElementById('live-test-result').classList.add('hidden');

  const el = document.getElementById('new-server-form');
  el.classList.remove('hidden');
  el.scrollIntoView({ behavior: 'smooth' });
}

function closeServerModal() {
  document.getElementById('new-server-form').classList.add('hidden');
}

function toggleNewServerModal() {
  const el = document.getElementById('new-server-form');
  if (el.classList.contains('hidden')) {
    openNewServerModal();
  } else {
    closeServerModal();
  }
}

function syncModulePort() {
  const option = document.getElementById('srv-module-select').selectedOptions[0];
  const port = document.getElementById('srv-port');
  if (option && (!port.value || [option.dataset.http, option.dataset.https].includes(port.value))) {
    port.value = document.getElementById('srv-ssl').value === '1' ? option.dataset.https : option.dataset.http;
  }
}

function adjustDefaultPorts() {
  const option = document.getElementById('srv-module-select').selectedOptions[0];
  if (!option) return;
  const manual = option.value === 'manual';
  for (const row of document.querySelectorAll('[data-server-connection], [data-manual-server]')) {
    const show = row.hasAttribute('data-manual-server') === manual;
    row.classList.toggle('hidden', !show);
    for (const field of row.querySelectorAll('input, select')) field.disabled = !show;
  }
  document.getElementById('btn-live-test').classList.toggle('hidden', manual);
  document.getElementById('live-test-result').classList.add('hidden');
  document.getElementById('srv-panel-origin-row').hidden = option.value !== 'pterodactyl';
  document.getElementById('srv-panel-origin').disabled = option.value !== 'pterodactyl';
  const editing = Boolean(document.getElementById('srv-id').value);
  if (manual) return;
  const key = document.getElementById('srv-api-key');
  key.required = !editing;
  key.placeholder = editing ? 'در صورت عدم تغییر، خالی بگذارید' : option.dataset.key;
  const secret = document.getElementById('srv-api-secret');
  secret.required = !editing && option.dataset.requiresSecret === '1';
  if (!editing) {
    secret.placeholder = option.dataset.secret;
    document.getElementById('api-secret-hint').innerText = secret.required ? '(الزامی)' : '(اختیاری)';
    document.getElementById('srv-port').value = document.getElementById('srv-ssl').value === '1' ? option.dataset.https : option.dataset.http;
  }
  document.getElementById('lbl-api-key').textContent = option.dataset.key;
  document.getElementById('lbl-api-secret').childNodes[0].nodeValue = option.dataset.secret + ' ';
}

function performFormLiveTest() {
  const btn = document.getElementById('btn-live-test');
  const resBox = document.getElementById('live-test-result');

  const module = document.getElementById('srv-module-select').value;
  const hostname = document.getElementById('srv-hostname').value.trim();
  const port = document.getElementById('srv-port').value.trim();
  const is_ssl = document.getElementById('srv-ssl').value;
  const api_key = document.getElementById('srv-api-key').value.trim();
  const api_secret = document.getElementById('srv-api-secret').value.trim();
  const server_id = document.getElementById('srv-id').value;

  if (!hostname || (!server_id && !api_key)) {
    alert('لطفاً آدرس سرور و کلید API را وارد فرمایید.');
    return;
  }

  btn.disabled = true;
  btn.innerText = 'در حال ارسال درخواست و تست اتصال...';
  resBox.classList.add('hidden');

  fetch('/<?= $adminSlug ?>/servers/test-connection', {
    method: 'POST',
        headers: {'X-CSRF-Token': <?= json_encode(\VnServer\Core\Csrf::token()) ?>,  'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify({ module, hostname, port, is_ssl, api_key, api_secret, server_id })
  })
  .then(r => r.json())
  .then(data => {
    btn.disabled = false;
    btn.innerText = 'تست اتصال مجدد';
    resBox.classList.remove('hidden');

    if (data.success) {
      resBox.className = 'p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 text-xs font-semibold';
      resBox.innerHTML = '<strong>اتصال با موفقیت برقرار شد!</strong> پینگ پاسخ: ' + (data.latency_ms || 0) + ' میلی‌ثانیه. ماژول ' + data.module + ' با موفقیت اعتبارسنجی شد.';
    } else {
      resBox.className = 'p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-700 text-xs font-semibold';
      resBox.innerHTML = '<strong>خطا در برقراری اتصال با سرور:</strong> ' + (data.message || data.error || 'پاسخی از پنل دریافت نشد.');
    }
  })
  .catch(err => {
    btn.disabled = false;
    btn.innerText = 'تست اتصال مجدد';
    resBox.classList.remove('hidden');
    resBox.className = 'p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-700 text-xs font-semibold';
    resBox.innerHTML = 'خطای شبکه در ارسال درخواست تست: ' + err;
  });
}

function testServerConnection(serverId) {
  const btn = document.getElementById('btn-test-' + serverId);
  const statusBox = document.getElementById('ping-status-' + serverId);

  btn.disabled = true;
  btn.innerText = 'تست...';

  fetch('/<?= $adminSlug ?>/servers/test-connection', {
    method: 'POST',
        headers: {'X-CSRF-Token': <?= json_encode(\VnServer\Core\Csrf::token()) ?>,  'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify({ server_id: serverId })
  })
  .then(r => r.json())
  .then(data => {
    btn.disabled = false;
    btn.innerText = 'تست اتصال';

    if (data.success) {
      statusBox.innerHTML = '<span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">آنلاین (' + data.latency_ms + 'ms)</span>';
    } else {
      statusBox.innerHTML = '<span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">خطا در اتصال</span>';
    }
  })
  .catch(err => {
    btn.disabled = false;
    btn.innerText = 'تست اتصال';
    statusBox.innerHTML = '<span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">خطا</span>';
  });
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
