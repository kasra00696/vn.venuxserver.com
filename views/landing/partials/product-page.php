<?php

$comingSoon = in_array($slug, \VnServer\Core\PublicSite::COMING_SOON, true);
$showPurchaseGuidance = false;
$productGuideAnchor = !$comingSoon;

require __DIR__ . '/page-start.php';

if ($comingSoon) {
    require __DIR__ . '/page-end.php';
    return;
}

$productContent = (require __DIR__ . '/product-copy.php')[$slug];
$productHighlights = $productContent['highlights'];
$productFeatures = $productContent['features'];
$productOperations = $productContent['operations'];
$topics = $productContent['topics'];
if ($family === 'games') {
    $productFeatures[] = ['server', 'پنل اختصاصی گیم‌سرور', 'از پنل مدیریت، دیتابیس بسازید، بکاپ دستی بگیرید و برای بکاپ خودکار زمان تعیین کنید.'];
    $productFeatures[] = ['shield', 'محافظت در برابر حملات DDoS', 'سرور بازی در دیتاسنتر آسیاتک با محافظت Anti-DDoS، ترافیک نامحدود و آپ‌تایم ۹۹٪ میزبانی می‌شود.'];
    $productOperations['انتقال فایل با SFTP'] = 'همهٔ پلن‌های این گیم‌سرور دسترسی SFTP دارند. اطلاعات اتصال در تنظیمات پنل اختصاصی سرویس نمایش داده می‌شود.';
    $topics[] = [
        'transfer',
        'چطور با WinSCP به گیم‌سرور وصل شوم؟',
        'نشانی، پورت و نام کاربری SFTP را از پنل اختصاصی بگیرید.',
        'در تنظیمات گیم‌سرور، بخش SFTP Details را باز کنید. در WinSCP پروتکل SFTP را انتخاب کنید و نشانی میزبان، پورت، نام کاربری SFTP و رمز پنل اختصاصی را وارد کنید.',
    ];
} else {
    $productFeatures[] = ['shield', 'محافظت در برابر حملات DDoS', 'محافظت Anti-DDoS به پایداری ارتباط صوتی تیم در زمان بازی کمک می‌کند.'];
    $productFeatures[] = ['support', 'پشتیبانی ۲۴ ساعته', 'برای راهنمایی اتصال یا مدیریت کانال‌ها، هر ساعت از شبانه‌روز تماس بگیرید یا تیکت بفرستید.'];
}
$serviceDetails = [
    ['server', 'نیازهای فنی سرویس', $productContent['requirements']],
    ['account', 'راه‌اندازی و مدیریت سرویس', $productOperations],
];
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

<?php if (isset($productContent['related'])): ?>
  <?php [$relatedPath, $relatedLabel, $relatedSummary] = $productContent['related']; ?>
  <aside class="vn-custom-build" aria-label="سرویس مرتبط">
    <span class="vn-icon-chip"><?= $icon('game') ?></span>
    <div><p><?= $escape($relatedSummary) ?></p></div>
    <a class="vn-btn vn-btn-primary" href="<?= $escape($relatedPath) ?>#choices"><?= $escape($relatedLabel) ?> <?= $icon('arrow') ?></a>
  </aside>
<?php endif; ?>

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
    <?php if ($family === 'games'): ?>
      <p>برای انتخاب پلن یا استفاده از خدمات مدیریت حرفه‌ای، پشتیبانی ۲۴ ساعته با تیکت و تماس تلفنی در دسترس است.</p>
    <?php endif; ?>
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
