<?php
use VnServer\Core\PersianDate;

$pageTitle = 'مدیریت سرور ' . htmlspecialchars($service['server_name']) . ' | ونوکس سرور';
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

  <?php
  $servicePath = '/client/services/' . (int)$service['id'];
  if ($canCancel): ?>
    <details id="cancel-service" style="scroll-margin-top:6rem" class="p-4 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-sm"<?= isset($_GET['cancel']) ? ' open' : '' ?>>
      <summary class="cursor-pointer font-bold text-rose-600">لغو سرویس</summary>
      <form class="space-y-3 mt-4" method="post" action="<?= $servicePath ?>/cancel">
        <?= \VnServer\Core\Csrf::field() ?>
        <input type="hidden" name="mode" value="<?= $service['cancel_policy'] ?>">
        <input type="hidden" name="amount" value="<?= $refund ?>">
        <?php if ($service['cancel_policy'] === 'refund'): ?>
          <p>مبلغ بازگشتی به کیف پول <strong><?= number_format($refund / 10) ?> تومان</strong></p>
          <p class="text-xs text-[var(--text-secondary)]">روز لغو جزو روزهای مصرف‌شده است. مبلغ روزهای باقی‌مانده از پرداخت واقعی هر دوره محاسبه می‌شود.</p>
        <?php else: ?>
          <p>این سرویس بدون بازپرداخت لغو می‌شود.</p>
        <?php endif; ?>
        <label class="flex items-center gap-2"><input type="checkbox" name="confirmed" value="1" required> لغو فوری سرویس و حذف دائمی اطلاعات آن را تأیید می‌کنم.</label>
        <button type="submit" class="panel-button">لغو قطعی سرویس</button>
      </form>
    </details>
  <?php endif;
  if (isset($moduleView)) require $moduleView;
  if ($showOverview ?? true):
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
          <a href="<?= htmlspecialchars($act['url']) ?>" target="<?= $act['target'] ?? '_self' ?>" class="px-4 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity">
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
    <div class="lg:col-span-8 space-y-6">
      
      <!-- TITANIUM OBSIDIAN CREDENTIALS CARD (#0C1527 with #FFFFFF text in both themes) -->
      <div id="server-access" class="p-6 sm:p-8 rounded-3xl bg-[#0C1527] text-white border border-slate-700/60 shadow-xl space-y-5 relative overflow-hidden">
        <div class="absolute -top-10 -left-10 w-32 h-32 bg-blue-500/20 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex items-center justify-between pb-3 border-b border-slate-700/60">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            <h3 class="text-sm font-bold text-white">اطلاعات امنیتی و دسترسی مستقیم به سرور</h3>
          </div>
        </div>

        <div class="space-y-3.5 text-xs">
          <!-- Main IP -->
          <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
            <span class="text-slate-300 font-medium">آدرس IP سرور:</span>
            <div class="flex items-center gap-2">
              <span id="ip-address-val" class="font-mono text-cyan-400 font-bold text-sm tracking-wider select-all">
                <?= htmlspecialchars($service['ip_address'] ?? 'در انتظار تخصیص IP') ?>
              </span>
              <button type="button" onclick="copyToClipboard('<?= htmlspecialchars($service['ip_address'] ?? '') ?>', 'آدرس IP')" class="p-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[10px] cursor-pointer" title="کپی IP">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
              </button>
            </div>
          </div>

          <?php if (isset($accessView)) require $accessView; ?>
        </div>
      </div>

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
            <span class="text-[10px] text-emerald-600 font-mono mt-0.5 block">فرکانس بالا</span>
          </div>

          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
            <span class="text-[10px] text-[var(--text-muted)] block">حافظه رم</span>
            <span class="text-base font-black font-mono text-[var(--text-primary)] block mt-1"><?= $specs['ram_gb'] ?? 4 ?> GB</span>
            <span class="text-[10px] text-blue-600 font-mono mt-0.5 block">DDR5 ECC</span>
          </div>

          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
            <span class="text-[10px] text-[var(--text-muted)] block">فضای دیسک</span>
            <span class="text-base font-black font-mono text-[var(--text-primary)] block mt-1"><?= $specs['disk_gb'] ?? 40 ?> GB</span>
            <span class="text-[10px] text-purple-600 font-mono mt-0.5 block"><?= strtoupper($specs['disk_type'] ?? 'nvme') ?> Gen4</span>
          </div>

          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
            <span class="text-[10px] text-[var(--text-muted)] block">آدرس IPv4</span>
            <span class="text-base font-black font-mono text-[var(--text-primary)] block mt-1"><?= $specs['ips'] ?? 1 ?> عدد</span>
            <span class="text-[10px] text-emerald-600 font-mono mt-0.5 block">Anti-DDoS</span>
          </div>
        </div>
      </div>

    </div>

    <!-- Right Column: Billing & Renewal (Span 4) -->
    <div class="lg:col-span-4 space-y-6">
      
      <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
        <h3 class="text-sm font-bold text-[var(--text-primary)] pb-2 border-b border-[var(--border-subtle)]">
          وضعیت تمدید و صورتحساب
        </h3>

        <?php if (!$service['is_recurring']): ?>
          <p>خرید یک‌باره · این سرویس تمدید دوره‌ای ندارد.</p>
        <?php else: ?>
          <div class="vn-focus">
            <span>سررسید <bdi><?= PersianDate::display($service['next_due_date']) ?></bdi> · دورهٔ <?= (int)(\VnServer\Core\PricingEngine::BILLING_CYCLES[$service['billing_cycle']]['months'] ?? 1) ?> ماهه</span>
            <?php if ($renewalInfo): ?>
              <strong><?= $renewalInfo['label'] ?> · <?= number_format($renewalInfo['amount'] / 10) ?> تومان</strong>
            <?php else: ?><span>برای استعلام مبلغ با پشتیبانی تماس بگیرید.</span><?php endif; ?>
            <?php if ($service['status'] === 'suspended' && $service['suspend_reason'] !== 'billing_overdue'): ?>
              <a href="/client/tickets/new">پیگیری تعلیق با پشتیبانی</a>
            <?php else: ?>
              <a href="/client/invoices">مشاهدهٔ فاکتورها و پرداخت تمدید</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>

  </div>

</div>

<div id="toast-notify" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 px-5 py-3 rounded-2xl bg-slate-900 border border-emerald-500/40 text-emerald-300 text-xs font-bold shadow-2xl transition-all duration-300 opacity-0 pointer-events-none flex items-center gap-2">
  <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
  <span id="toast-text">کپی شد!</span>
</div>

<script>
function showToast(msg) {
  const toast = document.getElementById('toast-notify');
  const txt = document.getElementById('toast-text');
  if (toast && txt) {
    txt.innerText = msg;
    toast.classList.remove('opacity-0', 'pointer-events-none');
    toast.classList.add('opacity-100');
    setTimeout(() => {
      toast.classList.remove('opacity-100');
      toast.classList.add('opacity-0', 'pointer-events-none');
    }, 3000);
  }
}

function copyToClipboard(text, label) {
  if (!text) return;
  navigator.clipboard.writeText(text).then(() => {
    showToast(`${label} با موفقیت در کلیپ‌بورد کپی شد.`);
  }).catch(() => {
    const ta = document.createElement('textarea');
    ta.value = text;
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    document.body.removeChild(ta);
    showToast(`${label} در کلیپ‌بورد کپی شد.`);
  });
}



function togglePasswordVisibility() {
  const text = document.getElementById('pwd-text');
  if (text) {
    if (text.classList.contains('blur-sm')) {
      text.classList.remove('blur-sm');
    } else {
      text.classList.add('blur-sm');
    }
  }
}
</script>

<?php endif; ?>
<?php require_once __DIR__ . '/layout/footer.php'; ?>
