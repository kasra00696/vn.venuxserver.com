<?php
$showPurchaseGuidance = false;
require __DIR__ . '/page-start.php';
require __DIR__ . '/choices.php';
?>

<section class="vn-section" aria-labelledby="category-benefits-title">
  <h2 id="category-benefits-title">چرا ونوکس سرور؟</h2>
  <div class="vn-guide-grid vn-guide-three vn-category-benefits">
    <?php foreach ($categoryBenefits as [$symbol, $heading, $description]): ?>
      <div class="vn-guide-tile">
        <span class="vn-icon-chip"><?= $icon($symbol) ?></span>
        <h3><?= $escape($heading) ?></h3>
        <p><?= $escape($description) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php if (isset($categoryGuide)): ?>
  <?php [$guideTitle, $guideIntro, $guideTopics] = $categoryGuide; ?>
  <section class="vn-section vn-iran-buying" id="buying-guide" aria-labelledby="category-guide-title">
    <div class="vn-section-head">
      <span class="vn-icon-chip"><?= $icon('book') ?></span>
      <h2 id="category-guide-title"><?= $escape($guideTitle) ?></h2>
      <p><?= $escape($guideIntro) ?></p>
    </div>
    <div class="vn-iran-topics">
      <?php foreach ($guideTopics as [$symbol, $question, $summary, $answer]): ?>
        <details>
          <summary>
            <span class="vn-icon-chip"><?= $icon($symbol) ?></span>
            <span><strong><?= $escape($question) ?></strong><small><?= $escape($summary) ?></small></span>
            <span class="vn-iran-topic-toggle" aria-hidden="true"></span>
          </summary>
          <p><?= $escape($answer) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </section>
<?php else: ?>
  <?php require __DIR__ . '/home-buying-guide.php'; ?>
<?php endif; ?>

<?php
require __DIR__ . '/support-channels.php';
require __DIR__ . '/page-end.php';
