<?php
use VnServer\Core\PersianDate;

use VnServer\Core\AdminServiceSettings;
use VnServer\Core\Csrf;
use VnServer\Core\ModuleRegistry;
use VnServer\Core\BaseServiceModule;
use VnServer\Core\PricingEngine;
use VnServer\Core\ServiceOperation;

$pageTitle = 'مدیریت ' . $service['server_name'] . ' | پنل ادمین';
$serviceWorkspace = true;
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$listPath = '/' . $adminSlug . '/services';
$servicePath = $listPath . '/' . (int)$service['id'];
$settingsPath = $escape($servicePath . '/settings');
$actionPath = $escape($servicePath . '/action/');
$settingsFields = static fn(string $section): string => Csrf::field()
    . '<input type="hidden" name="section" value="' . $section . '">'
    . '<input type="hidden" name="version" value="' . AdminServiceSettings::version($service, $section) . '">';
$specs = \VnServer\Core\ModuleRegistry::hardware($service) + (json_decode($service['specs'] ?? '', true) ?: []);
$displaySpecs = $canEditDisplayResources ? (json_decode($service['display_specs'] ?? '', true) ?: []) : [];
$access = $isManual && $editable ? (json_decode($service['module_data'] ?? '', true) ?: []) : [];
$owner = $service['display_name'] ?: $service['username'] ?: '#' . (int)$service['user_id'];
$module = ModuleRegistry::label($service['module']);
$moduleClass = ModuleRegistry::classes()[$service['module']] ?? BaseServiceModule::class;
[$label, $tone] = match ($service['status']) {
    'active' => ['فعال', 'success'],
    'suspended' => ['معلق', 'warning'],
    'pending' => ['در انتظار راه‌اندازی', 'info'],
    'terminated' => ['حذف‌شده', 'neutral'],
    default => ['نامشخص', 'neutral'],
};
$cycles = PricingEngine::BILLING_CYCLES;
$lifecycleAction = $service['status'] === 'active' ? 'suspend' : 'unsuspend';
$lifecycleLabel = $service['status'] === 'active' ? 'تعلیق سرویس' : 'رفع تعلیق';
$target = null;
if ($service['target_host']) {
    $host = parse_url('https://' . preg_replace('#^https?://#i', '', trim($service['target_host'])), PHP_URL_HOST);
    if ($host) {
        $target = ($service['target_ssl'] ? 'https://' : 'http://') . $host
            . ($service['target_port'] ? ':' . (int)$service['target_port'] : '');
    }
}
$actionLabels = [
    'edit_profile' => 'ویرایش مشخصات', 'edit_connection' => 'ویرایش دسترسی', 'edit_resources' => 'ویرایش منابع',
    'edit_billing' => 'ویرایش تمدید', 'edit_note' => 'ویرایش یادداشت داخلی', 'edit_automation' => 'ویرایش عملیات خودکار',
    'edit_display_resources' => 'ویرایش مشخصات نمایشی',
    'bind' => 'ثبت پنل مقصد', 'suspend' => 'تعلیق', 'unsuspend' => 'رفع تعلیق',
    'terminate' => 'حذف',
];
foreach ($moduleClass::ADMIN_ACTIONS as $command => $label) {
    $actionLabels['admin_' . $command] = $label . ' توسط مدیر';
}
require __DIR__ . '/layout/header.php';
?>

<div class="service-workspace">
  <?php if ($cancellation = json_decode($service['cancellation'] ?? '', true)): ?>
    <section class="service-surface service-section">
      <h2>سرویس لغو شده است</h2>
      <p><?= $cancellation['staff'] ? 'توسط مدیر #' . (int)$cancellation['staff'] : 'توسط مشتری' ?></p>
      <?php if ($cancellation['mode'] === 'refund'): ?>
        <p>بازپرداخت <?= number_format($cancellation['amount'] / 10) ?> تومان · <?= match ($cancellation['state']) {
            'credited' => 'واریز شد', 'pending' => 'در انتظار تأیید کیف پول', default => 'بدون مانده'
        } ?></p>
      <?php else: ?><p>بدون بازپرداخت</p><?php endif; ?>
      <?php if ($cancellation['manual']): ?>
        <form method="post" action="<?= $actionPath ?>finish-removal" class="service-actions">
          <?= Csrf::field() ?>
          <label><input type="checkbox" name="removed" value="1" required> سرور را در مقصد حذف کردم.</label>
          <button class="panel-button">ثبت حذف دستی</button>
        </form>
      <?php endif; ?>
    </section>
  <?php endif; ?>
  <header class="service-page-heading">
    <a class="service-text-link" href="<?= $escape($listPath) ?>">→ فهرست سرویس‌ها</a>
    <div class="service-title-line">
      <h1><bdi><?= $escape($service['server_name']) ?></bdi></h1>
      <span class="panel-tag panel-tag--<?= $tone ?>"><?= $label ?></span>
    </div>
    <p>سرویس #<?= (int)$service['id'] ?> · <?= $escape($service['product_name']) ?> · <bdi><?= $escape($module) ?></bdi></p>
  </header>

  <?php require dirname(__DIR__) . '/layout/resize-history.php'; ?>
  <?php if ($op = json_decode($service['pending_operation'] ?? '', true)): ?>
    <?php
    $operationLabel = match ($op['action']) {
        'onTerminate' => isset($op['patch']['cancellation']) ? 'لغو و حذف سرویس' : 'حذف سرویس',
        'onSuspend' => 'تعلیق سرویس',
        'onUnsuspend' => 'رفع تعلیق سرویس',
        'resize' => 'تغییر منابع',
        default => $actionLabels[$op['action']] ?? 'تغییر سرویس',
    };
    $reviewAt = $op['started'] + ServiceOperation::REVIEW_WAIT_SECONDS;
    $requestedSpecs = json_decode($op['patch']['specs'] ?? '', true) ?: [];
    ?>
    <section class="service-surface service-section service-reconcile" aria-labelledby="reconcile-title">
      <header class="service-title-line">
        <h2 id="reconcile-title">بررسی نتیجهٔ عملیات</h2>
        <span class="panel-tag panel-tag--warning">در انتظار تأیید</span>
      </header>
      <p class="service-meta">وضعیت سرویس را در پنل مقصد بررسی کنید. تا ثبت نتیجه، عملیات جدید متوقف است.</p>
      <dl class="service-facts">
        <div><dt>عملیات</dt><dd><?= $escape($operationLabel) ?></dd></div>
        <div><dt>زمان شروع</dt><dd><bdi><?= PersianDate::display((int)$op['started'], 'H:i:s') ?></bdi></dd></div>
        <?php foreach (AdminServiceSettings::RESOURCE_FIELDS as $key => [$name]): ?>
          <?php if (isset($requestedSpecs[$key])): ?>
            <div><dt><?= $escape($name) ?> درخواستی</dt><dd><?= $escape($requestedSpecs[$key]) ?></dd></div>
          <?php endif; ?>
        <?php endforeach; ?>
      </dl>
      <?php if (time() < $reviewAt): ?>
        <p>ثبت نتیجه از <bdi><?= PersianDate::display($reviewAt, 'H:i:s') ?></bdi> در دسترس است. بعد از آن صفحه را به‌روز کنید.</p>
      <?php else: ?>
        <form class="service-form-grid service-reconcile-form" method="post" action="<?= $actionPath ?>reconcile">
          <?= Csrf::field() ?>
          <input type="hidden" name="key" value="<?= $escape($op['key']) ?>">
          <fieldset class="service-wide">
            <legend>نتیجه در پنل مقصد</legend>
            <div class="service-form-grid">
              <label class="service-check"><input type="radio" name="resolution" value="applied" required> عملیات کامل انجام شده است</label>
              <label class="service-check"><input type="radio" name="resolution" value="unchanged" required> عملیات پایان یافته و تغییری انجام نشده است</label>
            </div>
          </fieldset>
          <label class="service-check service-wide"><input type="checkbox" name="verified" value="1" required> نتیجه را در پنل مقصد بررسی کردم.</label>
          <div class="service-wide"><button class="panel-button" type="submit">ثبت نتیجه</button></div>
        </form>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <dl class="service-overview service-surface">
    <div><dt>مشتری</dt><dd><a class="service-text-link" href="<?= $escape($listPath . '?customer=' . (int)$service['user_id']) ?>"><bdi><?= $escape($owner) ?></bdi></a></dd></div>
    <div><dt>میزبان</dt><dd><bdi><?= $escape($service['hostname'] ?: '—') ?></bdi></dd></div>
    <div><dt>آدرس IP</dt><dd><bdi><?= $escape($service['ip_address'] ?: '—') ?></bdi></dd></div>
    <div><dt>سررسید</dt><dd><bdi><?= $service['is_recurring'] ? PersianDate::display($service['next_due_date']) : 'بدون تمدید' ?></bdi></dd></div>
  </dl>

  <nav class="service-tabs service-section-links" aria-label="بخش‌های تنظیمات سرویس">
    <a href="#service-profile">مشخصات</a>
    <a href="#service-resources">منابع</a>
    <a href="#service-billing">تمدید</a>
    <a href="#service-operations">عملیات</a>
    <a href="#service-note">یادداشت</a>
    <a href="#service-history">سابقه</a>
  </nav>

  <?php
  $resourceFields = AdminServiceSettings::RESOURCE_FIELDS;
  foreach ($moduleClass::resourceLabels() as $key => $moduleLabel) {
      if (isset($resourceFields[$key])) {
          $resourceFields[$key][0] = $moduleLabel;
      }
  }
  ?>

  <div class="service-detail-grid">
    <section class="service-surface service-section" id="service-profile">
      <h2>مشخصات و اتصال</h2>
      <?php if ($editable): ?>
        <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
          <?= $settingsFields('profile') ?>
          <label class="service-wide">نام نمایشی سرویس
            <input class="panel-field" name="server_name" value="<?= $escape($service['server_name']) ?>" required maxlength="150" dir="auto">
          </label>
          <div class="service-wide"><button class="panel-button" type="submit">ذخیرهٔ نام</button></div>
        </form>
      <?php endif; ?>
      <?php if ($isManual && $service['target_name']): ?>
        <dl class="service-facts">
          <div><dt>سرور دستی</dt><dd><?= $escape($service['target_name']) ?></dd></div>
        </dl>
      <?php endif; ?>
      <?php if ($isManual && $editable): ?>
        <details class="service-disclosure">
          <summary>ویرایش اطلاعات اتصال مشتری</summary>
          <p class="service-meta">اطلاعاتی را وارد کنید که از قبل روی سرور تنظیم شده‌اند. برای نگه داشتن رمز فعلی، فیلد رمز را خالی بگذارید.</p>
          <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
            <?= $settingsFields('connection') ?>
            <label>نام میزبان<input class="panel-field" name="hostname" value="<?= $escape($service['hostname']) ?>" maxlength="150" dir="ltr"></label>
            <label>آدرس IP<input class="panel-field" name="ip_address" value="<?= $escape($service['ip_address']) ?>" maxlength="45" dir="ltr"></label>
            <label>نام کاربری اتصال<input class="panel-field" name="access_user" value="<?= $escape($access['root_user'] ?? '') ?>" maxlength="100" dir="ltr"></label>
            <label>جایگزینی رمز اتصال<input class="panel-field" name="access_password" type="password" maxlength="255" dir="ltr" autocomplete="new-password"></label>
            <div class="service-wide"><button class="panel-button" type="submit">ذخیرهٔ اطلاعات اتصال</button></div>
          </form>
        </details>
      <?php elseif (!$isManual): ?>
        <dl class="service-facts">
          <div><dt>پنل مقصد</dt><dd><?= $escape($service['target_name'] ?? 'ثبت نشده') ?></dd></div>
          <div><dt>شناسه در پنل</dt><dd><bdi><?= $escape($service['server_identifier'] ?: '—') ?></bdi></dd></div>
        </dl>
        <?php if ($target): ?>
          <a class="service-secondary" href="<?= $escape($target) ?>" target="_blank" rel="noopener noreferrer">باز کردن پنل مقصد ↗</a>
        <?php elseif ($moduleServers): ?>
          <details class="service-disclosure">
            <summary>اتصال به پنل مقصد</summary>
            <form method="post" action="<?= $actionPath ?>bind" class="service-form-grid">
              <?= Csrf::field() ?>
              <label class="service-wide">کنترل‌پنل
                <select class="panel-field" name="module_server_id" required>
                  <option value="">انتخاب پنل</option>
                  <?php foreach ($moduleServers as $row): ?>
                    <option value="<?= (int)$row['id'] ?>"><?= $escape($row['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label class="service-check service-wide"><input type="checkbox" name="verified_binding" value="1" required> شناسهٔ این سرویس را در پنل مقصد تأیید کردم.</label>
              <div class="service-wide"><button class="panel-button" type="submit">ثبت پنل</button></div>
            </form>
          </details>
        <?php elseif ($editable): ?>
          <p class="service-meta">برای اتصال، این سرویس باید شناسهٔ مقصد و یک پنل سازگار در بخش پیکربندی داشته باشد.</p>
        <?php endif; ?>
      <?php else: ?>
        <p class="service-meta">این سرویس در وضعیت فقط خواندنی قرار دارد.</p>
      <?php endif; ?>
    </section>

    <section class="service-surface service-section" id="service-resources">
      <h2>منابع ثبت‌شده</h2>
      <dl class="service-facts">
        <?php foreach ($resourceFields as $key => [$title]): ?>
          <div><dt><?= $title ?></dt><dd><bdi><?= $escape($specs[$key] ?? '—') ?></bdi></dd></div>
        <?php endforeach; ?>
        <div><dt>مدل پردازنده</dt><dd><bdi><?= $escape($specs['cpu_model'] ?? '—') ?></bdi></dd></div>
        <div><dt>محافظت Anti-DDoS</dt><dd><?= \VnServer\Core\ModuleRegistry::antiDdosLabel($specs) ?></dd></div>
        <?php if ($portSpeed = \VnServer\Core\ModuleRegistry::PORT_SPEEDS[$specs['port_speed_mbps'] ?? 0] ?? null): ?>
          <div><dt>سرعت پورت شبکه</dt><dd><bdi><?= $portSpeed ?></bdi></dd></div>
        <?php endif; ?>
        <div><dt>نوع رم</dt><dd><bdi><?= $escape($specs['ram_type'] ?? '—') ?></bdi></dd></div>
        <div><dt>نوع دیسک</dt><dd><bdi><?= $escape(strtoupper($specs['disk_type'] ?? '—')) ?></bdi></dd></div>
      </dl>
      <?php if ($canResize): ?>
        <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
          <?= $settingsFields('resize_access') ?>
          <label class="service-check service-wide">
            <input type="checkbox" name="block_customer_resize" value="1" <?= $service['block_customer_resize'] ? 'checked' : '' ?>>
            تغییر منابع توسط مشتری برای این سرویس غیرفعال شود
          </label>
          <button type="submit" class="panel-button">ذخیرهٔ دسترسی</button>
        </form>
      <?php endif; ?>
      <?php if ($isManual && $editable): ?>
        <details class="service-disclosure">
          <summary>ویرایش منابع ثبت‌شده</summary>
          <p class="service-meta">پس از اعمال تغییر روی سرور، مقادیر تازه را اینجا ثبت کنید. منابع ممکن است روی مبلغ تمدید اثر بگذارند.</p>
          <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
            <?= $settingsFields('resources') ?>
            <?php foreach (AdminServiceSettings::RESOURCE_FIELDS as $key => [$title, $min, $max]): ?>
              <label><?= $title ?><input class="panel-field" name="<?= $key ?>" type="number" dir="ltr" min="<?= $min ?>" max="<?= $max ?>" value="<?= $escape($specs[$key] ?? '') ?>" required></label>
            <?php endforeach; ?>
            <div class="service-wide"><button class="panel-button" type="submit">بررسی مبلغ و تغییرات</button></div>
          </form>
        </details>
      <?php elseif ($canResize): ?>
        <details class="service-disclosure">
          <summary>تغییر منابع در <?= $escape($module) ?></summary>
          <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
            <?= $settingsFields('resources') ?>
            <p class="service-meta service-wide">فقط مقدارهایی را وارد کنید که می‌خواهید تغییر کنند. مقدار فعلی را پنل مقصد بررسی می‌کند. منابع تأییدشده ممکن است روی مبلغ تمدید اثر بگذارند.</p>
            <?php foreach (AdminServiceSettings::MANAGED_RESOURCE_KEYS as $key): ?>
              <?php [$title, $min, $max] = $resourceFields[$key]; ?>
              <label><?= $title ?><input class="panel-field" name="<?= $key ?>" type="number" dir="ltr"
                min="<?= $min ?>" max="<?= $max ?>" step="1" placeholder="<?= $escape($specs[$key] ?? '') ?>"></label>
            <?php endforeach; ?>
            <label class="service-check service-wide">
              <input type="checkbox" name="confirm_resize" value="1" required>
              <?= $escape($moduleClass::resizeConfirmation()) ?>
            </label>
            <div class="service-wide"><button class="panel-button" type="submit">بررسی مبلغ و تغییرات</button></div>
          </form>
        </details>
      <?php elseif ($canEditDisplayResources): ?>
        <details class="service-disclosure"<?= $displaySpecs ? ' open' : '' ?>>
          <summary>ویرایش مشخصات نمایشی مشتری</summary>
          <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
            <?= $settingsFields('display_resources') ?>
            <p class="service-meta service-wide">این مقادیر فقط در صفحهٔ سرویس مشتری نمایش داده می‌شوند. تغییر سخت‌افزار را در پنل مقصد انجام دهید. برای نمایش مشخصات ثبت‌شده، فیلد مربوط را خالی بگذارید.</p>
            <?php foreach (AdminServiceSettings::MANAGED_RESOURCE_KEYS as $key): ?>
              <?php [$title, $min, $max] = $resourceFields[$key]; ?>
              <label><?= $title ?><input class="panel-field" name="<?= $key ?>" type="number" dir="ltr"
                min="<?= $min ?>" max="<?= $max ?>" step="1" value="<?= $escape($displaySpecs[$key] ?? '') ?>"
                placeholder="<?= $escape($specs[$key] ?? '') ?>"></label>
            <?php endforeach; ?>
            <div class="service-wide"><button class="panel-button" type="submit">ذخیرهٔ مشخصات نمایشی</button></div>
          </form>
        </details>
      <?php elseif (!$isManual): ?>
        <p class="service-meta">ویرایش منابع زمانی در دسترس است که سرویس فعال و به یک پنل پشتیبانی‌شده متصل باشد.</p>
      <?php endif; ?>
    </section>

    <section class="service-surface service-section" id="service-billing">
      <h2>تمدید سرویس</h2>
      <?php if (!$service['is_recurring']): ?>
        <p class="service-meta">این سرویس خرید یک‌باره است و تمدید دوره‌ای ندارد.</p>
      <?php else: ?>
        <p class="service-meta">آخرین نرخ ماهانهٔ ثبت‌شده <bdi class="vn-amount"><?= number_format((int)$service['current_monthly_rate_irr'] / 10, (int)$service['current_monthly_rate_irr'] % 10 ? 1 : 0) ?></bdi> تومان</p>
        <?php if ($editable): ?>
          <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
            <?= $settingsFields('billing') ?>
            <label>سررسید بعدی (شمسی)<input class="panel-field" name="next_due_date_persian" type="text" dir="ltr" maxlength="10" placeholder="۱۴۰۵/۱۲/۲۹" value="<?= PersianDate::display($service['next_due_date']) ?>" required></label>
            <label>دورهٔ تمدید<select class="panel-field" name="billing_cycle" required>
              <?php if (!isset($cycles[$service['billing_cycle']])): ?><option value="">انتخاب دوره</option><?php endif; ?>
              <?php foreach ($cycles as $key => $cycle): ?>
                <option value="<?= $key ?>"<?= $key === $service['billing_cycle'] ? ' selected' : '' ?>><?= $escape($cycle['label']) ?></option>
              <?php endforeach; ?>
            </select></label>
            <label class="service-wide">مبلغ ثابت هر دوره (تومان)
              <input class="panel-field" name="renewal_override_toman" type="number" dir="ltr" min="0" max="<?= AdminServiceSettings::MAX_RENEWAL_TOMAN ?>" step="1"
                placeholder="نرخ عادی پلن" value="<?= $service['renewal_override_irr'] === null ? '' : intdiv((int)$service['renewal_override_irr'], 10) ?>"
                aria-describedby="service-renewal-help">
            </label>
            <p class="service-meta service-wide" id="service-renewal-help">فیلد خالی یعنی نرخ عادی پلن. صفر یعنی تمدید رایگان. مبلغ ثابت برای کل دوره است و روی فاکتورهای صادرشده اعمال نمی‌شود.</p>
            <div class="service-wide"><button class="panel-button" type="submit">ذخیرهٔ تمدید</button></div>
          </form>
        <?php else: ?>
          <p class="service-meta">دورهٔ تمدید <?= $escape($cycles[$service['billing_cycle']]['label'] ?? $service['billing_cycle']) ?></p>
          <?php if ($service['renewal_override_irr'] !== null): ?>
            <p class="service-meta">مبلغ ثابت هر دوره <?= number_format(intdiv((int)$service['renewal_override_irr'], 10)) ?> تومان</p>
          <?php endif; ?>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <section class="service-surface service-section" id="service-operations">
      <h2>عملیات سرویس</h2>
      <?php if (!$isManual && $moduleClass === BaseServiceModule::class): ?>
        <p role="status">ماژول این سرویس نصب نیست. برای اجرای فرمان‌ها، ماژول اصلی را بازیابی کنید.</p>
      <?php endif; ?>
      <?php if ($moduleActions): ?>
        <div class="service-actions" aria-label="فرمان‌های ماژول">
          <?php foreach ($moduleActions as $action => $text): ?>
            <form method="post" action="<?= $escape($actionPath . $action) ?>"
              <?= $action === 'start' ? '' : 'onsubmit="return confirm(\'این فرمان ممکن است اتصال کاربران را قطع کند. ادامه می‌دهید؟\')"' ?>>
              <?= Csrf::field() ?>
              <button type="submit" class="service-secondary"><?= $escape($text) ?></button>
            </form>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?php if ($editable && ($isManual || $moduleClass !== BaseServiceModule::class)): ?>
        <?php if (!$isManual && $service['is_recurring']): ?>
          <details class="service-disclosure"<?= $service['skip_auto_suspend'] || $service['skip_auto_terminate'] ? ' open' : '' ?>>
            <summary>قواعد عدم پرداخت</summary>
            <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
              <?= $settingsFields('automation') ?>
              <label class="service-check service-wide"><input type="checkbox" name="skip_auto_suspend" value="1"<?= $service['skip_auto_suspend'] ? ' checked' : '' ?>> تعلیق خودکار به علت عدم پرداخت متوقف شود</label>
              <label class="service-check service-wide"><input type="checkbox" name="skip_auto_terminate" value="1"<?= $service['skip_auto_terminate'] ? ' checked' : '' ?>> حذف خودکار به علت عدم پرداخت متوقف شود</label>
              <p class="service-meta service-wide">صدور فاکتور تمدید و عملیات دستی همچنان در دسترس‌اند. با فعال کردن دوبارهٔ حذف خودکار، سرویس معلق از زمان ارسال مجدد پیامک مهلت می‌گیرد.</p>
              <div class="service-wide"><button class="panel-button" type="submit">ذخیرهٔ قواعد</button></div>
            </form>
          </details>
        <?php endif; ?>
        <details class="service-disclosure">
          <summary><?= $lifecycleLabel ?></summary>
          <form method="post" action="<?= $actionPath . $lifecycleAction ?>" class="service-form-grid">
            <?= Csrf::field() ?>
            <?php if ($isManual): ?>
              <label class="service-check service-wide"><input type="checkbox" name="external_confirmed" value="1" required> تغییر وضعیت را روی سرور دستی انجام دادم.</label>
            <?php endif; ?>
            <div class="service-wide"><button class="panel-button" type="submit">تأیید <?= $lifecycleLabel ?></button></div>
          </form>
        </details>
      <?php endif; ?>
      <?php if ($service['status'] !== 'terminated' && empty($service['pending_operation'])): ?>
        <details class="service-disclosure service-danger">
          <summary>لغو سرویس</summary>
          <form method="post" action="<?= $actionPath ?>cancel" class="service-form-grid">
            <?= Csrf::field() ?>
            <input type="hidden" name="amount" value="<?= $refund ?>">
            <label class="service-check service-wide"><input type="radio" name="mode" value="cancel" required> لغو بدون بازپرداخت</label>
            <label class="service-check service-wide"><input type="radio" name="mode" value="refund" required> لغو با بازپرداخت روزشمار به کیف پول (<?= number_format($refund / 10) ?> تومان)</label>
            <label class="service-check service-wide"><input type="checkbox" name="confirmed" value="1" required> حذف دائمی سرویس و اطلاعات آن را تأیید می‌کنم.</label>
            <?php if ($isManual || !$service['server_identifier']): ?>
              <label class="service-check service-wide"><input type="checkbox" name="external_confirmed" value="1" required> نبود سرور و پایان عملیات ساخت را در پنل مقصد بررسی کردم.</label>
            <?php endif; ?>
            <div class="service-wide"><button class="service-secondary" type="submit">لغو قطعی سرویس</button></div>
          </form>
        </details>
      <?php else: ?>
        <p class="service-meta">برای وضعیت فعلی سرویس عملیاتی در دسترس نیست.</p>
      <?php endif; ?>
    </section>
  </div>

  <section class="service-surface service-section" id="service-note">
    <h2>یادداشت داخلی</h2>
    <form method="post" action="<?= $settingsPath ?>" class="service-form-grid">
      <?= $settingsFields('note') ?>
      <label class="service-wide">یادداشت مدیران
        <textarea class="panel-field" name="staff_note" rows="3" maxlength="2000" dir="auto" aria-describedby="service-note-help"><?= $escape($service['staff_note']) ?></textarea>
      </label>
      <p class="service-meta service-wide" id="service-note-help">فقط مدیران کل این یادداشت را می‌بینند. رمز یا کلید دسترسی را اینجا وارد نکنید.</p>
      <div class="service-wide"><button class="panel-button" type="submit">ذخیرهٔ یادداشت</button></div>
    </form>
  </section>

  <section class="service-surface service-section" id="service-history">
    <h2>آخرین عملیات</h2>
    <?php if (!$logs): ?>
      <p class="service-meta">عملیاتی برای این سرویس ثبت نشده است.</p>
    <?php else: ?>
      <ul class="service-log">
        <?php foreach ($logs as $log): ?>
          <li>
            <strong><bdi><?= $escape($actionLabels[$log['action']] ?? $log['action']) ?></bdi></strong>
            <span class="panel-tag panel-tag--<?= $log['status'] === 'success' ? 'success' : 'warning' ?>"><?= $log['status'] === 'success' ? 'موفق' : 'ناموفق' ?></span>
            <bdi class="service-meta"><?= PersianDate::display($log['created_at'], 'H:i:s') ?></bdi>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
