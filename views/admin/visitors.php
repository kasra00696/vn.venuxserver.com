<?php

use VnServer\Core\PersianDate;
use VnServer\Core\VisitorAnalytics;

$pageTitle = 'بازدیدکنندگان | پنل مدیریت';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$number = static fn($value): string => PersianDate::digits(number_format((int) $value, 0, '.', '٬'));
$metrics = [
    'views' => ['بازدید صفحات', 'بار نمایش صفحات عمومی'],
    'visitors' => ['بازدیدکنندگان یکتا', 'مرورگرهای قابل‌شمارش در این بازه'],
    'clicks' => ['کلیک‌ها', 'روی پیوندها و دکمه‌ها'],
    'bots' => ['بازدید ربات‌ها', 'درخواست‌های ربات‌های شناسایی‌شده'],
];
$dimensions = ['os' => 'سیستم‌عامل', 'browser' => 'مرورگر', 'device' => 'نوع دستگاه', 'click' => 'نوع کلیک'];
require __DIR__ . '/layout/header.php';
?>
<style>
  .visitor-report { width: min(100%, 78rem); margin-inline: auto; min-width: 0; color: var(--text-primary); }
  .visitor-report .visitor-toolbar { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 1rem; }
  .visitor-report .visitor-periods { display: flex; flex-wrap: wrap; gap: .3rem; padding: .25rem; border: 1px solid var(--border-subtle); border-radius: .9rem; }
  .visitor-periods a { padding: .45rem .7rem; border-radius: .65rem; }
  .visitor-periods a[aria-current] { background: var(--accent-vivid); color: white; }
  .visitor-report .visitor-surface { border: 1px solid var(--border-subtle); border-radius: 1.15rem; background: var(--bg-card); padding: clamp(.85rem, 3vw, 1.25rem); min-width: 0; }
  .visitor-report .visitor-metrics, .visitor-report .visitor-breakdown { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12.5rem), 1fr)); gap: .8rem; }
  .visitor-report .visitor-count { font-size: clamp(1.55rem, 3vw, 2.45rem); line-height: 1.45; font-weight: 900; overflow-wrap: anywhere; }
  .visitor-report .visitor-subtle { color: var(--text-secondary); font-size: .79rem; }
  .visitor-report .visitor-chart { height: 12rem; display: flex; gap: clamp(1px, .4vw, 6px); align-items: stretch; background: repeating-linear-gradient(to top, var(--border-subtle) 0 1px, transparent 1px 25%); }
  .visitor-chart > span { min-width: 0; flex: 1; display: flex; align-items: end; justify-content: center; gap: 1px; }
  .visitor-chart i { width: min(50%, 2.25rem); border-radius: 3px 3px 0 0; }
  .visitor-color-views { background: var(--accent-vivid); }
  .visitor-color-bots { background: #e38826; }
  .visitor-report .visitor-dot { display: inline-block; vertical-align: middle; width: .62rem; height: .62rem; border-radius: 50%; margin-inline-end: .3rem; }
  .visitor-report .visitor-table { width: 100%; text-align: start; white-space: nowrap; font-size: .8rem; }
  .visitor-table th, .visitor-table td { text-align: start; padding: .7rem .55rem; border-bottom: 1px solid var(--border-subtle); }
  .visitor-table tbody tr:last-child > * { border-bottom: 0; }
  .visitor-report .visitor-meter { height: .34rem; border-radius: 1rem; background: var(--bg-surface); overflow: hidden; }
  .visitor-report .visitor-meter i { display: block; height: 100%; background: var(--accent-vivid); border-radius: inherit; }
</style>

<section class="visitor-report space-y-4">
  <div class="visitor-toolbar">
    <div>
      <h1 class="text-xl sm:text-2xl font-black">بازدیدکنندگان</h1>
      <p class="visitor-subtle mt-1">ترافیک و تعامل در صفحات عمومی سایت</p>
    </div>
    <nav class="visitor-periods text-xs font-bold" aria-label="بازه گزارش">
      <?php foreach ($periods as $period => $label): ?>
        <a href="?days=<?= $period ?>" <?= $days === $period ? 'aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
  <p class="visitor-subtle">
    <bdi dir="ltr"><?= PersianDate::display($from) ?></bdi>
    <?php if ($days > 1): ?> تا <bdi dir="ltr"><?= PersianDate::display($to) ?></bdi><?php endif; ?>
    · به وقت تهران
  </p>
  <?php if ($report === null): ?>
    <p class="visitor-surface" role="status">در حال حاضر گزارش بازدید در دسترس نیست. دوباره تلاش کنید.</p>
  <?php else:
    ['totals' => $totals, 'daily' => $daily, 'pages' => $pages, 'groups' => $groups] = $report;
    $series = [];
    for ($date = $from; $date <= $to; $date = $date->modify('+1 day')) {
        $day = $date->format('Y-m-d');
        $series[$day] = $daily[$day] ?? array_fill_keys(array_keys($metrics), 0);
    }
    $peak = max(1, ...array_values(array_column($series, 'views')), ...array_values(array_column($series, 'bots')));
  ?>
    <div class="visitor-metrics">
      <?php foreach ($metrics as $metric => [$label, $note]): ?>
        <article class="visitor-surface">
          <h2 class="text-sm font-bold"><?= $label ?></h2>
          <p class="visitor-count"><?= $number($totals[$metric]) ?></p>
          <p class="visitor-subtle"><?= $note ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if (!$pages): ?>
      <p class="visitor-surface" role="status">هنوز رویدادی در این بازه ثبت نشده است. ثبت آمار از زمان فعال شدن این بخش آغاز می‌شود.</p>
    <?php else: ?>
      <article class="visitor-surface space-y-3">
        <h2 class="font-bold">روند روزانه</h2>
        <div class="flex flex-wrap gap-4 visitor-subtle" aria-hidden="true">
          <span><i class="visitor-dot visitor-color-views"></i> بازدید صفحات</span>
          <span><i class="visitor-dot visitor-color-bots"></i> بازدید ربات‌ها</span>
        </div>
        <div class="visitor-chart" aria-hidden="true">
          <?php foreach ($series as $day => $row): ?>
            <span title="<?= PersianDate::display($day) ?> · بازدید <?= $number($row['views']) ?> · ربات <?= $number($row['bots']) ?>">
              <?php foreach (['views', 'bots'] as $metric): ?>
                <i class="visitor-color-<?= $metric ?>" style="height: <?= $row[$metric] ? max(1, round(100 * $row[$metric] / $peak, 2)) : 0 ?>%"></i>
              <?php endforeach; ?>
            </span>
          <?php endforeach; ?>
        </div>
        <details>
          <summary class="text-sm cursor-pointer font-bold">مشاهده اعداد روزانه</summary>
          <div class="overflow-x-auto">
            <table class="visitor-table">
              <thead><tr><th scope="col">تاریخ</th><?php foreach ($metrics as [$label]): ?><th scope="col"><?= $label ?></th><?php endforeach; ?></tr></thead>
              <tbody>
              <?php foreach ($series as $day => $row): ?>
                <tr><th scope="row"><bdi dir="ltr"><?= PersianDate::display($day) ?></bdi></th>
                <?php foreach ($metrics as $metric => $_): ?><td><?= $number($row[$metric]) ?></td><?php endforeach; ?></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </details>
      </article>

      <div class="visitor-breakdown">
        <?php foreach ($dimensions as $dimension => $heading): ?>
          <article class="visitor-surface space-y-3">
            <h2 class="font-bold"><?= $heading ?></h2>
            <?php if (!$groups[$dimension]): ?>
              <p class="visitor-subtle">داده‌ای ثبت نشده است.</p>
            <?php endif; ?>
            <?php foreach ($groups[$dimension] as $group):
                $base = (int) $totals[$dimension === 'click' ? 'clicks' : 'views'];
                $share = round(100 * $group['hits'] / max(1, $base));
                $label = $dimension === 'click' ? VisitorAnalytics::CLICKS[$group['label']] : $group['label'];
            ?>
              <div class="space-y-1">
                <div class="flex items-baseline justify-between gap-2 text-xs">
                  <bdi><?= $escape($label) ?></bdi>
                  <span class="visitor-subtle"><?= $number($group['hits']) ?> · <?= $number($share) ?>٪</span>
                </div>
                <div class="visitor-meter" aria-hidden="true"><i style="width: <?= $share ?>%"></i></div>
              </div>
            <?php endforeach; ?>
          </article>
        <?php endforeach; ?>
      </div>
      <article class="visitor-surface space-y-2">
        <h2 class="font-bold">صفحات برتر</h2>
        <div class="overflow-x-auto">
          <table class="visitor-table">
            <thead><tr><th scope="col">صفحه</th><?php foreach ($metrics as [$label]): ?><th scope="col"><?= $label ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($pages as $row): ?>
              <tr><th scope="row"><a class="hover:underline" href="<?= $escape($row['page']) ?>"><bdi><?= $row['page'] === '/' ? 'صفحه اصلی' : $escape($row['page']) ?></bdi></a></th>
              <?php foreach ($metrics as $metric => $_): ?><td><?= $number($row[$metric]) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
    <?php endif; ?>
    <p class="visitor-subtle">آمار یکتا بر اساس شناسهٔ تصادفی مرورگر برآورد می‌شود. ثبت بازدید و کلیک به جاوااسکریپت مرورگر وابسته است. تشخیص ربات و مشخصات دستگاه تقریبی است.</p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
