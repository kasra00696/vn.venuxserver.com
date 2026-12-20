<?php
use VnServer\Core\PersianDate;

$pageTitle = 'مدیریت مشتریان | ونوکس سرور';
require __DIR__ . '/layout/header.php';
?>
<section class="max-w-7xl mx-auto space-y-5">
  <header class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5 space-y-3">
    <h1 class="text-xl font-black">مدیریت مشتریان</h1>
    <p class="text-sm text-[var(--text-secondary)]">حساب‌های ونوکس Core با ورود ثبت‌شده در ونوکس سرور</p>
    <form method="get" action="/admin/customers" class="flex flex-wrap gap-2">
      <label class="grow min-w-48"><span class="sr-only">جستجوی مشتری</span><input class="panel-field" name="q" value="<?= htmlspecialchars($search) ?>" maxlength="100" placeholder="نام، ایمیل، شماره تماس یا شناسه"></label>
      <button class="panel-button">جستجو</button>
    </form>
  </header>
  <div class="overflow-x-auto rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5">
    <?php if (!$customers): ?>
      <p class="text-sm text-[var(--text-secondary)]">مشتری‌ای با این مشخصات پیدا نشد.</p>
    <?php else: ?>
      <table class="w-full min-w-[42rem] text-right text-sm">
        <thead class="text-[var(--text-secondary)]"><tr><th>حساب</th><th>ایمیل و تماس</th><th>آخرین ورود</th><th>پیگیری مشتری</th></tr></thead>
        <tbody class="divide-y divide-[var(--border-subtle)]">
        <?php foreach ($customers as $customer): ?>
          <tr>
            <td class="py-3"><strong><?= htmlspecialchars($customer['display_name'] ?: ($customer['username'] ?: 'مشتری')) ?></strong> <bdi>#<?= (int)$customer['id'] ?></bdi>
              <?php if ($customer['username'] && $customer['display_name'] !== $customer['username']): ?><small class="block text-[var(--text-muted)]"><bdi><?= htmlspecialchars($customer['username']) ?></bdi></small><?php endif; ?>
            </td>
            <td><bdi><?= htmlspecialchars($customer['email'] ?? '—') ?></bdi><small class="block"><bdi><?= htmlspecialchars($customer['phone'] ?? '—') ?></bdi></small></td>
            <td><bdi><?= PersianDate::display($customer['last_vnserver_login_at'], 'H:i:s') ?></bdi></td>
            <td><a class="font-bold text-[var(--accent-vivid)] hover:underline" href="/admin/services?customer=<?= (int)$customer['id'] ?>">مشاهدهٔ سرویس‌ها (<?= (int)$customer['service_count'] ?>)</a>
              <div class="flex gap-3 text-xs mt-1">
                <a class="hover:underline" href="/admin/services?tab=orders&amp;customer=<?= (int)$customer['id'] ?>">صف تحویل</a>
                <a class="hover:underline" href="/admin/tickets?customer=<?= (int)$customer['id'] ?>">تیکت‌ها</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
  <?php if ($page > 1 || $hasNext): ?>
    <nav class="flex gap-2" aria-label="صفحه‌های مشتریان">
      <?php if ($page > 1): ?><a class="panel-button" href="?<?= htmlspecialchars(http_build_query(['q'=>$search,'page'=>$page-1])) ?>">قبلی</a><?php endif; ?>
      <?php if ($hasNext): ?><a class="panel-button" href="?<?= htmlspecialchars(http_build_query(['q'=>$search,'page'=>$page+1])) ?>">بعدی</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
