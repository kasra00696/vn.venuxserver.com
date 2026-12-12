<?php
$pageTitle = 'مدیریت سرورهای فعال و زیرساخت | پنل ادمین';
require_once __DIR__ . '/layout/header.php';
$adminSlug = $adminSlug ?? 'vx-manage-x79';
?>

<div class="max-w-7xl mx-auto w-full space-y-6">
  
  <!-- Breadcrumb & Header -->
  <div class="space-y-2">
    <a href="/<?= $adminSlug ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به پیشخوان ادمین</span>
    </a>
    <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
      مدیریت سرورهای زیرساخت و مشتریان
    </h1>
    <p class="text-xs text-[var(--text-secondary)]">
      نظارت بر سرورهای Pterodactyl و Virtualizor با امکان ساسپند دستی، رفع تعلیق و حذف دائمی
    </p>
    <?php if ($customerId): ?>
      <p class="text-xs">فیلتر مشتری #<?= (int)$customerId ?> · <a class="text-[var(--accent-vivid)]" href="/admin/services">نمایش همهٔ سرویس‌ها</a></p>
    <?php endif; ?>
  </div>

  <?php if ($deliveryOrders || $orderPage->number > 1): ?>
    <section class="rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm p-4 sm:p-6 space-y-3">
      <h2 class="text-sm font-bold text-[var(--text-primary)]">سفارش‌های باز و نیازمند بررسی</h2>
      <?php foreach ($deliveryOrders as $order): ?>
        <?php
        [$label, $tone] = match ($order['delivery_state']) {
            'queued' => ['در صف ساخت', 'info'],
            'creating' => $order['stale'] ? ['ساخت نیازمند بررسی', 'warning'] : ['در حال ساخت', 'info'],
            'verifying' => ['در انتظار تأیید سرور', 'info'],
            'review' => ['نیازمند بررسی', 'warning'],
            'payment_expired' => ['مهلت پرداخت پایان یافته', 'neutral'],
            default => ['وضعیت تحویل ثبت نشده', 'neutral'],
        };
        ?>
        <div class="min-w-0 p-3 sm:p-4 border border-[var(--border-subtle)] rounded-2xl bg-[var(--bg-surface)]">
          <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <code dir="ltr" class="min-w-0 max-w-full break-all text-[var(--text-primary)]"><?= htmlspecialchars($order['order_number']) ?></code>
            <div class="flex flex-wrap items-center gap-2">
              <span class="panel-tag panel-tag--<?= $tone ?>"><?= $label ?></span>
              <span class="text-[var(--text-secondary)]"><?= (int)$order['delivery_attempts'] ?> تلاش</span>
            </div>
          </div>
          <p class="mt-2 text-xs text-[var(--text-secondary)]">
            <?= htmlspecialchars($order['product_name']) ?> · مشتری #<?= (int)$order['user_id'] ?> · <?= number_format((int)$order['total_amount_irr'] / 10) ?> تومان
            · <?= $order['payment_status'] === 'paid' ? 'پرداخت تأییدشده' : 'پرداخت نیازمند استعلام' ?>
          </p>
          <?php if (!empty($order['delivery_error'])): ?>
            <p class="mt-2 text-sm text-[var(--text-primary)]"><?= htmlspecialchars($order['delivery_error']) ?></p>
          <?php elseif ($order['delivery_state'] === 'queued' && !(int)$order['delivery_attempts']): ?>
            <p class="mt-2 text-xs text-[var(--text-secondary)]">هنوز هیچ تلاش ساختی ثبت نشده است. می‌توانید ساخت را همین حالا اجرا کنید.</p>
          <?php endif; ?>
          <?php if ($order['delivery_state'] === 'queued' && $order['payment_status'] === 'paid'): ?>
            <form method="post" action="/admin/orders/<?= (int)$order['id'] ?>/deliver" class="mt-3">
              <?= \VnServer\Core\Csrf::field() ?>
              <button class="panel-button" name="action" value="run">اجرای ساخت همین حالا</button>
            </form>
          <?php elseif ($order['delivery_state'] === 'verifying' && $order['payment_status'] === 'paid'): ?>
            <form method="post" action="/admin/orders/<?= (int)$order['id'] ?>/deliver" class="mt-3">
              <?= \VnServer\Core\Csrf::field() ?>
              <button class="panel-button" name="action" value="verify">استعلام آمادگی و تحویل سرور</button>
            </form>
          <?php elseif ($order['payment_status'] !== 'paid' && $order['payment_method'] === 'gateway' && $order['core_invoice_num']): ?>
            <form method="post" action="/admin/orders/<?= (int)$order['id'] ?>/deliver" class="mt-3">
              <?= \VnServer\Core\Csrf::field() ?>
              <button class="panel-button" name="action" value="check">استعلام پرداخت</button>
            </form>
          <?php endif; ?>
          <?php if ($order['payment_status'] === 'paid' && !$order['has_server']
              && in_array($order['delivery_state'], [null, 'queued', 'review'], true)): ?>
            <details class="mt-3 rounded-xl border border-[var(--border-subtle)] p-3">
              <summary class="cursor-pointer text-sm font-bold text-[var(--accent-vivid)]">تحویل دستی سرور آماده</summary>
              <form method="post" action="/admin/orders/<?= (int)$order['id'] ?>/deliver" class="mt-3 grid gap-3 sm:grid-cols-2">
                <?= \VnServer\Core\Csrf::field() ?>
                <label class="text-xs">نام سرویس <input class="panel-field mt-1" name="name" maxlength="150" required></label>
                <label class="text-xs">آدرس IP <input class="panel-field mt-1" name="ip" dir="ltr" maxlength="45" required></label>
                <label class="text-xs">نام کاربری اتصال، اختیاری <input class="panel-field mt-1" name="access_user" dir="ltr" maxlength="100"></label>
                <label class="text-xs">رمز اولیه، اختیاری <input class="panel-field mt-1" name="access_password" type="password" dir="ltr" autocomplete="new-password" maxlength="255"></label>
                <label class="text-xs sm:col-span-2">مرجع تحویل برای مدیران <input class="panel-field mt-1" name="reference" maxlength="500" required></label>
                <label class="text-xs flex items-start gap-2 sm:col-span-2"><input type="checkbox" name="confirmed" value="1" required> سرور آماده است و در پنل مقصد بررسی کردم که ساخت خودکار دیگری برای این سفارش در جریان نیست.</label>
                <button class="panel-button sm:justify-self-start" name="action" value="manual">ثبت تحویل و فعال‌سازی</button>
              </form>
            </details>
          <?php endif; ?>
          <?php if ($order['payment_status'] === 'paid' && ($order['delivery_state'] === 'review' || ($order['delivery_state'] === 'creating' && $order['stale']))): ?>
            <form method="post" action="/<?= htmlspecialchars($adminSlug) ?>/orders/<?= (int)$order['id'] ?>/review" class="mt-3 grid gap-3 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
              <?= \VnServer\Core\Csrf::field() ?>
              <select class="panel-field" name="resolution" aria-label="نتیجهٔ بررسی سفارش" required>
                <option value="recover">ادامه تأیید سرور ثبت‌شده</option>
                <option value="retry">ساخت مجدد پس از تأیید نبودن سرور در پنل</option>
                <option value="refund">ثبت بازپرداخت انجام‌شده خارج از پنل</option>
              </select>
              <input class="panel-field" name="reference" aria-label="مرجع استعلام پنل یا بازپرداخت" maxlength="500" required placeholder="مرجع استعلام پنل یا بازپرداخت">
              <button class="panel-button" type="submit">ثبت نتیجه بررسی</button>
              <?php
              if (!$order['has_server'] && isset(\VnServer\Core\ModuleRegistry::classes()[$order['delivery_module']])) {
                  $fields = dirname(__DIR__, 2) . '/modules/' . $order['delivery_module'] . '/review_fields.php';
                  if (is_file($fields)) require $fields;
              }
              ?>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php
      $pagination = $orderPage;
      $paginationKey = 'orders_page';
      $paginationLabel = 'صفحه‌بندی سفارش‌های باز';
      $paginationParams = ['page' => $page->number, 'q' => $query, 'customer' => $customerId];
      require dirname(__DIR__) . '/layout/pagination.php';
      ?>
    </section>
  <?php endif; ?>

  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <form method="get" class="mb-4 flex flex-wrap items-end gap-3">
      <?php if ($customerId): ?><input type="hidden" name="customer" value="<?= $customerId ?>"><?php endif; ?>
      <label class="block text-sm">نام، هاست یا شناسهٔ سرویس
        <input type="search" name="q" maxlength="100" value="<?= htmlspecialchars($query) ?>" class="panel-field block w-full">
      </label>
      <button type="submit" class="panel-button">جستجو</button>
    </form>
    <?php if (empty($services)): ?>
      <p class="py-12 text-center text-xs text-[var(--text-muted)]">هیچ سروری در سیستم ثبت نشده است.</p>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table role="table" class="panel-card-table services-table w-full min-w-[46rem] text-right text-xs">
          <thead role="rowgroup">
            <tr role="row" class="border-b border-[var(--border-subtle)] text-[var(--text-muted)] font-semibold">
              <th role="columnheader" scope="col" class="pb-3 pr-2">ID</th>
              <th role="columnheader" scope="col" class="pb-3">کاربر (User ID)</th>
              <th role="columnheader" scope="col" class="pb-3">نام سرور و هاست</th>
              <th role="columnheader" scope="col" class="pb-3">پلن / ماژول</th>
              <th role="columnheader" scope="col" class="pb-3">آدرس IP</th>
              <th role="columnheader" scope="col" class="pb-3">سررسید بعدی</th>
              <th role="columnheader" scope="col" class="pb-3">وضعیت</th>
              <th role="columnheader" scope="col" class="pb-3 pl-2 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody role="rowgroup" class="divide-y divide-[var(--border-subtle)]">
            <?php foreach ($services as $s): ?>
              <tr role="row" class="hover:bg-[var(--bg-surface)]/60 transition-colors">
                <td role="cell" data-label="شناسه" class="py-3.5 pr-2 font-mono font-bold text-[var(--text-muted)]">
                  #<?= (int)$s['id'] ?>
                </td>

                <td role="cell" data-label="کاربر" class="py-3.5 font-mono font-bold text-[var(--accent-vivid)]">
                  #<?= (int)$s['user_id'] ?>
                </td>

                <td role="cell" data-label="" class="py-3.5">
                  <span class="font-bold text-[var(--text-primary)] block">
                    <?= htmlspecialchars($s['server_name']) ?>
                  </span>
                  <span class="text-[10px] text-[var(--text-muted)] font-mono block">
                    <?= htmlspecialchars($s['hostname'] ?? '') ?>
                  </span>
                </td>

                <td role="cell" data-label="پلن / ماژول" class="py-3.5 text-[var(--text-secondary)]">
                  <span class="font-medium text-[var(--text-primary)] block"><?= htmlspecialchars($s['product_name']) ?></span>
                  <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-blue-500/10 text-blue-600 font-mono inline-block mt-0.5">
                    <?= htmlspecialchars($s['module'] === 'manual' ? 'تحویل دستی' : $s['module']) ?>
                  </span>
                </td>

                <td role="cell" data-label="آدرس IP" class="py-3.5 font-mono text-[var(--accent-vivid)] font-bold">
                  <?= htmlspecialchars($s['ip_address'] ?? 'بدون IP') ?>
                </td>

                <td role="cell" data-label="سررسید بعدی" class="py-3.5 font-mono text-[var(--text-secondary)]">
                  <?= htmlspecialchars($s['next_due_date']) ?>
                </td>

                <td role="cell" data-label="وضعیت" class="py-3.5">
                  <?php
                  [$label, $tone] = match ($s['status']) {
                      'active' => ['فعال', 'success'],
                      'suspended' => ['معلق', 'warning'],
                      'terminated' => ['حذف‌شده', 'neutral'],
                      'pending' => ['در انتظار راه‌اندازی', 'info'],
                      default => ['نامشخص', 'neutral'],
                  };
                  ?>
                  <span class="panel-tag panel-tag--<?= $tone ?>"><?= $label ?></span>
                </td>

                <td role="cell" data-label="" class="py-3.5 pl-2 text-left">
                  <div class="panel-card-actions flex items-center justify-end gap-1.5">
                    <?php if (!$s['module_server_id'] && $s['server_identifier']): ?>
                      <form method="post" class="grid min-w-48 gap-2 text-right" action="/<?= htmlspecialchars($adminSlug) ?>/services/<?= (int)$s['id'] ?>/action/bind">
                        <?= \VnServer\Core\Csrf::field() ?>
                        <select class="panel-field" name="module_server_id" required>
                          <option value="">پنل اصلی سرویس</option>
                          <?php foreach ($moduleServers as $target): ?>
                            <?php if ($target['module'] === $s['module']): ?>
                              <option value="<?= (int)$target['id'] ?>"><?= htmlspecialchars($target['name']) ?></option>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </select>
                        <label class="flex items-start gap-2 text-[var(--text-secondary)]"><input class="mt-0.5 accent-[var(--accent-vivid)]" type="checkbox" name="verified_binding" required> شناسه سرویس را در پنل مقصد تأیید کردم</label>
                        <button class="panel-button" type="submit">ثبت پنل</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($s['status'] === 'active'): ?>
                      <form method="post" action="/<?= $adminSlug ?>/services/<?= (int)$s['id'] ?>/action/suspend">
                        <?= \VnServer\Core\Csrf::field() ?>
                        <?php if ($s['module'] === 'manual'): ?>
                          <label class="block text-right text-[11px]"><input type="checkbox" name="external_confirmed" value="1" required> تغییر را روی سرور انجام دادم</label>
                        <?php endif; ?>
                        <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500 text-rose-600 hover:text-white text-[11px] font-bold transition-colors" onclick="return confirm('آیا از تعلیق (Suspend) سرور اطمینان دارید؟');">ساسپند
                      </button>
                      </form>
                    <?php elseif ($s['status'] === 'suspended'): ?>
                      <form method="post" action="/<?= $adminSlug ?>/services/<?= (int)$s['id'] ?>/action/unsuspend">
                        <?= \VnServer\Core\Csrf::field() ?>
                        <?php if ($s['module'] === 'manual'): ?>
                          <label class="block text-right text-[11px]"><input type="checkbox" name="external_confirmed" value="1" required> تغییر را روی سرور انجام دادم</label>
                        <?php endif; ?>
                        <button type="submit" class="px-2.5 py-1 rounded-xl border border-emerald-500/30 bg-emerald-500/10 hover:bg-emerald-500 text-emerald-600 hover:text-white text-[11px] font-bold transition-colors">رفع تعلیق
                      </button>
                      </form>
                    <?php endif; ?>

                    <?php if (in_array($s['status'], ['active', 'suspended'], true)): ?>
                      <form method="post" action="/<?= $adminSlug ?>/services/<?= (int)$s['id'] ?>/action/terminate">
                        <?= \VnServer\Core\Csrf::field() ?>
                        <?php if ($s['module'] === 'manual'): ?>
                          <label class="block text-right text-[11px]"><input type="checkbox" name="external_confirmed" value="1" required> تغییر را روی سرور انجام دادم</label>
                        <?php endif; ?>
                        <button type="submit" class="px-2.5 py-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:bg-rose-600 hover:text-white text-[var(--text-muted)] text-[11px] font-bold transition-colors" onclick="return confirm('هشدار: حذف دائمی سرور از کنترل‌پنل غیرقابل بازگشت است. ادامه می‌دهید؟');">حذف دائمی
                      </button>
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
    <?php
    $pagination = $page;
    $paginationKey = 'page';
    $paginationLabel = 'صفحه‌بندی سرویس‌ها';
    $paginationParams = ['orders_page' => $orderPage->number, 'q' => $query, 'customer' => $customerId];
    require dirname(__DIR__) . '/layout/pagination.php';
    ?>
  </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
