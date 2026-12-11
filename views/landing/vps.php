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
<section id="config-plans" class="max-w-7xl mx-auto px-4 sm:px-6 mb-20 w-full">
  <div class="text-center mb-10">
    <h2 class="text-2xl sm:text-3xl font-black text-[var(--text-primary)] mb-2">پلن‌های پیشنهادی سرور ابری KVM</h2>
    <p class="text-xs sm:text-sm text-[var(--text-muted)]">پلن متناسب با نیاز خود را انتخاب کرده یا از طریق اسلایدر پایین صفحه منابع دلخواه را بچینید.</p>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    
    <!-- Plan 1: Starter -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-[var(--border-hover)] transition-all shadow-sm">
      <div class="space-y-4">
        <div class="flex justify-between items-center">
          <span class="text-[11px] font-bold text-emerald-600 bg-emerald-500/10 border border-emerald-500/20 px-2.5 py-0.5 rounded-full">اقتصادی</span>
          <span class="text-[11px] font-mono text-[var(--text-muted)]">ایران / آلمان</span>
        </div>
        <div>
          <h3 class="text-base font-bold text-[var(--text-primary)]">سرور ابری اقتصادی (Starter)</h3>
          <p class="text-xs text-[var(--text-muted)] mt-1">مناسب برای وب‌سایت‌های شخصی، بات‌ها و اسکریپت‌ها</p>
        </div>

        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۱ هسته</strong> پردازنده اختصاصی</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۲ گیگابایت</strong> رم DDR5</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۲۵ گیگابایت</strong> NVMe Gen4</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۱ عدد</strong> آدرس IPv4 اختصاصی</span>
          </div>
        </div>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] space-y-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۱۴۹,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=1&cpu=1&ram_gb=2&disk_gb=25&ips=1" class="w-full py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold shadow-sm hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
          <span>خرید آنی سرور استارتر</span>
        </a>
      </div>
    </div>

    <!-- Plan 2: Professional (Featured) -->
    <div class="p-6 rounded-3xl border-2 border-[var(--accent-vivid)] bg-[var(--bg-card)] flex flex-col justify-between shadow-lg relative">
      <div class="absolute -top-3 right-6 px-3 py-0.5 rounded-full bg-[var(--accent-vivid)] text-white text-[10px] font-bold">
        پیشنهاد فنی ونوکس
      </div>
      <div class="space-y-4">
        <div class="flex justify-between items-center">
          <span class="text-[11px] font-bold text-sky-600 bg-sky-500/10 border border-sky-500/20 px-2.5 py-0.5 rounded-full">حرفه‌ای</span>
          <span class="text-[11px] font-mono text-[var(--text-muted)]">ایران / آلمان</span>
        </div>
        <div>
          <h3 class="text-base font-bold text-[var(--text-primary)]">سرور ابری بیزینس (Business)</h3>
          <p class="text-xs text-[var(--text-muted)] mt-1">ایده‌آل برای فروشگاه‌های ووکامرس، لاراولی و اپلیکیشن‌ها</p>
        </div>

        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۴ هسته</strong> پردازنده AMD EPYC 3.4GHz</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۸ گیگابایت</strong> رم DDR4 با فرکانس بالا</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۸۰ گیگابایت</strong> NVMe Gen4 Enterprise</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۱ عدد</strong> IPv4 اختصاصی + کنسول VNC</span>
          </div>
        </div>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] space-y-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۳۸۰,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=1&cpu=4&ram_gb=8&disk_gb=80&ips=1" class="w-full py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold shadow-md hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
          <span>خرید آنی سرور بیزینس</span>
        </a>
      </div>
    </div>

    <!-- Plan 3: Enterprise -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-[var(--border-hover)] transition-all shadow-sm">
      <div class="space-y-4">
        <div class="flex justify-between items-center">
          <span class="text-[11px] font-bold text-purple-600 bg-purple-500/10 border border-purple-500/20 px-2.5 py-0.5 rounded-full">سازمانی</span>
          <span class="text-[11px] font-mono text-[var(--text-muted)]">ایران / آلمان</span>
        </div>
        <div>
          <h3 class="text-base font-bold text-[var(--text-primary)]">سرور ابری سازمانی (Enterprise)</h3>
          <p class="text-xs text-[var(--text-muted)] mt-1">برای دیتابیس‌های حجیم، کلاسترها و پردازش‌های سنگین</p>
        </div>

        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] space-y-2 text-xs text-[var(--text-secondary)]">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۸ هسته</strong> پردازنده AMD EPYC</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۱۶ گیگابایت</strong> رم DDR4 ECC</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۱۶۰ گیگابایت</strong> دیسک NVMe Enterprise</span>
          </div>
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[var(--accent-vivid)] shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span><strong>۲ عدد</strong> IPv4 اختصاصی + ترافیک نامحدود</span>
          </div>
        </div>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] space-y-3">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-base font-black font-mono text-[var(--text-primary)]">۷۵۰,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=1&cpu=8&ram_gb=16&disk_gb=160&ips=2" class="w-full py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold shadow-sm hover:opacity-90 transition-opacity flex items-center justify-center gap-2">
          <span>خرید آنی سرور سازمانی</span>
        </a>
      </div>
    </div>

  </div>
</section>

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
