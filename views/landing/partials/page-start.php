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
$media = [
    '' => 'cloud', 'vps' => 'cloud', 'vps-iran' => 'cloud', 'vps-iran-ryzen' => 'ryzen',
    'games' => 'minecraft', 'minecraft' => 'minecraft', 'minecraft-ryzen' => 'minecraft',
    'cs2' => 'cs2', 'cs-1.6' => 'cs16', 'vmp' => 'vmp', 'rust-ryzen' => 'ryzen',
    'app-servers' => 'voice', 'teamspeak' => 'voice', 'sinusbot' => 'voice', 'database' => 'cloud',
];
$cover = $media[$slug];
$asset = static fn(string $image, int $width): string => '/assets/services/landing-' . $image . '-' . $width . '.jpg';
$heroBase = '/assets/services/landing-' . ($home ? 'venux-datacenter' : $cover);
$heroSmall = $heroBase . '-480.webp';
$heroLarge = $cover === 'voice' ? $heroSmall : $heroBase . '-960.webp';
$heroSrcset = $heroLarge === $heroSmall ? '' : $heroSmall . ' 480w, ' . $heroLarge . ' 960w';
$heroSizes = '(max-width: 700px) max(100vw, 155svh), 100vw';
$shareImagePath = $cover === 'voice' ? '/assets/images/logo.png' : $heroBase . '-960.jpg';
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
<header class="vn-hero<?= $home ? ' vn-hero-home' : '' ?>" data-family="<?= $escape($family) ?>">
  <picture>
    <source type="image/webp" <?php if ($heroSrcset): ?>srcset="<?= $escape($heroSrcset) ?>" sizes="<?= $escape($heroSizes) ?>"<?php else: ?>srcset="<?= $escape($heroSmall) ?>"<?php endif; ?>>
    <img class="vn-hero-photo" src="<?= $escape($heroBase) ?>-480.jpg"
      <?php if ($heroSrcset): ?>srcset="<?= $escape($heroBase) ?>-480.jpg 480w, <?= $escape($heroBase) ?>-960.jpg 960w" sizes="<?= $escape($heroSizes) ?>"<?php endif; ?>
      alt="<?= $home ? 'نمای تصویرسازی‌شده از رک‌های سرور با نور آبی' : '' ?>" fetchpriority="high">
  </picture>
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
