<div class="flex items-center gap-1">
  <span draggable="true" data-reorder-grip title="برای تغییر ترتیب، این دستگیره را بکشید" class="items-center justify-center w-7 h-8 rounded-lg border border-[var(--border-subtle)]" aria-hidden="true">⠿</span>
  <?php foreach ([-1 => ['↑', 'before', 'بالا'], 1 => ['↓', 'after', 'پایین']] as $offset => [$symbol, $position, $direction]): ?>
    <?php $neighbor = $items[$index + $offset]['id'] ?? null; ?>
    <button type="submit" form="<?= $reorderForm ?>" name="move" value="<?= (int)$item['id'] ?>:<?= (int)$neighbor ?>:<?= $position ?>"
            <?= $neighbor === null ? 'disabled' : '' ?>
            aria-label="<?= $escape('انتقال ' . $item['name'] . ' به ' . $direction) ?>"
            title="<?= $escape('انتقال به ' . $direction) ?>" data-reorder-step
            class="w-7 h-8 rounded-lg border border-[var(--border-subtle)] hover:text-[var(--accent-vivid)]"><?= $symbol ?></button>
  <?php endforeach; ?>
</div>
