<?php
use VnServer\Core\ModuleRegistry;
use VnServer\Core\PersianDate;
use VnServer\Core\SalesCatalog;

$storePage = true;
require_once __DIR__ . '/layout/header.php';
$number = static fn(int $value): string => PersianDate::digits(number_format($value, 0, '.', '٬'));
$diskNames = ['ssd' => 'SSD', 'nvme' => 'NVMe'];
?>

<div class="store">
  <nav class="store-nav" aria-label="مسیر فروشگاه">
    <a href="/client">پیشخوان</a>
    <span aria-hidden="true">‹</span>
    <a href="/client/store">خرید سرویس</a>
    <a href="/client/services">سرویس‌های من</a>
  </nav>

  <header class="store-heading">
    <div>
      <h1><?= htmlspecialchars($activeGroup['name'] ?? 'خرید سرویس') ?></h1>
      <?php if (!empty($activeGroup['headline']) || !empty($activeGroup['description'])): ?>
        <p><?= htmlspecialchars($activeGroup['headline'] ?: $activeGroup['description']) ?></p>
      <?php endif; ?>
    </div>
    <?php if ($customOrderUrl): ?>
      <a href="<?= htmlspecialchars($customOrderUrl) ?>" class="store-custom">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 7h4m4 0h10M3 17h10m4 0h4"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></svg>
        ساخت سرور سفارشی
      </a>
    <?php endif; ?>
  </header>

  <?php if (!$products): ?>
    <p class="store-empty">
      در این گروه فعلاً پلن آماده‌ای برای خرید وجود ندارد.
      <?= $customOrderUrl ? 'برای انتخاب منابع دلخواه، «ساخت سرور سفارشی» را بزنید.' : 'گروه دیگری را انتخاب کنید.' ?>
    </p>
  <?php else: ?>
    <div class="store-plans">
      <?php foreach ($products as $p):
          $price = $p['store_price'];
          $specs = $price['specs'];
          $network = $p['store_network'];
          $ports = $network['ports'] ?? null;
          $speed = ModuleRegistry::PORT_SPEEDS[$network['speed_mbps'] ?? 0] ?? null;
          $disk = $diskNames[$p['disk_type'] ?? ''] ?? '';
      ?>
        <article class="store-plan">
          <h2><?= htmlspecialchars($p['name']) ?></h2>
          <div class="store-price">
            <?php if ($price['is_free']): ?>
              <strong>رایگان</strong>
            <?php else: ?>
              <strong><?= $number($price['total_toman']) ?></strong>
              <span>تومان <?= $p['is_onetime'] ? '· پرداخت یک‌باره' : 'در ماه' ?></span>
            <?php endif; ?>
          </div>
          <dl>
            <div>
              <dt>پردازنده</dt>
              <dd><?= $number($specs['cpu']) ?> هسته
                <?php if (!empty($p['cpu_model'])): ?><bdi><?= htmlspecialchars($p['cpu_model']) ?></bdi><?php endif; ?>
              </dd>
            </div>
            <div>
              <dt>حافظهٔ رم</dt>
              <dd><?= $number($specs['ram_gb']) ?> گیگابایت
                <?php if (!empty($p['ram_type'])): ?><bdi><?= htmlspecialchars($p['ram_type']) ?></bdi><?php endif; ?>
              </dd>
            </div>
            <div>
              <dt>فضای ذخیره‌سازی</dt>
              <dd><?= $number($specs['disk_gb']) ?> گیگابایت
                <?php if ($disk): ?><bdi><?= $disk ?></bdi><?php endif; ?>
              </dd>
            </div>
            <?php if (isset($network['bandwidth_gb'])): ?>
              <div>
                <dt>ترافیک ماهانه</dt>
                <dd><?= $network['bandwidth_gb'] === 0 ? 'نامحدود' : $number($network['bandwidth_gb']) . ' گیگابایت' ?></dd>
              </div>
            <?php endif; ?>
            <div><dt>محافظت Anti-DDoS</dt><dd><?= ModuleRegistry::antiDdosLabel($p) ?></dd></div>
            <?php if ($speed): ?>
              <div><dt>سرعت پورت شبکه</dt><dd dir="ltr"><?= $speed ?></dd></div>
            <?php endif; ?>
            <div>
              <dt><?= $ports !== null ? 'تعداد پورت' : 'آدرس IPv4 اختصاصی' ?></dt>
              <dd><?= $number($ports ?? $specs['ips']) ?> عدد</dd>
            </div>
          </dl>
          <a class="store-buy" href="<?= htmlspecialchars(SalesCatalog::checkoutUrl($p)) ?>"
             aria-label="خرید <?= htmlspecialchars($p['name'], ENT_QUOTES) ?> با <?= $number($specs['ram_gb']) ?> گیگابایت رم">
            خرید
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
          </a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
