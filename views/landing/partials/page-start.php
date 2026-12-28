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
    $heroSizes = '(max-width: 700px) 100vw, max(100vw, 135svh)';
    $shareImagePath = $heroLarge;
} else {
    $heroBase = $home ? '/assets/services/home-hero' : '/assets/services/category-heroes/' . $slug;
    $heroSrc = $heroBase . '-1280.webp';
    $heroMobileSrc = $heroBase . '-mobile.webp';
    $heroSrcset = '';
    $shareImagePath = $heroSrc;
}
$fa = static fn($value): string => strtr((string) $value, [
    '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
    '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
]);
$primary = match ($slug) {
    'games' => 'انتخاب بازی',
    'vps' => 'مقایسهٔ سرورها',
    'app-servers' => 'مشاهدهٔ سرویس‌ها',
    'teamspeak' => 'ساخت سرور رایگان',
    default => 'قیمت و پلن‌ها',
};
$faq ??= [
    ['تفاوت سرور مجازی با گیم‌سرور چیست؟', 'با سرور مجازی برای اجرای برنامه‌ها و سرویس‌های مختلف به محیط سرور دسترسی دارید. گیم‌سرور برای یک بازی مشخص ارائه می‌شود و امکانات مدیریتی هر محصول در صفحه آن آمده است.'],
    ['هزینه نهایی سفارش را کجا ببینم؟', 'از صفحه محصول، یک پلن را انتخاب کنید. صفحه سفارش مبلغ دوره و شرایط همان پلن را نمایش می‌دهد.'],
    ['چطور برای انتخاب سرویس راهنمایی بگیرم؟', 'در بخش پشتیبانی، کاربرد سرویس، تعداد کاربران و منابع مورد نیازتان را بنویسید تا تیم ونوکس راهنمایی‌تان کند.'],
];
if ($product) {
    $faq = array_merge(
        [[$product[2], $product[3]]],
        $buyerFaq ?? []
    );
}
require dirname(__DIR__, 2) . '/layout/header.php';
?>
<header class="vn-hero<?= $product ? ' vn-hero-product' : '' ?>" data-family="<?= $escape($family) ?>">
  <?php if (isset($heroMobileSrc)): ?>
  <picture>
    <source media="(max-width: 700px)" srcset="<?= $escape($heroMobileSrc) ?>">
  <?php endif; ?>
  <img class="vn-hero-photo" src="<?= $escape($heroSrc) ?>"
    <?php if ($heroSrcset): ?>srcset="<?= $escape($heroSrcset) ?>" sizes="<?= $escape($heroSizes) ?>"<?php endif; ?>
    alt="" fetchpriority="high">
  <?php if (isset($heroMobileSrc)): ?>
  </picture>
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
        <h1>خرید <em>گیم‌سرور</em> و سرور مجازی گیم</h1>
      <?php else: ?>
        <h1><?= $escape($title) ?></h1>
      <?php endif; ?>
      <?php if (!empty($comingSoon)): ?>
      <p class="vn-hero-text"><strong class="vn-hero-status">به‌زودی</strong> <?= $escape($landingIntro) ?></p>
      <div class="vn-hero-actions">
        <a class="vn-btn vn-btn-primary" href="/<?= $escape($parent) ?>">مشاهدهٔ سایر سرویس‌ها <?= $icon('arrow') ?></a>
      </div>
      <?php else: ?>
      <p class="vn-hero-text"><?= $escape($landingIntro ?? $product[1] ?? $category[1]) ?></p>
      <?php if ($product): ?>
        <p class="vn-start-price" data-start-price aria-live="polite"><?= $slug === 'teamspeak' ? 'تحویل آنی · پشتیبانی ۲۴ ساعته' : 'ترافیک نامحدود · پشتیبانی ۲۴ ساعته' ?></p>
      <?php endif; ?>
      <div class="vn-hero-actions">
        <a class="vn-btn vn-btn-primary" href="<?= $home ? '/games' : '#choices' ?>"><?= $home ? 'پلن‌های گیم‌سرور' : $primary ?> <?= $icon('arrow') ?></a>
        <?php if ($home): ?><a class="vn-btn vn-btn-outline" href="/vps">پلن‌های سرور مجازی گیم <?= $icon('arrow') ?></a>
        <?php elseif ($category || !empty($productGuideAnchor)): ?><a class="vn-btn vn-btn-outline" href="#buying-guide">راهنمای انتخاب <?= $icon('book') ?></a>
        <?php elseif ($product): ?><a class="vn-btn vn-btn-outline" href="/client/tickets/new">راهنمای خرید <?= $icon('external') ?></a><?php endif; ?>
      </div>
      <?php if ($home): ?>
        <nav class="vn-shortcuts" aria-label="دسترسی مستقیم به پلن‌ها">
          <?php foreach (['minecraft' => 'ماینکرافت', 'cs2' => 'CS2', 'cs-1.6' => 'کانتر ۱.۶', 'vmp' => 'VMP', 'teamspeak' => 'تیم‌اسپیک رایگان'] as $path => $label): ?>
            <a href="/<?= $path ?>#choices"><?= $label ?></a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</header>
<div id="landing-content" class="vn-wrap vn-landing<?= $home ? ' vn-landing-home' : ($category ? ' vn-landing-category' : '') ?><?= !empty($productGuideAnchor) ? ' vn-landing-product' : '' ?>" data-family="<?= $escape($family) ?>">
