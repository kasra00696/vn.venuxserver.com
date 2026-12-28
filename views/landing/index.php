<?php

$title = 'خرید گیم‌سرور و سرور مجازی گیم';
$searchTitle = 'خرید گیم‌سرور و سرور مجازی گیم ایران 🎮 پینگ پایین';
$landingDescription = 'قیمت گیم‌سرورهای آماده و سرور مجازی اینتل و رایزن را مقایسه کنید. همه سرورها در آسیاتک با محافظت Anti-DDoS و پشتیبانی ۲۴ ساعته از طریق تماس و تیکت ارائه می‌شوند.';
$landingIntro = 'برای بازی با دوستانتان، سرور ماینکرافت، کانتر یا VMP را آنی تحویل بگیرید. اگر می‌خواهید بازی را خودتان نصب کنید و به سیستم‌عامل دسترسی داشته باشید، سرور مجازی گیم بگیرید.';
$showPurchaseGuidance = false;
$faq = [
    ['گیم‌سرور آماده یا سرور مجازی گیم؟', 'اگر می‌خواهید سرور یک بازی مشخص را سریع راه بیندازید، گیم‌سرور آمادهٔ همان بازی را بگیرید. اگر می‌خواهید نرم‌افزار سرور بازی و ابزارهای جانبی را خودتان نصب و تنظیم کنید، سرور مجازی گیم دسترسی لازم را در اختیارتان می‌گذارد.'],
    ['برای شروع کدام پلن را بگیرم؟', 'برای یک دنیای دوستانهٔ ماینکرافت با چند پلاگین سبک، زئون اقتصادی انتخاب خوبی است. اگر مودپک سنگینی دارید، اول رم پیشنهادی سازندهٔ مودپک را ببینید. برای دنیاهای شلوغ، قدرت هر هستهٔ رایزن هم به کارتان می‌آید.'],
    ['برای چه بازی‌هایی می‌توانم سرور سفارشی بسازم؟', 'در صفحات ماینکرافت اینتل و رایزن و سرور VMP، گزینهٔ ساخت سرور سفارشی را در بخش پلن‌ها انتخاب کنید. برای نصب بازی روی VPS هم می‌توانید منابع سرور مجازی اینتل را خودتان تعیین کنید.'],
    ['تحویل سرویس چقدر طول می‌کشد؟', 'سرویس‌های قابل سفارش تحویل آنی دارند. سرور مجازی رایزن ظرف یک ساعت تحویل داده می‌شود.'],
    ['بعد از خرید می‌توانم منابع سرور را تغییر بدهم؟', 'افزایش و کاهش منابع برای همهٔ سرویس‌ها به‌جز سرورهای CS2، CS 1.6 و TeamSpeak امکان‌پذیر است.'],
];

require __DIR__ . '/partials/page-start.php';

$homeCatalog = ['games' => $catalog['games']] + $catalog;
$categoryLabels = [
    'games' => 'گیم‌سرور آماده',
    'vps' => 'سرور مجازی گیم',
];
$categorySummaries = [
    'vps' => 'پلن‌های زئون اقتصادی و رایزن ایران را برای نصب و میزبانی سرور بازی مقایسه کنید.',
    'games' => 'قیمت و امکانات سرورهای ماینکرفت، VMP، کانتر استرایک ۲ و کانتر ۱.۶ را ببینید.',
    'app-servers' => 'سرور رایگان تیم‌اسپیک برای ۳۲ نفر همین حالا آماده است. سینوس بات و دیتابیس به‌زودی اضافه می‌شوند.',
];
$serviceSummaries = [
    'vps-iran' => 'سرور اقتصادی اینتل زئون با رم DDR4 و دیسک SSD، با امکان ساخت VPS سفارشی.',
    'vps-iran-ryzen' => 'پردازندهٔ Ryzen 9 7950X، حافظهٔ DDR5 و دیسک NVMe با تحویل یک‌ساعته.',
    'vmp' => 'سرور وی ام پی با پردازندهٔ اینتل و منابع سفارشی برای شهر رول‌پلی.',
    'minecraft' => 'ماینکرفت اقتصادی روی اینتل زئون با امکان تغییر نسخه، نصب مود و پلاگین.',
    'minecraft-ryzen' => 'پلن‌های رایزن برای دنیاهای مودشده یا سرورهای پرترافیک ماینکرفت.',
    'cs-1.6' => 'کانتر کلاسیک با امکان نصب مود و پلاگین و تنظیم بکاپ خودکار.',
    'cs2' => 'کانتر استرایک ۲ با پینگ پایین و محافظت Anti-DDoS برای تمرین تیمی و مسابقه.',
    'teamspeak' => 'سرور رایگان ۳۲ اسلات برای گفت‌وگوی صوتی بدون لگ با پینگ پایین.',
];
$productImageSizes = '(max-width: 360px) calc(100vw - 34px), (max-width: 700px) calc(50vw - 27px), '
    . '(max-width: 920px) calc(50vw - 47px), (max-width: 1352px) calc(25vw - 33.5px), 304.5px';
$services = [];
foreach ($homeCatalog as $familyKey => $group) {
    foreach ($group[3] as $path => $entry) {
        $services[$path] = [$familyKey, $entry];
    }
}
$comingSoonPaths = array_flip(\VnServer\Core\PublicSite::COMING_SOON);
$services = array_diff_key($services, $comingSoonPaths) + array_intersect_key($services, $comingSoonPaths);
?>

<div class="vn-section vn-home-intros">
  <section class="vn-home-intro" aria-labelledby="home-games-title">
    <img src="/assets/services/landing-venux-gaming-480.webp"
      srcset="/assets/services/landing-venux-gaming-480.webp 480w, /assets/services/landing-venux-gaming-960.webp 960w"
      sizes="(max-width: 700px) calc(100vw - 32px), (max-width: 1352px) calc(50vw - 44px), 632px"
      width="480" height="245" loading="lazy" decoding="async" alt="قلعه‌ای روشن در یک دنیای خیالی برای بازی چندنفره">
    <div>
      <h2 id="home-games-title">گیم‌سرور آماده برای بازی چندنفره</h2>
      <p>با دوستانتان در <a class="vn-text-link" href="/minecraft">ماینکرافت</a> یک دنیای مشترک بسازید، شهر <a class="vn-text-link" href="/vmp">VMP</a> خودتان را راه بیندازید یا برای تمرین تیمی <a class="vn-text-link" href="/cs2">CS2</a> و <a class="vn-text-link" href="/cs-1.6">کانتر ۱.۶</a> سرور بگیرید. نصب بازی با ماست. فایل‌ها و بکاپ‌ها را از پنل اختصاصی ونوکس سرور مدیریت می‌کنید.</p>
    </div>
  </section>
  <section class="vn-home-intro" aria-labelledby="home-vps-title">
    <img src="/assets/services/landing-ryzen-480.webp" width="480" height="245" loading="lazy" decoding="async" alt="">
    <div>
      <h2 id="home-vps-title">سرور مجازی گیم برای نصب و مدیریت بازی</h2>
      <p>اگر می‌خواهید کنار بازی، دیتابیس و ابزارهای خودتان را هم نصب کنید، با <a class="vn-text-link" href="/vps-iran">سرور مجازی اینتل زئون</a> مقدار رم، تعداد هسته و فضای دیسک را خودتان انتخاب می‌کنید. برای بازی‌هایی که بیشتر پردازش را روی یک هسته انجام می‌دهند، <a class="vn-text-link" href="/vps-iran-ryzen">سرور مجازی رایزن</a> مناسب‌تر است.</p>
    </div>
  </section>
</div>

<section class="vn-section" id="choices" aria-labelledby="home-categories-title">
  <?php require __DIR__ . '/partials/offer-slot.php'; ?>
  <h2 id="home-categories-title">سرویس‌ها و قیمت پلن‌ها</h2>
  <nav class="vn-home-categories" aria-labelledby="home-categories-title">
    <?php foreach ($homeCatalog as $path => $group): ?>
      <a href="/<?= $escape($path) ?>" aria-labelledby="category-<?= $escape($path) ?>" aria-describedby="category-summary-<?= $escape($path) ?>">
        <span class="vn-icon-chip"><?= $icon($familyIcons[$path]) ?></span>
        <strong id="category-<?= $escape($path) ?>"><?= $escape($categoryLabels[$path] ?? $group[0]) ?></strong>
        <?= $icon('arrow') ?>
        <p id="category-summary-<?= $escape($path) ?>"><?= $escape($categorySummaries[$path] ?? $group[1]) ?></p>
      </a>
    <?php endforeach; ?>
  </nav>
</section>

<section class="vn-section" id="products" aria-labelledby="products-title">
  <div class="vn-section-head">
    <h2 id="products-title">تمام محصولات ونوکس سرور</h2>
  </div>
  <div class="vn-card-grid vn-home-products">
    <?php foreach ($services as $path => [$familyKey, $entry]):
        $imageBase = '/assets/services/product-cards/' . $escape($path);
        $serviceComingSoon = in_array($path, \VnServer\Core\PublicSite::COMING_SOON, true);
    ?>
      <a class="vn-service-card" href="/<?= $escape($path) ?>" data-family="<?= $escape($familyKey) ?>"
        aria-labelledby="product-<?= $escape($path) ?> product-action-<?= $escape($path) ?>" aria-describedby="product-summary-<?= $escape($path) ?>">
        <div class="vn-card-media">
          <img src="<?= $imageBase ?>.webp?v=2"
            srcset="<?= $imageBase ?>-216.webp 216w, <?= $imageBase ?>.webp?v=2 360w"
            sizes="<?= $escape($productImageSizes) ?>" width="360" height="160" loading="lazy" decoding="async" alt="">
        </div>
        <div class="vn-card-body">
          <h3 id="product-<?= $escape($path) ?>"><?= $escape($entry[0]) ?></h3>
          <p id="product-summary-<?= $escape($path) ?>"><?= $serviceComingSoon ? 'در حال حاضر قابل سفارش نیست.' : $escape($serviceSummaries[$path] ?? $entry[1]) ?></p>
          <span class="vn-card-link" id="product-action-<?= $escape($path) ?>"><?= $serviceComingSoon ? 'به‌زودی' : 'مشاهدهٔ سرویس' ?> <?= $icon('arrow') ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="vn-section" aria-labelledby="why-venux-title">
  <h2 id="why-venux-title">چرا ونوکس سرور؟</h2>
  <div class="vn-guide-grid vn-guide-three vn-home-benefits">
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('server') ?></span>
      <h3>دیتاسنتر آسیاتک و آپ‌تایم ۹۹٪</h3>
      <p>همهٔ سرورها را در دیتاسنتر آسیاتک ایران با آپ‌تایم ۹۹ درصد و ترافیک نامحدود ارائه می‌کنیم.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
      <h3>مدیریت حرفه‌ای سرور</h3>
      <p>با پنل اختصاصی ونوکس، سرورتان را خودتان مدیریت کنید یا با انتخاب پلن مدیریت حرفه‌ای، این کار را به تیم ما بسپارید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('support') ?></span>
      <h3>پشتیبانی ۲۴ ساعته</h3>
      <p>تیم ونوکس شبانه‌روز از طریق تیکت و تماس تلفنی برای انتخاب پلن، راه‌اندازی و پیگیری سرویس پاسخ‌گوست.</p>
    </div>
  </div>
</section>

<section class="vn-section vn-projects" aria-labelledby="venux-sites-title">
  <div class="vn-section-head">
    <h2 id="venux-sites-title">ابزارها و کامیونیتی‌های آنلاین ونوکس سرور</h2>
  </div>
  <div class="vn-card-grid vn-project-grid">
    <a class="vn-project-card" href="https://gametracker.ir/">
      <span class="vn-icon-chip"><?= $icon('server') ?></span>
      <div>
        <h3><bdi>GameTracker.ir</bdi></h3>
        <p>بررسی وضعیت سرورهای بازی</p>
      </div>
      <?= $icon('external') ?>
    </a>
    <a class="vn-project-card vn-project-minecraft" href="https://mc.venuxserver.com/">
      <span class="vn-icon-chip"><?= $icon('game') ?></span>
      <div>
        <h3>ماینکرفت ونوکس</h3>
        <p>اخبار و آدرس ورود به سرور</p>
      </div>
      <?= $icon('external') ?>
    </a>
    <div class="vn-project-card vn-project-storage vn-project-pending">
      <span class="vn-icon-chip"><?= $icon('disk') ?></span>
      <div>
        <h3><bdi>VStorage</bdi></h3>
        <p>در حال راه‌اندازی</p>
      </div>
    </div>
    <div class="vn-project-card vn-project-market vn-project-pending">
      <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
      <div>
        <h3>ونوکس مارکت</h3>
        <p>در حال راه‌اندازی</p>
      </div>
    </div>
  </div>
</section>

<?php
require __DIR__ . '/partials/page-end.php';
