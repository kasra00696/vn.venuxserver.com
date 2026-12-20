<div class="vn-plan-grid">
  <?php
  $upgrades = [
      'vps-iran' => ['/vps-iran-ryzen#choices', 'مقایسه با سرور مجازی رایزن', 'برای کارهایی که سرعت هر هسته اهمیت دارد.'],
      'minecraft' => ['/minecraft-ryzen#choices', 'مقایسه با ماینکرافت رایزن', 'برای دنیای سنگین، مودپک یا بازیکنان بیشتر.'],
  ];
  foreach ($planCards as $plan):
      $upgrade = $landingOffers === null ? ($upgrades[$slug] ?? null) : null;
      $features = $plan['features'] ?? [];
      $orderLabel = ($plan['monthly_toman'] ?? null) === 0 ? 'ثبت سفارش رایگان' : 'قیمت و سفارش';
      if (parse_url($plan['url'] ?? '', PHP_URL_HOST) === 'my.venuxserver.com') {
          $orderLabel .= ' در پنل قبلی';
      }
  ?>
    <article class="vn-plan">
      <h3><bdi><?= $escape($fa($plan['name'])) ?></bdi></h3>
      <?php if (isset($plan['monthly_toman'])): ?>
        <div class="vn-plan-prices">
          <div class="vn-monthly">
            <?php if ($plan['monthly_toman'] === 0): ?><strong>رایگان</strong>
            <?php else: ?><strong class="vn-amount"><?= $fa(number_format($plan['monthly_toman'], 0, '', '٬')) ?></strong> <span><?= !empty($plan['onetime']) ? 'تومان · یک‌باره' : 'تومان / ماه' ?></span><?php endif; ?>
          </div>
          <?php if (isset($plan['quarterly_toman'])): ?>
            <div class="vn-quarterly"><span class="vn-amount"><?= $fa(number_format($plan['quarterly_toman'], 0, '', '٬')) ?> تومان / ۳ ماه</span>
              <?php if (!empty($plan['quarterly_discount_percent'])): ?><span class="vn-badge vn-price-badge">٪<?= $fa($plan['quarterly_discount_percent']) ?> تخفیف</span><?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <dl>
        <?php foreach (array_slice($plan['specs'], 0, 3, true) as $label => $value): ?>
          <div><dt><?= $escape($label) ?></dt><dd><bdi><?= $escape($fa($value)) ?></bdi></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php if (count($plan['specs']) > 3 || $upgrade || $features): ?>
        <details class="vn-plan-details">
          <summary>تمام مشخصات فنی</summary>
          <div class="vn-plan-detail-body">
            <?php if (count($plan['specs']) > 3): ?>
              <dl>
                <?php foreach (array_slice($plan['specs'], 3, null, true) as $label => $value): ?>
                  <div><dt><?= $escape($label) ?></dt><dd><bdi><?= $escape($value) ?></bdi></dd></div>
                <?php endforeach; ?>
              </dl>
            <?php endif; ?>
            <?php if ($features): ?>
              <ul>
                <?php foreach ($features as $feature): ?><li><?= $escape($feature) ?></li><?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <?php if ($upgrade): ?>
              <aside class="vn-plan-upgrade">
                <a href="<?= $escape($upgrade[0]) ?>"><?= $escape($upgrade[1]) ?> <?= $icon('arrow') ?></a>
                <p><?= $escape($upgrade[2]) ?></p>
              </aside>
            <?php endif; ?>
          </div>
        </details>
      <?php endif; ?>
      <?php if (!empty($plan['url'])): ?>
        <a class="vn-btn vn-btn-primary" href="<?= $escape($plan['url']) ?>" aria-label="<?= $escape($orderLabel . ' ' . $fa($plan['name'])) ?>"><?= $orderLabel ?> <?= $icon('arrow') ?></a>
      <?php else: ?>
        <p class="vn-plan-unavailable">فعلاً قابل سفارش نیست</p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>
