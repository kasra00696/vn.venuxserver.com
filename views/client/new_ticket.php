<?php
$pageTitle = 'ارسال تیکت پشتیبانی جدید | ونوکس سرور';
require_once __DIR__ . '/layout/header.php';
$selectedServiceId = !empty($_GET['service_id']) ? (int)$_GET['service_id'] : null;
?>

<div class="max-w-4xl mx-auto w-full space-y-6">
  
  <!-- Breadcrumb & Title -->
  <div class="space-y-2">
    <a href="/client/tickets" class="inline-flex items-center gap-1.5 text-xs text-[var(--text-muted)] hover:text-[var(--accent-vivid)] transition-colors">
      <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"></path></svg>
      <span>بازگشت به لیست تیکت‌ها</span>
    </a>
    <h1 class="text-lg sm:text-xl font-black text-[var(--text-primary)]">
      ثبت تیکت پشتیبانی جدید
    </h1>
    <p class="text-xs text-[var(--text-secondary)]">
      تیم پشتیبانی فنی ونوکس در سریع‌ترین زمان ممکن پاسخگوی شما خواهند بود.
    </p>
  </div>

  <!-- Ticket Form Card -->
  <div class="p-6 sm:p-8 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] shadow-sm">
    <form action="/client/tickets/new" method="POST" enctype="multipart/form-data" class="space-y-5 text-xs">
          <?= \VnServer\Core\Csrf::field() ?>
      
      <!-- Subject -->
      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">موضوع تیکت:</label>
        <input type="text" name="subject" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] focus:outline-none focus:border-[var(--accent-vivid)] text-[var(--text-primary)] text-xs placeholder:text-[var(--text-muted)]" placeholder="مثال: درخواست تغییر پورت گیم‌سرور یا سوال در مورد کانفیگ شبکه" required>
      </div>

      <!-- Department & Priority -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">دپارتمان مربوطه:</label>
          <select name="department" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] focus:outline-none focus:border-[var(--accent-vivid)] text-[var(--text-primary)] text-xs">
            <?php if (!empty($departments)): ?>
              <?php foreach ($departments as $dept): ?>
                <option value="<?= htmlspecialchars($dept['slug']) ?>">
                  <?= htmlspecialchars($dept['name']) ?><?= !empty($dept['description']) ? (' - ' . htmlspecialchars($dept['description'])) : '' ?>
                </option>
              <?php endforeach; ?>
            <?php else: ?>
              <option value="tech">پشتیبانی فنی و شبکه</option>
              <option value="cloud">پشتیبانی سرور ابری KVM</option>
              <option value="gameserver">پشتیبانی گیم‌سرورها (پتروداکتیل)</option>
              <option value="billing">امور مالی و صدور فاکتور</option>
              <option value="sales">فروش و مشاوره قبل از خرید</option>
            <?php endif; ?>
          </select>
        </div>

        <div class="space-y-1.5">
          <label class="font-bold text-[var(--text-primary)] block">اولویت پاسخگویی:</label>
          <select name="priority" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] focus:outline-none focus:border-[var(--accent-vivid)] text-[var(--text-primary)] text-xs">
            <option value="low">کم (راهنمایی کلی)</option>
            <option value="normal" selected>معمولی</option>
            <option value="high">بالا (قطعی سرویس)</option>
            <option value="urgent">فوری و اضطراری</option>
          </select>
        </div>
      </div>

      <!-- Related Service -->
      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">سرویس مرتبط (اختیاری):</label>
        <select name="service_id" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] focus:outline-none focus:border-[var(--accent-vivid)] text-[var(--text-primary)] text-xs">
          <option value="">-- هیچ سرویسی مرتبط نیست --</option>
          <?php if (!empty($userServices)): ?>
            <?php foreach ($userServices as $srv): ?>
              <option value="<?= (int)$srv['id'] ?>" <?= $selectedServiceId === (int)$srv['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($srv['server_name']) ?> (<?= htmlspecialchars($srv['ip_address'] ?? 'IP اختصاص نیافته') ?>)
              </option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select>
      </div>

      <!-- Message -->
      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">متن پیام و توضیحات کامل:</label>
        <textarea name="message" rows="6" class="w-full py-2.5 px-3.5 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] focus:outline-none focus:border-[var(--accent-vivid)] text-[var(--text-primary)] text-xs leading-relaxed placeholder:text-[var(--text-muted)]" placeholder="لطفاً شرح کامل مشکل یا درخواست خود را به همراه جزئیات وارد فرمایید..." required></textarea>
      </div>

      <!-- Attachment -->
      <div class="space-y-1.5">
        <label class="font-bold text-[var(--text-primary)] block">فایل پیوست (تصویر اسکرین‌شات یا فایل لاگ):</label>
        <input type="file" name="attachment" class="w-full py-2 px-3 rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-secondary)] text-xs file:mr-3 file:py-1 file:px-3 file:rounded-xl file:border-0 file:bg-[var(--accent-vivid)] file:text-white file:text-xs file:font-bold">
        <span class="text-[10px] text-[var(--text-muted)] block">پسوندهای مجاز: JPG, PNG, PDF, TXT, ZIP, LOG (حداکثر ۱۰ مگابایت)</span>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center justify-end gap-3 pt-4 border-t border-[var(--border-subtle)]">
        <a href="/client/tickets" class="px-4 py-2.5 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-xs font-bold text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors">
          انصراف
        </a>
        <button type="submit" class="px-6 py-2.5 rounded-2xl bg-[var(--accent-vivid)] text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5 shadow-sm transition-opacity cursor-pointer">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
          <span>ارسال تیکت</span>
        </button>
      </div>

    </form>
  </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
