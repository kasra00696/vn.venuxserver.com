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
require __DIR__ . '/partials/hero.php';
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
<?php
$catalogId = 'config-plans';
$catalogTitle = 'پلن‌های فعال ماینکرفت';
require __DIR__ . '/partials/live-catalog.php';
?>


<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>
