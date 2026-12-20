<div data-landing-offers="/api/landing/offers<?= $slug !== '' ? '/' . $escape($slug) : '' ?>"
     data-landing-required="<?= $product ? '1' : '0' ?>">
  <div class="vn-notice" data-landing-offers-status<?= $product ? '' : ' hidden' ?>>
    <p role="status">پلن‌ها و شرایط سفارش را در فروشگاه ببینید.</p>
    <div class="vn-hero-actions">
      <button type="button" class="vn-btn vn-btn-outline" data-landing-offers-retry hidden>تلاش دوباره</button>
      <a class="vn-btn vn-btn-primary" href="/client/store">مشاهدهٔ فروشگاه <?= $icon('arrow') ?></a>
    </div>
  </div>
</div>
