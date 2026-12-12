<section id="<?= htmlspecialchars($catalogId) ?>" class="max-w-7xl mx-auto px-4 sm:px-6 mb-16 w-full">
  <h2 class="text-xl sm:text-2xl font-black text-[var(--text-primary)] mb-5"><?= htmlspecialchars($catalogTitle) ?></h2>
  <?php if (!$catalogProducts): ?>
    <p class="text-[var(--text-secondary)]">در حال حاضر پلنی در این دسته برای خرید آنلاین آماده نیست.</p>
    <?php if ($catalogId !== 'servers'): ?>
      <a class="font-bold text-[var(--accent-vivid)]" href="/configure#servers">مشاهدهٔ همهٔ پلن‌های فعال</a>
    <?php endif; ?>
  <?php else: ?>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($catalogProducts as $plan): ?>
        <article class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 space-y-4">
          <h3 class="font-bold text-[var(--text-primary)]"><?= htmlspecialchars($plan['name']) ?></h3>
          <dl class="space-y-2 text-sm text-[var(--text-secondary)]">
            <div class="flex justify-between"><dt>پردازنده</dt><dd><?= (int)$plan['default_cpu'] ?> هسته</dd></div>
            <div class="flex justify-between"><dt>حافظه</dt><dd><?= (int)$plan['default_ram_gb'] ?> گیگابایت</dd></div>
            <div class="flex justify-between"><dt>فضای ذخیره‌سازی</dt><dd><?= (int)$plan['default_disk_gb'] ?> گیگابایت</dd></div>
          </dl>
          <a class="inline-flex rounded-xl bg-[var(--accent-vivid)] px-4 py-2 text-sm font-bold text-white" href="<?= htmlspecialchars(\VnServer\Core\SalesCatalog::checkoutUrl($plan)) ?>">
            قیمت و سفارش <span class="sr-only"><?= htmlspecialchars($plan['name']) ?></span>
          </a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
