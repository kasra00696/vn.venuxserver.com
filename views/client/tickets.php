<?php
use VnServer\Core\PersianDate;

$pageTitle = 'تیکت‌های پشتیبانی | ونوکس سرور';
$ticketTopbarTitle = 'تیکت‌های پشتیبانی';
require_once __DIR__ . '/layout/header.php';
?>

<div class="vn-customer-tickets">
  <header class="vn-customer-ticket-heading">
    <div>
      <h1>تیکت‌های پشتیبانی</h1>
      <p>پیام‌های پشتیبانی را ببینید یا درخواست جدیدی ثبت کنید.</p>
    </div>
    <a href="/client/tickets/new" class="vn-ticket-new">
      <svg aria-hidden="true" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
      تیکت جدید
    </a>
  </header>

  <?php if (!$tickets): ?>
    <p class="vn-ticket-list-empty"><?= $window->number > 1 ? 'در این صفحه تیکتی وجود ندارد.' : 'هنوز تیکتی ثبت نکرده‌اید.' ?></p>
  <?php else: ?>
    <ul class="vn-ticket-list" role="list">
      <?php foreach ($tickets as $tk): ?>
        <li>
          <a class="vn-ticket-card" href="/client/tickets/<?= (int)$tk['id'] ?>">
            <div class="vn-ticket-card-top">
              <bdi class="vn-ticket-ref" dir="ltr"><?= htmlspecialchars($tk['ticket_number']) ?></bdi>
              <?php
              $ticketStatus = $tk['status'];
              $ticketBadgeSize = 'vn-ticket-card-status';
              require __DIR__ . '/partials/ticket-status.php';
              ?>
            </div>
            <h2><?= htmlspecialchars($tk['subject']) ?></h2>
            <div class="vn-ticket-card-details">
              <span><?= htmlspecialchars($tk['department_name'] ?? $tk['department']) ?></span>
              <?php if (!empty($tk['server_name'])): ?>
                <span>سرویس: <bdi><?= htmlspecialchars($tk['server_name']) ?></bdi></span>
              <?php endif; ?>
            </div>
            <div class="vn-ticket-card-bottom">
              <span>آخرین به‌روزرسانی <time dir="ltr"><?= PersianDate::display($tk['updated_at'], 'H:i') ?></time></span>
              <span class="vn-ticket-open">مشاهدهٔ تیکت
                <svg aria-hidden="true" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg>
              </span>
            </div>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php
  $pagination = $window;
  $paginationKey = 'page';
  $paginationLabel = 'صفحه‌بندی تیکت‌ها';
  $paginationParams = [];
  require dirname(__DIR__) . '/layout/pagination.php';
  ?>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
