<section class="vn-section" id="choices" aria-label="پلن‌ها و سرویس‌ها">
  <?php if ($product): ?>
    <div class="vn-section-head">
      <h2><?= $escape($choicesTitle ?? ('قیمت و پلن‌های ' . $displayName)) ?></h2>
    </div>
  <?php endif; ?>
  <?php require __DIR__ . '/offer-slot.php'; ?>

  <?php if ($category): ?>
    <div class="vn-section-head">
      <h2><?= $escape($choicesTitle ?? $displayName) ?></h2>
      <?php if (isset($alternativeService)): ?>
        <p><?= $escape($alternativeService[2]) ?> <a class="vn-text-link" href="<?= $escape($alternativeService[0]) ?>"><?= $escape($alternativeService[1]) ?></a> را ببینید.</p>
      <?php endif; ?>
    </div>
    <div class="vn-card-grid vn-category-products">
      <?php
      $products = $category[3];
      $comingSoonPaths = array_flip(\VnServer\Core\PublicSite::COMING_SOON);
      $products = array_diff_key($products, $comingSoonPaths) + array_intersect_key($products, $comingSoonPaths);
      foreach ($products as $path => $entry):
          $serviceComingSoon = in_array($path, \VnServer\Core\PublicSite::COMING_SOON, true);
      ?>
        <a class="vn-service-card" href="/<?= $escape($path) ?>" data-family="<?= $escape($slug) ?>">
          <div class="vn-card-media">
            <img src="/assets/services/product-cards/<?= $escape($path) ?>.webp?v=2" width="360" height="160" loading="lazy" decoding="async" alt="">
          </div>
          <div class="vn-card-body">
            <h3><span class="vn-icon-chip"><?= $icon($familyIcons[$slug]) ?></span><?= $escape($entry[0]) ?></h3>
            <p><?= $serviceComingSoon ? 'در حال حاضر قابل سفارش نیست.' : $escape($entry[1]) ?></p>
            <span class="vn-card-link"><?= $serviceComingSoon ? 'به‌زودی' : ($path === 'teamspeak' ? 'ساخت سرور رایگان' : 'قیمت و پلن‌ها') ?> <?= $icon('arrow') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
