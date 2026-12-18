<?php
use VnServer\Core\PersianDate;

$pageTitle = 'لاگ‌ها و رویدادهای سیستم | پنل ادمین';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';
$filter = $_GET['filter'] ?? 'all';
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <a href="/<?= $adminSlug ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به پیشخوان ادمین</span>
    </a>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
          لاگ‌های سیستم، اتوماسیون و عملیات ماژول‌ها
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          تاریخچه دستورات به Virtualizor، Pterodactyl، تراکنش‌های هسته و کران‌جاب‌ها
        </p>
      </div>

      <form action="/<?= $adminSlug ?>/logs/clear" method="POST" onsubmit="return confirm('آیا از پاکسازی تمام لاگ‌های قدیمی اطمینان دارید؟');" class="self-start sm:self-auto">
      <?= \VnServer\Core\Csrf::field() ?>
        <button type="submit" class="px-4 py-2 rounded-2xl border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500 text-rose-600 hover:text-white text-xs font-bold transition-colors flex items-center gap-1.5 cursor-pointer">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
          <span>پاکسازی لاگ‌های قدیمی</span>
        </button>
      </form>
    </div>
  </div>

  <!-- Filters Bar -->
  <div class="p-4 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex items-center gap-2 flex-wrap text-xs">
    <span class="text-xs font-bold text-[var(--text-muted)] ml-2">فیلتر کانال:</span>
    <a href="/<?= $adminSlug ?>/logs" class="px-3 py-1.5 rounded-xl border border-[var(--border-subtle)] <?= $filter === 'all' ? 'bg-[var(--accent-vivid)] text-white font-bold' : 'bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">همه لاگ‌ها</a>
    <a href="/<?= $adminSlug ?>/logs?filter=modules" class="px-3 py-1.5 rounded-xl border border-[var(--border-subtle)] <?= $filter === 'modules' ? 'bg-[var(--accent-vivid)] text-white font-bold' : 'bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">عملیات ماژول‌ها</a>
    <a href="/<?= $adminSlug ?>/logs?filter=cron" class="px-3 py-1.5 rounded-xl border border-[var(--border-subtle)] <?= $filter === 'cron' ? 'bg-[var(--accent-vivid)] text-white font-bold' : 'bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">کران‌جاب و تمدید</a>
    <a href="/<?= $adminSlug ?>/logs?filter=errors" class="px-3 py-1.5 rounded-xl border border-[var(--border-subtle)] <?= $filter === 'errors' ? 'bg-rose-600 text-white font-bold' : 'bg-[var(--bg-surface)] text-[var(--text-secondary)]' ?> transition-colors">فقط خطاها</a>
  </div>

  <!-- Logs Table -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <?php if (!empty($logFailed)): ?>
      <p role="alert">خواندن رویدادها ممکن نشد. دوباره تلاش کنید.</p>
    <?php elseif (empty($logs)): ?>
      <p class="py-12 text-center text-xs text-[var(--text-muted)]">هیچ لاگی در این دسته‌بندی یافت نشد.</p>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-right text-xs">
          <thead>
            <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th class="pb-3 pr-2">زمان</th>
              <th class="pb-3">کانال / ماژول</th>
              <th class="pb-3">نوع عملیات</th>
              <th class="pb-3">شرح رویداد</th>
              <th class="pb-3">وضعیت</th>
              <th class="pb-3 pl-2 text-left">Payload</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($logs as $log): ?>
              <tr class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td class="py-3.5 pr-2 font-mono text-[var(--text-muted)] text-[11px]">
                  <?= PersianDate::display($log['created_at'], 'H:i:s') ?>
                </td>

                <td class="py-3.5">
                  <span class="px-2 py-0.5 vn-badge text-[10px] font-bold bg-blue-500/10 text-blue-600">
                    <?= htmlspecialchars($log['channel']) ?>
                  </span>
                </td>

                <td class="py-3.5 font-mono font-bold text-[var(--text-primary)]">
                  <?= htmlspecialchars($log['action'] ?? $log['level'] ?? 'info') ?>
                </td>

                <td class="py-3.5 text-[var(--text-secondary)] max-w-md truncate">
                  <?= htmlspecialchars($log['message']) ?>
                  <?php if (!empty($log['service_id'])): ?>
                    <span class="font-mono text-[var(--accent-vivid)] mr-1">(#<?= $log['service_id'] ?>)</span>
                  <?php endif; ?>
                </td>

                <td class="py-3.5">
                  <?php [$label, $tone] = match ($log['level'] ?? '') {
                      'error' => ['خطا', 'rose'], 'warning' => ['هشدار', 'amber'],
                      'info' => ['اطلاعات', 'blue'], 'debug' => ['اشکال‌زدایی', 'gray'],
                      default => ['نامشخص', 'gray'],
                  }; ?>
                  <span class="vn-level vn-level-<?= $tone ?>"><?= $label ?></span>
                </td>

                <td class="py-3.5 pl-2 text-left">
                  <?php if (!empty($log['raw_response']) || !empty($log['raw_request']) || !empty($log['details'])): ?>
                    <button type="button" class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--accent-vivid)] text-[11px] font-bold text-[var(--text-primary)] transition-colors cursor-pointer" onclick='showLogDetails(<?= htmlspecialchars(json_encode(['created_at' => PersianDate::display($log['created_at'], 'H:i:s')] + $log, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8') ?>)'>
                      مشاهده
                    </button>
                  <?php else: ?>
                    <span class="text-[var(--text-muted)]">---</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<!-- Modal for Raw Payload View -->
<div id="log-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
  <div class="max-w-2xl w-full p-6 sm:p-8 rounded-3xl bg-[var(--bg-card)] border border-[var(--border-subtle)] shadow-2xl space-y-4 max-h-[85vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
      <h3 class="text-sm font-bold text-[var(--text-primary)]">جزئیات داده‌های خام لاگ (Raw Payload)</h3>
      <button type="button" onclick="closeLogModal()" class="w-7 h-7 rounded-lg border border-[var(--border-subtle)] flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-primary)] cursor-pointer">&times;</button>
    </div>

    <!-- Titanium Obsidian Container for Code/JSON -->
    <pre id="log-modal-content" class="p-4 rounded-2xl bg-[#0C1527] text-cyan-300 font-mono text-xs overflow-x-auto whitespace-pre-wrap break-all max-h-96 border border-slate-700/60"></pre>

    <div class="flex justify-end pt-2">
      <button type="button" onclick="closeLogModal()" class="px-5 py-2 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity cursor-pointer">
        بستن
      </button>
    </div>
  </div>
</div>

<script>
function showLogDetails(log) {
  const modal = document.getElementById('log-modal');
  const content = document.getElementById('log-modal-content');
  const displayData = {
    id: log.id,
    created_at: log.created_at,
    channel: log.channel,
    action: log.action || log.level,
    message: log.message,
    raw_request: log.raw_request || null,
    raw_response: log.raw_response || null,
    details: log.details || null
  };
  content.innerText = JSON.stringify(displayData, null, 2);
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

function closeLogModal() {
  const modal = document.getElementById('log-modal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
