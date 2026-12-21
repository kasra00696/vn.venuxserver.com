<?php
$pageTitle = 'تکمیل سفارش و پرداخت نهایی (' . htmlspecialchars($product['name'] ?? 'سرور ابری') . ') | پرتال ونوکس';
$backUrl = $isCustom ? \VnServer\Core\SalesCatalog::customUrl($product['group_slug'], (int)$product['server_id']) : '/client/store';
require_once __DIR__ . '/layout/header.php';

$specs = $priceData['specs'] ?? [
    'cpu'       => 2,
    'ram_gb'    => 4,
    'disk_gb'   => 40,
    'disk_type' => 'nvme',
    'ips'       => 1
];

$userBalanceIrr = $_SESSION['venux_user']['balance_irr'] ?? 0;
$userBalanceToman = (int)floor($userBalanceIrr / 10);
$totalToman = $priceData['total_toman'] ?? 0;
$totalIrr = $priceData['total_irr'] ?? 0;
$isFreeOrder = !empty($priceData['is_free']);

$currentCycle = $priceData['billing_cycle'] ?? 'monthly';
$appliedCoupon = $priceData['coupon_code'] ?? '';
$couponMessage = $priceData['coupon_message'] ?? null;
$couponValid = !empty($priceData['coupon_valid']);

$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
$flashSuccess = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

$billingCycles = \VnServer\Core\PricingEngine::BILLING_CYCLES;
?>

<div class="space-y-6 max-w-5xl mx-auto w-full">

  <!-- Breadcrumb & Header -->
  <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-4 border-b border-[var(--border-subtle)]">
    <div>
      <a href="<?= htmlspecialchars($backUrl) ?>" class="inline-flex items-center gap-1.5 text-xs text-[var(--accent-vivid)] hover:underline mb-1.5">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"></path></svg>
        <span><?= $isCustom ? 'بازگشت به انتخاب منابع' : 'بازگشت به فروشگاه سرویس‌ها' ?></span>
      </a>
      <h1 class="text-lg sm:text-2xl font-black text-[var(--text-primary)]">
        تایید نهایی سفارش و راه‌اندازی سرور
      </h1>
      <p class="text-xs text-[var(--text-secondary)] mt-0.5">
        مشخصات منابع، دوره پرداخت و اعتبار خود را بازبینی نموده و سفارش خود را تکمیل فرمایید.
      </p>
    </div>

    <?php if ($isFreeOrder): ?>
    <div class="flex items-center gap-2">
      <span class="px-3 py-1.5 rounded-2xl text-xs font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center gap-1.5">
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
        <span><?= $appliedCoupon !== '' ? 'رایگان با کد تخفیف' : 'پلن هدیه و رایگان' ?></span>
      </span>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($flashError): ?>
    <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-bold flex items-center gap-2 shadow-sm animate-pulse">
      <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
      <span><?= htmlspecialchars($flashError) ?></span>
    </div>
  <?php endif; ?>

  <?php if ($flashSuccess): ?>
    <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-bold flex items-center gap-2 shadow-sm">
      <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
      <span><?= htmlspecialchars($flashSuccess) ?></span>
    </div>
  <?php endif; ?>

  <form action="/order/process" method="POST" id="checkout-form" class="space-y-6" onsubmit="handleCheckoutSubmit(event)">
    <?= \VnServer\Core\Csrf::field() ?>
    <input type="hidden" name="checkout_key" value="<?= htmlspecialchars($checkoutKey) ?>">
    <input type="hidden" name="product_id" value="<?= (int)($product['id'] ?? 1) ?>">
    <input type="hidden" name="cpu" value="<?= (int)$specs['cpu'] ?>">
    <input type="hidden" name="ram_gb" value="<?= (int)$specs['ram_gb'] ?>">
    <input type="hidden" name="disk_gb" value="<?= (int)$specs['disk_gb'] ?>">
    <input type="hidden" name="ips" value="<?= (int)$specs['ips'] ?>">
    <?php if ($network && $network['field'] !== 'ips'): ?>
      <input type="hidden" name="<?= htmlspecialchars($network['field']) ?>" value="<?= (int)$specs[$network['field']] ?>">
    <?php endif; ?>
    <input type="hidden" name="is_custom" value="<?= $isCustom ? '1' : '0' ?>">
    <input type="hidden" name="billing_cycle" id="input-billing-cycle" value="<?= htmlspecialchars($currentCycle) ?>">
    <input type="hidden" name="coupon_code" id="input-coupon-code" value="<?= htmlspecialchars($appliedCoupon) ?>">

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      
      <!-- Right: Configurations & Identity (Span 7) -->
      <div class="lg:col-span-7 space-y-5">
        
        <!-- Hardware Specs Card -->
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
          <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full bg-[var(--accent-vivid)]"></span>
              <h3 class="text-sm font-bold text-[var(--text-primary)]">
                <?= htmlspecialchars($product['name'] ?? 'سرور ابری شخصی‌ساز KVM') ?>
              </h3>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
              <span class="text-[var(--text-muted)] block mb-1">پردازنده <bdi><?= htmlspecialchars($product['cpu_model'] ?? '') ?></bdi></span>
              <span class="font-bold text-[var(--text-primary)] font-mono text-sm"><?= (int)$specs['cpu'] ?> هسته</span>
            </div>
            <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
              <span class="text-[var(--text-muted)] block mb-1">حافظه رم <bdi><?= htmlspecialchars($product['ram_type'] ?? '') ?></bdi></span>
              <span class="font-bold text-[var(--text-primary)] font-mono text-sm"><?= (int)$specs['ram_gb'] ?> گیگابایت</span>
            </div>
            <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
              <span class="text-[var(--text-muted)] block mb-1">دیسک پرسرعت:</span>
              <span class="font-bold text-[var(--text-primary)] font-mono text-sm"><?= (int)$specs['disk_gb'] ?> GB <?= ['ssd' => 'SSD', 'nvme' => 'NVMe'][$product['disk_type'] ?? ''] ?? '' ?></span>
            </div>
            <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)]">
              <span class="text-[var(--text-muted)] block mb-1"><?= htmlspecialchars($network['label'] ?? ($portCount !== null ? 'تعداد پورت' : 'آدرس اختصاصی IPv4')) ?>:</span>
              <span class="font-bold text-[var(--text-primary)] font-mono text-sm"><?= (int)($network ? $specs[$network['field']] : ($portCount ?? $specs['ips'])) ?> عدد</span>
              <span class="text-[var(--text-muted)] block mt-1">محافظت Anti-DDoS <b><?= \VnServer\Core\ModuleRegistry::antiDdosLabel($product) ?></b></span>
              <?php if ($portSpeed = \VnServer\Core\ModuleRegistry::PORT_SPEEDS[$product['port_speed_mbps'] ?? 0] ?? null): ?>
                <span class="text-[var(--text-muted)] block mt-1">سرعت پورت شبکه <bdi><?= $portSpeed ?></bdi></span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Billing Cycle Selector (In-place) -->
        <?php if ((!$isFreeOrder || $appliedCoupon !== '') && empty($product['is_onetime'])): ?>
          <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3">
            <h3 id="checkout-cycle" class="block text-xs font-bold text-[var(--text-primary)]">دورهٔ پرداخت</h3>
            <div role="group" aria-labelledby="checkout-cycle" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
              <?php foreach ($billingCycles as $cKey => $cInfo): 
                $isSelected = ($currentCycle === $cKey);
              ?>
                <button type="button" 
                        aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
                        onclick="switchBillingCycle('<?= $cKey ?>')" 
                        class="p-3 rounded-2xl border text-center transition-all cursor-pointer flex flex-col items-center justify-center gap-1 <?= $isSelected ? 'border-[var(--accent-vivid)] bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] shadow-sm' : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--accent-vivid)]' ?>">
                  <span class="text-xs font-bold"><?= $cInfo['label'] ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Server Identity & Settings Card -->
        <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
          <div class="flex items-center gap-2 pb-3 border-b border-[var(--border-subtle)]">
            <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
            <h3 class="text-sm font-bold text-[var(--text-primary)]">تنظیمات اولیه و شناسه سرور</h3>
          </div>

          <div class="space-y-3.5 text-xs">
            <div>
              <label for="checkout-server-name" class="block font-bold text-[var(--text-secondary)] mb-1.5">نام دلخواه برای سرور در پنل کاربری:</label>
              <input type="text" name="server_name" id="checkout-server-name" class="w-full py-2.5 px-3.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-vivid)]" value="سرور ابری من" required>
            </div>

            <?php if ($checkout::NEEDS_HOSTNAME): ?>
            <div>
              <label for="checkout-hostname" class="block font-bold text-[var(--text-secondary)] mb-1.5">نام هاست (Hostname):</label>
              <input type="text" name="hostname" id="checkout-hostname" class="w-full py-2.5 px-3.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] font-mono text-left focus:outline-none focus:border-[var(--accent-vivid)]" value="vm-<?= bin2hex(random_bytes(6)) ?>.venuxserver.com" required>
            </div>

            <?php endif; ?>
            <?php if (isset($checkoutView)) require $checkoutView; ?>
          </div>
        </div>


      </div>

      <!-- Order summary -->
      <div class="lg:col-span-5 lg:sticky lg:top-6 space-y-4">
        
        <div class="p-6 rounded-3xl bg-[var(--bg-card)] text-[var(--text-primary)] border border-[var(--border-subtle)] shadow-sm space-y-5 relative overflow-hidden">

          <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
            <span class="text-xs font-bold text-[var(--text-secondary)]">صورتحساب نهایی سفارش</span>
            <span class="px-2.5 py-0.5 vn-badge text-[10px] font-bold bg-blue-500/20 text-[var(--accent-vivid)] border border-blue-400/30">
              <?= htmlspecialchars($priceData['billing_cycle_info']['label'] ?? 'ماهانه') ?>
            </span>
          </div>

          <div class="space-y-2.5 text-xs">
            <div class="flex justify-between text-[var(--text-secondary)]">
              <span>هزینه پایه منابع:</span>
              <span class="vn-amount text-[var(--text-primary)] font-bold"><?= number_format(intdiv($totalIrr + $priceData['cycle_discount_amount_irr'] + $priceData['coupon_discount_irr'], 10)) ?> تومان</span>
            </div>

            <?php if (!empty($priceData['cycle_discount_amount_irr'])): ?>
              <div class="flex justify-between text-[var(--accent-vivid)]">
                <span>تخفیف دوره پرداخت:</span>
                <span class="vn-amount font-bold">- <?= number_format((int)floor($priceData['cycle_discount_amount_irr'] / 10)) ?> تومان</span>
              </div>
            <?php endif; ?>

            <?php if (!empty($priceData['coupon_discount_irr'])): ?>
              <div class="flex justify-between text-[var(--status-live)]">
                <span>تخفیف کوپن (<?= htmlspecialchars($priceData['coupon_code']) ?>):</span>
                <span class="vn-amount font-bold">- <?= number_format((int)floor($priceData['coupon_discount_irr'] / 10)) ?> تومان</span>
              </div>
            <?php endif; ?>

            <div class="pt-3 border-t border-[var(--border-subtle)] flex justify-between items-baseline">
              <span class="text-[var(--text-secondary)] font-bold">مبلغ نهایی فاکتور:</span>
              <?php if ($isFreeOrder): ?>
                <span class="text-2xl font-black vn-amount text-[var(--status-live)]">۰ تومان (رایگان)</span>
              <?php else: ?>
                <span class="text-2xl font-black vn-amount text-[var(--text-primary)]"><?= number_format($totalToman) ?> تومان</span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Coupon Code Input Box -->
          <?php if (!$isFreeOrder || $appliedCoupon !== ''): ?>
            <div class="pt-3 border-t border-[var(--border-subtle)] space-y-2">
              <label for="coupon-field" class="block text-[11px] text-[var(--text-secondary)] font-semibold">کد تخفیف دارید؟</label>
              <div class="flex items-center gap-2">
                <input type="text" id="coupon-field" value="<?= htmlspecialchars($appliedCoupon) ?>" class="w-full py-2 px-3 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-xs font-mono uppercase text-[var(--text-primary)] focus:outline-none focus:border-blue-400" placeholder="مثال: VENUX20">
                <button type="button" onclick="applyCoupon()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition-colors cursor-pointer flex-shrink-0">
                  اعمال
                </button>
              </div>
              <?php if (!empty($couponMessage)): ?>
                <p class="text-[10px] <?= $couponValid ? 'text-[var(--status-live)]' : 'text-rose-600 dark:text-rose-300' ?> font-semibold">
                  <?= htmlspecialchars($couponMessage) ?>
                </p>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <!-- Wallet Balance Status Box -->
          <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)]/90 border border-[var(--border-subtle)] space-y-2 text-xs">
            <div class="flex justify-between">
              <span class="text-[var(--text-secondary)]">موجودی کیف پول شما:</span>
              <span class="font-bold vn-amount text-[var(--text-primary)]"><?= isset($walletBalanceIrr) ? number_format($userBalanceToman) . ' تومان' : 'نامشخص' ?></span>
            </div>

            <?php if ($isFreeOrder): ?>
              <div class="text-[11px] text-[var(--status-live)] font-bold flex items-center gap-1.5 pt-1.5 border-t border-[var(--border-subtle)]">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
                <span><?= $appliedCoupon !== '' ? 'مبلغ سفارش با تخفیف صفر است و نیازی به پرداخت نیست.' : 'پلن هدیه: بدون نیاز به کسر وجه یا پرداخت بانکی.' ?></span>
              </div>
            <?php else: ?>
              <label class="block"><input type="radio" name="payment_method" value="gateway" checked> پرداخت از درگاه بانکی</label>
              <?php if (isset($walletBalanceIrr) && $walletBalanceIrr >= $totalIrr): ?>
                <label class="block"><input type="radio" name="payment_method" value="wallet"> برداشت از کیف پول</label>
              <?php endif; ?>
            <?php endif; ?>
          </div>

          <!-- Submit / Checkout Action Button -->
          <button type="submit" id="btn-submit-order" class="w-full py-3.5 px-4 rounded-2xl <?= $isFreeOrder ? 'bg-emerald-600 hover:bg-emerald-500' : 'bg-[var(--accent-vivid)] hover:opacity-90' ?> text-white text-xs sm:text-sm font-bold shadow-lg flex items-center justify-center gap-2 transition-all cursor-pointer">
            <svg class="w-4 h-4" id="btn-icon" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span id="btn-text">
              <?php if ($isFreeOrder): ?>
                تکمیل نهایی و پردازش تحویل سرور (رایگان)
              <?php else: ?>
                پرداخت
              <?php endif; ?>
            </span>
          </button>

          <p class="text-[10px] text-[var(--text-secondary)] text-center leading-normal">
            <?= $isFreeOrder ? 'پس از ثبت سفارش، وضعیت تحویل در صفحهٔ فاکتورها نمایش داده می‌شود.' : 'پس از تأیید پرداخت، وضعیت تحویل در صفحهٔ فاکتورها نمایش داده می‌شود.' ?>
          </p>
        </div>

      </div>

    </div>
  </form>

</div>

<script>
function switchBillingCycle(cycle) {
  const url = new URL(window.location.href);
  url.search = <?= json_encode(http_build_query($checkoutParams), JSON_HEX_TAG) ?>;
  url.searchParams.set('billing_cycle', cycle);
  window.location.href = url.toString();
}

function applyCoupon() {
  const code = document.getElementById('coupon-field').value.trim();
  const url = new URL(window.location.href);
  if (code) {
    url.searchParams.set('coupon', code);
  } else {
    url.searchParams.delete('coupon');
  }
  window.location.href = url.toString();
}

function handleCheckoutSubmit(e) {
  const btn = document.getElementById('btn-submit-order');
  const btnText = document.getElementById('btn-text');
  btn.disabled = true;
  btn.classList.add('opacity-75', 'cursor-not-allowed');
  btnText.innerText = 'در حال ثبت سفارش...';
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
