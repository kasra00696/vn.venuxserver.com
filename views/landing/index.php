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

<!-- ========================================================================= -->
<!-- 3. INTERACTIVE HARDWARE PRICING ENGINE & SLIDERS                          -->
<!-- ========================================================================= -->
<section id="pricing-slider" class="max-w-7xl mx-auto px-4 sm:px-6 mb-20 w-full scroll-mt-24">
  
  <div class="text-center max-w-2xl mx-auto mb-10">
    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] mb-3">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg>
      <span>Live Resource Engine</span>
    </div>
    <h2 class="text-2xl sm:text-4xl font-black text-[var(--text-primary)] mb-3">
      اسلایدر آزاد و فرمول محاسبه بلادرنگ قیمت
    </h2>
    <p class="text-xs sm:text-sm text-[var(--text-secondary)]">
      منابع مورد نیاز سرور خود را آزادانه انتخاب کنید و هزینه سفارش یا تمدید را بر اساس آخرین نرخ روز استخراج‌شده از دیتابیس به تومان مشاهده فرمایید.
    </p>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    
    <!-- Left: Resource Controls (Span 7) -->
    <div class="lg:col-span-7 space-y-4">
      
      <!-- CPU Slider -->
      <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2 text-xs sm:text-sm font-bold text-[var(--text-primary)]">
            <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"></rect><rect x="9" y="9" width="6" height="6"></rect><line x1="9" y1="1" x2="9" y2="4"></line><line x1="15" y1="1" x2="15" y2="4"></line><line x1="9" y1="20" x2="9" y2="23"></line><line x1="15" y1="20" x2="15" y2="23"></line><line x1="20" y1="9" x2="23" y2="9"></line><line x1="20" y1="14" x2="23" y2="14"></line><line x1="1" y1="9" x2="4" y2="9"></line><line x1="1" y1="14" x2="4" y2="14"></line></svg>
            <span>پردازنده اختصاصی (CPU Cores)</span>
          </div>
          <span id="cpu-badge" class="px-3 py-1 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold text-xs font-mono">۲ هسته</span>
        </div>
        <input type="range" class="range-slider" id="cpu-range" min="1" max="16" step="1" value="2">
        <div class="flex justify-between text-[11px] font-mono text-[var(--text-muted)]">
          <span>۱ هسته</span>
          <span>۴ هسته</span>
          <span>۸ هسته</span>
          <span>۱۶ هسته</span>
        </div>
      </div>

      <!-- RAM Slider -->
      <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2 text-xs sm:text-sm font-bold text-[var(--text-primary)]">
            <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
            <span>حافظه رم (RAM DDR5 ECC)</span>
          </div>
          <span id="ram-badge" class="px-3 py-1 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold text-xs font-mono">۴ گیگابایت</span>
        </div>
        <input type="range" class="range-slider" id="ram-range" min="1" max="32" step="1" value="4">
        <div class="flex justify-between text-[11px] font-mono text-[var(--text-muted)]">
          <span>۱ گیگابایت</span>
          <span>۸ گیگابایت</span>
          <span>۱۶ گیگابایت</span>
          <span>۳۲ گیگابایت</span>
        </div>
      </div>

      <!-- Storage Slider + Disk Type Selector -->
      <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2 text-xs sm:text-sm font-bold text-[var(--text-primary)]">
            <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="22" y1="12" x2="2" y2="12"></line><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path><line x1="6" y1="16" x2="6.01" y2="16"></line><line x1="10" y1="16" x2="10.01" y2="16"></line></svg>
            <span>فضای ذخیره‌سازی پرسرعت</span>
          </div>
          <div class="flex items-center gap-2">
            <select id="disk-type" class="text-xs py-1 px-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] focus:outline-none">
              <option value="nvme">NVMe Gen4</option>
              <option value="ssd">SSD Enterprise</option>
            </select>
            <span id="disk-badge" class="px-3 py-1 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold text-xs font-mono">۴۰ گیگابایت</span>
          </div>
        </div>
        <input type="range" class="range-slider" id="disk-range" min="20" max="400" step="10" value="40">
        <div class="flex justify-between text-[11px] font-mono text-[var(--text-muted)]">
          <span>۲۰ گیگابایت</span>
          <span>۱۰۰ گیگابایت</span>
          <span>۲۵۰ گیگابایت</span>
          <span>۴۰۰ گیگابایت</span>
        </div>
      </div>

      <!-- IP Slider -->
      <div class="p-5 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2 text-xs sm:text-sm font-bold text-[var(--text-primary)]">
            <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
            <span>آدرس آی‌پی اختصاصی (IPv4)</span>
          </div>
          <span id="ip-badge" class="px-3 py-1 rounded-xl bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] font-bold text-xs font-mono">۱ آی‌پی</span>
        </div>
        <input type="range" class="range-slider" id="ip-range" min="1" max="4" step="1" value="1">
        <div class="flex justify-between text-[11px] font-mono text-[var(--text-muted)]">
          <span>۱ عدد</span>
          <span>۲ عدد</span>
          <span>۳ عدد</span>
          <span>۴ عدد</span>
        </div>
      </div>

      <!-- Billing Cycle Selector (با تخفیف‌های ویژه) -->
      <div class="pt-2">
        <label class="block text-xs font-bold text-[var(--text-secondary)] mb-2">دوره صورتحساب با تخفیف دوره‌ای:</label>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <button type="button" class="cycle-tab active p-3 rounded-2xl border border-[var(--accent-vivid)] bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)] text-xs font-bold transition-all text-center" data-cycle="monthly">
            ماهانه (عادی)
          </button>
          <button type="button" class="cycle-tab p-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-[var(--text-secondary)] text-xs font-bold transition-all text-center hover:border-[var(--accent-vivid)]" data-cycle="quarterly">
            ۳ ماهه (۵٪ تخفیف)
          </button>
          <button type="button" class="cycle-tab p-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-[var(--text-secondary)] text-xs font-bold transition-all text-center hover:border-[var(--accent-vivid)]" data-cycle="semi_annually">
            ۶ ماهه (۱۰٪ تخفیف)
          </button>
          <button type="button" class="cycle-tab p-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-card)] text-[var(--text-secondary)] text-xs font-bold transition-all text-center hover:border-[var(--accent-vivid)]" data-cycle="annually">
            سالانه (۱۵٪ تخفیف)
          </button>
        </div>
      </div>

    </div>

    <!-- Right: Sticky Titanium Obsidian Financial Summary Card (Span 5) -->
    <div class="lg:col-span-5 lg:sticky lg:top-24 space-y-4">
      
      <!-- TITANIUM OBSIDIAN FINANCIAL CARD (مطابق قانون انحصاری #0C1527 با ارقام سفید خالص #FFFFFF) -->
      <div class="p-6 rounded-3xl bg-[#0C1527] text-white border border-slate-700/60 shadow-2xl space-y-5 relative overflow-hidden">
        <div class="absolute -top-10 -left-10 w-32 h-32 bg-blue-500/20 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex items-center justify-between pb-4 border-b border-slate-700/60">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="9" y1="9" x2="15" y2="9"></line><line x1="9" y1="13" x2="15" y2="13"></line><line x1="9" y1="17" x2="11" y2="17"></line></svg>
            <h3 class="text-sm font-extrabold text-white">فاکتور لحظه‌ای منابع سرور</h3>
          </div>
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-400/30 font-mono">
            تحویل آنی KVM
          </span>
        </div>

        <!-- Spec Breakdown List -->
        <div class="space-y-2.5 text-xs">
          <div class="flex items-center justify-between text-slate-300">
            <span>پردازنده انتخابی:</span>
            <span class="font-bold font-mono text-white" id="summary-cpu">۲ هسته</span>
          </div>
          <div class="flex items-center justify-between text-slate-300">
            <span>حافظه رم DDR5 ECC:</span>
            <span class="font-bold font-mono text-white" id="summary-ram">۴ گیگابایت</span>
          </div>
          <div class="flex items-center justify-between text-slate-300">
            <span>دیسک ذخیره‌سازی:</span>
            <span class="font-bold font-mono text-white" id="summary-disk">40GB NVME</span>
          </div>
          <div class="flex items-center justify-between text-slate-300">
            <span>آدرس IPv4 اختصاصی:</span>
            <span class="font-bold font-mono text-white" id="summary-ip">۱ عدد</span>
          </div>
          <div class="flex items-center justify-between text-slate-300">
            <span>دوره صورتحساب:</span>
            <span class="font-bold text-white" id="summary-cycle">ماهانه (عادی)</span>
          </div>
        </div>

        <!-- Big Price Display -->
        <div class="pt-4 border-t border-slate-700/60 text-center space-y-1">
          <span class="text-[11px] text-slate-400 block">مبلغ نهایی قابل پرداخت:</span>
          <div class="text-3xl sm:text-4xl font-black font-mono text-white tracking-tight" id="live-price-toman">
            در حال محاسبه...
          </div>
          <span class="text-[10px] text-slate-400 font-mono block" id="live-price-sub">
            محاسبه زنده بر اساس فرمول سخت‌افزار
          </span>
        </div>

        <!-- Instant Checkout CTA -->
        <button type="button" id="btn-proceed-order" class="w-full py-3.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs sm:text-sm font-bold shadow-lg hover:opacity-90 flex items-center justify-center gap-2 transition-opacity cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-2z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
          <span>تکمیل سفارش و تحویل آنی سرور</span>
        </button>

        <p class="text-[10px] text-slate-400 text-center leading-normal">
          ترافیک نامحدود، آنتی‌دیداس ۲ ترابیت بر ثانیه و کنسول تصویری وب VNC به رایگان فعال است.
        </p>
      </div>

    </div>

  </div>

</section>

<!-- ========================================================================= -->
<!-- 4. PRODUCT CATALOG GRID (پلن‌های پیش‌تنظیم شده با تحویل آنی)                 -->
<!-- ========================================================================= -->
<section id="servers" class="max-w-7xl mx-auto px-4 sm:px-6 mb-20 w-full">
  
  <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8 pb-4 border-b border-[var(--border-subtle)]">
    <div>
      <h2 class="text-xl sm:text-2xl font-black text-[var(--text-primary)]">پلن‌های پرطرفدار سرور و گیم‌سرور</h2>
      <span class="text-xs text-[var(--text-muted)]">کانفیگ‌های بهینه‌شده آماده اجرای فوری بدون معطلی</span>
    </div>
    <a href="/client" class="text-xs font-bold text-[var(--accent-vivid)] hover:underline flex items-center gap-1">
      <span>مشاهده سرویس‌های من در پنل کاربری</span>
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"></path></svg>
    </a>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    
    <!-- Product 1: Iran VPS -->
    <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-[var(--border-hover)] transition-all shadow-sm">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">دیتاسنتر تهران</span>
          <span class="text-xs font-mono font-bold text-[var(--text-muted)]">VPS-IR-01</span>
        </div>
        <h3 class="text-base font-bold text-[var(--text-primary)]">سرور ابری اقتصادی ایران</h3>
        <ul class="space-y-2 text-xs text-[var(--text-secondary)]">
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>۲ هسته پردازنده اختصاصی Intel Xeon</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>۴ گیگابایت رم DDR4 ECC</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>۵۰ گیگابایت حافظه پرسرعت NVMe</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>پورت ۱ گیگابیت متقارن با ترافیک نامحدود</span>
          </li>
        </ul>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] flex items-center justify-between">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-sm font-black font-mono text-[var(--text-primary)]">۱۹۹,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=1&cpu=2&ram_gb=4&disk_gb=50&disk_type=nvme&ips=1" class="px-4 py-2 rounded-xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity">
          سفارش آنی
        </a>
      </div>
    </div>

    <!-- Product 2: Germany Hetzner Pro -->
    <div class="p-6 rounded-3xl border-2 border-[var(--accent-vivid)] bg-[var(--bg-card)] flex flex-col justify-between shadow-md relative">
      <div class="absolute -top-3 right-6 px-3 py-0.5 rounded-full bg-[var(--accent-vivid)] text-white text-[10px] font-bold">
        پیشنهاد ویژه
      </div>
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-sky-500/10 text-sky-600 border border-sky-500/20">دیتاسنتر آلمان (Hetzner)</span>
          <span class="text-xs font-mono font-bold text-[var(--text-muted)]">VPS-DE-PRO</span>
        </div>
        <h3 class="text-base font-bold text-[var(--text-primary)]">سرور ابری حرفه‌ای آلمان</h3>
        <ul class="space-y-2 text-xs text-[var(--text-secondary)]">
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-sky-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>۴ هسته پردازنده AMD EPYC 3.4GHz</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-sky-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>۸ گیگابایت رم DDR4 با فرکانس بالا</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-sky-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>۱۰۰ گیگابایت دیسک NVMe Enterprise</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-sky-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>آنتی‌دیداس سخت‌افزاری تا ۱ ترابیت</span>
          </li>
        </ul>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] flex items-center justify-between">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-sm font-black font-mono text-[var(--text-primary)]">۳۸۰,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=2&cpu=4&ram_gb=8&disk_gb=100&disk_type=nvme&ips=1" class="px-4 py-2 rounded-xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 transition-opacity">
          سفارش آنی
        </a>
      </div>
    </div>

    <!-- Product 3: Game VMP & FiveM -->
    <div id="games" class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] flex flex-col justify-between hover:border-[var(--border-hover)] transition-all shadow-sm">
      <div class="space-y-4">
        <div class="flex items-center justify-between">
          <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/20">گیم‌سرور VMP / فایوم</span>
          <span class="text-xs font-mono font-bold text-[var(--text-muted)]">GAME-VMP-PRO</span>
        </div>
        <h3 class="text-base font-bold text-[var(--text-primary)]">سرور اختصاصی VMP و فایوم</h3>
        <ul class="space-y-2 text-xs text-[var(--text-secondary)]">
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>کانفیگ بهینه‌شده با فایروال گیم اختصاصی</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>پینگ داخلی زیر ۱۵ میلی‌ثانیه سراسر کشور</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>۶ گیگابایت رم اختصاصی بدون داون‌تایم</span>
          </li>
          <li class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
            <span>دیتابیس تیون‌شده MariaDB</span>
          </li>
        </ul>
      </div>

      <div class="pt-5 mt-6 border-t border-[var(--border-subtle)] flex items-center justify-between">
        <div>
          <span class="text-[11px] text-[var(--text-muted)] block">تعرفه ماهانه:</span>
          <span class="text-sm font-black font-mono text-[var(--text-primary)]">۲۹۰,۰۰۰ تومان</span>
        </div>
        <a href="/order/checkout?product_id=3&cpu=3&ram_gb=6&disk_gb=60&disk_type=nvme&ips=1" class="px-4 py-2 rounded-xl bg-[var(--accent-primary)] text-white text-xs font-bold hover:opacity-90 transition-opacity">
          سفارش آنی
        </a>
      </div>
    </div>

  </div>

</section>

<!-- ========================================================================= -->
<!-- 5. TRANSPARENT HARDWARE BASE RATES TABLE (جدول شفاف نرخ‌های سخت‌افزار)       -->
<!-- ========================================================================= -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 mb-20 w-full">
  <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-6">
    
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 pb-4 border-b border-[var(--border-subtle)]">
      <div>
        <h2 class="text-base sm:text-lg font-black text-[var(--text-primary)]">جدول شفافیت نرخ‌های پایه سخت‌افزار</h2>
        <span class="text-xs text-[var(--text-muted)]">کلیه محاسبات اسلایدر و تمدیدهای آتی بر اساس این مقادیر پایه‌گذاری شده‌اند</span>
      </div>
      <span class="px-3 py-1 rounded-full text-[10px] font-bold font-mono bg-[var(--accent-vivid-soft)] text-[var(--accent-vivid)]">
        آپدیت روزانه نرخ
      </span>
    </div>

    <div class="overflow-x-auto -mx-2 sm:mx-0">
      <table class="w-full min-w-[500px] text-right text-xs">
        <thead>
          <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)]">
            <th class="py-3 px-4 font-bold">سخت‌افزار</th>
            <th class="py-3 px-4 font-bold">واحد</th>
            <th class="py-3 px-4 font-bold">نرخ هر واحد در ماه</th>
            <th class="py-3 px-4 font-bold">مشخصات و استاندارد فنی</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[var(--border-subtle)]">
          <?php if (!empty($rates)): ?>
            <?php foreach ($rates as $r): ?>
              <tr class="hover:bg-[var(--bg-surface)] transition-colors">
                <td class="py-3.5 px-4 font-bold text-[var(--text-primary)]"><?= htmlspecialchars($r['resource_name']) ?></td>
                <td class="py-3.5 px-4 text-[var(--text-muted)]"><?= htmlspecialchars($r['unit_label']) ?></td>
                <td class="py-3.5 px-4 font-black font-mono text-[var(--accent-vivid)]"><?= number_format((int)($r['rate_monthly_irr'] / 10)) ?> تومان</td>
                <td class="py-3.5 px-4 text-[var(--text-secondary)]"><?= htmlspecialchars($r['description'] ?? 'Enterprise Hardware') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr class="hover:bg-[var(--bg-surface)]">
              <td class="py-3.5 px-4 font-bold text-[var(--text-primary)]">پردازنده اختصاصی (CPU Core)</td>
              <td class="py-3.5 px-4 text-[var(--text-muted)]">هسته</td>
              <td class="py-3.5 px-4 font-black font-mono text-[var(--accent-vivid)]">۴۵,۰۰۰ تومان</td>
              <td class="py-3.5 px-4 text-[var(--text-secondary)]">AMD EPYC / Intel Xeon Gold High Clock</td>
            </tr>
            <tr class="hover:bg-[var(--bg-surface)]">
              <td class="py-3.5 px-4 font-bold text-[var(--text-primary)]">حافظه رم (RAM)</td>
              <td class="py-3.5 px-4 text-[var(--text-muted)]">گیگابایت</td>
              <td class="py-3.5 px-4 font-black font-mono text-[var(--accent-vivid)]">۲۵,۰۰۰ تومان</td>
              <td class="py-3.5 px-4 text-[var(--text-secondary)]">DDR4 / DDR5 با قابلیت تصحیح خطای ECC</td>
            </tr>
            <tr class="hover:bg-[var(--bg-surface)]">
              <td class="py-3.5 px-4 font-bold text-[var(--text-primary)]">دیسک پرسرعت NVMe</td>
              <td class="py-3.5 px-4 text-[var(--text-muted)]">۱۰ گیگابایت</td>
              <td class="py-3.5 px-4 font-black font-mono text-[var(--accent-vivid)]">۱۵,۰۰۰ تومان</td>
              <td class="py-3.5 px-4 text-[var(--text-secondary)]">Samsung Enterprise PCIe Gen4 با خواندن ۷۰۰۰MB/s</td>
            </tr>
            <tr class="hover:bg-[var(--bg-surface)]">
              <td class="py-3.5 px-4 font-bold text-[var(--text-primary)]">آدرس آی‌پی (IPv4)</td>
              <td class="py-3.5 px-4 text-[var(--text-muted)]">عدد</td>
              <td class="py-3.5 px-4 font-black font-mono text-[var(--accent-vivid)]">۵۰,۰۰۰ تومان</td>
              <td class="py-3.5 px-4 text-[var(--text-secondary)]">IPv4 تمیز با قابلیت مسیریابی مجدد BGP</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</section>

<!-- ========================================================================= -->
<!-- 6. SLIDER CLIENT LOGIC & REAL-TIME AJAX CALCULATOR                        -->
<!-- ========================================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultProductId = <?= (int)($sliderProduct['id'] ?? 1) ?>;
    const cpuRange   = document.getElementById('cpu-range');
    const ramRange   = document.getElementById('ram-range');
    const diskRange  = document.getElementById('disk-range');
    const ipRange    = document.getElementById('ip-range');
    const diskTypeEl = document.getElementById('disk-type');
    const proceedBtn = document.getElementById('btn-proceed-order');
    let activeCycle  = 'monthly';

    // سوئیچر دوره‌های صورتحساب
    document.querySelectorAll('.cycle-tab').forEach(tab => {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.cycle-tab').forEach(t => {
                t.classList.remove('active', 'border-[var(--accent-vivid)]', 'bg-[var(--accent-vivid-soft)]', 'text-[var(--accent-vivid)]');
                t.classList.add('border-[var(--border-subtle)]', 'bg-[var(--bg-card)]', 'text-[var(--text-secondary)]');
            });
            this.classList.add('active', 'border-[var(--accent-vivid)]', 'bg-[var(--accent-vivid-soft)]', 'text-[var(--accent-vivid)]');
            this.classList.remove('border-[var(--border-subtle)]', 'bg-[var(--bg-card)]', 'text-[var(--text-secondary)]');
            
            activeCycle = this.getAttribute('data-cycle');
            document.getElementById('summary-cycle').innerText = this.innerText;
            calculateLivePrice();
        });
    });

    [cpuRange, ramRange, diskRange, ipRange, diskTypeEl].forEach(el => {
        if (el) {
            el.addEventListener('input', updateLabelsAndCalculate);
        }
    });

    if (proceedBtn) {
        proceedBtn.addEventListener('click', function () {
            const query = new URLSearchParams({
                product_id: defaultProductId,
                cpu: cpuRange.value,
                ram_gb: ramRange.value,
                disk_gb: diskRange.value,
                disk_type: diskTypeEl.value,
                ips: ipRange.value,
                billing_cycle: activeCycle
            });
            window.location.href = '/order/checkout?' + query.toString();
        });
    }

    function updateLabelsAndCalculate() {
        if (cpuRange) {
            document.getElementById('cpu-badge').innerText = cpuRange.value + ' هسته';
            document.getElementById('summary-cpu').innerText = cpuRange.value + ' هسته';
        }

        if (ramRange) {
            document.getElementById('ram-badge').innerText = ramRange.value + ' گیگابایت';
            document.getElementById('summary-ram').innerText = ramRange.value + ' گیگابایت';
        }

        if (diskRange && diskTypeEl) {
            document.getElementById('disk-badge').innerText = diskRange.value + ' گیگابایت';
            document.getElementById('summary-disk').innerText = diskRange.value + 'GB ' + diskTypeEl.value.toUpperCase();
        }

        if (ipRange) {
            document.getElementById('ip-badge').innerText = ipRange.value + ' آی‌پی';
            document.getElementById('summary-ip').innerText = ipRange.value + ' عدد';
        }

        calculateLivePrice();
    }

    let debounceTimer = null;
    function calculateLivePrice() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            fetch('/api/pricing/calculate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    is_custom: true,
                    product_id: defaultProductId,
                    cpu: parseInt(cpuRange.value),
                    ram_gb: parseInt(ramRange.value),
                    disk_gb: parseInt(diskRange.value),
                    disk_type: diskTypeEl.value,
                    ips: parseInt(ipRange.value),
                    billing_cycle: activeCycle
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('live-price-toman').innerText = Number(data.total_toman).toLocaleString('fa-IR') + ' تومان';
                    document.getElementById('live-price-sub').innerText = 'دوره ' + (data.billing_cycle_info ? data.billing_cycle_info.label : activeCycle);
                } else {
                    fallbackCalculate();
                }
            })
            .catch(() => {
                fallbackCalculate();
            });
        }, 120);
    }

    // فرمول پشتیبان کلاینت در صورت بروز هرگونه قطعی شبکه
    function fallbackCalculate() {
        const cpu = parseInt(cpuRange.value) || 2;
        const ram = parseInt(ramRange.value) || 4;
        const disk = parseInt(diskRange.value) || 40;
        const ips = parseInt(ipRange.value) || 1;
        const isNvme = (diskTypeEl.value === 'nvme');

        let monthlyTotal = (cpu * 45000) + (ram * 25000) + (disk * (isNvme ? 1500 : 1000)) + (ips * 50000);
        let discountMultiplier = 1;

        if (activeCycle === 'quarterly') discountMultiplier = 3 * 0.95;
        else if (activeCycle === 'semi_annually') discountMultiplier = 6 * 0.90;
        else if (activeCycle === 'annually') discountMultiplier = 12 * 0.85;

        const finalPrice = Math.round(monthlyTotal * discountMultiplier);
        document.getElementById('live-price-toman').innerText = finalPrice.toLocaleString('fa-IR') + ' تومان';
        document.getElementById('live-price-sub').innerText = 'محاسبه شفاف بر مبنای نرخ پایه';
    }

    // مقداردهی اولیه
    updateLabelsAndCalculate();
});
</script>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>
