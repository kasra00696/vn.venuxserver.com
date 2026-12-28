<section class="vn-section" id="choices" aria-label="پلن‌ها و سرویس‌ها">
  <?php require __DIR__ . '/offer-slot.php'; ?>

  <?php if ($category): ?>
    <div class="vn-section-head">
      <h2><?= $escape($choicesTitle ?? $displayName) ?></h2>
    </div>
    <div class="vn-card-grid vn-category-products">
      <?php foreach ($category[3] as $path => $entry):
          $serviceComingSoon = in_array($path, \VnServer\Core\PublicSite::COMING_SOON, true);
      ?>
        <a class="vn-service-card" href="/<?= $escape($path) ?>" data-family="<?= $escape($slug) ?>">
          <div class="vn-card-media">
            <img src="/assets/services/landing-<?= $escape($media[$path]) ?>-480.webp" width="480" height="245" loading="lazy" decoding="async" alt="">
          </div>
          <div class="vn-card-body">
            <h3><span class="vn-icon-chip"><?= $icon($familyIcons[$slug]) ?></span><?= $escape($entry[0]) ?></h3>
            <p><?= $serviceComingSoon ? 'در حال حاضر قابل سفارش نیست.' : $escape($entry[1]) ?></p>
            <span class="vn-card-link"><?= $serviceComingSoon ? 'به‌زودی' : 'مشاهدهٔ سرویس' ?> <?= $icon('arrow') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
