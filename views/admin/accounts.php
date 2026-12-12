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
    <?php array_unshift($accounts, ['id' => 0, 'username' => '', 'role' => 'support']); ?>
  <?php endif; ?>
  <?php foreach ($accounts as $entry): ?>
    <?php
    $creating = (int)$entry['id'] === 0;
    $isSelf = (int)$entry['id'] === (int)$account['id'];
    $selectedDepartments = \VnServer\Core\StaffAccess::departmentIds($entry);
    ?>
    <form method="post" action="/admin/accounts" class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm p-5 space-y-4">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" value="<?= (int)$entry['id'] ?>">
      <h2 class="font-bold"><?= $creating ? 'افزودن مدیر' : htmlspecialchars($entry['username']) ?></h2>
      <div class="grid gap-3 sm:grid-cols-2">
        <label>نام کاربری <input class="panel-field mt-1" dir="ltr" name="username" required minlength="3" maxlength="64" value="<?= htmlspecialchars($entry['username']) ?>"></label>
        <label><?= $creating ? 'رمز عبور' : 'رمز جدید' ?> <input class="panel-field mt-1" dir="ltr" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" <?= $creating || $account['must_change_password'] ? 'required' : 'placeholder="خالی برای حفظ رمز فعلی"' ?>></label>
      </div>
      <?php if (!$isSelf): ?>
        <label class="block">نوع مدیر
          <select class="panel-field mt-1" name="role">
            <option value="full" <?= $entry['role'] === 'full' ? 'selected' : '' ?>>ادمین کل</option>
            <option value="support" <?= $entry['role'] === 'support' ? 'selected' : '' ?>>ادمین ساپورت</option>
          </select>
        </label>
        <fieldset data-support-departments class="rounded-2xl border border-[var(--border-subtle)] p-3">
          <legend class="px-2 font-semibold">دپارتمان‌های ادمین ساپورت</legend>
          <?php if (!$departments): ?>
            <p class="text-sm">دپارتمانی برای انتخاب وجود ندارد.</p>
          <?php else: ?>
            <div class="grid gap-2 sm:grid-cols-2">
              <?php foreach ($departments as $department): ?>
                <label class="flex items-center gap-2">
                  <input type="checkbox" name="department_ids[]" value="<?= (int)$department['id'] ?>" <?= in_array((int)$department['id'], $selectedDepartments, true) ? 'checked' : '' ?>>
                  <?= htmlspecialchars($department['name']) ?>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </fieldset>
        <?php if (!$creating): ?>
          <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" <?= $entry['is_active'] ? 'checked' : '' ?>> حساب فعال</label>
        <?php endif; ?>
      <?php elseif (!$account['must_change_password']): ?>
        <p class="text-sm">ادمین کل (حساب شما)</p>
      <?php endif; ?>
      <button class="panel-button" type="submit"><?= $creating ? 'افزودن مدیر' : 'ذخیره تغییرات' ?></button>
    </form>
  <?php endforeach; ?>
</section>
<script>
  document.querySelectorAll('select[name="role"]').forEach((role) => {
    const departments = role.form.querySelector('[data-support-departments]');
    const updateDepartments = () => {
      departments.hidden = departments.disabled = role.value !== 'support';
    };
    role.addEventListener('change', updateDepartments);
    updateDepartments();
  });
</script>
<?php require __DIR__ . '/layout/footer.php'; ?>
