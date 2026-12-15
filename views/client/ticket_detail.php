<?php
$pageTitle = 'تیکت ' . htmlspecialchars($ticket['ticket_number']) . ' | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
?>

<div class="max-w-4xl mx-auto w-full space-y-6">
  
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

      <div>
        <?php if ($ticket['status'] === 'answered'): ?>
          <span class="px-3 py-1 vn-badge text-xs font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
            پاسخ کارشناس
          </span>
        <?php elseif ($ticket['status'] === 'open'): ?>
          <span class="px-3 py-1 vn-badge text-xs font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">
            در انتظار پاسخ
          </span>
        <?php elseif ($ticket['status'] === 'customer_reply'): ?>
          <span class="px-3 py-1 vn-badge text-xs font-bold bg-purple-500/10 text-purple-600 border border-purple-500/20">
            پاسخ مشتری
          </span>
        <?php else: ?>
          <span class="px-3 py-1 vn-badge text-xs font-bold bg-slate-500/10 text-slate-500 border border-slate-500/20">
            بسته شده
          </span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Replies Timeline -->
  <div class="space-y-4">
    <?php foreach ($replies as $reply): ?>
      <?php $isAdmin = (bool)$reply['is_admin']; ?>
      <div class="p-5 rounded-3xl border <?= $isAdmin ? 'border-blue-500/30 bg-blue-500/5 sm:mr-8' : 'border-[var(--border-subtle)] bg-[var(--bg-card)] sm:ml-8' ?> shadow-sm space-y-3">
        
        <!-- Reply Sender Header -->
        <div class="flex items-center justify-between pb-2.5 border-b border-[var(--border-subtle)]">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl <?= $isAdmin ? 'bg-blue-600 text-white' : 'bg-[var(--bg-surface)] text-[var(--text-secondary)] border border-[var(--border-subtle)]' ?> flex items-center justify-center font-bold text-xs shrink-0">
              <?php if ($isAdmin): ?>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
              <?php else: ?>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
              <?php endif; ?>
            </div>
            <div>
              <div class="flex items-center gap-1.5">
                <span class="font-bold text-xs text-[var(--text-primary)]">
                  <?= $isAdmin ? 'پشتیبانی فنی ونوکس سرور' : 'شما (کاربر)' ?>
                </span>
                <?php if ($isAdmin): ?>
                  <span class="px-2 py-0.2 vn-badge text-[9px] font-bold bg-blue-600 text-white">STAFF</span>
                <?php endif; ?>
              </div>
              <span class="text-[10px] text-[var(--text-muted)] font-mono block">
                <?= htmlspecialchars($reply['created_at']) ?>
              </span>
            </div>
          </div>
        </div>

        <!-- Reply Message Body -->
        <div class="text-xs text-[var(--text-primary)] leading-relaxed whitespace-pre-line font-normal">
          <?= htmlspecialchars($reply['message']) ?>
        </div>

        <!-- Attachment -->
        <?php if (!empty($reply['attachment_path'])): ?>
          <div class="pt-2 border-t border-[var(--border-subtle)]">
            <a href="/ticket-attachments/<?= (int)$reply['id'] ?>" target="_blank" class="inline-flex items-center gap-1.5 text-xs text-[var(--accent-vivid)] hover:underline font-bold">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
              <span>مشاهده و دانلود فایل پیوست</span>
            </a>
          </div>
        <?php endif; ?>

      </div>
    <?php endforeach; ?>
  </div>

  <!-- Post Reply Form -->
  <?php if ($ticket['status'] !== 'closed'): ?>
    <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
      <div class="flex items-center gap-2 pb-2 border-b border-[var(--border-subtle)]">
        <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path></svg>
        <h3 class="text-sm font-bold text-[var(--text-primary)]">ارسال پاسخ جدید</h3>
      </div>

      <form action="/client/tickets/<?= (int)$ticket['id'] ?>/reply" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
          <?= \VnServer\Core\Csrf::field() ?>
        <div class="space-y-1.5">
          <textarea name="message" rows="5" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] focus:outline-none focus:border-[var(--accent-vivid)] text-[var(--text-primary)] text-xs leading-relaxed placeholder:text-[var(--text-muted)]" placeholder="پاسخ خود را بنویسید..." required></textarea>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">افزودن فایل پیوست جدید (اختیاری):</label>
          <input type="file" name="attachment" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-secondary)] text-xs file:mr-3 file:py-1 file:px-3 file:rounded-xl file:border-0 file:bg-[var(--accent-vivid)] file:text-white file:text-xs file:font-bold">
        </div>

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

</div>

<?php
$pagination = $window;
$paginationKey = 'page';
$paginationLabel = 'صفحه‌بندی';
$paginationParams = [];
require dirname(__DIR__) . '/layout/pagination.php';
require_once __DIR__ . '/layout/footer.php'; ?>
