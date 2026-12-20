<?php

$title = 'خرید سرور مجازی و گیم‌سرور';
$landingDescription = 'ونوکس سرور ارائه‌دهندهٔ سرور مجازی ایران، گیم‌سرور و آپ سرورهاست. محصولات قابل سفارش و راه‌های ارتباط با پشتیبانی ونوکس را ببینید.';
$landingIntro = 'ونوکس سرور برای میزبانی سایت و برنامه، راه‌اندازی سرور بازی و استفاده از سرویس‌هایی مثل تیم‌اسپیک، زیرساخت و سرویس میزبانی ارائه می‌کند. مشخصات و قیمت هر پلن را می‌توانید در صفحهٔ همان سرویس بررسی کنید.';
$showPurchaseGuidance = false;

require __DIR__ . '/partials/page-start.php';

$categorySummaries = [
    'vps' => 'پلن‌های زئون و رایزن ایران را برای میزبانی سایت، اجرای برنامه یا محیط توسعه مقایسه کنید.',
    'games' => 'سرورهای ماینکرفت، VMP، کانتر و RUST را بررسی کنید و سرویس متناسب با بازی‌تان را پیدا کنید.',
    'app-servers' => 'سرویس‌های تیم‌اسپیک، سینوس بات و دیتابیس را برای ارتباط تیمی، پخش موسیقی و نگهداری داده بررسی کنید.',
];
$serviceSummaries = [
    'vps-iran' => 'سرورهای زئون ایران برای میزبانی سایت و اجرای برنامه با بودجهٔ کمتر.',
    'vps-iran-ryzen' => 'سرور رایزن ایران برای برنامه‌هایی که به سرعت پردازش تک‌هسته‌ای وابسته‌اند.',
    'vmp' => 'برای راه‌اندازی شهر رول‌پلی، منابع را متناسب با اسکریپت‌ها و تعداد بازیکنان انتخاب کنید.',
    'minecraft' => 'پلن‌های زئون ماینکرفت برای دنیاهای دوستانه یا عمومی، با پنل مدیریت و بکاپ.',
    'minecraft-ryzen' => 'پلن‌های رایزن برای دنیاهای مودشده یا سرورهای پرترافیک ماینکرفت.',
    'cs-1.6' => 'برای میزبانی کانتر کلاسیک، با امکان مدیریت فایل‌ها، افزونه‌ها و نسخه‌های پشتیبان.',
    'cs2' => 'سرور کانتر استرایک ۲ برای تمرین تیمی و مسابقهٔ خصوصی، با پلن‌های ۳ و ۸ گیگابایت رم.',
    'rust-ryzen' => 'برای میزبانی سرور بقای RUST، منابع را بر اساس اندازهٔ نقشه، مودها و تعداد بازیکنان استعلام کنید.',
    'teamspeak' => 'برای گفت‌وگوی صوتی تیم و جامعهٔ بازی، با پلن رایگان ۳۲ اسلات و پنل مدیریت.',
    'sinusbot' => 'برای پخش خودکار موسیقی در کانال صوتی، شرایط میزبانی بات را بررسی کنید.',
    'database' => 'برای نگهداری داده‌های سایت یا بازی، شرایط میزبانی موتور پایگاه دادهٔ موردنیازتان را بررسی کنید.',
];
$productImageSizes = '(max-width: 360px) calc(100vw - 34px), (max-width: 700px) calc(50vw - 27px), '
    . '(max-width: 920px) calc(50vw - 47px), (max-width: 1352px) calc(25vw - 33.5px), 304.5px';
$orderableServices = [];
$inquiryServices = [];
foreach ($catalog as $familyKey => $group) {
    foreach ($group[3] as $path => $entry) {
        if (empty($allPlans[$path]) && !isset($landingAssignments['/' . $path])) {
            $inquiryServices[$path] = [$familyKey, $entry];
        } else {
            $orderableServices[$path] = [$familyKey, $entry];
        }
    }
}
?>

<div class="vn-section vn-home-intros">
  <section class="vn-home-intro" aria-labelledby="home-vps-title">
    <img src="/assets/services/landing-ryzen-480.webp" width="480" height="245" loading="lazy" decoding="async" alt="">
    <div>
      <h2 id="home-vps-title">سرور مجازی ایران برای سایت و برنامه</h2>
      <p>برای میزبانی سایت، اجرای برنامه و راه‌اندازی محیط توسعه، می‌توانید سرور مجازی زئون یا رایزن را انتخاب کنید. پلن‌های زئون گزینهٔ اقتصادی‌اند و پلن‌های رایزن برای کارهایی مناسب‌اند که به سرعت هر هسته وابسته‌اند. تعداد هسته، رم و فضای دیسک را در صفحهٔ هر سری مقایسه کنید.</p>
    </div>
  </section>
  <section class="vn-home-intro" aria-labelledby="home-games-title">
    <img src="/assets/services/landing-venux-gaming-480.webp"
      srcset="/assets/services/landing-venux-gaming-480.webp 480w, /assets/services/landing-venux-gaming-960.webp 960w"
      sizes="(max-width: 700px) calc(100vw - 32px), (max-width: 1352px) calc(50vw - 44px), 632px"
      width="480" height="245" loading="lazy" decoding="async" alt="قلعه‌ای روشن در یک دنیای خیالی برای بازی چندنفره">
    <div>
      <h2 id="home-games-title">میزبانی بازی‌های چندنفره</h2>
      <p>برای ساخت دنیای ماینکرفت، راه‌اندازی شهر رول‌پلی VMP یا میزبانی مسابقهٔ کانتر، سرور مخصوص همان بازی را انتخاب کنید. مشخصات هر پلن به شما کمک می‌کند منابع و امکانات مدیریت سرور را با تعداد بازیکنان و افزونه‌ها بسنجید.</p>
    </div>
  </section>
</div>

<?php if ($landingOffers !== null) require __DIR__ . '/partials/choices.php'; ?>
<section class="vn-section" id="<?= $landingOffers !== null ? 'categories' : 'choices' ?>" aria-labelledby="home-categories-title">
  <h2 id="home-categories-title">صفحات اصلی سرویس‌ها</h2>
  <nav class="vn-home-categories" aria-labelledby="home-categories-title">
    <?php foreach ($catalog as $path => $group): ?>
      <a href="/<?= $escape($path) ?>" aria-labelledby="category-<?= $escape($path) ?>" aria-describedby="category-summary-<?= $escape($path) ?>">
        <span class="vn-icon-chip"><?= $icon($familyIcons[$path]) ?></span>
        <strong id="category-<?= $escape($path) ?>"><?= $escape($group[0]) ?></strong>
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
    <?php foreach ($orderableServices + $inquiryServices as $path => [$familyKey, $entry]):
        $imageBase = '/assets/services/product-cards/' . $escape($path);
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
          <p id="product-summary-<?= $escape($path) ?>"><?= $escape($serviceSummaries[$path] ?? $entry[1]) ?></p>
          <span class="vn-card-link" id="product-action-<?= $escape($path) ?>"><?= isset($orderableServices[$path]) ? 'مشاهدهٔ پلن‌ها' : 'استعلام عرضه' ?> <?= $icon('arrow') ?></span>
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
      <h3>سرور مجازی در دیتاسنتر ایران</h3>
      <p>برای میزبانی سایت یا برنامه در ایران، می‌توانید بین پلن‌های زئون و رایزن در دیتاسنتر آسیاتک انتخاب کنید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
      <h3>مشخصات و قیمت پیش از سفارش</h3>
      <p>منابع، امکانات مدیریت و قیمت هر پلن را در صفحهٔ محصول کنار هم ببینید.</p>
    </div>
    <div class="vn-guide-tile">
      <span class="vn-icon-chip"><?= $icon('support') ?></span>
      <h3>پشتیبانی پیش و پس از خرید</h3>
      <p>برای انتخاب پلن، راه‌اندازی و پیگیری سرویس می‌توانید با تیم ونوکس در تماس باشید.</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/partials/home-buying-guide.php'; ?>

<?php require __DIR__ . '/partials/support-channels.php'; ?>

<section class="vn-home-refund" aria-labelledby="home-refund-title">
  <span class="vn-icon-chip"><?= $icon('check') ?></span>
  <div>
    <h2 id="home-refund-title">امکان بازگشت وجه</h2>
    <p>امکان بازگشت وجه برای بعضی سرویس‌ها، از جمله سرورهای مجازی ایران، طبق شرایط همان سرویس وجود دارد. برای اطلاع از مهلت و شرایط بازپرداخت پلن موردنظر، پیش از سفارش از پشتیبانی بپرسید.</p>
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
    <a class="vn-project-card vn-project-storage" href="https://vstorage.venuxserver.com/">
      <span class="vn-icon-chip"><?= $icon('disk') ?></span>
      <div>
        <h3><bdi>VStorage</bdi></h3>
        <p>فضای ذخیره‌سازی فایل‌ها</p>
      </div>
      <?= $icon('external') ?>
    </a>
    <div class="vn-project-card vn-project-market">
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
