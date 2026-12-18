<?php
use VnServer\Core\PersianDate;

$pageTitle = 'مدیریت سرویس‌ها | پنل ادمین';
$serviceWorkspace = true;
$listPath = '/' . $adminSlug . '/services';
$customerQuery = $customerId ? ['customer' => $customerId] : [];
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$url = static fn(array $params): string => $escape($listPath . ($params ? '?' . http_build_query($params) : ''));
$customerName = ($customer['display_name'] ?? '') ?: ($customer['username'] ?? '') ?: '#' . $customerId;
require __DIR__ . '/layout/header.php';
?>

<div class="service-workspace">
  <header class="service-page-heading">
    <h1>مدیریت سرویس‌ها</h1>
    <?php if ($customerId): ?>
      <p>مشتری <bdi><?= $escape($customerName) ?></bdi>
        <a class="service-text-link" href="<?= $url($tab === 'orders' ? ['tab' => 'orders'] : []) ?>">نمایش همهٔ مشتری‌ها</a>
      </p>
    <?php endif; ?>
  </header>

  <nav class="service-tabs" aria-label="مدیریت سرویس‌ها">
    <a href="<?= $url($customerQuery) ?>"<?= $tab === 'services' ? ' aria-current="page"' : '' ?>>سرویس‌ها</a>
    <a href="<?= $url(['tab' => 'orders'] + $customerQuery) ?>"<?= $tab === 'orders' ? ' aria-current="page"' : '' ?>>
      صف تحویل <span class="vn-badge service-count"><?= $orderCount ?></span>
    </a>
  </nav>

  <?php if ($tab === 'orders'): ?>
    <?php require __DIR__ . '/partials/service_orders.php'; ?>
  <?php else: ?>
    <section class="service-surface" aria-label="فهرست سرویس‌ها">
      <form method="get" action="<?= $url([]) ?>" class="service-filters">
        <?php if ($customerId): ?><input type="hidden" name="customer" value="<?= $customerId ?>"><?php endif; ?>
        <label>جستجوی سرویس یا مشتری
          <input type="search" name="q" maxlength="100" value="<?= $escape($query) ?>" class="panel-field" placeholder="نام، ایمیل، فاکتور، شناسه، میزبان یا IP">
        </label>
        <label>وضعیت
          <select name="status" class="panel-field">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach ($statuses as $key => [$name]): ?>
              <option value="<?= $key ?>"<?= $status === $key ? ' selected' : '' ?>><?= $name ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>نوع سرویس
          <select name="module" class="panel-field">
            <option value="">همهٔ انواع</option>
            <?php foreach ($modules as $key => $name): ?>
              <option value="<?= htmlspecialchars($key) ?>"<?= $module === $key ? ' selected' : '' ?>><?= htmlspecialchars($name) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="service-actions">
          <button type="submit" class="panel-button">اعمال فیلتر</button>
          <?php if ($query !== '' || $status || $module): ?>
            <a class="service-text-link" href="<?= $url($customerQuery) ?>">پاک کردن</a>
          <?php endif; ?>
        </div>
      </form>

      <?php if (!$services): ?>
        <p class="service-empty"><?= $query !== '' || $status || $module || $customerId ? 'سرویسی با این فیلترها پیدا نشد.' : 'هنوز سرویسی ثبت نشده است.' ?></p>
      <?php else: ?>
        <table class="service-table" role="table">
          <thead role="rowgroup">
            <tr role="row">
              <th scope="col" role="columnheader">سرویس</th>
              <th scope="col" role="columnheader">مشتری</th>
              <th scope="col" role="columnheader">آدرس IP</th>
              <th scope="col" role="columnheader">سررسید</th>
              <th scope="col" role="columnheader">وضعیت</th>
              <th scope="col" role="columnheader"><span class="service-visually-hidden">عملیات</span></th>
            </tr>
          </thead>
          <tbody role="rowgroup">
            <?php foreach ($services as $item): ?>
              <?php
              [$label, $tone] = $statuses[$item['status']] ?? ['نامشخص', 'neutral'];
              $serviceLink = $escape($listPath . '/' . (int)$item['id']);
              $owner = $item['display_name'] ?: $item['username'] ?: '#' . (int)$item['user_id'];
              ?>
              <tr role="row">
                <td role="cell">
                  <a class="service-row-title" href="<?= $serviceLink ?>"><bdi><?= $escape($item['server_name']) ?></bdi></a>
                  <span class="service-meta">#<?= (int)$item['id'] ?> · <?= $escape($item['product_name']) ?> · <bdi><?= $escape($modules[$item['module']] ?? $item['module']) ?></bdi></span>
                  <?php if ($item['hostname']): ?><span class="service-meta"><bdi><?= $escape($item['hostname']) ?></bdi></span><?php endif; ?>
                </td>
                <td role="cell" data-label="مشتری">
                  <a class="service-text-link" href="<?= $url(['customer' => (int)$item['user_id']]) ?>"><bdi><?= $escape($owner) ?></bdi></a>
                </td>
                <td role="cell" data-label="آدرس IP"><bdi><?= $escape($item['ip_address'] ?: '—') ?></bdi></td>
                <td role="cell" data-label="سررسید"><bdi><?= $item['is_recurring'] ? PersianDate::display($item['next_due_date']) : 'بدون تمدید' ?></bdi></td>
                <td role="cell"><span class="panel-tag panel-tag--<?= $tone ?>"><?= $label ?></span></td>
                <td role="cell"><a class="service-secondary service-manage" href="<?= $serviceLink ?>" aria-label="<?= $escape('مدیریت ' . $item['server_name']) ?>">مدیریت <span aria-hidden="true">←</span></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
      <?php
      $pagination = $page;
      $paginationKey = 'page';
      $paginationLabel = 'صفحه‌بندی سرویس‌ها';
      $paginationParams = ['tab' => 'services', 'q' => $query, 'status' => $status, 'module' => $module] + $customerQuery;
      require dirname(__DIR__) . '/layout/pagination.php';
      ?>
    </section>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
