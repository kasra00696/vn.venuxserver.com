<?php
use VnServer\Core\PersianDate;

$servicePath = '/client/services/' . (int)$service['id'];
$pageTitle = 'مدیریت سرور ' . htmlspecialchars($service['server_name']) . ' | ونوکس سرور';
$showServerAccess = true;
require_once __DIR__ . '/layout/header.php';
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Breadcrumb & Top Bar -->
  <div class="space-y-3">
    <a href="/client/services" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به لیست سرورها</span>
    </a>

    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2.5">
          <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
            <?= htmlspecialchars($service['server_name']) ?>
          </h1>
          <?php if (!empty($service['pending_operation'])): ?>
            <span class="vn-badge">وضعیت سرویس در دست بررسی است</span>
          <?php elseif ($service['status'] === 'active'): ?>
            <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
              سرویس فعال
            </span>
          <?php elseif ($service['status'] === 'suspended'): ?>
            <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-rose-500/10 text-rose-600 border border-rose-500/20">
              معلق (عدم پرداخت)
            </span>
          <?php else: ?>
            <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">
              در حال راه‌اندازی
            </span>
          <?php endif; ?>
        </div>

        <div class="text-xs text-[var(--text-muted)] font-mono mt-1">
          <?= htmlspecialchars($service['hostname'] ?? '') ?>
        </div>
      </div>

      <div class="flex flex-wrap items-start gap-2">
        <button id="open-rename-service" type="button" aria-haspopup="dialog" aria-controls="rename-service"
          class="min-h-11 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-4 py-2 text-xs font-bold text-[var(--accent-vivid)]">تغییر نام سرویس</button>
        <dialog id="rename-service" dir="rtl" aria-labelledby="rename-service-title"
          class="fixed inset-x-0 bottom-0 top-auto m-0 max-h-[90dvh] w-full max-w-none overflow-y-auto rounded-t-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-0 text-[var(--text-primary)] backdrop:bg-slate-950/70 sm:inset-0 sm:m-auto sm:max-w-md sm:rounded-3xl">
          <form method="post" action="/client/services/<?= (int)$service['id'] ?>/action/rename" class="space-y-5 px-5 pt-5 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
            <?= \VnServer\Core\Csrf::field() ?>
            <h2 id="rename-service-title" class="text-base font-bold">تغییر نام سرویس</h2>
            <label class="block text-sm" for="rename-service-name">نام نمایشی</label>
            <input id="rename-service-name" name="server_name" type="text" dir="auto" required maxlength="150" value="<?= htmlspecialchars($service['server_name'], ENT_QUOTES) ?>"
              class="block min-h-12 w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-3 text-base focus:border-cyan-400 focus:outline-none">
            <div class="grid grid-cols-2 gap-3">
              <button type="submit" class="min-h-12 rounded-xl bg-cyan-400 px-3 font-bold text-slate-950">ذخیره</button>
              <button type="button" id="cancel-rename-service" autofocus class="min-h-12 rounded-xl border border-[var(--border-subtle)] px-3 font-bold">انصراف</button>
            </div>
          </form>
        </dialog>
        <script>
          (() => {
            const dialog = document.getElementById('rename-service');
            const opener = document.getElementById('open-rename-service');
            const input = document.getElementById('rename-service-name');
            opener.addEventListener('click', () => {
              input.value = input.defaultValue;
              dialog.showModal();
              input.focus();
              input.select();
            });
            document.getElementById('cancel-rename-service').addEventListener('click', () => dialog.close());
            dialog.addEventListener('close', () => opener.focus());
          })();
        </script>
        <a href="/client/tickets/new?service_id=<?= (int)$service['id'] ?>" class="px-4 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center gap-1.5">
          <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
          <span>ثبت تیکت برای این سرور</span>
        </a>
      </div>
    </div>
  </div>

  <?php if (isset($_SESSION['resize_error'][$serviceId])): ?>
    <p role="alert" class="rounded-xl border p-4"><?= htmlspecialchars($_SESSION['resize_error'][$serviceId]) ?></p>
    <?php unset($_SESSION['resize_error'][$serviceId]); ?>
  <?php endif; ?>
  <?php
  if (isset($moduleView)) require $moduleView;
  if ($resizeTab) {
      require __DIR__ . '/partials/resize.php';
  }
  if (!$resizeTab && ($showOverview ?? true)):

  ?>
  <!-- Server Action Toolbar -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4" id="server-overview">
    <?php if (isset($metricsView)) require $metricsView; ?>
    <div class="flex items-center gap-2">
      <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg>
      <h2 class="text-xs font-bold text-[var(--text-primary)]">ابزارهای مدیریت و کنترل سریع سرور</h2>
    </div>

    <div class="flex flex-wrap gap-2.5">
      <?php foreach ($clientActions as $act): ?>
        <?php if ($act['type'] === 'link'): ?>
          <a href="<?= htmlspecialchars($act['url']) ?>" target="<?= $act['target'] ?? '_self' ?>" rel="noopener noreferrer" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
            <span><?= htmlspecialchars($act['label']) ?></span>
          </a>
        <?php else: ?>
          <form action="/client/services/<?= (int)$service['id'] ?>/action/<?= htmlspecialchars($act['action']) ?>" method="POST" class="inline" onsubmit="return confirm('<?= htmlspecialchars($act['confirm'] ?? 'آیا از اجرای این دستور اطمینان دارید؟') ?>');">
          <?= \VnServer\Core\Csrf::field() ?>
            <button type="submit" class="px-3.5 py-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center gap-1.5 cursor-pointer">
              <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
              <span><?= htmlspecialchars($act['label']) ?></span>
            </button>
          </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    
    <!-- Left Column: Credentials & Specs (Span 8) -->
    <div class="lg:col-span-8 min-w-0 space-y-6">
      
      <section id="server-access" class="vn-access-card" aria-labelledby="server-access-title">
        <div class="vn-access-heading">
          <svg aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          <h2 id="server-access-title">اطلاعات دسترسی به سرور</h2>
        </div>

        <div class="vn-access-rows">
          <?php $serverIp = $service['ip_address'] ?? ''; ?>
          <div class="vn-access-row">
            <span class="vn-access-label">آدرس IP سرور</span>
            <?php if ($serverIp !== ''): ?>
              <code class="vn-access-value" id="ip-address-val" dir="ltr"><?= htmlspecialchars($serverIp) ?></code>
              <div class="vn-access-actions">
                <button type="button" data-access-copy="ip-address-val" aria-label="کپی آدرس IP">کپی</button>
              </div>
            <?php else: ?>
              <span class="vn-access-placeholder">در انتظار تخصیص IP</span>
            <?php endif; ?>
          </div>
          <?php if ($service['module'] === 'manual'): ?>
            <?php require __DIR__ . '/partials/service-password-access.php'; ?>
          <?php elseif (isset($accessView)): ?>
            <?php require $accessView; ?>
          <?php endif; ?>
        </div>
        <p class="vn-access-status" role="status" aria-atomic="true"></p>
      </section>
      <!-- Hardware Specs Card -->
      <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-5">
        <div class="flex items-center gap-2 pb-3 border-b border-[var(--border-subtle)]">
          <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"></rect><rect x="9" y="9" width="6" height="6"></rect></svg>
          <h3 class="text-sm font-bold text-[var(--text-primary)]">مشخصات سخت‌افزاری اختصاص‌یافته</h3>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
            <span class="text-[10px] text-[var(--text-muted)] block">پردازنده اختصاصی</span>
            <span class="text-base font-black font-mono text-[var(--text-primary)] block mt-1"><?= $specs['cpu'] ?? 2 ?> هسته</span>
            <?php if (($specs['cpu_model'] ?? '') !== ''): ?>
              <bdi class="text-[10px] text-emerald-600 font-mono mt-0.5 block break-words"><?= htmlspecialchars($specs['cpu_model']) ?></bdi>
            <?php endif; ?>
          </div>

          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
            <span class="text-[10px] text-[var(--text-muted)] block">حافظه رم</span>
            <span class="text-base font-black font-mono text-[var(--text-primary)] block mt-1"><?= $specs['ram_gb'] ?? 4 ?> GB</span>
            <?php if (($specs['ram_type'] ?? '') !== ''): ?>
              <bdi class="text-[10px] text-blue-600 font-mono mt-0.5 block break-words"><?= htmlspecialchars($specs['ram_type']) ?></bdi>
            <?php endif; ?>
          </div>

          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
            <span class="text-[10px] text-[var(--text-muted)] block">فضای دیسک</span>
            <span class="text-base font-black font-mono text-[var(--text-primary)] block mt-1"><?= $specs['disk_gb'] ?? 40 ?> GB</span>
            <?php $diskLabel = ['ssd' => 'SSD', 'nvme' => 'NVMe'][$specs['disk_type'] ?? ''] ?? ''; ?>
            <?php if ($diskLabel !== ''): ?>
              <bdi class="text-[10px] text-purple-600 font-mono mt-0.5 block"><?= $diskLabel ?></bdi>
            <?php endif; ?>
          </div>

          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
            <span class="text-[10px] text-[var(--text-muted)] block"><?= isset($specs['ports']) ? 'تعداد پورت' : 'آدرس IPv4' ?></span>
            <span class="text-base font-black font-mono text-[var(--text-primary)] block mt-1"><?= (int)($specs['ports'] ?? $specs['ips'] ?? 1) ?> عدد</span>
            <span class="text-xs text-[var(--text-secondary)] mt-1 block">محافظت Anti-DDoS <b><?= \VnServer\Core\ModuleRegistry::antiDdosLabel($specs) ?></b></span>
            <?php if ($portSpeed = \VnServer\Core\ModuleRegistry::PORT_SPEEDS[$specs['port_speed_mbps'] ?? 0] ?? null): ?>
              <span class="text-[10px] text-[var(--text-muted)] block mt-1">سرعت پورت شبکه <bdi><?= $portSpeed ?></bdi></span>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div>

    <!-- Right Column: Billing & Renewal (Span 4) -->
    <div class="lg:col-span-4 space-y-6">
      
      <section id="service-renewal" class="vn-renewal-card" aria-labelledby="service-renewal-title">
        <h2 id="service-renewal-title">تمدید و صورتحساب</h2>
        <?php if ($cancelError): ?><p role="alert"><?= htmlspecialchars($cancelError) ?></p><?php endif; ?>

        <?php if (!$service['is_recurring']): ?>
          <p>خرید یک‌باره · این سرویس تمدید دوره‌ای ندارد.</p>
        <?php else: ?>
          <dl class="vn-renewal-facts">
            <div><dt>سررسید</dt><dd><bdi><?= PersianDate::display($service['next_due_date']) ?></bdi></dd></div>
            <div><dt>دورهٔ تمدید</dt><dd><?= (int)(\VnServer\Core\PricingEngine::BILLING_CYCLES[$service['billing_cycle']]['months'] ?? 1) ?> ماهه</dd></div>
          </dl>
          <div class="vn-renewal-price">
            <?php if ($renewalInfo): ?>
              <span>قیمت تمدید</span>
              <strong><?= number_format(intdiv((int)$renewalInfo['amount'], 10)) ?> تومان</strong>
              <small><?= $renewalInfo['status'] ?></small>
            <?php else: ?>
              <p>برای استعلام مبلغ تمدید با پشتیبانی تماس بگیرید.</p>
            <?php endif; ?>
          </div>
          <?php if (isset($renewalInfo['pay_invoice_id'])): ?>
            <form method="post" action="/client/invoices/<?= $renewalInfo['pay_invoice_id'] ?>/pay">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($renewalInfo['csrf']) ?>">
              <button type="submit" class="vn-renewal-pay">پرداخت فاکتور تمدید</button>
            </form>
          <?php else: ?>
            <button type="button" class="vn-renewal-pay" disabled><?= $renewalUnavailable ?></button>
          <?php endif; ?>
          <?php if ($autoRenewMessage): ?><p role="status"><?= htmlspecialchars($autoRenewMessage) ?></p><?php endif; ?>
          <form method="post" action="<?= $servicePath ?>/auto-renew" class="vn-auto-renew">
            <?= \VnServer\Core\Csrf::field() ?>
            <input type="hidden" name="enabled" value="<?= $autoRenewEnabled ? '0' : '1' ?>">
            <input type="hidden" name="max_amount_irr" value="<?= $autoRenewOffer ?>">
            <button type="submit" role="switch" aria-checked="<?= $autoRenewEnabled ? 'true' : 'false' ?>"
              aria-describedby="auto-renew-terms"<?= !$autoRenewEnabled && !$canEnableAutoRenew ? ' disabled' : '' ?>>
              <strong>تمدید خودکار</strong>
              <span class="vn-renew-switch-state"><span aria-hidden="true"></span><?= $autoRenewEnabled ? 'روشن' : 'خاموش' ?></span>
            </button>
            <p id="auto-renew-terms">
              <?php if ($autoRenewEnabled || $canEnableAutoRenew): ?>
                از زمان صدور فاکتور، موجودی کیف پول هر ۶ ساعت بررسی می‌شود. سقف برداشت هر دوره
                <strong><?= number_format(intdiv($autoRenewEnabled ? (int)$service['auto_renew_limit_irr'] : $autoRenewOffer, 10)) ?> تومان</strong>
                است. اگر موجودی کافی نباشد یا مبلغ از سقف بیشتر شود، می‌توانید فاکتور را از درگاه پرداخت کنید.
              <?php else: ?>
                تمدید خودکار در وضعیت فعلی این سرویس قابل فعال‌سازی نیست.
              <?php endif; ?>
            </p>
          </form>
        <?php endif; ?>
        <?php if ($service['is_recurring'] || $canCancel): ?>
        <div class="vn-renewal-actions">
          <?php if ($service['is_recurring']): ?>
            <?php if ($service['status'] === 'suspended' && $service['suspend_reason'] !== 'billing_overdue'): ?>
              <a href="/client/tickets/new">پیگیری تعلیق با پشتیبانی</a>
            <?php else: ?>
              <a href="/client/invoices">مشاهدهٔ فاکتورها</a>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($canCancel): ?>
            <button type="button" id="open-cancel-service" class="vn-cancel-action" aria-haspopup="dialog" aria-controls="cancel-service">لغو سرویس</button>
          <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ($canCancel): ?>
          <dialog id="cancel-service" class="vn-cancel-dialog" aria-labelledby="cancel-service-title"<?= isset($_GET['cancel']) ? ' data-open-on-load' : '' ?>>
            <form method="post" action="<?= $servicePath ?>/cancel" class="space-y-4">
              <?= \VnServer\Core\Csrf::field() ?>
              <input type="hidden" name="mode" value="<?= $service['cancel_policy'] ?>">
              <input type="hidden" name="amount" value="<?= $refund ?>">
              <h2 id="cancel-service-title">لغو سرویس</h2>
              <p>سرویس <strong><bdi><?= htmlspecialchars($service['server_name']) ?></bdi></strong> فوراً لغو می‌شود و اطلاعات آن قابل بازیابی نیست.</p>
              <?php if ($service['cancel_policy'] === 'refund'): ?>
                <p>مبلغ بازگشتی به کیف پول <strong><?= number_format($refund / 10) ?> تومان</strong></p>
                <p>روز لغو جزو روزهای مصرف‌شده است. بازپرداخت از مبلغ پرداخت‌شده برای روزهای باقی‌مانده محاسبه می‌شود.</p>
              <?php else: ?>
                <p>این سرویس بدون بازپرداخت لغو می‌شود.</p>
              <?php endif; ?>
              <label class="vn-cancel-confirm"><input type="checkbox" name="confirmed" value="1" required> لغو فوری سرویس را تأیید می‌کنم.</label>
              <div class="vn-cancel-dialog-actions">
                <button type="button" id="close-cancel-service" autofocus>انصراف</button>
                <button type="submit" class="vn-cancel-action">لغو قطعی سرویس</button>
              </div>
            </form>
          </dialog>
        <?php endif; ?>
      </section>

    </div>

  </div>

<script src="/assets/js/server-access.js?v=2" defer></script>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/layout/footer.php'; ?>
