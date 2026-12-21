<?php
use VnServer\Core\PersianDate;

$amount = static fn(int $value): string => PersianDate::digits(number_format($value, 0, '.', '٬'));
?>
<div class="store-plans">
  <?php foreach ($planCards as $plan):
      $monthly = $plan['monthly_toman'] ?? null;
      $oneTime = !empty($plan['onetime']);
      $orderLabel = $monthly === 0 ? 'ثبت سفارش رایگان' : 'خرید';
      if (parse_url($plan['url'] ?? '', PHP_URL_HOST) === 'my.venuxserver.com') {
          $orderLabel .= ' در پنل قبلی';
      }
  ?>
    <article class="store-plan">
      <h3><bdi><?= htmlspecialchars($plan['name']) ?></bdi></h3>
      <?php if ($monthly !== null): ?>
        <div class="store-price">
          <?php if ($monthly === 0): ?>
            <strong>رایگان</strong>
          <?php else: ?>
            <strong><?= $amount($monthly) ?></strong>
            <span>تومان <?= $oneTime ? '· پرداخت یک‌باره' : 'در ماه' ?></span>
          <?php endif; ?>
        </div>
        <?php if ($monthly > 0 && !$oneTime && isset($plan['quarterly_toman'])): ?>
          <div class="store-quarterly">
            <span>۳ ماهه · <?= $amount($plan['quarterly_toman']) ?> تومان</span>
            <?php if (!empty($plan['quarterly_discount_percent'])): ?>
              <strong><?= PersianDate::digits(str_replace('.', '٫', (string)$plan['quarterly_discount_percent'])) ?>٪ تخفیف</strong>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
      <dl>
        <?php foreach ($plan['specs'] as $label => $value): ?>
          <div>
            <dt><?= htmlspecialchars($label) ?></dt>
            <dd>
              <bdi><?= htmlspecialchars(PersianDate::digits((string)$value)) ?></bdi>
              <?php if (!empty($plan['details'][$label])): ?>
                <bdi class="store-model"><?= htmlspecialchars($plan['details'][$label]) ?></bdi>
              <?php endif; ?>
            </dd>
          </div>
        <?php endforeach; ?>
      </dl>
      <?php if (!empty($plan['features'])): ?>
        <details class="store-features">
          <summary>امکانات بیشتر</summary>
          <ul>
            <?php foreach ($plan['features'] as $feature): ?><li><?= htmlspecialchars($feature) ?></li><?php endforeach; ?>
          </ul>
        </details>
      <?php endif; ?>
      <?php if (!empty($plan['url'])): ?>
        <a class="store-buy" href="<?= htmlspecialchars($plan['url'], ENT_QUOTES) ?>"
           aria-label="<?= htmlspecialchars($orderLabel . ' ' . $plan['name'], ENT_QUOTES) ?>">
          <?= $orderLabel ?>
          <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
        </a>
      <?php else: ?>
        <p class="store-unavailable">فعلاً قابل سفارش نیست</p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
<?php if (!empty($upgrade)): ?>
  <a class="store-compare" href="<?= htmlspecialchars($upgrade[0]) ?>"><?= htmlspecialchars($upgrade[1]) ?> ←</a>
<?php endif; ?>
