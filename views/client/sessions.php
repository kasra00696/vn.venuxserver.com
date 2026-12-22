<?php
use VnServer\Core\PersianDate;

use VnServer\Core\Csrf;

require __DIR__ . '/layout/header.php';
$timezone = new DateTimeZone('Asia/Tehran');
?>

<div class="max-w-7xl mx-auto w-full space-y-5">
  <div class="space-y-2">
    <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">نشست‌های حساب</h1>
    <p class="text-xs text-[var(--text-secondary)]">مرورگرهایی که در پرتال ونوکس سرور به حساب شما وارد شده‌اند. زمان‌ها به وقت تهران نمایش داده می‌شوند.</p>
  </div>

  <?php if (!$sessions): ?>
    <p class="p-5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-sm text-[var(--text-secondary)]">نشست فعالی برای نمایش وجود ندارد.</p>
  <?php else: ?>
    <ul class="space-y-3">
      <?php foreach ($sessions as $session): ?>
        <?php $isCurrent = (int)$session['id'] === $currentSessionId; ?>
        <li class="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
          <div class="space-y-3">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-sm font-bold text-[var(--text-primary)]"><bdi><?= htmlspecialchars($session['device'] ?: 'مرورگر ناشناس') ?></bdi></span>
              <?php if ($isCurrent): ?>
                <span class="vn-badge px-2 py-0.5 text-xs font-bold bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)]">نشست فعلی</span>
              <?php endif; ?>
            </div>
            <dl class="flex flex-wrap gap-x-6 gap-y-2 text-xs">
              <div>
                <dt class="text-[var(--text-muted)]">آدرس IP</dt>
                <dd class="mt-1 text-[var(--text-secondary)]"><bdi><?= htmlspecialchars($session['ip_address'] ?? 'نامشخص') ?></bdi></dd>
              </div>
              <?php foreach (['created_at' => 'زمان ورود', 'last_seen_at' => 'آخرین فعالیت'] as $field => $label): ?>
                <?php $date = (new DateTimeImmutable('@' . $session[$field]))->setTimezone($timezone); ?>
                <div>
                  <dt class="text-[var(--text-muted)]"><?= $label ?></dt>
                  <dd class="mt-1 text-[var(--text-secondary)]"><time datetime="<?= $date->format(DATE_ATOM) ?>" dir="ltr"><?= PersianDate::display($date, 'H:i') ?></time></dd>
                </div>
              <?php endforeach; ?>
            </dl>
          </div>
          <form method="post" action="<?= $isCurrent ? '/auth/logout' : '/client/sessions/revoke' ?>">
            <?= Csrf::field() ?>
            <?php if (!$isCurrent): ?>
              <input type="hidden" name="session_id" value="<?= (int)$session['id'] ?>">
            <?php endif; ?>
            <button type="submit" class="px-3.5 py-2 rounded-xl border border-rose-500/20 bg-rose-500/10 text-xs font-bold text-rose-700 dark:text-rose-300 hover:opacity-90 transition-opacity cursor-pointer">
              <?= $isCurrent ? 'خروج از همهٔ سایت‌ها و دستگاه‌ها' : 'خروج از این نشست' ?>
            </button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
