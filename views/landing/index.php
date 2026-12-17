<?php

$title = 'خرید سرور مجازی و گیم‌سرور';
$landingDescription = 'ونوکس سرور ارائه‌دهندهٔ سرور مجازی ایران، گیم‌سرور و آپ سرورهاست. محصولات قابل سفارش و راه‌های ارتباط با پشتیبانی ونوکس را ببینید.';
$landingIntro = 'ونوکس سرور برای میزبانی سایت و برنامه، راه‌اندازی سرور بازی و استفاده از سرویس‌هایی مثل تیم‌اسپیک، زیرساخت و سرویس میزبانی ارائه می‌کند. مشخصات و قیمت هر پلن را می‌توانید در صفحهٔ همان سرویس بررسی کنید.';
$showPurchaseGuidance = false;

require __DIR__ . '/partials/page-start.php';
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
      </a>
    <?php endforeach; ?>
  </nav>
</section>

<section class="vn-section" id="products" aria-labelledby="home-products-title">
  <div class="vn-section-head">
    <h2 id="home-products-title">محصولات قابل سفارش</h2>
  </div>
  <div class="vn-card-grid vn-home-products">
    <?php foreach ($catalog as $familyKey => $group): ?>
      <?php foreach ($group[3] as $path => $entry): ?>
        <?php if (empty($allPlans[$path])) continue; ?>
        <a class="vn-service-card" href="/<?= $escape($path) ?>" data-family="<?= $escape($familyKey) ?>">
          <div class="vn-card-media">
            <img src="/assets/services/landing-<?= $escape($media[$path]) ?>-480.webp" width="480" height="245" loading="lazy" decoding="async" alt="">
          </div>
          <div class="vn-card-body">
            <h3><?= $escape($entry[0]) ?></h3>
            <span class="vn-card-link">مشاهدهٔ پلن‌ها <?= $icon('arrow') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
</section>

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
