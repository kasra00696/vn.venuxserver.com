<?php
$pageTitle = 'مدیریت مدیران | ونوکس سرور';
require __DIR__ . '/layout/header.php';
?>
<section class="max-w-5xl mx-auto space-y-5">
  <header class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm p-5">
    <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">مدیریت مدیران</h1>
  </header>
  <?php if ($account['must_change_password']): ?>
    <p class="p-4 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-sm text-[var(--text-secondary)]">برای فعال شدن پنل، رمز اولیهٔ حساب را تغییر دهید.</p>
  <?php else: ?>
    <form method="post" action="/admin/accounts" class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm p-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] items-end">
      <?= \VnServer\Core\Csrf::field() ?>
      <label>نام کاربری مدیر جدید <input class="panel-field mt-1" dir="ltr" name="username" required minlength="3" maxlength="64" autocomplete="off"></label>
      <label>رمز عبور <input class="panel-field mt-1" dir="ltr" name="password" type="password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
      <button class="panel-button" type="submit">افزودن مدیر</button>
    </form>
  <?php endif; ?>
  <?php foreach ($accounts as $entry): ?>
    <form method="post" action="/admin/accounts" class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm p-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] items-end">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" value="<?= (int)$entry['id'] ?>">
      <label>نام کاربری <input class="panel-field mt-1" dir="ltr" name="username" required minlength="3" maxlength="64" value="<?= htmlspecialchars($entry['username']) ?>"></label>
      <label>رمز جدید <input class="panel-field mt-1" dir="ltr" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" <?= $account['must_change_password'] ? 'required' : 'placeholder="خالی برای حفظ رمز فعلی"' ?>></label>
      <button class="panel-button" type="submit">ذخیره تغییرات</button>
    </form>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
