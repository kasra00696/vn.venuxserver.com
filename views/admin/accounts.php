<?php
$pageTitle = 'مدیریت مدیران | ونوکس سرور';
require __DIR__ . '/layout/header.php';
$requiresPassword = (bool)$account['must_change_password'];
$departmentNames = array_column($departments, 'name', 'id');
$editors = $requiresPassword ? $accounts : [
    ['id' => 0, 'username' => '', 'role' => 'support'],
    ...$accounts,
];
?>
<section class="max-w-5xl mx-auto space-y-5">
  <header class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm p-5 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">مدیریت مدیران</h1>
    <?php if (!$requiresPassword): ?>
      <button class="panel-button" type="button" data-account-editor="account-editor-0">افزودن مدیر</button>
    <?php endif; ?>
  </header>
  <?php if ($requiresPassword): ?>
    <p class="p-4 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-sm text-[var(--text-secondary)]">برای فعال شدن پنل، رمز اولیهٔ حساب را تغییر دهید.</p>
  <?php else: ?>
    <div class="overflow-x-auto rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
      <table class="w-full text-right text-sm">
        <thead class="bg-[var(--bg-surface)] text-[var(--text-secondary)]">
          <tr>
            <th scope="col" class="px-4 py-3 whitespace-nowrap">نام کاربری</th>
            <th scope="col" class="px-4 py-3 whitespace-nowrap">نقش</th>
            <th scope="col" class="px-4 py-3 whitespace-nowrap">دپارتمان‌ها</th>
            <th scope="col" class="px-4 py-3 whitespace-nowrap">وضعیت</th>
            <th scope="col" class="px-4 py-3 whitespace-nowrap">عملیات</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border-subtle)]">
          <?php foreach ($accounts as $entry): ?>
            <?php
            $id = (int)$entry['id'];
            $isSelf = $id === (int)$account['id'];
            $isFull = $entry['role'] === 'full';
            $assignedDepartments = array_intersect_key($departmentNames, array_flip(\VnServer\Core\StaffAccess::departmentIds($entry)));
            ?>
            <tr>
              <th scope="row" class="px-4 py-3">
                <bdi><?= htmlspecialchars($entry['username']) ?></bdi>
                <?php if ($isSelf): ?><span class="text-xs text-[var(--text-muted)]">(شما)</span><?php endif; ?>
              </th>
              <td class="px-4 py-3 whitespace-nowrap"><?= $isFull ? 'ادمین کل' : 'ادمین ساپورت' ?></td>
              <td class="px-4 py-3"><?= $isFull ? 'همه' : htmlspecialchars($assignedDepartments ? implode('، ', $assignedDepartments) : 'بدون دپارتمان') ?></td>
              <td class="px-4 py-3 whitespace-nowrap"><?= $entry['is_active'] ? 'فعال' : 'غیرفعال' ?></td>
              <td class="px-4 py-3">
                <div class="flex items-center gap-2 whitespace-nowrap">
                  <button type="button" data-account-editor="account-editor-<?= $id ?>" class="px-3 py-1.5 rounded-xl border border-[var(--border-subtle)]">ویرایش</button>
                  <?php if (!$isSelf): ?>
                    <form method="post" action="/admin/accounts" data-delete-account="<?= htmlspecialchars($entry['username']) ?>">
                      <?= \VnServer\Core\Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= $id ?>">
                      <input type="hidden" name="action" value="delete">
                      <button type="submit" class="px-3 py-1.5 rounded-xl border border-rose-500/30 text-rose-600 hover:bg-rose-500/10">حذف</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php foreach ($editors as $entry): ?>
    <?php
    $id = (int)$entry['id'];
    $creating = $id === 0;
    $isSelf = $id === (int)$account['id'];
    $selectedDepartments = \VnServer\Core\StaffAccess::departmentIds($entry);
    ?>
    <?php if (!$requiresPassword): ?>
      <dialog id="account-editor-<?= $id ?>" aria-labelledby="account-editor-title-<?= $id ?>" class="account-editor rounded-3xl bg-[var(--bg-card)] text-[var(--text-primary)]">
    <?php endif; ?>
    <form method="post" action="/admin/accounts" class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm p-5 space-y-4">
      <?= \VnServer\Core\Csrf::field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">
      <h2 id="account-editor-title-<?= $id ?>" class="font-bold"><?= $creating ? 'افزودن مدیر' : htmlspecialchars($entry['username']) ?></h2>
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
      <?php elseif (!$requiresPassword): ?>
        <p class="text-sm">ادمین کل (حساب شما)</p>
      <?php endif; ?>
      <div class="flex items-center gap-3">
        <button class="panel-button" type="submit"><?= $creating ? 'افزودن مدیر' : 'ذخیره تغییرات' ?></button>
        <?php if (!$requiresPassword): ?>
          <button type="button" data-close-editor class="px-3 py-2">انصراف</button>
        <?php endif; ?>
      </div>
    </form>
    <?php if (!$requiresPassword): ?></dialog><?php endif; ?>
  <?php endforeach; ?>
</section>
<style>
  .account-editor {
    margin: auto;
    width: min(32rem, calc(100% - 2rem));
    max-height: 90vh;
    overflow-y: auto;
  }
  .account-editor::backdrop {
    background: rgb(0 0 0 / 50%);
  }
</style>
<script>
  document.querySelectorAll('[data-account-editor]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.accountEditor);
    button.addEventListener('click', () => dialog.showModal());
    dialog.querySelector('[data-close-editor]').addEventListener('click', () => dialog.close());
  });
  document.querySelectorAll('[data-delete-account]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(`حساب «${form.dataset.deleteAccount}» حذف شود؟`)) event.preventDefault();
    });
  });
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
