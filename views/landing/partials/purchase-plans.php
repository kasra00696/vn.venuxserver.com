    <?php
    $planCards = [];
    $groups = $home ? $catalog : [$slug => $category];
    foreach ($groups as $group) {
        foreach ($group[3] as $path => $entry) {
            if (empty($allPlans[$path])) {
                continue;
            }
            $planCards[] = $allPlans[$path][0] + ['service_path' => $path, 'service_name' => $entry[0]];
            if ($home) {
                break;
            }
        }
    }
    ?>
    <?php if ($planCards): ?>
      <section class="vn-section vn-shop" id="purchase-plans" aria-labelledby="purchase-title">
        <div class="vn-section-head">
          <div><h2 id="purchase-title">پلن‌های قابل سفارش</h2><p>یک پلن از هر سرویس را مقایسه کنید. مبلغ نهایی در صفحه سفارش تأیید می‌شود.</p></div>
        </div>
        <?php if ($home): ?>
          <nav class="vn-shop-links" aria-label="دسته‌های سرویس">
            <?php foreach ($catalog as $path => $group): ?>
              <a class="vn-btn vn-btn-neutral" href="/<?= $escape($path) ?>"><?= $icon($familyIcons[$path]) ?><?= $escape($group[0]) ?></a>
            <?php endforeach; ?>
            <a class="vn-text-link" href="/client/store/custom"><?= $icon('cpu') ?> پیکربندی دلخواه</a>
          </nav>
        <?php endif; ?>
        <?php require __DIR__ . '/plan-cards.php'; ?>
      </section>
    <?php endif; ?>
