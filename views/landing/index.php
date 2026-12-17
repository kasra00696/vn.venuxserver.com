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
    'minecraft-ryzen' => 'پلن‌های رایزن با حافظهٔ DDR5 برای دنیاهای مودشده یا سرورهای پرترافیک ماینکرفت.',
    'cs-1.6' => 'برای میزبانی کانتر کلاسیک، با امکان مدیریت فایل‌ها، افزونه‌ها و نسخه‌های پشتیبان.',
    'cs2' => 'سرور کانتر استرایک ۲ برای تمرین تیمی و مسابقهٔ خصوصی، با پلن‌های ۳ و ۸ گیگابایت رم.',
    'rust-ryzen' => 'برای میزبانی سرور بقای RUST، منابع را بر اساس اندازهٔ نقشه، مودها و تعداد بازیکنان استعلام کنید.',
    'teamspeak' => 'برای گفت‌وگوی صوتی تیم و جامعهٔ بازی، با پلن رایگان ۳۲ اسلات و پنل مدیریت.',
    'sinusbot' => 'برای پخش خودکار موسیقی در کانال صوتی، شرایط میزبانی بات را بررسی کنید.',
    'database' => 'برای نگهداری داده‌های سایت یا بازی، شرایط میزبانی موتور پایگاه دادهٔ موردنیازتان را بررسی کنید.',
];

$orderableServices = [];
$inquiryServices = [];
foreach ($catalog as $familyKey => $group) {
    foreach ($group[3] as $path => $entry) {
        if (empty($allPlans[$path])) {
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
      <h2 id="home-vps-title">سرور مجازی ایران</h2>
      <p>برای میزبانی سایت، اجرای برنامه و راه‌اندازی محیط توسعه، می‌توانید سرور مجازی زئون یا رایزن را انتخاب کنید. پلن‌های زئون گزینهٔ اقتصادی‌اند و پلن‌های رایزن برای کارهایی مناسب‌اند که به سرعت هر هسته وابسته‌اند. تعداد هسته، رم و فضای دیسک را در صفحهٔ هر سری مقایسه کنید.</p>
    </div>
  </section>
  <section class="vn-home-intro" aria-labelledby="home-games-title">
    <img src="/assets/services/landing-minecraft-480.webp" width="480" height="245" loading="lazy" decoding="async" alt="">
    <div>
      <h2 id="home-games-title">گیم‌سرور</h2>
      <p>برای ساخت دنیای ماینکرفت، راه‌اندازی شهر رول‌پلی VMP یا میزبانی مسابقهٔ کانتر، سرور مخصوص همان بازی را انتخاب کنید. مشخصات هر پلن به شما کمک می‌کند منابع و امکانات مدیریت سرور را با تعداد بازیکنان و افزونه‌ها بسنجید.</p>
    </div>
  </section>
</div>

<section class="vn-section" id="choices" aria-labelledby="home-categories-title">
  <h2 id="home-categories-title">صفحات اصلی سرویس‌ها</h2>
  <nav class="vn-home-categories" aria-labelledby="home-categories-title">
    <?php foreach ($catalog as $path => $group): ?>
      <a href="/<?= $escape($path) ?>">
        <span class="vn-icon-chip"><?= $icon($familyIcons[$path]) ?></span>
        <strong><?= $escape($group[0]) ?></strong>
        <?= $icon('arrow') ?>
        <p><?= $escape($categorySummaries[$path] ?? $group[1]) ?></p>
      </a>
    <?php endforeach; ?>
  </nav>
</section>

<section class="vn-section" id="products" aria-labelledby="products-title">
  <div class="vn-section-head">
    <h2 id="products-title">تمام محصولات ونوکس سرور</h2>
  </div>
  <div class="vn-card-grid vn-home-products">
    <?php foreach ($orderableServices + $inquiryServices as $path => [$familyKey, $entry]): ?>
      <a class="vn-service-card" href="/<?= $escape($path) ?>" data-family="<?= $escape($familyKey) ?>">
        <div class="vn-card-media">
          <img src="/assets/services/landing-<?= $escape($media[$path]) ?>-480.webp" width="480" height="245" loading="lazy" decoding="async" alt="">
        </div>
        <div class="vn-card-body">
          <h3><?= $escape($entry[0]) ?></h3>
          <p><?= $escape($serviceSummaries[$path] ?? $entry[1]) ?></p>
          <span class="vn-card-link"><?= isset($orderableServices[$path]) ? 'مشاهدهٔ پلن‌ها' : 'استعلام عرضه' ?> <?= $icon('arrow') ?></span>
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

<section class="vn-section vn-home-support" aria-labelledby="home-support-title">
  <div class="vn-section-head">
    <h2 id="home-support-title">راه‌های ارتباط با پشتیبانی ونوکس</h2>
  </div>
  <div class="vn-card-grid vn-home-support-grid">
    <a class="vn-service-card vn-home-support-card" href="https://t.me/VenuxSupport" aria-labelledby="support-telegram-title support-telegram-action">
      <div class="vn-card-body">
        <span class="vn-icon-chip"><?= $icon('support') ?></span>
        <h3 id="support-telegram-title">پشتیبانی تلگرام</h3>
        <p>برای پرسش دربارهٔ سرویس‌ها یا مشاورهٔ پیش از خرید، به تیم ونوکس در تلگرام پیام بدهید.</p>
        <span class="vn-card-link" id="support-telegram-action">پیام در تلگرام <?= $icon('external') ?></span>
      </div>
    </a>
    <a class="vn-service-card vn-home-support-card" href="tel:+989120604597" aria-labelledby="support-phone-title support-phone-action">
      <div class="vn-card-body">
        <span class="vn-icon-chip"><?= $icon('phone') ?></span>
        <h3 id="support-phone-title">پشتیبانی تلفنی</h3>
        <p>برای گفت‌وگوی مستقیم دربارهٔ انتخاب سرویس یا پیگیری سفارش با ما تماس بگیرید.</p>
        <span class="vn-card-link" id="support-phone-action"><bdi>۰۹۱۲ ۰۶۰ ۴۵۹۷</bdi> <?= $icon('arrow') ?></span>
      </div>
    </a>
    <a class="vn-service-card vn-home-support-card" href="/client/tickets/new" aria-labelledby="support-ticket-title support-ticket-action">
      <div class="vn-card-body">
        <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
        <h3 id="support-ticket-title">پشتیبانی از طریق تیکت</h3>
        <p>درخواست راه‌اندازی، گزارش مشکل فنی یا پیگیری سفارش را در پنل کاربری ثبت و دنبال کنید.</p>
        <span class="vn-card-link" id="support-ticket-action">ارسال تیکت <?= $icon('arrow') ?></span>
      </div>
    </a>
  </div>
</section>

<section class="vn-home-refund" aria-labelledby="home-refund-title">
  <span class="vn-icon-chip"><?= $icon('check') ?></span>
  <div>
    <h2 id="home-refund-title">امکان بازگشت وجه</h2>
    <p>امکان بازگشت وجه برای بعضی سرویس‌ها، از جمله سرورهای مجازی ایران، طبق شرایط همان سرویس وجود دارد. برای اطلاع از مهلت و شرایط بازپرداخت پلن موردنظر، پیش از سفارش از پشتیبانی بپرسید.</p>
  </div>
</section>

<?php
require __DIR__ . '/partials/page-end.php';
