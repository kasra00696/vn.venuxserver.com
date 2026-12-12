<?php require __DIR__ . '/layout/header.php'; ?>
<section class="max-w-4xl mx-auto w-full space-y-5">
  <a class="text-sm font-bold text-[var(--accent-vivid)]" href="/client/store<?= $group ? '?' . http_build_query(['group' => $group['slug']]) : '' ?>">بازگشت به فروشگاه</a>
  <h1 class="text-xl sm:text-2xl font-black text-[var(--text-primary)]">سفارش سرور سفارشی</h1>
  <?php if ($group): ?>
    <p class="text-sm text-[var(--text-secondary)]"><?= htmlspecialchars($group['name']) ?></p>
  <?php endif; ?>
  <?php require dirname(__DIR__) . '/layout/resource-quote.php'; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
