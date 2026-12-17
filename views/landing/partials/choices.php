  <section class="vn-section" id="choices" aria-labelledby="choices-title">
    <div class="vn-section-head">
      <div>
        <h2 id="choices-title"><?= $escape($choicesTitle ?? ($plans ? 'پلن‌های ' . $displayName : 'وضعیت عرضه')) ?></h2>
        <?php if ($plans): ?><p>منابع و امکانات هر پلن را مقایسه کنید. مبلغ نهایی و موجودی در صفحه سفارش تأیید می‌شود.</p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($category): ?>
      <?php $orderable = array_filter($category[3], static fn(string $path): bool => !empty($allPlans[$path]), ARRAY_FILTER_USE_KEY); ?>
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
              <span class="vn-card-link"><?= empty($allPlans[$path]) ? 'استعلام عرضه' : 'مقایسه ' . $fa(count($allPlans[$path])) . ' پلن' ?> <?= $icon('arrow') ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php elseif ($plans): ?>
      <?php $planCards = $plans; require __DIR__ . '/plan-cards.php'; ?>
    <?php else: ?>
      <div class="vn-notice">
        <div><strong>در حال آماده‌سازی</strong><p>منابع، تعرفه و تاریخ عرضه هنوز اعلام نشده‌اند.</p></div>
        <a class="vn-btn vn-btn-primary" href="/client/tickets/new">استعلام از پشتیبانی <?= $icon('arrow') ?></a>
      </div>
    <?php endif; ?>
  </section>
