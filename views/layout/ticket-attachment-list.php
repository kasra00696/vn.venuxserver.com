<?php $replyFiles = \VnServer\Core\TicketAttachments::forReply($reply); ?>
<?php if ($replyFiles): ?>
  <ul class="pt-2 border-t border-[var(--border-subtle)] space-y-1.5">
    <?php foreach ($replyFiles as $index => $file): ?>
      <li>
        <a href="/ticket-attachments/<?= (int)$reply['id'] ?>?file=<?= $index ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--accent-vivid)] hover:underline font-bold">
          <svg aria-hidden="true" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
          <bdi class="break-all"><?= htmlspecialchars($file['label'] ?? 'دانلود فایل پیوست', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></bdi>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
