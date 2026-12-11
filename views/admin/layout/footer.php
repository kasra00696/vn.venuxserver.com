    </main>

    <!-- Admin Dedicated Minimalist Footer -->
    <footer class="border-t border-[var(--border-subtle)] bg-[var(--bg-card)] px-4 sm:px-8 py-4 mt-auto">
      <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[var(--text-muted)]">
        <div class="flex items-center gap-3">
          <div class="flex items-center gap-1.5 font-bold text-[var(--text-primary)]">
            <svg class="w-4 h-4 text-[var(--accent-vivid)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            <span>RevenueX Master Admin Suite</span>
          </div>
          <span>&copy; ۲۰۲۶ اکوسیستم یکپارچه ونوکس سرور</span>
        </div>
      </div>
    </footer>

  </div> <!-- Close Main Admin Workspace Flex -->

  <!-- Admin Theme & Drawer Scripts -->
  <script>
    // 1. Dual-Theme Engine (کرمی لوکس / دارک سرمه‌ای)
    function applyTheme(theme) {
      document.documentElement.dataset.theme = theme;
      
      const sunIcons = document.querySelectorAll('#iconSun');
      const moonIcons = document.querySelectorAll('#iconMoon');

      if (theme === 'navy') {
        sunIcons.forEach(el => el.classList.remove('hidden'));
        moonIcons.forEach(el => el.classList.add('hidden'));
      } else {
        sunIcons.forEach(el => el.classList.add('hidden'));
        moonIcons.forEach(el => el.classList.remove('hidden'));
      }
    }

    function toggleTheme() {
      const current = document.documentElement.dataset.theme || 'cream';
      const next = current === 'cream' ? 'navy' : 'cream';
      applyTheme(next);
      try { localStorage.setItem('venux_theme', next); } catch {}
    }

    applyTheme(document.documentElement.dataset.theme || 'cream');

    // 2. Off-canvas Admin Drawer
    function toggleAdminDrawer() {
      const drawer = document.getElementById('sideDrawer');
      const backdrop = document.getElementById('drawerBackdrop');
      if (!drawer || !backdrop) return;

      const isClosed = drawer.classList.contains('translate-x-full');
      if (isClosed) {
        backdrop.classList.remove('hidden');
        setTimeout(() => {
          backdrop.classList.remove('opacity-0');
          drawer.classList.remove('translate-x-full');
        }, 10);
      } else {
        backdrop.classList.add('opacity-0');
        drawer.classList.add('translate-x-full');
        setTimeout(() => backdrop.classList.add('hidden'), 300);
      }
    }
  </script>
</body>
</html>
