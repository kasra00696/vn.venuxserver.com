<?php
$configurator = true;
$configFamily = 'games';
$configImage = 'minecraft';
$configTitle = 'پیکربندی سرور ماینکرفت';
$configIntro = 'با در نظر گرفتن تعداد بازیکنان و افزونه‌ها، رم و فضای مناسب دنیای ماینکرفت خود را انتخاب کنید.';
$configTarget = 'config-plans';
$configBack = '/minecraft';
$pageTitle = $configTitle . ' | ونوکس سرور';
require dirname(__DIR__) . '/layout/header.php';
require __DIR__ . '/config-hero.php';
?>

<!-- Minecraft Supported Engines -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 mb-16 w-full">
  <div class="p-5 sm:p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm text-center space-y-4">
    <p class="text-xs font-bold text-[var(--text-muted)]">پشتیبانی کامل و نصب خودکار ۱-کلیکی از تمام نسخه‌ها و شبیه‌سازها</p>
    <div class="flex justify-center items-center gap-1.5 sm:gap-3 flex-wrap">
      <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] sm:text-xs font-bold text-[var(--text-primary)]">Purpur / Paper (بهینه‌ترین)</span>
      <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] sm:text-xs font-bold text-[var(--text-primary)]">Spigot / Bukkit</span>
      <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] sm:text-xs font-bold text-[var(--text-primary)]">Fabric & Quilt (مادپک‌های مدرن)</span>
      <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] sm:text-xs font-bold text-[var(--text-primary)]">Forge / NeoForge (مادهای سنگین)</span>
      <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] sm:text-xs font-bold text-[var(--text-primary)]">BungeeCord & Velocity (شبکه‌های سرور)</span>
      <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[11px] sm:text-xs font-bold text-[var(--text-primary)]">GeyserMC (اتصال همزمان گوشی و PC)</span>
    </div>
  </div>
</section>

<!-- Minecraft Tier Packages -->
<section id="config-plans" class="max-w-7xl mx-auto px-4 sm:px-6 mb-20 w-full">
  <div class="text-center mb-8 sm:mb-10">
    <h2 class="text-xl sm:text-3xl font-black text-[var(--text-primary)] mb-2">پلن‌های سرور ماینکرفت با تحویل آنی</h2>
    <p class="text-xs sm:text-sm text-[var(--text-muted)]">پلن مورد نظر را بر اساس تعداد بازیکنان و مادپک خود انتخاب کنید.</p>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
    
    <!-- Tier 1: Wood -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-emerald-500/50 transition-all shadow-sm">
      <div class="space-y-4">
        <div class="flex justify-between items-center">
          <span class="text-[11px] font-bold text-amber-700 bg-amber-500/10 border border-amber-500/20 px-2.5 py-0.5 rounded-full">چوبی (Wood)</span>
          <span class="text-[11px] font-mono text-[var(--text-muted)]">تا ۱۰ بازیکن</span>
        </div>
        <div>
          <h3 class="text-base font-bold text-[var(--text-primary)]">پلن استارتر ماینکرفت</h3>
          <p class="text-xs text-[var(--text-muted)] mt-1">عالی برای سرورهای Survival و بازی دوستانه</p>
        </div>

        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۲ گیگابایت</strong> رم DDR5 پرسرعت</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۲ هسته</strong> فرکانس ۵ گیگاهرتز+</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۲۰ گیگابایت</strong> دیسک NVMe Gen4</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>اسلات بازیکن: <strong>نامحدود</strong></span>
          </div>
        </div>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] space-y-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۱۹۰,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=2&cpu=2&ram_gb=2&disk_gb=20&ips=1" class="w-full py-2.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-emerald-500 hover:text-emerald-600 text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center justify-center gap-2">
          <span>سفارش آنی سرور وود</span>
        </a>
      </div>
    </div>

    <!-- Tier 2: Iron -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-emerald-500/50 transition-all shadow-sm">
      <div class="space-y-4">
        <div class="flex justify-between items-center">
          <span class="text-[11px] font-bold text-slate-700 bg-slate-500/10 border border-slate-500/20 px-2.5 py-0.5 rounded-full">آهنی (Iron)</span>
          <span class="text-[11px] font-mono text-[var(--text-muted)]">تا ۳۰ بازیکن</span>
        </div>
        <div>
          <h3 class="text-base font-bold text-[var(--text-primary)]">پلن سرور استاندارد</h3>
          <p class="text-xs text-[var(--text-muted)] mt-1">مناسب برای سرورهای عمومی اس ام پی و پلاگین‌ها</p>
        </div>

        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۴ گیگابایت</strong> رم DDR5 پرسرعت</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۳ هسته</strong> Ryzen 9 7950X</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۳۵ گیگابایت</strong> NVMe Gen4</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>۲ عدد دیتابیس MySQL + بکاپ خودکار</span>
          </div>
        </div>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] space-y-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۳۲۰,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=2&cpu=3&ram_gb=4&disk_gb=35&ips=1" class="w-full py-2.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-emerald-500 hover:text-emerald-600 text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center justify-center gap-2">
          <span>سفارش آنی سرور آیرون</span>
        </a>
      </div>
    </div>

    <!-- Tier 3: Gold (Featured) -->
    <div class="p-6 rounded-3xl border-2 border-emerald-500 bg-[var(--bg-card)] flex flex-col justify-between shadow-lg relative">
      <div class="absolute -top-3 right-6 px-3 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">
        محبوب‌ترین انتخاب گیمرها
      </div>
      <div class="space-y-4">
        <div class="flex justify-between items-center">
          <span class="text-[11px] font-bold text-amber-600 bg-amber-500/10 border border-amber-500/20 px-2.5 py-0.5 rounded-full">طلایی (Gold)</span>
          <span class="text-[11px] font-mono text-[var(--text-muted)]">تا ۶۰ بازیکن</span>
        </div>
        <div>
          <h3 class="text-base font-bold text-[var(--text-primary)]">سرور ماینکرفت حرفه‌ای پرو</h3>
          <p class="text-xs text-[var(--text-muted)] mt-1">مناسب برای سرورهای فکشن، بدوارز و مادپک‌ها</p>
        </div>

        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۸ گیگابایت</strong> رم DDR5 پرسرعت</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۴ هسته</strong> پردازنده Ryzen 9</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۶۰ گیگابایت</strong> دیسک NVMe Gen4</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>پورتال اختصاصی و آنتی‌دیداس گیمینگ</span>
          </div>
        </div>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] space-y-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۵۸۰,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=2&cpu=4&ram_gb=8&disk_gb=60&ips=1" class="w-full py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-colors flex items-center justify-center gap-2 shadow-md">
          <span>سفارش فوری پلن گلد</span>
        </a>
      </div>
    </div>

    <!-- Tier 4: Diamond (Network / Heavy Modpack) -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-emerald-500/50 transition-all shadow-sm">
      <div class="space-y-4">
        <div class="flex justify-between items-center">
          <span class="text-[11px] font-bold text-cyan-600 bg-cyan-500/10 border border-cyan-500/20 px-2.5 py-0.5 rounded-full">الماس (Diamond)</span>
          <span class="text-[11px] font-mono text-[var(--text-muted)]">۱۰۰+ بازیکن</span>
        </div>
        <div>
          <h3 class="text-base font-bold text-[var(--text-primary)]">سرور نتورک و مادپک سنگین</h3>
          <p class="text-xs text-[var(--text-muted)] mt-1">مناسب برای شبکه‌های BungeeCord و مادپک‌های حجیم</p>
        </div>

        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۱۶ گیگابایت</strong> رم DDR5 پرسرعت</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۶ هسته</strong> اختصاصی Ryzen 9</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۱۰۰ گیگابایت</strong> دیسک NVMe Gen4</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>آی‌پی اختصاصی رایگان + پورت ۲۵۵۶۵</span>
          </div>
        </div>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] space-y-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۹۸۰,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=2&cpu=6&ram_gb=16&disk_gb=100&ips=1" class="w-full py-2.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-emerald-500 hover:text-emerald-600 text-xs font-bold text-[var(--text-primary)] transition-colors flex items-center justify-center gap-2">
          <span>سفارش آنی سرور دایموند</span>
        </a>
      </div>
    </div>

  </div>
</section>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>
