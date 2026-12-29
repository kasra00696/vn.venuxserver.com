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
$link = static fn(array $changes): string => '?' . http_build_query($changes + [
    'days' => $days, 'page' => $page, 'metric' => $metric,
]);
$formatRange = static fn($first, $last): string => PersianDate::display($first)
    . ($first == $last ? '' : ' تا ' . PersianDate::display($last));
require __DIR__ . '/layout/header.php';
?>
<style>
  .visitor-report { width: min(100%, 78rem); margin-inline: auto; min-width: 0; color: var(--text-primary); }
  .visitor-report .visitor-toolbar { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 1rem; }
  .visitor-report .visitor-periods { display: flex; flex-wrap: wrap; gap: .3rem; padding: .25rem; border: 1px solid var(--border-subtle); border-radius: .9rem; }
  .visitor-periods a { padding: .45rem .7rem; border-radius: .65rem; }
  .visitor-periods a[aria-current] { background: var(--accent-vivid); color: white; }
  .visitor-report .visitor-page-filter { display: flex; flex-wrap: wrap; align-items: end; gap: .5rem; }
  .visitor-page-filter select { max-width: 100%; }
  .visitor-report .visitor-surface { border: 1px solid var(--border-subtle); border-radius: 1.15rem; background: var(--bg-card); padding: clamp(.85rem, 3vw, 1.25rem); min-width: 0; }
  .visitor-report .visitor-metrics, .visitor-report .visitor-breakdown { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12.5rem), 1fr)); gap: .8rem; }
  .visitor-report .visitor-count { font-size: clamp(1.55rem, 3vw, 2.45rem); line-height: 1.45; font-weight: 900; overflow-wrap: anywhere; }
  .visitor-report .visitor-subtle { color: var(--text-secondary); font-size: .79rem; }
  .visitor-report .visitor-chart { height: 12rem; display: flex; gap: clamp(1px, .4vw, 6px); align-items: stretch; background: repeating-linear-gradient(to top, var(--border-subtle) 0 1px, transparent 1px 25%); }
  .visitor-chart > span { min-width: 0; flex: 1; display: flex; align-items: end; justify-content: center; gap: 1px; }
  .visitor-chart i { width: min(88%, 2.5rem); border-radius: 3px 3px 0 0; background: var(--accent-vivid); }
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
        <a href="<?= $escape($link(['days' => $period])) ?>" <?= $days === $period ? 'aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
  <div class="visitor-toolbar">
    <p class="visitor-subtle"><?= $formatRange($from, $to) ?> · به وقت تهران</p>
    <form method="get" class="visitor-page-filter text-sm">
      <input type="hidden" name="days" value="<?= $days ?>">
      <input type="hidden" name="metric" value="<?= $escape($metric) ?>">
      <label class="block">
        <span class="block visitor-subtle mb-1">صفحه</span>
        <select name="page" class="form-control">
          <option value="">همهٔ صفحات عمومی</option>
          <?php foreach ($pageLabels as $path => $label): ?>
            <option value="<?= $escape($path) ?>" <?= $path === $page ? 'selected' : '' ?>><?= $escape($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button type="submit" class="px-3 py-2 rounded-xl bg-[var(--accent-vivid)] text-white font-bold text-xs">اعمال فیلتر</button>
    </form>
  </div>
  <?php if ($report === null): ?>
    <p class="visitor-surface" role="status">در حال حاضر گزارش بازدید در دسترس نیست. دوباره تلاش کنید.</p>
  <?php else:
    ['totals' => $totals, 'previous' => $previous, 'daily' => $daily, 'pages' => $pages, 'groups' => $groups] = $report;
    $series = [];
    for ($date = $from; $date <= $to; $date = $date->modify('+1 day')) {
        $day = $date->format('Y-m-d');
        $series[$day] = $daily[$day] ?? array_fill_keys(array_keys($metrics), 0);
    }
    $peak = max(1, ...array_values(array_column($series, $metric)));
  ?>
    <?php if ($previous !== null): ?>
      <p class="visitor-subtle">مقایسه با <?= $formatRange($report['previousFrom'], $report['previousTo']) ?> · آمار امروز هنوز کامل نشده است.</p>
    <?php else: ?>
      <p class="visitor-subtle">برای مقایسه، دادهٔ یک بازهٔ قبلی هم‌اندازه لازم است.</p>
    <?php endif; ?>
    <div class="visitor-metrics">
      <?php foreach ($metrics as $key => [$label, $note]): ?>
        <article class="visitor-surface">
          <h2 class="text-sm font-bold"><?= $label ?></h2>
          <p class="visitor-count"><?= $number($totals[$key]) ?></p>
          <p class="visitor-subtle"><?= $note ?></p>
          <?php if ($previous !== null):
              $before = (int) $previous[$key];
              $delta = $before ? round(100 * ($totals[$key] - $before) / $before) : null;
          ?>
            <p class="visitor-subtle mt-2">بازهٔ قبل <?= $number($before) ?>
              <?php if ($delta !== null): ?>
                · <bdi dir="ltr"><?= $delta > 0 ? '+' : '' ?><?= $number($delta) ?>٪</bdi>
              <?php endif; ?>
            </p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if (!$daily): ?>
      <p class="visitor-surface" role="status">در این بازه برای صفحهٔ انتخاب‌شده رویدادی ثبت نشده است.</p>
    <?php else: ?>
      <article class="visitor-surface space-y-3">
        <div class="visitor-toolbar">
          <h2 class="font-bold">روند روزانه</h2>
          <nav class="visitor-periods text-xs font-bold" aria-label="معیار نمودار و رتبه‌بندی">
            <?php foreach ($metrics as $key => [$label]): ?>
              <a href="<?= $escape($link(['metric' => $key])) ?>" <?= $key === $metric ? 'aria-current="true"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
          </nav>
        </div>
        <div class="visitor-chart" aria-hidden="true">
          <?php foreach ($series as $day => $row): ?>
            <span title="<?= PersianDate::display($day) ?> · <?= $number($row[$metric]) ?>">
              <i style="height: <?= $row[$metric] ? max(1, round(100 * $row[$metric] / $peak, 2)) : 0 ?>%"></i>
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
                <?php foreach ($metrics as $key => $_): ?><td><?= $number($row[$key]) ?></td><?php endforeach; ?></tr>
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
      <?php if ($pages): ?>
      <article class="visitor-surface space-y-2">
        <h2 class="font-bold">صفحات برتر بر اساس <?= $metrics[$metric][0] ?></h2>
        <div class="overflow-x-auto">
          <table class="visitor-table">
            <thead><tr><th scope="col">صفحه</th><?php foreach ($metrics as [$label]): ?><th scope="col"><?= $label ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($pages as $row): ?>
              <tr><th scope="row"><a class="hover:underline" href="<?= $escape($link(['page' => $row['page']])) ?>"><bdi><?= $escape($pageLabels[$row['page']] ?? $row['page']) ?></bdi></a></th>
              <?php foreach ($metrics as $key => $_): ?><td><?= $number($row[$key]) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
      <?php endif; ?>
    <?php endif; ?>
    <p class="visitor-subtle">آمار یکتا بر اساس شناسهٔ تصادفی مرورگر برآورد می‌شود. ثبت بازدید و کلیک به جاوااسکریپت مرورگر وابسته است. تشخیص ربات و مشخصات دستگاه تقریبی است.</p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
