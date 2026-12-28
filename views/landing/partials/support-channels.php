<section class="vn-section" aria-labelledby="support-channels-title">
  <div class="vn-section-head">
    <h2 id="support-channels-title">راه‌های ارتباط با پشتیبانی ونوکس</h2>
  </div>
  <div class="vn-card-grid vn-support-grid">
    <a class="vn-service-card vn-support-card" href="https://t.me/VenuxSupport" aria-labelledby="support-telegram-title support-telegram-action">
      <div class="vn-card-body">
        <span class="vn-icon-chip"><?= $icon('support') ?></span>
        <h3 id="support-telegram-title">پشتیبانی تلگرام</h3>
        <p>برای پرسش دربارهٔ سرویس‌ها یا مشاورهٔ پیش از خرید، به تیم ونوکس در تلگرام پیام بدهید.</p>
        <span class="vn-card-link" id="support-telegram-action">پیام در تلگرام <?= $icon('external') ?></span>
      </div>
    </a>
    <a class="vn-service-card vn-support-card" href="tel:+989120604597" aria-labelledby="support-phone-title support-phone-action">
      <div class="vn-card-body">
        <span class="vn-icon-chip"><?= $icon('phone') ?></span>
        <h3 id="support-phone-title">پشتیبانی تلفنی</h3>
        <p>برای گفت‌وگوی مستقیم دربارهٔ انتخاب سرویس یا پیگیری سفارش با ما تماس بگیرید.</p>
        <span class="vn-card-link" id="support-phone-action"><bdi>۰۹۱۲ ۰۶۰ ۴۵۹۷</bdi> <?= $icon('arrow') ?></span>
      </div>
    </a>
    <a class="vn-service-card vn-support-card" href="/client/tickets/new" aria-labelledby="support-ticket-title support-ticket-action">
      <div class="vn-card-body">
        <span class="vn-icon-chip"><?= $icon('receipt') ?></span>
        <h3 id="support-ticket-title">پشتیبانی از طریق تیکت</h3>
        <p>درخواست راه‌اندازی، گزارش مشکل فنی یا پیگیری سفارش را در پنل کاربری ثبت و دنبال کنید.</p>
        <span class="vn-card-link" id="support-ticket-action">ارسال تیکت <?= $icon('arrow') ?></span>
      </div>
    </a>
  </div>
</section>

<?php if (empty($comingSoon) && $slug !== 'teamspeak'): ?>
<section class="vn-home-refund" aria-labelledby="refund-title">
  <span class="vn-icon-chip"><?= $icon('check') ?></span>
  <div>
    <h2 id="refund-title">شرایط بازگشت وجه</h2>
    <?php if ($slug === 'vps-iran-ryzen'): ?>
      <p>سرور مجازی رایزن امکان بازگشت وجه ندارد. اگر دربارهٔ انتخاب منابع تردید دارید، پیش از پرداخت با ما تماس بگیرید.</p>
    <?php elseif ($product): ?>
      <p>برای این سرویس می‌توانید طبق شرایط بازپرداخت درخواست بازگشت وجه بدهید. برای پیگیری، شمارهٔ سفارش را در تیکت بفرستید.</p>
    <?php else: ?>
      <p>همهٔ سرویس‌های پولی ما به‌جز سرور مجازی رایزن امکان بازگشت وجه طبق شرایط سرویس دارند. این استثنا شامل ماینکرافت رایزن نمی‌شود.</p>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
