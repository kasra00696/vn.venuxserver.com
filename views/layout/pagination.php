<?php if ($pagination->number > 1 || $pagination->hasNext): ?>
  <nav aria-label="<?= htmlspecialchars($paginationLabel) ?>" class="flex flex-wrap items-center gap-3 pt-4 text-sm">
    <?php if ($pagination->number > 1): ?>
      <a class="font-bold text-[var(--accent-vivid)]" href="?<?= htmlspecialchars(http_build_query([$paginationKey => $pagination->number - 1] + $paginationParams) . ($paginationFragment ?? '')) ?>">صفحهٔ قبل</a>
    <?php endif; ?>
    <span class="text-[var(--text-secondary)]">صفحهٔ <?= $pagination->number ?></span>
    <?php if ($pagination->hasNext): ?>
      <a class="font-bold text-[var(--accent-vivid)]" href="?<?= htmlspecialchars(http_build_query([$paginationKey => $pagination->number + 1] + $paginationParams) . ($paginationFragment ?? '')) ?>">صفحهٔ بعد</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
