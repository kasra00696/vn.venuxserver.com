<?php
$storeGroupSlug = $group['slug'] ?? null;
$groupStoreUrl = '/client/store' . ($group ? '?' . http_build_query(['group' => $storeGroupSlug]) : '');
require __DIR__ . '/layout/header.php';
?>
<section class="max-w-4xl mx-auto w-full space-y-5">
  <a class="text-sm font-bold text-[var(--accent-vivid)]" href="<?= htmlspecialchars($groupStoreUrl) ?>"><?= $group ? 'بازگشت به پلن‌های این گروه' : 'بازگشت به فروشگاه' ?></a>
  <h1 class="text-xl sm:text-2xl font-black text-[var(--text-primary)]">سفارش سرور سفارشی</h1>
  <?php if ($group): ?>
    <p class="text-sm text-[var(--text-secondary)]"><?= htmlspecialchars($group['name']) ?></p>
  <?php endif; ?>
  <?php if (count($serverLinks) > 1 || (!$baseProduct && $serverLinks)): ?>
    <nav aria-label="سرورهای قابل سفارش این گروه" class="flex flex-wrap gap-2 text-sm">
      <?php foreach ($serverLinks as $link): ?>
        <?php $selected = $link['id'] === ($baseProduct['server_id'] ?? null); ?>
        <a href="<?= htmlspecialchars($link['url']) ?>" class="rounded-xl border px-3 py-2 <?= $selected ? 'border-[var(--accent-vivid)] text-[var(--accent-vivid)]' : 'border-[var(--border-subtle)]' ?>"
           <?= $selected ? 'aria-current="page"' : '' ?>>
          سرور <?= \VnServer\Core\PersianDate::digits((string)$link['id']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
  <?php require dirname(__DIR__) . '/layout/resource-quote.php'; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
