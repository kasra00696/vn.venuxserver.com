<?php
$storePage = true;
require_once __DIR__ . '/layout/header.php';
?>

<div class="store">
  <nav class="store-nav" aria-label="مسیر فروشگاه">
    <a href="/client">پیشخوان</a>
    <span aria-hidden="true">‹</span>
    <a href="/client/store">خرید سرویس</a>
    <a href="/client/services">سرویس‌های من</a>
  </nav>

  <header class="store-heading">
    <div>
      <h1><?= htmlspecialchars($activeGroup['name'] ?? 'خرید سرویس') ?></h1>
      <?php if (!empty($activeGroup['headline']) || !empty($activeGroup['description'])): ?>
        <p><?= htmlspecialchars($activeGroup['headline'] ?: $activeGroup['description']) ?></p>
      <?php endif; ?>
    </div>
    <?php if ($customOrderUrl): ?>
      <a href="<?= htmlspecialchars($customOrderUrl) ?>" class="store-custom">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 7h4m4 0h10M3 17h10m4 0h4"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></svg>
        ساخت سرور سفارشی
      </a>
    <?php endif; ?>
  </header>

  <?php if (!$planCards): ?>
    <p class="store-empty">
      در این گروه فعلاً پلن آماده‌ای برای خرید وجود ندارد.
      <?= $customOrderUrl ? 'برای انتخاب منابع دلخواه، «ساخت سرور سفارشی» را بزنید.' : 'گروه دیگری را انتخاب کنید.' ?>
    </p>
  <?php else: ?>
    <?php require dirname(__DIR__) . '/layout/plan-cards.php'; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
