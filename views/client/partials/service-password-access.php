<?php if (($moduleData['root_user'] ?? '') !== ''): ?>
  <div class="vn-access-row">
    <span class="vn-access-label">نام کاربری سرور</span>
    <code class="vn-access-value" id="root-user-val" dir="ltr"><?= htmlspecialchars($moduleData['root_user']) ?></code>
    <div class="vn-access-actions">
      <button type="button" data-access-copy="root-user-val" aria-label="کپی نام کاربری سرور">کپی</button>
    </div>
  </div>
<?php endif; ?>

<?php if (($moduleData['root_password'] ?? '') !== ''): ?>
  <div class="vn-access-row">
    <span class="vn-access-label">رمز عبور اولیه</span>
    <span class="vn-access-placeholder" data-password-mask aria-hidden="true">••••••••••••</span>
    <code class="vn-access-value" id="pwd-text" dir="ltr" hidden><?= htmlspecialchars($moduleData['root_password']) ?></code>
    <div class="vn-access-actions">
      <button type="button" data-password-toggle aria-controls="pwd-text" aria-expanded="false">نمایش رمز</button>
      <button type="button" data-access-copy="pwd-text" aria-label="کپی رمز عبور اولیه">کپی</button>
    </div>
  </div>
<?php endif; ?>
