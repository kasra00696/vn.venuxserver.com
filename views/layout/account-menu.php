<?php if ($accountSignedIn): ?>
  <details class="vn-account-menu">
    <summary class="vn-account-trigger">
      <span class="vn-account-avatar" aria-hidden="true"><?= $accountInitial !== '' ? $escape($accountInitial) : $icon('account') ?></span>
      <bdi class="vn-account-label vn-account-name"><?= $escape($accountLabel) ?></bdi>
    </summary>
    <div class="vn-dropdown vn-account-dropdown">
      <div class="vn-account-identity">
        <strong><bdi><?= $escape($accountLabel) ?></bdi></strong>
        <small>وارد حساب شده‌اید</small>
      </div>
      <a href="/client">پنل کاربری</a>
      <a href="/client/profile">پروفایل من</a>
      <form class="vn-account-logout" action="/auth/logout" method="post">
        <?= \VnServer\Core\Csrf::field() ?>
        <button type="submit" title="خروج از همهٔ سایت‌ها و دستگاه‌ها">خروج سراسری</button>
      </form>
    </div>
  </details>
<?php else: ?>
  <a class="vn-btn vn-btn-primary vn-account" href="/auth/login"><span class="vn-account-label">ورود به حساب</span> <?= $icon('account') ?></a>
<?php endif; ?>
