            <?php if (!empty($moduleData['root_user'])): ?>
              <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
                <span class="text-slate-300 font-medium">نام کاربری سرور (User / Root):</span>
                <span class="font-mono text-white font-bold">
                  <?= htmlspecialchars($moduleData['root_user']) ?>
                </span>
              </div>
            <?php endif; ?>

            <?php if (!empty($moduleData['root_password'])): ?>
              <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
                <span class="text-slate-300 font-medium">رمز عبور اولیه سرور:</span>
                <div class="flex items-center gap-2">
                  <span id="pwd-text" class="font-mono text-white font-bold tracking-wider blur-sm transition-all select-all">
                    <?= htmlspecialchars($moduleData['root_password']) ?>
                  </span>
                  <button type="button" onclick="togglePasswordVisibility()" class="px-2.5 py-1 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-medium border border-slate-700 cursor-pointer">
                    نمایش / مخفی
                  </button>
                  <button type="button" onclick="copyToClipboard(document.getElementById('pwd-text').textContent.trim(), 'رمز عبور سرور')" class="p-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                  </button>
                </div>
              </div>
            <?php endif; ?>
