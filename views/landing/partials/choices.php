  <section class="vn-section" id="choices" aria-labelledby="choices-title">
    <div class="vn-section-head">
      <div>
        <?php $groupName = $landingOffers['group']['name'] ?? $displayName; ?>
        <h2 id="choices-title"><?= $escape($plans ? 'پلن‌های ' . $groupName : ($customOrderUrl ? 'سفارش ' . $groupName : ($choicesTitle ?? 'وضعیت عرضه'))) ?></h2>
        <?php if ($plans): ?><p>منابع و امکانات هر پلن را مقایسه کنید. مبلغ نهایی و موجودی در صفحه سفارش تأیید می‌شود.</p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($plans): ?>
      <?php $planCards = $plans; require __DIR__ . '/plan-cards.php'; ?>
    <?php elseif (!$category || $landingOffers !== null): ?>
      <?php if (!$customOrderUrl): ?>
        <div class="vn-notice">
          <div><strong><?= $landingOffers !== null || $landingOffersUnavailable ? 'فعلاً پلنی برای نمایش وجود ندارد' : 'در حال آماده‌سازی' ?></strong></div>
          <a class="vn-btn vn-btn-primary" href="/client/tickets/new">استعلام از پشتیبانی <?= $icon('arrow') ?></a>
        </div>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($customOrderUrl): ?>
      <aside class="vn-custom-build" aria-labelledby="landing-custom-title">
        <span class="vn-icon-chip"><?= $icon('cpu') ?></span>
        <div>
          <h2 id="landing-custom-title">ساخت سرور سفارشی <bdi><?= $escape($groupName) ?></bdi></h2>
          <p>منابع موردنیازتان را انتخاب کنید و قیمت همان ترکیب را ببینید.</p>
        </div>
        <a class="vn-btn vn-btn-primary" href="<?= $escape($customOrderUrl) ?>">ساخت سرور <?= $icon('arrow') ?></a>
      </aside>
    <?php endif; ?>

    <?php if ($category): ?>
      <?php if ($landingOffers !== null): ?><h3 class="vn-section-head">سرویس‌های این دسته</h3><?php endif; ?>
      <?php $orderable = array_filter($category[3], static fn(string $path): bool => isset($landingAssignments['/' . $path]) || !empty($allPlans[$path]), ARRAY_FILTER_USE_KEY); ?>
      <div class="vn-card-grid vn-category-products">
        <?php foreach ($orderable + $category[3] as $path => $entry): ?>
          <?php $cardImage = $media[$path]; ?>
          <a class="vn-service-card" href="/<?= $escape($path) ?>" data-family="<?= $escape($slug) ?>">
            <div class="vn-card-media">
              <img src="/assets/services/landing-<?= $escape($cardImage) ?>-480.webp" width="480" height="245" loading="lazy" decoding="async" alt="">
            </div>
            <div class="vn-card-body">
              <h3><span class="vn-icon-chip"><?= $icon($familyIcons[$slug]) ?></span><?= $escape($entry[0]) ?></h3>
              <p><?= $escape($entry[1]) ?></p>
              <span class="vn-card-link"><?= isset($landingAssignments['/' . $path]) ? 'مشاهدهٔ سرویس' : (empty($allPlans[$path]) ? 'استعلام عرضه' : 'مقایسه ' . $fa(count($allPlans[$path])) . ' پلن') ?> <?= $icon('arrow') ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
