<?php require __DIR__ . '/layout/header.php'; ?>
<section class="max-w-4xl mx-auto w-full space-y-5">
  <a class="text-sm font-bold text-[var(--accent-vivid)]" href="/client/store<?= $group ? '?' . http_build_query(['group' => $group['slug']]) : '' ?>">بازگشت به فروشگاه</a>
  <h1 class="text-xl sm:text-2xl font-black text-[var(--text-primary)]">سفارش سرور سفارشی</h1>
  <?php if ($group): ?>
    <p class="text-sm text-[var(--text-secondary)]"><?= htmlspecialchars($group['name']) ?></p>
  <?php endif; ?>
  <?php if ($serverLinks): ?>
    <nav aria-label="سرورهای ساخت اختصاصی" class="flex flex-wrap gap-2 text-sm">
      <?php foreach ($serverLinks as $link): ?>
        <a href="<?= htmlspecialchars($link['url']) ?>" class="rounded-xl border border-[var(--border-subtle)] px-3 py-2"
           <?= $baseProduct && $link['url'] === \VnServer\Core\SalesCatalog::customUrl($baseProduct['group_slug'], (int)$baseProduct['server_id']) ? 'aria-current="page"' : '' ?>>
          <?= htmlspecialchars($link['group']) ?> · سرور <?= \VnServer\Core\PersianDate::digits((string)$link['id']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
  <?php require dirname(__DIR__) . '/layout/resource-quote.php'; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
