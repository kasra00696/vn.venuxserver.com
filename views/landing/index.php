<?php
$configurator = true;
$configFamily = 'vps';
$configImage = 'cloud';
$configTitle = 'پیکربندی سرور دلخواه';
$configIntro = 'پردازنده، رم، فضای ذخیره‌سازی و دوره پرداخت را انتخاب کنید و برآورد هزینه را ببینید.';
$configTarget = 'pricing-slider';
$configBack = '/';
$pageTitle = $configTitle . ' | ونوکس سرور';
require dirname(__DIR__) . '/layout/header.php';
require __DIR__ . '/config-hero.php';
?>

<!-- ========================================================================= -->
<!-- 2. TWO BIG CATEGORY SHOWCASES (VPS vs Minecraft)                          -->
<!-- ========================================================================= -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 mb-16 w-full">
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    
    <!-- VPS Showcase Card -->
    <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-[var(--border-hover)] transition-all shadow-sm relative overflow-hidden group">
      <div class="space-y-4">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 border border-blue-500/20">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2"></rect><rect x="2" y="14" width="20" height="8" rx="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
          <span>Virtualizor KVM Automation</span>
        </div>

        <h2 class="text-xl sm:text-2xl font-black text-[var(--text-primary)]">
          سرور ابری شخصی‌ساز KVM
        </h2>

        <p class="text-xs sm:text-sm text-[var(--text-secondary)] leading-relaxed">
          سرورهای مجازی ابری با تضمین ۱۰۰٪ منابع اختصاصی، کنسول وب تصویری HTML5 VNC، پورت ۱۰ گیگابیت متقارن، پینگ تک‌رقمی و پشتیبانی از انواع توزیع‌های لینوکس و ویندوز سرور.
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-2.5 pt-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>مجازی‌ساز سخت‌افزاری KVM</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>پورت متقارن 10Gbps</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>کنسول تصویری VNC</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>فایروال سخت‌افزاری 2Tbps</span>
          </div>
        </div>
      </div>

      <div class="pt-6 mt-6 border-t border-[var(--border-subtle)] flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">شروع تعرفه از:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۱۹۹,۰۰۰ تومان</span>
        </div>
        <a href="/vps" class="px-5 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold shadow-sm hover:opacity-90 flex items-center justify-center gap-2 transition-opacity">
          <span>مشاهده پلن‌های سرور ابری</span>
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
        </a>
      </div>
    </div>

    <!-- Minecraft Showcase Card -->
    <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-emerald-500/50 transition-all shadow-sm relative overflow-hidden group">
      <div class="space-y-4">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
          <span>Pterodactyl High-Clock Nodes</span>
        </div>

        <h2 class="text-xl sm:text-2xl font-black text-[var(--text-primary)]">
          گیم‌سرور ماینکرفت با پتروداکتیل
        </h2>

        <p class="text-xs sm:text-sm text-[var(--text-secondary)] leading-relaxed">
          سریع‌ترین بستر برای سرورهای ماینکرفت با فرکانس کاری ۵.۷ گیگاهرتز پردازنده‌های AMD Ryzen 9 7950X، پینگ زیر ۲۰ میلی‌ثانیه، آنتی‌دیداس گیم لایه ۷ و کنترل‌پنل قدرتمند پتروداکتیل.
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-2.5 pt-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>پردازنده تک‌هسته 5.7GHz</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>رم پرسرعت DDR5 ECC</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>آنتی‌دیداس اختصاصی ماینکرفت</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>نصب ۱-کلیک انواع Egg و نسخه</span>
          </div>
        </div>
      </div>

      <div class="pt-6 mt-6 border-t border-[var(--border-subtle)] flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">شروع تعرفه از:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۱۴۹,۰۰۰ تومان</span>
        </div>
        <a href="/minecraft" class="px-5 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm flex items-center justify-center gap-2 transition-colors">
          <span>مشاهده پلن‌های ماینکرفت</span>
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
        </a>
      </div>
    </div>

  </div>
</section>

<section id="pricing-slider" class="max-w-7xl mx-auto px-4 sm:px-6 mb-16 w-full scroll-mt-24">
  <h2 class="text-xl sm:text-2xl font-black text-[var(--text-primary)] mb-5">استعلام قیمت سرور سفارشی</h2>
  <?php require dirname(__DIR__) . '/layout/resource-quote.php'; ?>
</section>

<?php
$catalogId = 'servers';
$catalogTitle = 'پلن‌های فعال';
require __DIR__ . '/partials/live-catalog.php';
require dirname(__DIR__) . '/layout/footer.php';
?>
