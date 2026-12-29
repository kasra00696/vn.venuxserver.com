<?php

use VnServer\Core\PersianDate;

$compare = $metric === 'views';
$values = $compare ? array_merge(array_column($series, 'views'), array_column($series, 'visitors')) : array_column($series, $metric);
$unit = max(1, max($values) / 4);
$magnitude = 10 ** floor(log10($unit));
foreach ([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $factor) {
    $step = (int) ceil($factor * $magnitude);
    if ($step >= $unit) {
        break;
    }
}
$lastIndex = count($series) - 1;
$points = [];
foreach ($series as $day => $row) {
    $date = new DateTimeImmutable($day);
    [, $month, $dayOfMonth] = PersianDate::parts($date);
    $index = count($points);
    $points[] = [
        'x' => $lastIndex ? round(96 - 92 * $index / $lastIndex, 2) : 50,
        'y' => round(100 - 94 * $row[$metric] / ($step * 4), 2),
        'secondaryY' => $compare ? round(100 - 94 * $row['visitors'] / ($step * 4), 2) : null,
        'date' => $day,
        'label' => PersianDate::digits((string) $dayOfMonth) . ' ' . PersianDate::MONTHS[$month - 1],
        'value' => $number($row[$metric]),
        'secondaryValue' => $compare ? $number($row['visitors']) : null,
    ];
}
$line = static function (string $key) use ($points): string {
    $first = $points[0];
    $path = "M {$first['x']} {$first[$key]}";
    foreach ($points as $index => $point) {
        if ($index === 0) {
            continue;
        }
        $previous = $points[$index - 1];
        $middle = round(($point['x'] + $previous['x']) / 2, 3);
        $path .= " C $middle {$previous[$key]} $middle {$point[$key]} {$point['x']} {$point[$key]}";
    }
    return $path;
};
$primary = $line('y');
$latest = $points[$lastIndex];
$dateTicks = array_unique(array_map(static fn(int $quarter): int => (int) round($lastIndex * $quarter / 4), range(0, 4)));
?>
<figure class="visitor-chart-panel">
  <figcaption class="visitor-chart-readout" aria-live="polite">
    <time datetime="<?= $latest['date'] ?>"><?= $latest['label'] ?></time>
    <span class="visitor-chart-value">
      <i class="visitor-chart-key" aria-hidden="true"></i>
      <?= $metrics[$metric][0] ?> <strong data-chart-value><?= $latest['value'] ?></strong>
    </span>
    <?php if ($compare): ?>
      <span class="visitor-chart-value">
        <i class="visitor-chart-key is-secondary" aria-hidden="true"></i>
        بازدیدکنندگان یکتا <strong data-chart-secondary-value><?= $latest['secondaryValue'] ?></strong>
      </span>
    <?php endif; ?>
  </figcaption>
  <div class="visitor-chart-axis">
    <div class="visitor-chart-axis-labels" aria-hidden="true">
      <?php for ($tick = 4; $tick >= 0; --$tick): ?>
        <span class="visitor-chart-label" style="top: <?= 100 - 23.5 * $tick ?>%"><?= $number($tick * $step) ?></span>
      <?php endfor; ?>
    </div>
    <div class="visitor-chart-plot" role="group" aria-label="نمودار روزانه؛ برای انتخاب روز از کلیدهای جهت چپ و راست استفاده کنید" tabindex="0">
      <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
        <defs>
          <linearGradient id="visitor-trend-fill" x2="0%" y2="100%">
            <stop offset="0%" stop-color="var(--chart-main)" stop-opacity=".21"/>
            <stop offset="100%" stop-color="var(--chart-main)" stop-opacity=".02"/>
          </linearGradient>
        </defs>
        <?php for ($tick = 0; $tick <= 4; ++$tick): $y = 100 - 23.5 * $tick; ?>
          <path class="visitor-chart-grid" vector-effect="non-scaling-stroke" d="M 0 <?= $y ?> H 100"/>
        <?php endfor; ?>
        <?php if ($lastIndex): ?>
          <path fill="url(#visitor-trend-fill)" d="<?= $primary ?> V 100 H <?= $points[0]['x'] ?> Z"/>
          <path class="visitor-chart-stroke" vector-effect="non-scaling-stroke" d="<?= $primary ?>"/>
          <?php if ($compare): ?>
            <path class="visitor-chart-stroke is-secondary" vector-effect="non-scaling-stroke" d="<?= $line('secondaryY') ?>"/>
          <?php endif; ?>
        <?php endif; ?>
      </svg>
      <div class="visitor-chart-cursor" aria-hidden="true" style="left: <?= $latest['x'] ?>%">
        <?php if ($compare): ?>
          <i class="visitor-chart-point is-secondary" style="top: <?= $latest['secondaryY'] ?>%"></i>
        <?php endif; ?>
        <i class="visitor-chart-point" style="top: <?= $latest['y'] ?>%"></i>
      </div>
      <div class="visitor-chart-tooltip" hidden aria-hidden="true">
        <b data-tooltip-date></b>
        <span><?= $metrics[$metric][0] ?> <strong data-tooltip-value></strong></span>
        <?php if ($compare): ?>
          <span>بازدیدکنندگان یکتا <strong data-tooltip-secondary></strong></span>
        <?php endif; ?>
      </div>
    </div>
    <div aria-hidden="true"></div>
    <div class="visitor-chart-dates" aria-hidden="true">
      <?php foreach ($dateTicks as $quarter => $index): $point = $points[$index]; ?>
        <span class="visitor-chart-label<?= $index !== 0 && $index !== $lastIndex && $quarter % 2 !== 0 ? ' is-extra' : '' ?>" style="right: <?= 100 - $point['x'] ?>%"><?= $point['label'] ?></span>
      <?php endforeach; ?>
    </div>
  </div>
  <script>
    (() => {
        const points = <?= json_encode($points, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?>;
        const chart = document.currentScript.closest('figure');
        const plot = chart.querySelector('.visitor-chart-plot');
        const cursor = chart.querySelector('.visitor-chart-cursor');
        const date = chart.querySelector('time');
        const value = chart.querySelector('[data-chart-value]');
        const secondaryValue = chart.querySelector('[data-chart-secondary-value]');
        const primaryDot = cursor.lastElementChild;
        const secondaryDot = secondaryValue ? cursor.firstElementChild : null;
        const tooltip = plot.querySelector('.visitor-chart-tooltip');
        const tooltipDate = tooltip.querySelector('[data-tooltip-date]');
        const tooltipValue = tooltip.querySelector('[data-tooltip-value]');
        const tooltipSecondary = tooltip.querySelector('[data-tooltip-secondary]');
        let current = points.length - 1;

        const select = (index) => {
            index = Math.max(0, Math.min(points.length - 1, index));
            const point = points[index];
            if (index !== current || tooltip.hidden) {
                tooltip.style.setProperty('--point-x', point.x + '%');
                tooltip.style.setProperty('--point-y', point.y + '%');
                tooltipDate.textContent = point.label;
                tooltipValue.textContent = point.value;
                if (tooltipSecondary) tooltipSecondary.textContent = point.secondaryValue;
            }
            tooltip.hidden = false;
            if (index === current) return;
            current = index;
            cursor.style.left = point.x + '%';
            primaryDot.style.top = point.y + '%';
            date.dateTime = point.date;
            date.textContent = point.label;
            value.textContent = point.value;
            if (secondaryDot) {
                secondaryDot.style.top = point.secondaryY + '%';
                secondaryValue.textContent = point.secondaryValue;
            }
        };
        const selectAtPointer = (event) => {
            const {left, width} = plot.getBoundingClientRect();
            const x = 100 * (event.clientX - left) / width;
            select(Math.round((96 - x) * (points.length - 1) / 92));
        };
        plot.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'mouse') selectAtPointer(event);
        });
        const hideTooltip = () => { tooltip.hidden = true; };
        plot.addEventListener('pointerleave', hideTooltip);
        plot.addEventListener('blur', hideTooltip);
        plot.addEventListener('click', selectAtPointer);
        plot.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                hideTooltip();
                return;
            }
            const next = { ArrowLeft: current + 1, ArrowRight: current - 1, Home: 0, End: points.length - 1 }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            select(next);
        });
    })();
  </script>
</figure>
