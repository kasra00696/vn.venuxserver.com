<div class="px-4 sm:px-8 pt-4 w-full">
  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 text-xs font-semibold flex items-center justify-between mb-4">
      <div class="flex items-center gap-2">
        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"></path></svg>
        <span><?= htmlspecialchars($_SESSION['flash_success']) ?></span>
      </div>
      <button onclick="this.parentElement.remove()" class="text-xs cursor-pointer">&times;</button>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
  <?php endif; ?>

  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-700 text-xs font-semibold flex items-center justify-between mb-4">
      <div class="flex items-center gap-2">
        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <span><?= htmlspecialchars($_SESSION['flash_error']) ?></span>
      </div>
      <button onclick="this.parentElement.remove()" class="text-xs cursor-pointer">&times;</button>
    </div>
    <?php unset($_SESSION['flash_error']); ?>
  <?php endif; ?>
</div>
