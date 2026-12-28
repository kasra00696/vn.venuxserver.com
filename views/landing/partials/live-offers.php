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
?>
<div data-landing-fragment data-enamad-url="<?= $escape($enamad) ?>">
  <?php if ($customOrderUrl): ?>
    <aside class="vn-custom-build" aria-labelledby="landing-custom-title">
      <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
      <div>
        <h2 id="landing-custom-title">ساخت سرور سفارشی <bdi><?= $escape($groupName) ?></bdi></h2>
        <p>تعداد هسته، رم و فضای ذخیره‌سازی را متناسب با نیازتان انتخاب کنید و پیش از سفارش قیمت همان ترکیب را ببینید.</p>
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
            'minecraft' => ['/minecraft-ryzen#choices', 'مقایسه با ماینکرافت رایزن'],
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

  <?php if (!$customOrderUrl && $plans && $entry): ?>
    <?php
    $copy = (require __DIR__ . '/product-copy.php')[$slug] ?? [];
    $related = $copy['related'] ?? null;
    ?>
    <?php if ($related): ?>
      <aside class="vn-custom-build" aria-labelledby="related-product-title">
        <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
        <div><h2 id="related-product-title"><?= $escape($related[1]) ?></h2><p><?= $escape($related[2]) ?></p></div>
        <a class="vn-btn vn-btn-primary" href="<?= $escape($related[0]) ?>">مشاهدهٔ پلن‌ها <?= $icon('arrow') ?></a>
      </aside>
    <?php endif; ?>
  <?php endif; ?>
</div>
