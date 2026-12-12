<?php
$configurator = true;
$configFamily = 'vps';
$configImage = 'ryzen';
$configTitle = 'پیکربندی سرور مجازی';
$configIntro = 'منابع پیکربندی‌های آماده را مقایسه کنید و گزینه مناسب سایت، برنامه یا محیط توسعه خود را برای سفارش انتخاب کنید.';
$configTarget = 'config-plans';
$configBack = '/vps';
$pageTitle = $configTitle . ' | ونوکس سرور';
require dirname(__DIR__) . '/layout/header.php';
require __DIR__ . '/config-hero.php';
?>

<!-- Preset VPS Plans -->
<?php
$catalogId = 'config-plans';
$catalogTitle = 'پلن‌های فعال سرور مجازی';
require __DIR__ . '/partials/live-catalog.php';
?>


<!-- Datacenter Locations Info -->
<section id="hetzner" class="max-w-7xl mx-auto px-4 sm:px-6 mb-20 w-full">
  <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-[var(--border-subtle)]">
      <h2 class="text-base sm:text-lg font-black text-[var(--text-primary)]">موقعیت‌های جغرافیایی دیتاسنترها</h2>
      <span class="text-xs font-mono font-bold text-emerald-600 bg-emerald-500/10 px-2.5 py-0.5 rounded-full">شبکه فعال</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center font-bold shrink-0">
          IR
        </div>
        <div>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">دیتاسنتر تهران (برج میلاد / زیرساخت)</h3>
          <p class="text-[11px] text-[var(--text-secondary)] mt-1">پینگ ۲ تا ۶ میلی‌ثانیه برای کاربران سراسر ایران، پهنای باند نامحدود، اتصال مستقیم به سوئیچ‌های IXP کشور.</p>
        </div>
      </div>

      <div class="p-4 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] flex items-start gap-3">
        <div class="w-10 h-10 rounded-xl bg-sky-500/10 text-sky-600 flex items-center justify-center font-bold shrink-0">
          DE
        </div>
        <div>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">دیتاسنتر آلمان (هتزنر فالکنشتاین)</h3>
          <p class="text-[11px] text-[var(--text-secondary)] mt-1">پورت متقارن ۱۰ گیگابیت، شبکه ضد تحریم، آی‌پی‌های تمیز و بدون بلاک بین‌المللی با آپ‌تایم ۹۹.۹۹٪ تضمین‌شده.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>
