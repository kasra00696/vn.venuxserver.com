<?php
$pageTitle = 'تیکت ' . htmlspecialchars($ticket['ticket_number']) . ' | ونوکس سرور';
$showTicketChat = true;
$ticketTopbarTitle = 'گفت‌وگوی تیکت';
require_once __DIR__ . '/layout/header.php';
?>

<div class="max-w-4xl mx-auto w-full space-y-6 vn-customer-ticket-page">
  
  <!-- Breadcrumb & Ticket Header -->
  <div class="space-y-3">
    <a href="/client/tickets" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به لیست تیکت‌ها</span>
    </a>

    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2">
          <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)]">
            <?= htmlspecialchars($ticket['ticket_number']) ?>
          </span>
          <span class="text-xs text-[var(--text-muted)] font-mono">دپارتمان: <?= htmlspecialchars($ticket['department']) ?></span>
        </div>
        <h1 class="text-base sm:text-lg font-black text-[var(--text-primary)] mt-1.5">
          <?= htmlspecialchars($ticket['subject']) ?>
        </h1>
        <?php if (!empty($ticket['server_name'])): ?>
          <span class="text-xs text-[var(--text-secondary)] mt-0.5 block">
            سرویس مرتبط: <strong><?= htmlspecialchars($ticket['server_name']) ?></strong>
          </span>
        <?php endif; ?>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <?php
        $ticketStatus = $ticket['status'];
        $ticketBadgeSize = 'px-3 py-1 text-xs';
        require __DIR__ . '/partials/ticket-status.php';
        ?>
        <?php if ($ticketStatus !== 'closed'): ?>
          <form action="/client/tickets/<?= (int)$ticket['id'] ?>/close" method="post"
                onsubmit="return confirm('تیکت بسته شود؟ برای ادامهٔ این درخواست باید تیکت تازه‌ای ثبت کنید.')">
            <?= \VnServer\Core\Csrf::field() ?>
            <button type="submit" class="px-3 py-1.5 rounded-xl border border-[var(--border-subtle)] text-xs font-bold text-[var(--text-secondary)] hover:text-rose-600 hover:border-rose-400 cursor-pointer">
              بستن تیکت
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <section class="vn-ticket-chat" aria-labelledby="ticket-chat-title">
  <?php require dirname(__DIR__) . '/layout/ticket-chat.php'; ?>
  <!-- Post Reply Form -->
  <?php if ($ticket['status'] !== 'closed'): ?>
    <div class="vn-ticket-chat-composer">

      <form action="/client/tickets/<?= (int)$ticket['id'] ?>/reply" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
          <?= \VnServer\Core\Csrf::field() ?>
        <div class="space-y-1.5">
          <textarea name="message" aria-label="متن پاسخ" rows="2" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] focus:outline-none focus:border-[var(--accent-vivid)] text-[var(--text-primary)] text-xs leading-relaxed placeholder:text-[var(--text-muted)]" placeholder="پاسخ خود را بنویسید..." required></textarea>
        </div>

        <?php require dirname(__DIR__) . '/layout/ticket-attachment-input.php'; ?>

        <div class="flex justify-end pt-2">
          <button type="submit" class="px-6 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
            <span>ثبت پاسخ</span>
          </button>
        </div>
      </form>
    </div>
  <?php else: ?>
    <div class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-center text-xs text-[var(--text-muted)]">
      این تیکت بسته شده است. در صورت نیاز به پیگیری، تیکت جدیدی ارسال فرمایید.
    </div>
  <?php endif; ?>

  </section>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
