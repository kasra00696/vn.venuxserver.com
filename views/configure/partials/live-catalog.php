<?php
use VnServer\Core\{PlanFinder, PricingEngine, SalesCatalog};
$filters = PlanFinder::filters($_GET);
$categories = ['cloudvps' => 'سرور مجازی', 'gameserver' => 'بازی', 'dedicated' => 'اختصاصی', 'webhosting' => 'میزبانی وب'];
$offers = PlanFinder::select($catalogProducts, $filters, new PricingEngine());
$catalogPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
?>
<section id="<?= $escape($catalogId) ?>" class="vn-finder max-w-7xl mx-auto px-4 sm:px-6 mb-16 w-full">
  <h2><?= $escape($catalogTitle) ?></h2>
  <p>حداقل منابع و سقف هزینه را مشخص کنید. قیمت پایهٔ هر گروه از کم به زیاد مرتب می‌شود.</p>
  <form method="get" action="<?= $escape($catalogPath) ?>#<?= $escape($catalogId) ?>">
    <label>نوع سرویس
      <select name="category">
        <option value="">همه</option>
        <?php foreach (array_unique(array_column($catalogProducts, 'category')) as $type): ?>
          <option value="<?= $escape($type) ?>" <?= $filters['category'] === $type ? 'selected' : '' ?>><?= $escape($categories[$type] ?? $type) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php foreach (['cpu'=>'هستهٔ پردازنده','ram'=>'رم (GB)','disk'=>'دیسک (GB)','budget'=>'سقف هزینه (تومان)'] as $key=>$label): ?>
      <label><?= $label ?><input name="<?= $key ?>" type="number" dir="ltr" min="0" inputmode="numeric" placeholder="—"
        value="<?= $key === 'budget' ? ($filters[$key] ?? '') : ($filters[$key] ?: '') ?>"></label>
    <?php endforeach; ?>
    <button>یافتن پلن</button>
    <a href="<?= $escape($catalogPath) ?>#<?= $escape($catalogId) ?>">پاک کردن فیلترها</a>
  </form>
  <?php if (!$offers): ?>
    <p role="status">پلن قابل سفارشی با این شرایط موجود نیست. فیلترها را تغییر دهید یا <a href="/configure#servers">همهٔ پلن‌ها را ببینید</a>.</p>
  <?php endif; ?>
  <?php foreach ($offers as $group): ?>
    <?php $first = $group[0]['plan']; ?>
    <h3><?= $escape($categories[$first['category']] ?? $first['category']) ?> · <?= $escape($first['module']) ?> · <?= $first['is_onetime'] ? 'یک‌باره' : 'ماهانه' ?></h3>
    <div class="vn-offers">
      <?php foreach ($group as $index => $offer): ?>
        <?php $plan = $offer['plan']; $spec = $offer['specs']; ?>
        <article class="vn-offer">
          <div><h4><bdi><?= $escape($plan['name']) ?></bdi></h4>
            <?php if ($index === 0 && count($group) > 1): ?><small>کمترین هزینهٔ این گروه</small><?php endif; ?>
          </div>
          <dl>
            <div><dt>هسته</dt><dd><?= $spec['cpu'] ?></dd></div>
            <div><dt>رم</dt><dd><bdi><?= $spec['ram_gb'] ?> GB</bdi></dd></div>
            <div><dt>دیسک</dt><dd><bdi><?= $spec['disk_gb'] ?> GB</bdi></dd></div>
          </dl>
          <strong><?= $offer['amount'] ? number_format($offer['amount']) . ' تومان' : 'رایگان' ?></strong>
          <a href="<?= $escape(SalesCatalog::checkoutUrl($plan)) ?>">سفارش <span class="sr-only"><?= $escape($plan['name']) ?></span>←</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <?php if ($offers): ?><p>هزینهٔ احتمالی سیستم‌عامل و تخفیف‌ها در تأیید نهایی محاسبه می‌شوند.</p><?php endif; ?>
</section>
