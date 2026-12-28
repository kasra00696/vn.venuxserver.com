<?php
$catalog = \VnServer\Core\PublicSite::catalog();
$home = $slug === '';
$category = $catalog[$slug] ?? null;
$product = $parent = null;
foreach ($catalog as $key => $group) {
    if (isset($group[3][$slug])) {
        $product = $group[3][$slug];
        $parent = $key;
        break;
    }
}

$family = $parent ?? $slug;
$publicPath = '/' . $slug;
$displayName = $product[0] ?? $category[0] ?? 'ونوکس سرور';
$pageTitle = ($searchTitle ?? $title) . ' | ونوکس سرور';
if ($product) {
    $heroBase = '/assets/services/product-heroes/' . $slug;
    $heroSrc = $heroBase . '-900.webp';
    $heroLarge = $heroBase . '-1800.webp';
    $heroSrcset = $heroSrc . ' 900w, ' . $heroLarge . ' 1800w';
    $heroSizes = 'max(100vw, 195svh)';
    $shareImagePath = $heroLarge;
} else {
    $covers = ['' => 'venux-datacenter', 'vps' => 'cloud', 'games' => 'minecraft', 'app-servers' => 'voice'];
    $cover = $covers[$slug];
    $heroBase = '/assets/services/landing-' . $cover;
    $heroSrc = $heroBase . '-480.webp';
    $heroSrcset = $cover === 'voice' ? '' : $heroSrc . ' 480w, ' . $heroBase . '-960.webp 960w';
    $heroSizes = $home
        ? '(max-width: 700px) calc(100vw - 32px), (max-width: 800px) calc(100vw - 72px), min(52vw, 660px)'
        : '(max-width: 700px) max(100vw, 155svh), 100vw';
    $shareImagePath = $cover === 'voice' ? '/assets/images/logo.png' : $heroBase . '-960.jpg';
}
$fa = static fn($value): string => strtr((string) $value, [
    '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
    '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
]);
$primary = $home || $category ? 'مشاهدهٔ سرویس‌ها' : 'مشاهدهٔ پلن‌ها';
$faq ??= [
    ['تفاوت سرور مجازی با گیم‌سرور چیست؟', 'با سرور مجازی برای اجرای برنامه‌ها و سرویس‌های مختلف به محیط سرور دسترسی دارید. گیم‌سرور برای یک بازی مشخص ارائه می‌شود و امکانات مدیریتی هر محصول در صفحه آن آمده است.'],
    ['هزینه نهایی سفارش را کجا ببینم؟', 'از صفحه محصول، یک پلن را انتخاب کنید. صفحه سفارش مبلغ دوره و شرایط همان پلن را نمایش می‌دهد.'],
    ['چطور برای انتخاب سرویس راهنمایی بگیرم؟', 'در بخش پشتیبانی، کاربرد سرویس، تعداد کاربران و منابع مورد نیازتان را بنویسید تا تیم ونوکس راهنمایی‌تان کند.'],
];
if ($product) {
    $faq = array_merge(
        [[$product[2], $product[3]]],
        $buyerFaq ?? [],
        [$faq[1], $faq[2]]
    );
}
require dirname(__DIR__, 2) . '/layout/header.php';
?>
<header class="vn-hero<?= $home ? ' vn-hero-home' : ($product ? ' vn-hero-product' : '') ?>" data-family="<?= $escape($family) ?>">
  <?php if (!$home): ?>
    <img class="vn-hero-photo" src="<?= $escape($heroSrc) ?>"
      <?php if ($heroSrcset): ?>srcset="<?= $escape($heroSrcset) ?>" sizes="<?= $escape($heroSizes) ?>"<?php endif; ?>
      alt="" fetchpriority="high">
  <?php endif; ?>
  <div class="vn-wrap vn-hero-inner">
    <?php if (!$home): ?>
      <nav class="vn-crumb" aria-label="مسیر صفحه">
        <ol>
          <li><a href="/">خانه</a></li>
          <?php if ($parent): ?><li><a href="/<?= $escape($parent) ?>"><?= $escape($catalog[$parent][0]) ?></a></li><?php endif; ?>
          <li aria-current="page"><?= $escape($displayName) ?></li>
        </ol>
      </nav>
    <?php endif; ?>

    <div class="vn-hero-content">
      <?php if ($home): ?>
        <h1>سرور مجازی و <em>گیم‌سرور ونوکس</em></h1>
      <?php else: ?>
        <h1><?= $escape($title) ?></h1>
      <?php endif; ?>
      <?php if (!empty($comingSoon)): ?>
      <p class="vn-hero-text"><strong class="vn-hero-status">به‌زودی</strong> این سرویس در حال حاضر قابل سفارش نیست.</p>
      <div class="vn-hero-actions">
        <a class="vn-btn vn-btn-primary" href="/<?= $escape($parent) ?>">مشاهدهٔ سایر سرویس‌ها <?= $icon('arrow') ?></a>
      </div>
      <?php else: ?>
      <p class="vn-hero-text"><?= $escape($landingIntro ?? $product[1] ?? $category[1]) ?></p>
      <div class="vn-hero-actions">
        <a class="vn-btn vn-btn-primary" href="#choices"><?= $primary ?> <?= $icon('arrow') ?></a>
        <?php if ($home): ?><a class="vn-btn vn-btn-outline" href="#products">همهٔ محصولات <?= $icon('arrow') ?></a>
        <?php elseif ($category || !empty($productGuideAnchor)): ?><a class="vn-btn vn-btn-outline" href="#buying-guide">راهنمای انتخاب <?= $icon('book') ?></a>
        <?php elseif ($product): ?><a class="vn-btn vn-btn-outline" href="/client/tickets/new">راهنمای خرید <?= $icon('external') ?></a><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($home): ?>
      <div class="vn-hero-stage" data-hero-stage>
        <img class="vn-hero-photo" src="<?= $escape($heroSrc) ?>"
          srcset="<?= $escape($heroSrcset) ?>" sizes="<?= $escape($heroSizes) ?>"
          alt="" fetchpriority="high">
        <button class="vn-hero-interact" type="button" data-hero-interact aria-pressed="false" hidden>
          <span class="vn-hero-interact-label"><?= $icon('sun') ?> نورپردازی تصویر</span>
        </button>
      </div>
    <?php endif; ?>
    <?php if (empty($comingSoon)): ?>
      <div class="vn-hero-footer">
        <a class="vn-hero-scroll" href="#landing-content">
          <span class="vn-hero-scroll-icon"><?= $icon('up') ?></span>
          ادامهٔ صفحه
        </a>
      </div>
    <?php endif; ?>
  </div>
</header>
<div id="landing-content" class="vn-wrap vn-landing<?= $home ? ' vn-landing-home' : ($category ? ' vn-landing-category' : '') ?><?= !empty($productGuideAnchor) ? ' vn-landing-product' : '' ?>" data-family="<?= $escape($family) ?>">
