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

$allPlans = json_decode(file_get_contents(dirname(__DIR__, 3) . '/catalog/plans.json'), true);
$plans = $allPlans[$slug] ?? [];
$family = $parent ?? $slug;
$publicPath = '/' . $slug;
$displayName = $product[0] ?? $category[0] ?? 'ونوکس سرور';
$pageTitle = ($searchTitle ?? $title) . ' | ونوکس سرور';
$media = [
    '' => 'cloud', 'vps' => 'cloud', 'vps-iran' => 'cloud', 'vps-iran-ryzen' => 'ryzen',
    'games' => 'minecraft', 'minecraft' => 'minecraft', 'minecraft-ryzen' => 'minecraft',
    'cs2' => 'cs2', 'cs-1.6' => 'cs16', 'vmp' => 'vmp', 'rust-ryzen' => 'ryzen',
    'hosting' => 'voice', 'teamspeak' => 'voice', 'sinusbot' => 'voice', 'database' => 'cloud',
];
$cover = $media[$slug];
$asset = static fn(string $image, int $width): string => '/assets/services/landing-' . $image . '-' . $width . '.jpg';
$heroBase = '/assets/services/landing-' . $cover;
$heroSmall = $heroBase . '-480.webp';
$heroLarge = $cover === 'voice' ? $heroSmall : $heroBase . '-960.webp';
$heroSrcset = $heroLarge === $heroSmall ? '' : $heroSmall . ' 480w, ' . $heroLarge . ' 960w';
$heroSizes = '(max-width: 700px) calc(100vw - 32px), (max-width: 1352px) calc(64vw - 46px), 819px';
$shareImagePath = $cover === 'voice' ? '/assets/images/logo.png' : $heroBase . '-960.jpg';
$fa = static fn($value): string => strtr((string) $value, [
    '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
    '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
]);
$primary = $home ? 'دیدن سرویس‌ها' : ($category ? 'مشاهده سرویس‌ها' : ($plans ? 'مقایسه پلن‌ها' : 'استعلام عرضه'));
$monthlyPrices = ($showStartingPrice ?? false) ? array_column($plans, 'monthly_toman') : [];
$faq = [
    ['تفاوت سرور مجازی با گیم‌سرور چیست؟', 'با سرور مجازی برای اجرای برنامه‌ها و سرویس‌های مختلف به محیط سرور دسترسی دارید. گیم‌سرور برای یک بازی مشخص ارائه می‌شود و امکانات مدیریتی هر محصول در صفحه آن آمده است.'],
    ['هزینه نهایی سفارش را کجا ببینم؟', 'از صفحه محصول، یک پلن را انتخاب کنید. صفحه سفارش مبلغ دوره و شرایط همان پلن را نمایش می‌دهد.'],
    ['چطور برای انتخاب سرویس راهنمایی بگیرم؟', 'در بخش پشتیبانی، کاربرد سرویس، تعداد کاربران و منابع مورد نیازتان را بنویسید تا تیم ونوکس راهنمایی‌تان کند.'],
];
if ($product) {
    $availabilityFaq = $plans ? $faq[1] : ['چطور از زمان عرضه مطلع شوم؟', 'برای اطلاع از ظرفیت، تعرفه و زمان ارائه سرویس از طریق پشتیبانی استعلام بگیرید.'];
    $faq = array_merge(
        [[$product[2], $product[3]]],
        $buyerFaq ?? [],
        [$availabilityFaq, $faq[2]]
    );
}
require dirname(__DIR__, 2) . '/layout/header.php';
?>
<div class="vn-wrap vn-landing" data-family="<?= $escape($family) ?>">
  <?php if (!$home): ?>
    <nav class="vn-crumb" aria-label="مسیر صفحه">
      <ol>
        <li><a href="/">خانه</a></li>
        <?php if ($parent): ?><li><a href="/<?= $escape($parent) ?>"><?= $escape($catalog[$parent][0]) ?></a></li><?php endif; ?>
        <li aria-current="page"><?= $escape($displayName) ?></li>
      </ol>
    </nav>
  <?php endif; ?>

  <header class="vn-hero <?= $home ? 'vn-hero-home' : '' ?>">
    <picture>
      <source type="image/webp" <?php if ($heroSrcset): ?>srcset="<?= $escape($heroSrcset) ?>" sizes="<?= $escape($heroSizes) ?>"<?php else: ?>srcset="<?= $escape($heroSmall) ?>"<?php endif; ?>>
      <img class="vn-hero-photo" src="<?= $escape($heroBase) ?>-480.jpg"
        <?php if ($heroSrcset): ?>srcset="<?= $escape($heroBase) ?>-480.jpg 480w, <?= $escape($heroBase) ?>-960.jpg 960w" sizes="<?= $escape($heroSizes) ?>"<?php endif; ?>
        alt="" fetchpriority="high">
    </picture>
    <div class="vn-hero-content">
      <?php if ($home): ?><p class="vn-eyebrow"><span aria-hidden="true"></span> زیرساخت و میزبانی ونوکس</p><?php endif; ?>
      <h1><?= $home ? 'سرور مجازی و <br><em>گیم‌سرور</em> ونوکس' : $escape($title) ?></h1>
      <p class="vn-hero-text"><?= $escape($home ? 'برای اجرای پروژه‌هایتان سرور مجازی بگیرید، یا دنیای ماینکرافت و سرور بازی خودتان را راه بیندازید. پلن‌ها را کنار هم ببینید و سرویس مناسب را انتخاب کنید.' : ($landingIntro ?? $product[1] ?? $category[1])) ?></p>
      <?php if ($monthlyPrices): ?>
        <p>شروع قیمت ماهانه از <strong><?= $fa(number_format(min($monthlyPrices), 0, '', '٬')) ?> تومان</strong></p>
      <?php endif; ?>
      <div class="vn-hero-actions">
        <a class="vn-btn vn-btn-primary" href="<?= $home ? '#purchase-plans' : '#choices' ?>"><?= $home ? 'مشاهده پلن‌ها' : $primary ?> <?= $icon('arrow') ?></a>
        <?php if ($home): ?><a class="vn-btn vn-btn-outline" href="/minecraft">پلن‌های ماینکرافت <?= $icon('arrow') ?></a>
          <a class="vn-btn vn-btn-outline" href="/cs2">پلن‌های سرور CS2 <?= $icon('arrow') ?></a>
        <?php elseif ($category): ?><a class="vn-btn vn-btn-outline" href="#purchase-plans">پلن‌های قابل سفارش <?= $icon('arrow') ?></a>
        <?php elseif ($slug === 'minecraft'): ?><a class="vn-btn vn-btn-outline" href="/minecraft-ryzen">مقایسه با ماینکرافت رایزن <?= $icon('arrow') ?></a>
        <?php elseif ($slug === 'minecraft-ryzen'): ?><a class="vn-btn vn-btn-outline" href="/minecraft">مقایسه با پلن‌های زئون <?= $icon('arrow') ?></a>
        <?php else: ?><a class="vn-btn vn-btn-outline" href="/client/tickets/new">راهنمای خرید <?= $icon('external') ?></a><?php endif; ?>
      </div>
    </div>
    <?php if ($home): ?>
      <div class="vn-rack" aria-hidden="true"><div class="vn-rack-top"></div><div class="vn-rack-unit"></div><div class="vn-rack-unit"></div><div class="vn-rack-unit"></div></div>
    <?php endif; ?>
  </header>
