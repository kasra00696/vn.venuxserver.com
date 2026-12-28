<?php
use VnServer\Core\Csrf;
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
  <div id="database" class="grid gap-4 sm:grid-cols-2">
    <article class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 space-y-3">
      <h2 class="font-bold text-[var(--text-primary)]">دانلود دیتابیس</h2>
      <p class="text-sm text-[var(--text-secondary)]">نسخهٔ پشتیبان شامل داده‌های حساس سایت است. فایل را در محلی امن نگه دارید.</p>
      <a href="/admin/health/database/download" class="inline-flex px-4 py-2 rounded-xl bg-[var(--accent-vivid)] text-white text-sm font-bold">دانلود نسخهٔ پشتیبان</a>
    </article>
    <article class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 space-y-3">
      <h2 class="font-bold text-[var(--text-primary)]">بارگذاری و بازیابی دیتابیس</h2>
      <p class="text-sm text-[var(--text-secondary)]">فایل پشتیبان JSONL را که از این بخش دانلود کرده‌اید انتخاب کنید. پیش از بازیابی، از دیتابیس فعلی نسخهٔ پشتیبان بگیرید.</p>
      <form method="post" action="/admin/health/database/restore" enctype="multipart/form-data" class="space-y-3">
        <?= Csrf::field() ?>
        <label class="block text-sm text-[var(--text-primary)]">
          فایل پشتیبان
          <input type="file" name="backup" accept=".jsonl" required class="block w-full mt-1 text-sm">
        </label>
        <label class="flex items-start gap-2 text-sm text-[var(--text-primary)]">
          <input type="checkbox" name="confirm_restore" value="1" required class="mt-1">
          <span>تأیید می‌کنم که داده‌های فعلی جایگزین شوند و کاربران دوباره وارد شوند.</span>
        </label>
        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-700 text-white text-sm font-bold cursor-pointer">بارگذاری و بازیابی</button>
      </form>
    </article>
  </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
