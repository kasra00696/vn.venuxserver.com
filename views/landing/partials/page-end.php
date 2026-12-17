  <section class="vn-custom-build" aria-labelledby="custom-build-title">
    <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
    <div><h2 id="custom-build-title">سرور شخصی خودتان را بسازید</h2><p>پردازنده، رم و فضای ذخیره‌سازی را متناسب با پروژه در پنل کاربری انتخاب کنید.</p></div>
    <a class="vn-btn vn-btn-primary" href="/client/store/custom">ساخت سرور شخصی <?= $icon('arrow') ?></a>
  </section>

  <?php if ($showPurchaseGuidance ?? true): ?>
    <?php require __DIR__ . '/after-plans.php'; ?>

    <aside class="vn-focus">
      <h2>پلن‌های آمادهٔ خرید در پنل جدید</h2>
      <p>پلن‌هایی که با برچسب «پنل قبلی» مشخص شده‌اند همچنان در همان پنل سفارش و پشتیبانی می‌شوند.</p>
      <a href="/client/store">مشاهدهٔ فروشگاه</a>
    </aside>
  <?php endif; ?>

  <section class="vn-faq vn-section" aria-labelledby="faq-title">
    <div><h2 id="faq-title">پرسش‌های متداول</h2><p><?= $escape($displayName) ?></p></div>
    <div>
      <?php foreach ($faq as [$question, $answer]): ?>
        <details><summary><?= $escape($question) ?></summary><p><?= $escape($answer) ?></p></details>
      <?php endforeach; ?>
    </div>
  </section>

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
if ($plans) {
    $items = [];
    foreach ($plans as $position => $plan) {
        $items[] = ['@type'=>'ListItem', 'position'=>$position + 1, 'name'=>$plan['name'],
            'url'=>str_starts_with($plan['url'], '/') ? $siteUrl . $plan['url'] : $plan['url']];
    }
    $schema = [$schema, ['@context'=>'https://schema.org', '@type'=>'ItemList',
        'name'=>$displayName, 'itemListElement'=>$items]];
}
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php require dirname(__DIR__, 2) . '/layout/footer.php'; ?>
