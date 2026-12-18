<?php
use VnServer\Core\PersianDate;

$pageTitle = 'سلامت سامانه | پنل مدیریت';
require __DIR__ . '/layout/header.php';
?>
<section class="max-w-5xl mx-auto w-full space-y-5">
  <h1 class="text-xl sm:text-2xl font-black text-[var(--text-primary)]">سلامت سامانه</h1>
  <p class="text-sm text-[var(--text-secondary)]">آخرین سنجش (به وقت تهران) · <bdi dir="ltr"><?= PersianDate::display($checkedAt, 'H:i:s') ?></bdi></p>
  <div class="grid gap-4 sm:grid-cols-2">
    <?php foreach ($checks as $name => [$state, $description]): ?>
      <article class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 space-y-2">
        <h2 class="font-bold text-[var(--text-primary)]"><?= htmlspecialchars($name) ?></h2>
        <p class="font-bold text-sm text-[var(--text-primary)]"><?= htmlspecialchars($state) ?></p>
        <p class="text-sm text-[var(--text-secondary)]"><?= htmlspecialchars($description) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
