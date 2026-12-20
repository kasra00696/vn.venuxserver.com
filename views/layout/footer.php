</main>
<footer class="vn-footer">
  <div class="vn-wrap">
    <div class="vn-footer-head">
      <div class="vn-footer-brand">
        <a class="vn-brand" href="/">
          <img src="/assets/images/logo.png" width="42" height="42" alt="" loading="lazy">
          <span>ونوکس سرور<small dir="ltr">VENUXSERVER</small></span>
        </a>
      </div>
      <a class="vn-btn vn-btn-neutral" href="/"><?= $icon('home') ?> صفحهٔ اصلی</a>
    </div>
    <div class="vn-footer-grid">
      <div class="vn-contact-card"><h2>ارتباط با ونوکس</h2><p>برای انتخاب سرویس یا پیگیری سفارش با ما در ارتباط باشید.</p><a class="vn-phone" href="tel:+989120604597"><?= $icon('phone') ?><bdi>۰۹۱۲ ۰۶۰ ۴۵۹۷</bdi></a><a href="https://t.me/VenuxSupport">پشتیبانی تلگرام <?= $icon('external') ?></a></div>
      <?php foreach ($catalog as $key => $group): ?>
        <div>
          <h2><a href="/<?= $escape($key) ?>"><?= $escape($group[0]) ?></a></h2>
          <ul>
            <?php foreach ($group[3] as $path => $entry): ?>
              <li><a href="/<?= $escape($path) ?>"><?= $escape($entry[0]) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
      <div>
        <h2>حساب و پشتیبانی</h2>
        <ul>
          <?php if ($accountSignedIn): ?>
            <li><a href="/client">پنل کاربری</a></li>
          <?php else: ?>
            <li><a href="/auth/login">ورود به حساب</a></li>
          <?php endif; ?>
          <li><a href="/client/tickets/new">ارسال تیکت</a></li>
          <li><a href="https://gametracker.ir/">ردیاب سرورهای بازی</a></li>
          <li><a href="https://mc.venuxserver.com/">سرور عمومی ماینکرفت</a></li>
        </ul>
      </div>
    </div>
    <?php $enamad = empty($publicLandingShell) ? \VnServer\Core\PublicSite::enamadUrl() : null; ?>
    <div class="vn-footer-base">
      <small>© حقوق این وب‌سایت متعلق به ونوکس سرور است.</small>
      <nav class="vn-footer-socials" aria-label="شبکه‌های اجتماعی">
        <a href="https://telegram.org/" aria-label="تلگرام"><?= $icon('telegram') ?></a>
        <a href="https://www.instagram.com/" aria-label="اینستاگرام"><?= $icon('instagram') ?></a>
        <a href="https://www.youtube.com/" aria-label="یوتیوب"><?= $icon('play') ?></a>
      </nav>
      <?php if ($enamad): ?><a class="vn-enamad" href="<?= $escape($enamad) ?>" target="_blank" rel="noopener noreferrer"><img src="/assets/images/enamad.png" alt="" width="42" height="42" loading="lazy">استعلام اینماد</a><?php endif; ?>
      <?php if (!empty($publicLandingShell)): ?><a class="vn-enamad" data-landing-enamad target="_blank" rel="noopener noreferrer" hidden><img src="/assets/images/enamad.png" alt="" width="42" height="42" loading="lazy">استعلام اینماد</a><?php endif; ?>
    </div>
  </div>
</footer>
<a class="vn-back-top" data-back-top href="#top" aria-label="بازگشت به ابتدای صفحه" hidden><?= $icon('up') ?></a>
</body>
</html>
