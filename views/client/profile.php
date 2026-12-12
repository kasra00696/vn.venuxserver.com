<?php
$pageTitle = 'مشخصات من و تنظیمات حساب | پرتال مشتریان ونوکس';
require_once __DIR__ . '/layout/header.php';

$displayName = $currentUser['display_name'] ?? $currentUser['username'] ?? '';
$username    = $currentUser['username'] ?? '';
$email       = $currentUser['email'] ?? '';
$phone       = $currentUser['phone'] ?? '';
$balanceToman = (int)(($currentUser['balance_irr'] ?? 0) / 10);
$userId      = (int)($currentUser['id'] ?? 0);
?>

<div class="max-w-7xl mx-auto w-full space-y-8">
  
  <!-- Header Bar -->
  <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-center gap-3.5">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center font-black text-base shadow-sm shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
      </div>
      <div>
        <h1 class="text-base sm:text-lg font-black text-[var(--text-primary)]">
          مشخصات من و تنظیمات حساب کاربری
        </h1>
        <p class="text-xs text-[var(--text-secondary)] mt-0.5">
          مدیریت اطلاعات هویتی، آدرس ایمیل، شماره همراه و تغییر رمز عبور حساب کاربری
        </p>
      </div>
    </div>

    <!-- Quick Stats Pill -->
    <div class="flex items-center gap-2 self-end sm:self-auto">
      <span class="px-3 py-1.5 rounded-2xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 text-xs font-bold flex items-center gap-1.5">
        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
        <span>حساب احراز هویت شده</span>
      </span>
      <span class="px-3 py-1.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-muted)] text-xs font-mono font-bold">
        UID: #<?= $userId ?>
      </span>
    </div>
  </div>

  <!-- Profile Form & Security Cards -->
  <form action="/client/profile" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          <?= \VnServer\Core\Csrf::field() ?>
    
    <!-- Right/Main Column: Personal Info & Password Form (Span 8) -->
    <div class="lg:col-span-8 space-y-6">
      
      <!-- 1. Personal & Contact Information Card -->
      <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            <h2 class="text-sm font-bold text-[var(--text-primary)]">اطلاعات هویتی و ارتباطی</h2>
          </div>
          <span class="text-[11px] text-[var(--text-muted)]">ویرایش مشخصات پایه</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          
          <!-- Display Name -->
          <div class="space-y-1.5">
            <label class="block font-bold text-[var(--text-secondary)]">نام و نام خانوادگی:</label>
            <div class="relative">
              <input type="text" name="display_name" value="<?= htmlspecialchars($displayName) ?>" class="w-full py-2.5 pr-10 pl-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-vivid)] font-semibold" required placeholder="مثال: کسری باقری">
              <svg class="w-4 h-4 absolute right-3.5 top-3 text-[var(--text-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            </div>
          </div>

          <!-- Username (Readonly) -->
          <div class="space-y-1.5">
            <label class="block font-bold text-[var(--text-secondary)]">نام کاربری (شناسه ورود):</label>
            <div class="relative">
              <input type="text" value="<?= htmlspecialchars($username) ?>" class="w-full py-2.5 pr-10 pl-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)]/60 text-[var(--text-muted)] font-mono focus:outline-none cursor-not-allowed" readonly>
              <svg class="w-4 h-4 absolute right-3.5 top-3 text-[var(--text-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
          </div>

          <!-- Phone Number -->
          <div class="space-y-1.5">
            <label class="block font-bold text-[var(--text-secondary)]">شماره تلفن همراه:</label>
            <div class="relative">
              <input type="text" readonly value="<?= htmlspecialchars($phone) ?>" class="w-full py-2.5 pr-10 pl-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] font-mono text-left focus:outline-none focus:border-[var(--accent-vivid)]" placeholder="09120000000" dir="ltr">
              <svg class="w-4 h-4 absolute right-3.5 top-3 text-[var(--text-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
            </div>
            <span class="text-[10px] text-[var(--text-muted)] block">جهت دریافت پیامک‌های تمدید و کدهای ورود</span>
          </div>

          <!-- Email Address -->
          <div class="space-y-1.5">
            <label class="block font-bold text-[var(--text-secondary)]">آدرس پست الکترونیکی (ایمیل):</label>
            <div class="relative">
              <input type="email" readonly value="<?= htmlspecialchars($email) ?>" class="w-full py-2.5 pr-10 pl-3 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] font-mono text-left focus:outline-none focus:border-[var(--accent-vivid)]" placeholder="user@example.com" dir="ltr">
              <svg class="w-4 h-4 absolute right-3.5 top-3 text-[var(--text-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
            </div>
            <span class="text-[10px] text-[var(--text-muted)] block">جهت دریافت فاکتورها و اطلاعات حساس سرویس</span>
          </div>

        </div>
      </div>

      <!-- 2. Security & Password Change Card -->
      <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0110 0v4"></path></svg>
            <h2 class="text-sm font-bold text-[var(--text-primary)]">امنیت و تغییر رمز عبور</h2>
          </div>
          <span class="text-[11px] text-[var(--text-muted)]">در صورت تمایل به تغییر پر کنید</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          
          <!-- New Password -->
          <div class="space-y-1.5">
            <label class="block font-bold text-[var(--text-secondary)]" for="inputNewPass">رمز عبور جدید:</label>
            <div class="relative">
              <input type="password" id="inputNewPass" disabled class="w-full py-2.5 pr-10 pl-10 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] font-mono text-left focus:outline-none focus:border-[var(--accent-vivid)]" placeholder="تغییر رمز در حساب مرکزی ونوکس" dir="ltr">
              <svg class="w-4 h-4 absolute right-3.5 top-3 text-[var(--text-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0110 0v4"></path></svg>
              <button type="button" aria-label="نمایش رمز عبور جدید" aria-pressed="false" onclick="togglePasswordVisibility('inputNewPass', this)" class="absolute left-3 top-3 text-[var(--text-muted)] hover:text-[var(--text-primary)]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
              </button>
            </div>
          </div>

          <!-- Confirm New Password -->
          <div class="space-y-1.5">
            <label class="block font-bold text-[var(--text-secondary)]" for="inputConfirmPass">تکرار رمز عبور جدید:</label>
            <div class="relative">
              <input type="password" id="inputConfirmPass" disabled class="w-full py-2.5 pr-10 pl-10 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] font-mono text-left focus:outline-none focus:border-[var(--accent-vivid)]" placeholder="تکرار همان رمز" dir="ltr">
              <svg class="w-4 h-4 absolute right-3.5 top-3 text-[var(--text-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
              <button type="button" aria-label="نمایش تکرار رمز عبور" aria-pressed="false" onclick="togglePasswordVisibility('inputConfirmPass', this)" class="absolute left-3 top-3 text-[var(--text-muted)] hover:text-[var(--text-primary)]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
              </button>
            </div>
          </div>

        </div>

        <div class="p-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[11px] text-[var(--text-secondary)] leading-relaxed">
          <span class="font-bold text-[var(--text-primary)] block mb-1">نکته امنیتی ونوکس:</span>
          اگر مایل به تغییر رمز نیستید، کادرهای رمز عبور را خالی بگذارید. برای انتخاب رمز امن، ترکیب حروف بزرگ و کوچک، اعداد و نمادها توصیه می‌شود.
        </div>
      </div>

      <!-- Save Button -->
      <div class="flex items-center justify-end gap-3 pt-2">
        <a href="/client" class="px-5 py-2.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-xs font-bold text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors">
          انصراف و بازگشت
        </a>
        <button type="submit" class="px-6 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold shadow-md hover:opacity-90 flex items-center gap-2 transition-opacity cursor-pointer">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
          <span>ذخیره تغییرات مشخصات</span>
        </button>
      </div>

    </div>

    <!-- Left Column: Summary Card & Fast Shortcuts (Span 4) -->
    <div class="lg:col-span-4 space-y-6">
      
      <!-- Account Badge Card -->
      <div class="p-6 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm space-y-4">
        <div class="flex items-center gap-3">
          <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white font-black text-xl flex items-center justify-center shadow-md">
            <?= mb_substr($displayName, 0, 1, 'UTF-8') ?>
          </div>
          <div>
            <span class="font-black text-sm block text-[var(--text-primary)] truncate max-w-[170px]"><?= htmlspecialchars($displayName) ?></span>
            <span class="text-xs font-mono text-[var(--text-muted)] block mt-0.5"><?= htmlspecialchars($username) ?></span>
          </div>
        </div>

        <div class="pt-3 border-t border-[var(--border-subtle)] space-y-2.5 text-xs text-[var(--text-secondary)]">
          <div class="flex justify-between items-center">
            <span class="text-[var(--text-muted)]">شناسه کاربری (UID):</span>
            <span class="font-mono font-bold text-[var(--text-primary)]">#<?= $userId ?></span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-[var(--text-muted)]">وضعیت حساب:</span>
            <span class="text-emerald-600 font-bold flex items-center gap-1">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
              احراز هویت شده
            </span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-[var(--text-muted)]">سرویس‌های فعال:</span>
            <span class="font-bold font-mono text-[var(--accent-vivid)]"><?= $servicesCount ?> سرویس</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-[var(--text-muted)]">تیکت‌های در جریان:</span>
            <span class="font-bold font-mono text-amber-500"><?= $ticketsCount ?> تیکت</span>
          </div>
        </div>
      </div>

      <!-- Wallet balance -->
      <div class="p-6 rounded-3xl bg-[var(--bg-card)] text-white border border-[var(--border-subtle)] shadow-xl space-y-4 relative overflow-hidden">
        <div class="absolute -top-10 -left-10 w-28 h-28 bg-blue-500/20 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
            <span class="text-xs font-bold text-[var(--text-secondary)]">موجودی کیف پول</span>
          </div>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-[var(--accent-vivid)] border border-blue-400/30 font-mono">
            تومان
          </span>
        </div>

        <div>
          <span class="text-2xl sm:text-3xl font-black font-mono text-[var(--text-primary)] block">
            <?= number_format($balanceToman) ?> تومان
          </span>
          <span class="text-[11px] text-[var(--text-secondary)] mt-1 block">اعتبار جهت تمدید و ارتقای بدون قطعی سرور</span>
        </div>

        <a href="/client/wallet/topup" class="w-full py-2.5 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs text-center transition-colors shadow-md flex items-center justify-center gap-1.5">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
          <span>شارژ کیف پول</span>
        </a>
      </div>

    </div>

  </form>

</div>

<script>
function togglePasswordVisibility(inputId, btn) {
  const input = document.getElementById(inputId);
  if (!input) return;
  if (input.type === 'password') {
    input.type = 'text';
    btn.setAttribute('aria-pressed', String(input.type === 'text'));
    btn.innerHTML = `<svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>`;
  } else {
    input.type = 'password';
    btn.setAttribute('aria-pressed', String(input.type === 'text'));
    btn.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>`;
  }
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
