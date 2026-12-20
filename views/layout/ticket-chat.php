<?php
use VnServer\Core\PersianDate;

$chatUrl = ($chatForStaff ? '/' . $adminSlug : '/client') . '/tickets/' . (int)$ticket['id'];
?>
<div class="vn-ticket-chat-bar">
  <h2 id="ticket-chat-title">گفت‌وگوی تیکت</h2>
  <nav aria-label="تاریخچهٔ گفت‌وگو">
    <?php if ($window->hasNext): ?><a href="<?= $chatUrl ?>?page=<?= $window->number + 1 ?>">پیام‌های قدیمی‌تر</a><?php endif; ?>
    <?php if ($window->number > 1): ?><a href="<?= $chatUrl ?>?page=<?= $window->number - 1 ?>">پیام‌های جدیدتر</a><?php endif; ?>
  </nav>
</div>
<div class="vn-ticket-chat-log" tabindex="0" role="region" aria-labelledby="ticket-chat-title"
     data-ticket-chat data-read-url="<?= $chatUrl ?>/read" data-csrf="<?= \VnServer\Core\Csrf::token() ?>"
     data-latest="<?= $window->number === 1 ? '1' : '0' ?>">
  <?php if (!$replies): ?>
    <p class="vn-ticket-chat-empty">پیامی در این بخش از گفت‌وگو نیست.</p>
  <?php endif; ?>
  <?php foreach ($replies as $reply): ?>
    <?php
    $replyId = (int)$reply['id'];
    $own = (bool)$reply['is_admin'] === $chatForStaff;
    $sender = $own ? 'شما' : ($chatForStaff ? 'مشتری' : 'پشتیبانی ونوکس');
    ?>
    <?php if ($replyId === $firstUnread): ?>
      <div class="vn-ticket-chat-unread" data-first-unread>پیام‌های خوانده‌نشده</div>
    <?php endif; ?>
    <article class="vn-ticket-message<?= $own ? ' vn-ticket-message-own' : '' ?>"
      <?php if (!$own && $replyId > $lastRead): ?>data-unread-reply="<?= $replyId ?>"<?php endif; ?>>
      <header>
        <strong><?= $sender ?></strong>
        <time dir="ltr"><?= PersianDate::display($reply['created_at'], 'H:i:s') ?></time>
      </header>
      <?php if ($reply['message'] !== ''): ?>
        <div class="vn-ticket-message-text" dir="auto"><?= htmlspecialchars($reply['message']) ?></div>
      <?php endif; ?>
      <?php require __DIR__ . '/ticket-attachment-list.php'; ?>
    </article>
  <?php endforeach; ?>
</div>
<script src="/assets/js/ticket-chat.js" defer></script>
