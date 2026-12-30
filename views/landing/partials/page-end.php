  <?php if ($showPurchaseGuidance ?? true): ?>
    <?php require __DIR__ . '/after-plans.php'; ?>

    <?php if ($product): ?>
      <aside class="vn-focus">
        <h2>پلن‌های آمادهٔ خرید در پنل جدید</h2>
        <p>پلن‌هایی که با برچسب «پنل قبلی» مشخص شده‌اند همچنان در همان پنل سفارش و پشتیبانی می‌شوند.</p>
        <a href="/client/store">مشاهدهٔ فروشگاه</a>
      </aside>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($family === 'games'): ?>
    <?php require __DIR__ . '/game-sftp.php'; ?>
  <?php endif; ?>

  <?php if (empty($comingSoon)): ?>
  <section class="vn-faq vn-section" aria-labelledby="faq-title">
    <div><h2 id="faq-title">پرسش‌های متداول</h2><p><?= $escape($displayName) ?></p></div>
    <div>
      <?php foreach ($faq as [$question, $answer]): ?>
        <details><summary><?= $escape($question) ?></summary><p><?= $escape($answer) ?></p></details>
      <?php endforeach; ?>
    </div>
  </section>
    <nav class="vn-return" aria-label="بازگشت به بخش سفارش">
      <a class="vn-btn vn-btn-primary" href="#choices"><?= $home ? 'مشاهدهٔ سرویس‌ها' : $primary ?> <?= $icon('arrow') ?></a>
      <a class="vn-btn vn-btn-neutral" href="/client/tickets/new">مشاورهٔ خرید <?= $icon('support') ?></a>
    </nav>
  <?php endif; ?>
  <?php require __DIR__ . '/support-channels.php'; ?>

  <?php if (in_array($slug, ['vps-iran', 'vps-iran-ryzen'], true)): ?>
    <?php
    $compareIntel = $slug === 'vps-iran-ryzen';
    $comparisonImage = $compareIntel ? 'cloud' : 'ryzen';
    ?>
    <aside class="vn-ryzen-promo" aria-labelledby="ryzen-promo-title">
      <img src="/assets/services/landing-<?= $comparisonImage ?>-960.webp"
        srcset="/assets/services/landing-<?= $comparisonImage ?>-480.webp 480w, /assets/services/landing-<?= $comparisonImage ?>-960.webp 960w"
        sizes="(max-width: 700px) calc(100vw - 32px), (max-width: 1352px) calc(100vw - 72px), 1280px"
        width="960" height="540" alt="" loading="lazy" decoding="async">
      <div>
        <?php if ($compareIntel): ?>
        <h2 id="ryzen-promo-title">سرور مجازی اقتصادی می‌خواهید؟</h2>
        <p>پلن‌های اقتصادی سرور مجازی ایران را با پلن‌های رایزن این صفحه مقایسه کنید.</p>
        <a class="vn-btn vn-btn-primary" href="/vps-iran#choices">مشاهدهٔ پلن‌های اینتل <?= $icon('arrow') ?></a>
        <?php else: ?>
        <h2 id="ryzen-promo-title">سرور مجازی قوی‌تر می‌خواهید؟</h2>
        <p>اگر برای پروژه‌تان سرعت هر هسته اهمیت دارد، پلن‌های سرور مجازی رایزن ایران را با گزینه‌های اقتصادی این صفحه مقایسه کنید.</p>
        <a class="vn-btn vn-btn-primary" href="/vps-iran-ryzen#choices">مشاهدهٔ پلن‌های رایزن <?= $icon('arrow') ?></a>
        <?php endif; ?>
      </div>
    </aside>
  <?php endif; ?>

  <?php if ($showPurchaseGuidance ?? true): ?>
    <aside class="vn-help">
      <div><h2>برای انتخاب سرور راهنمایی می‌خواهید؟</h2><p>درباره منابع، پلن‌ها و شرایط سفارش با تیم ونوکس صحبت کنید.</p></div>
      <div class="vn-hero-actions">
        <a class="vn-btn vn-btn-primary" href="/client/tickets/new">ارسال تیکت <?= $icon('external') ?></a>
        <a class="vn-btn vn-btn-neutral" href="tel:+989120604597"><bdi>۰۹۱۲ ۰۶۰ ۴۵۹۷</bdi></a>
      </div>
    </aside>
  <?php endif; ?>
</div>
<?php
if ($home) {
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => $siteUrl . '/#organization', 'name' => 'ونوکس سرور', 'alternateName' => 'VenuxServer', 'url' => $siteUrl . '/', 'logo' => $siteUrl . '/assets/images/logo.png', 'telephone' => '+989120604597'],
            ['@type' => 'WebSite', 'name' => 'ونوکس سرور', 'url' => $siteUrl . '/', 'inLanguage' => 'fa-IR', 'publisher' => ['@id' => $siteUrl . '/#organization']],
        ],
    ];
} else {
    $crumbs = [['name' => 'خانه', 'item' => $siteUrl . '/']];
    if ($parent) {
        $crumbs[] = ['name' => $catalog[$parent][0], 'item' => $siteUrl . '/' . $parent];
    }
    $crumbs[] = ['name' => $displayName, 'item' => $canonical];
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_map(static fn($index, $crumb) => ['@type' => 'ListItem', 'position' => $index + 1] + $crumb, array_keys($crumbs), $crumbs),
    ];
}
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<script src="/assets/js/visitor-analytics.js?v=2" async fetchpriority="low"></script>
<?php require dirname(__DIR__, 2) . '/layout/footer.php'; ?>
