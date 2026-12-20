<?php

$showPurchaseGuidance = false;
$productGuideAnchor = true;

require __DIR__ . '/page-start.php';

$productContent = (require __DIR__ . '/product-copy.php')[$slug];
$availability = $plans
    ? ['receipt', 'قیمت و مشخصات پیش از سفارش', 'هزینه و امکانات هر پلن را در کارت آن ببینید.']
    : ($customOrderUrl
        ? ['receipt', 'سفارش با منابع دلخواه', 'قیمت بر اساس منابعی که در فرم سفارش انتخاب می‌کنید محاسبه می‌شود.']
        : ['clock', 'استعلام شرایط عرضه', 'برای اطلاع از زمان عرضه و شرایط سفارش با پشتیبانی در تماس باشید.']);
$productHighlights = [...$productContent['highlights'], $availability];
$productFeatures = [
    ...$productContent['features'],
    $plans
        ? ['receipt', 'بررسی موجودی در صفحهٔ سفارش', 'برای دیدن شرایط فعال‌سازی، از کارت پلن مدنظر وارد صفحهٔ سفارش شوید.']
        : ($customOrderUrl
            ? ['cpu', 'انتخاب منابع متناسب با پروژه', 'پردازنده، رم و فضای دیسک را در فرم سفارش تعیین کنید.']
            : ['clock', 'استعلام بر اساس نیاز پروژه', 'هنگام استعلام، کاربرد سرویس و ظرفیت موردنیاز را توضیح دهید.']),
    ['support', 'پیگیری از طریق پنل کاربری', 'برای پرسش دربارهٔ انتخاب سرویس یا گزارش مشکل، از پنل کاربری تیکت بفرستید.'],
];
$serviceDetails = [
    ['server', 'نیازهای فنی سرویس', $productContent['requirements']],
    ['account', 'راه‌اندازی و مدیریت سرویس', $productContent['operations']],
];
$topics = [
    ...$productContent['topics'],
    $plans
        ? ['receipt', 'مشخصات و هزینهٔ نهایی را کجا ببینم؟', 'جزئیات پلن را پیش از ثبت سفارش مرور کنید.', 'ابتدا کارت پلن را باز کنید و قیمت و امکانات آن را بررسی کنید. مبلغ نهایی، موجودی و شرایط فعال‌سازی در صفحهٔ سفارش مشخص می‌شود.']
        : ($customOrderUrl
            ? ['receipt', 'سفارش سفارشی چگونه ثبت می‌شود؟', 'فرم ساخت سرور را باز کنید و منابع را انتخاب کنید.', 'فرم سفارش قیمت ترکیب انتخابی را محاسبه می‌کند و پیش از ثبت، مبلغ نهایی را نشان می‌دهد.']
            : ['clock', 'برای استعلام عرضه چه کنم؟', 'کاربرد سرویس و نیازهای فنی را با تیم ونوکس در میان بگذارید.', 'برای اطلاع از ظرفیت، تعرفه و زمان ارائه، در پنل کاربری تیکت ثبت کنید و شرح نیازتان را بنویسید.']),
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

<?php if ($plans && !$customOrderUrl): ?>
  <?php
  $related = $productContent['related'] ?? null;
  [$actionUrl, $actionTitle, $actionDescription] = $related ?? [
      '/client/tickets/new',
      'برای انتخاب پلن راهنمایی می‌خواهید؟',
      'کاربرد سرویس و تعداد کاربران هم‌زمان را بنویسید تا پشتیبانی ونوکس در انتخاب پلن کمکتان کند.',
  ];
  ?>
  <aside class="vn-custom-build" aria-labelledby="related-product-title">
    <span class="vn-icon-chip"><?= $icon($related ? 'cpu' : 'support') ?></span>
    <div><h2 id="related-product-title"><?= $escape($actionTitle) ?></h2><p><?= $escape($actionDescription) ?></p></div>
    <a class="vn-btn vn-btn-primary" href="<?= $escape($actionUrl) ?>"><?= $related ? 'مشاهدهٔ پلن‌ها' : 'ارسال تیکت' ?> <?= $icon('arrow') ?></a>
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
    <h2 id="product-buying-title"><?= $plans ? 'راهنمای خرید' : 'راهنمای انتخاب' ?> <?= $escape($displayName) ?></h2>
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
