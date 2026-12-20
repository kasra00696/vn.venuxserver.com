<?php
use VnServer\Core\TicketAttachments;

$staffUpload = $staffUpload ?? false;
$fileLimit = TicketAttachments::uploadLimit($staffUpload);
$postLimit = TicketAttachments::postLimit();
?>
<div class="space-y-1.5">
  <label for="ticket-attachments" class="font-bold text-[var(--text-primary)] block">فایل‌های پیوست (اختیاری)</label>
  <input type="hidden" name="attachment_count">
  <input type="file" id="ticket-attachments" name="attachments[]" multiple
    accept="<?= TicketAttachments::accept() ?>" aria-describedby="ticket-attachment-help"
    data-max-files="<?= $staffUpload ? 0 : TicketAttachments::CUSTOMER_MAX_FILES ?>"
    data-max-bytes="<?= $fileLimit ?>"
    data-server-files="<?= (int)ini_get('max_file_uploads') ?>"
    data-server-post-bytes="<?= $postLimit ?>"
    class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-secondary)] text-xs file:mr-3 file:py-1 file:px-3 file:rounded-xl file:border-0 file:bg-[var(--accent-vivid)] file:text-white file:text-xs file:font-bold">
  <p id="ticket-attachment-help" class="text-[11px] text-[var(--text-muted)]">
    می‌توانید به‌جای متن، فایل پیوست کنید.
    <?php if (!$staffUpload): ?>حداکثر ۳ فایل برای هر پیام.<?php endif; ?>
    <?php if ($fileLimit > 0): ?>سقف هر فایل <?= rtrim(rtrim(number_format($fileLimit / 1048576, 3, '.', ''), '0'), '.') ?> مگابایت است.<?php endif; ?>
    فرمت‌ها: JPG، PNG، GIF، PDF، TXT، LOG و ZIP.
  </p>
</div>
<script src="/assets/js/ticket-attachments.js?v=3" defer></script>
