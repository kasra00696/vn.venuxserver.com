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

$serviceSections = [
    'products' => ['title' => 'محصولات قابل سفارش', 'action' => 'مشاهدهٔ پلن‌ها', 'services' => []],
    'service-inquiries' => ['title' => 'سرویس‌های قابل استعلام', 'action' => 'مشاهدهٔ وضعیت عرضه', 'services' => []],
];
foreach ($catalog as $familyKey => $group) {
    foreach ($group[3] as $path => $entry) {
        $sectionId = empty($allPlans[$path]) ? 'service-inquiries' : 'products';
        $serviceSections[$sectionId]['services'][$path] = [$familyKey, $entry];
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

<?php foreach ($serviceSections as $sectionId => $section): ?>
  <?php if (!$section['services']) continue; ?>
  <section class="vn-section" id="<?= $escape($sectionId) ?>" aria-labelledby="<?= $escape($sectionId) ?>-title">
    <div class="vn-section-head">
      <h2 id="<?= $escape($sectionId) ?>-title"><?= $escape($section['title']) ?></h2>
    </div>
    <div class="vn-card-grid <?= $sectionId === 'products' ? 'vn-home-products' : 'vn-home-inquiries' ?>">
      <?php foreach ($section['services'] as $path => [$familyKey, $entry]): ?>
        <a class="vn-service-card" href="/<?= $escape($path) ?>" data-family="<?= $escape($familyKey) ?>">
          <?php if ($sectionId === 'products'): ?>
            <div class="vn-card-media">
              <img src="/assets/services/landing-<?= $escape($media[$path]) ?>-480.webp" width="480" height="245" loading="lazy" decoding="async" alt="">
            </div>
          <?php endif; ?>
          <div class="vn-card-body">
            <h3>
              <?php if ($sectionId === 'service-inquiries'): ?>
                <span class="vn-icon-chip"><?= $icon($familyIcons[$familyKey]) ?></span>
              <?php endif; ?>
              <?= $escape($entry[0]) ?>
            </h3>
            <p><?= $escape($serviceSummaries[$path] ?? $entry[1]) ?></p>
            <span class="vn-card-link"><?= $escape($section['action']) ?> <?= $icon('arrow') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>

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

<div class="vn-section vn-home-care">
  <section aria-labelledby="home-support-title">
    <h2 id="home-support-title"><?= $icon('support') ?> پشتیبانی ونوکس سرور</h2>
    <p>برای پیگیری سفارش، راه‌اندازی سرویس یا گزارش مشکل فنی، از پنل کاربری تیکت بفرستید. برای پرسش‌های پیش از خرید می‌توانید از طریق تلگرام یا تلفن هم با ما در ارتباط باشید.</p>
    <div class="vn-hero-actions">
      <a class="vn-btn vn-btn-primary" href="/client/tickets/new">ارسال تیکت</a>
      <a class="vn-btn vn-btn-neutral" href="https://t.me/VenuxSupport">پشتیبانی تلگرام <?= $icon('external') ?></a>
      <a class="vn-btn vn-btn-neutral" href="tel:+989120604597"><?= $icon('phone') ?> <bdi>۰۹۱۲ ۰۶۰ ۴۵۹۷</bdi></a>
    </div>
  </section>
  <section aria-labelledby="home-refund-title">
    <h2 id="home-refund-title"><?= $icon('receipt') ?> امکان بازگشت وجه</h2>
    <p>امکان بازگشت وجه برای بعضی سرویس‌ها، از جمله سرورهای مجازی ایران، طبق شرایط همان سرویس وجود دارد. برای اطلاع از مهلت و شرایط بازپرداخت پلن موردنظر، پیش از سفارش از پشتیبانی بپرسید.</p>
  </section>
</div>

<?php
require __DIR__ . '/partials/page-end.php';
