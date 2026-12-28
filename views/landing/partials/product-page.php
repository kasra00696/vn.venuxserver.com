<?php

$comingSoon = in_array($slug, \VnServer\Core\PublicSite::COMING_SOON, true);
$showPurchaseGuidance = false;
$productGuideAnchor = !$comingSoon;
if ($comingSoon) {
    $landingDescription = $title . ' ونوکس به‌زودی عرضه می‌شود. این سرویس در حال حاضر قابل سفارش نیست.';
}

require __DIR__ . '/page-start.php';

if ($comingSoon) {
    require __DIR__ . '/page-end.php';
    return;
}

$productContent = (require __DIR__ . '/product-copy.php')[$slug];
$productHighlights = $productContent['highlights'];
$productFeatures = $productContent['features'];
if ($family === 'games') {
    $productFeatures[] = ['server', 'میزبانی در دیتاسنتر آسیاتک', 'گیم‌سرور با آپ‌تایم ۹۹٪، ترافیک نامحدود و تحویل آنی ارائه می‌شود.'];
    $productFeatures[] = ['support', 'مدیریت حرفه‌ای و پشتیبانی ۲۴ ساعته', 'پلن مدیریت حرفه‌ای در دسترس است. برای راهنمایی انتخاب پلن یا پیگیری سرویس، شبانه‌روز از طریق تیکت و تماس پاسخ می‌دهیم.'];
} else {
    $productFeatures[] = ['support', 'پیگیری از طریق پنل کاربری', 'برای پرسش دربارهٔ انتخاب سرویس یا گزارش مشکل، از پنل کاربری تیکت بفرستید.'];
}
$serviceDetails = [
    ['server', 'نیازهای فنی سرویس', $productContent['requirements']],
    ['account', 'راه‌اندازی و مدیریت سرویس', $productContent['operations']],
];
$topics = $productContent['topics'];
?>

<ul class="vn-iran-intro" role="list" aria-label="معرفی سرویس">
  <?php foreach ($productHighlights as [$symbol, $heading, $description]): ?>
    <li>
      <span class="vn-icon-chip"><?= $icon($symbol) ?></span>
      <p class="vn-iran-intro-title"><strong><?= $escape($heading) ?></strong></p>
      <p><?= $escape($description) ?></p>
    </li>
  <?php endforeach; ?>
</ul>

<?php require __DIR__ . '/choices.php'; ?>

<section class="vn-section vn-iran-features" aria-labelledby="product-features-title">
  <div class="vn-section-head">
    <h2 id="product-features-title">ویژگی‌های <?= $escape($displayName) ?> ونوکس</h2>
  </div>
  <div class="vn-guide-grid">
    <?php foreach ($productFeatures as [$symbol, $heading, $description]): ?>
      <div class="vn-guide-tile">
        <span class="vn-icon-chip"><?= $icon($symbol) ?></span>
        <h3><?= $escape($heading) ?></h3>
        <p><?= $escape($description) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="vn-section vn-iran-service" aria-labelledby="product-service-title">
  <div class="vn-section-head"><h2 id="product-service-title">مشخصات و مدیریت <?= $escape($displayName) ?></h2></div>
  <div class="vn-iran-service-grid">
    <?php foreach ($serviceDetails as $detailIndex => [$symbol, $heading, $specifications]): ?>
      <section aria-labelledby="product-detail-<?= $detailIndex ?>">
        <h3 id="product-detail-<?= $detailIndex ?>"><span class="vn-icon-chip"><?= $icon($symbol) ?></span> <?= $escape($heading) ?></h3>
        <dl>
          <?php foreach ($specifications as $term => $description): ?>
            <div><dt><?= $escape($term) ?></dt><dd><?= $escape($description) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </section>
    <?php endforeach; ?>
  </div>
</section>

<section class="vn-section vn-iran-buying" id="buying-guide" aria-labelledby="product-buying-title">
  <div class="vn-section-head">
    <span class="vn-icon-chip"><?= $icon('book') ?></span>
    <h2 id="product-buying-title">راهنمای انتخاب <?= $escape($displayName) ?></h2>
    <p>پیش از سفارش یا استعلام، نیازهای پروژه و شرایط سرویس را بررسی کنید.</p>
  </div>
  <div class="vn-iran-topics">
    <?php foreach ($topics as [$symbol, $question, $summary, $answer]): ?>
      <details>
        <summary>
          <span class="vn-icon-chip"><?= $icon($symbol) ?></span>
          <span><strong><?= $escape($question) ?></strong><small><?= $escape($summary) ?></small></span>
          <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
        </summary>
        <p><?= $escape($answer) ?></p>
      </details>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/page-end.php'; ?>
