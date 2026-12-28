<?php
require dirname(__DIR__, 2) . '/layout/icons.php';
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$catalog = \VnServer\Core\PublicSite::catalog();
$entry = null;
foreach ($catalog as $family) {
    if (isset($family[3][$slug])) {
        $entry = $family[3][$slug];
        break;
    }
}
$groupName = $landingOffers['group']['name'] ?? $entry[0] ?? $catalog[$slug][0] ?? 'ونوکس سرور';
$enamad = \VnServer\Core\PublicSite::enamadUrl();
$monthlyPrices = [];
foreach ($plans as $plan) {
    if (!empty($plan['url']) && empty($plan['onetime']) && isset($plan['monthly_toman']) && $plan['monthly_toman'] > 0) {
        $monthlyPrices[] = $plan['monthly_toman'];
    }
}
$startingPrice = $monthlyPrices && $slug !== 'teamspeak'
    ? 'پلن‌های آماده از ماهی ' . \VnServer\Core\PersianDate::digits(number_format(min($monthlyPrices), 0, '.', '٬')) . ' تومان'
    : '';
?>
<div data-landing-fragment data-enamad-url="<?= $escape($enamad) ?>" data-starting-price="<?= $escape($startingPrice) ?>">
  <?php if ($customOrderUrl): ?>
    <aside class="vn-custom-build" aria-labelledby="landing-custom-title">
      <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
      <div>
        <h2 id="landing-custom-title">ساخت سرور سفارشی</h2>
        <p>رم بیشتری می‌خواهید یا دیسک بزرگ‌تر؟ تعداد هسته، رم و فضای دیسک را خودتان انتخاب کنید تا قیمت همان ترکیب را ببینید.</p>
      </div>
      <a class="vn-btn vn-btn-primary" href="<?= $escape($customOrderUrl) ?>">انتخاب منابع و قیمت <?= $icon('arrow') ?></a>
    </aside>
  <?php endif; ?>

  <?php if ($plans): ?>
    <?php if ($entry === null): ?>
      <div class="vn-section-head"><h2>پلن‌های <?= $escape($groupName) ?></h2></div>
    <?php endif; ?>
    <?php
    $planCards = $plans;
    if ($landingOffers === null) {
        $upgrade = match ($slug) {
            'vps-iran' => ['/vps-iran-ryzen#choices', 'مقایسه با سرور مجازی رایزن'],
            default => null,
        };
    }
    require dirname(__DIR__, 2) . '/layout/plan-cards.php';
    ?>
  <?php elseif (!$customOrderUrl && ($entry || $landingOffers !== null)): ?>
    <div class="vn-notice">
      <strong>فعلاً پلنی برای نمایش وجود ندارد</strong>
      <a class="vn-btn vn-btn-primary" href="/client/tickets/new">استعلام از پشتیبانی <?= $icon('arrow') ?></a>
    </div>
  <?php endif; ?>
</div>
