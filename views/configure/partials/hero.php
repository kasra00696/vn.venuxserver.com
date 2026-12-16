<header class="vn-hero vn-config-head vn-wrap" data-family="<?= $configFamily ?>">
  <img class="vn-hero-photo" src="/assets/services/landing-<?= $configImage ?>-480.jpg" alt="" fetchpriority="high">
  <div class="vn-hero-content">
    <p class="vn-eyebrow"><span aria-hidden="true"></span> پیکربندی سرور</p>
    <h1><?= $escape($configTitle) ?></h1>
    <p class="vn-hero-text"><?= $escape($configIntro) ?></p>
    <div class="vn-hero-actions">
      <a class="vn-btn vn-btn-primary" href="#<?= $configTarget ?>">انتخاب منابع <span aria-hidden="true">↓</span></a>
      <a class="vn-btn vn-btn-outline" href="<?= $configBack ?>">بازگشت به سرویس‌ها <span aria-hidden="true">↗</span></a>
    </div>
  </div>
</header>
