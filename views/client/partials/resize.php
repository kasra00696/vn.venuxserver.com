<?php
use VnServer\Core\{Csrf, PersianDate, PricingEngine};
?>
<section class="custom-order space-y-4">
  <?php if ($resizeBusy || $service['pending_operation']): ?>
    <p class="custom-order-card" role="status">درخواست قبلی هنوز در حال پیگیری است. آخرین وضعیت را در تاریخچه ببینید.</p>
  <?php elseif ($resize): ?>
    <?php $fields = $resize['fields']; ?>
    <form class="custom-order-form" data-resource-quote data-resize-quote="<?= $servicePath ?>/resize/quote"
          action="<?= $servicePath ?>/resize" method="post">
      <?= Csrf::field() ?>
      <input type="hidden" name="checkout_key" value="">
      <section class="custom-order-card" aria-labelledby="custom-resources-title">
        <?php require dirname(__DIR__, 2) . '/layout/resource-sliders.php'; ?>
        <p><?= $resize['refund'] ? 'پردازنده و رم قابل افزایش و کاهش هستند. هزینهٔ روزهای استفاده‌نشده بر اساس مبلغ پرداختی به کیف پول برمی‌گردد.' : 'برای این گروه فقط افزایش منابع فعال است.' ?>
          دیسک فقط قابل افزایش است.</p>
        <small>فاصلهٔ بین دو تغییر ۳۰ دقیقه و سقف تغییر در ۲۴ ساعت، ۵ بار است.</small>
        <button type="button" class="custom-order-retry" data-restore>بازگردانی مقادیر فعلی</button>
      </section>
      <aside class="custom-order-card custom-order-summary">
        <h2 id="custom-summary-title">خلاصهٔ تغییر منابع</h2>
        <dl class="custom-order-details">
          <?php foreach ($fields as $name => $field): ?>
            <?php [$label, $unit] = $resources[$name]; ?>
            <div><dt><?= $label ?> · فعلی <?= PersianDate::digits((string)$field['value']) ?></dt>
              <dd data-summary-resource="<?= $name ?>" data-unit="<?= $unit ?>"></dd></div>
          <?php endforeach; ?>
          <div><dt>دوره</dt><dd><?= PricingEngine::BILLING_CYCLES[$service['billing_cycle']]['label'] ?></dd></div>
          <div><dt>سررسید</dt><dd><?= PersianDate::display($service['next_due_date']) ?></dd></div>
          <div><dt>تمدید فعلی</dt><dd data-current-price>—</dd></div>
          <div><dt>تمدید جدید</dt><dd data-next-price>—</dd></div>
        </dl>
        <small>اختلاف منابع با تعرفهٔ سفارشی گروه محاسبه می‌شود. تمدید بعدی با تعرفهٔ سفارشی روز است.</small>
        <div class="custom-order-total">
          <span data-resize-label>پرداخت امروز</span>
          <output data-quote-price aria-live="polite">—</output>
          <small data-quote-payment hidden></small>
        </div>
        <p data-quote-status role="status" class="custom-order-status" hidden></p>
        <button data-quote-retry type="button" class="custom-order-retry" hidden>استعلام دوباره</button>
        <label><input type="checkbox" name="confirmed" value="1" required>
          هزینه و تغییر منابع را تأیید می‌کنم. ممکن است سرویس متوقف شود یا به راه‌اندازی مجدد نیاز داشته باشد.</label>
        <button type="submit" class="custom-order-submit" disabled>تأیید تغییر منابع</button>
      </aside>
      <div class="custom-order-mobile" data-quote-mobile hidden>
        <a href="#custom-summary-title" class="custom-order-mobile-total">
          <span data-quote-period>پرداخت امروز</span><strong data-quote-price>—</strong>
        </a>
        <a href="#custom-summary-title" class="custom-order-submit">بررسی تغییرات</a>
      </div>
    </form>
    <script src="/assets/resource-quote.js?v=11" defer></script>
  <?php endif; ?>
  <?php require dirname(__DIR__, 2) . '/layout/resize-history.php'; ?>
</section>
