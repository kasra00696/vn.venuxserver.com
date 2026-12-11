    </main>

    <!-- Client Dedicated Minimalist Footer -->
    <footer class="border-t border-[var(--border-subtle)] bg-[var(--bg-card)] px-4 sm:px-8 py-4 mt-auto">
      <div class="flex items-center text-xs text-[var(--text-muted)]">
        <div class="flex items-center gap-3">
          <span class="font-bold text-[var(--text-primary)]">ونوکس سرور</span>
          <span>&copy; ۲۰۲۶ تمامی حقوق محفوظ است.</span>
        </div>

      </div>
    </footer>

  </div> <!-- Close Main Workspace Flex -->

  <!-- Client Theme & Drawer Scripts -->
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

    // 2. Off-canvas User Drawer
    function toggleUserDrawer() {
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

    // 3. Services Dropdown / Accordion Toggle
    function toggleServicesDropdown(menuId, chevronId) {
      const menu = document.getElementById(menuId);
      const chevron = document.getElementById(chevronId);
      if (!menu) return;
      menu.classList.toggle('hidden');
      if (chevron) {
        chevron.classList.toggle('rotate-180');
      }
    }
  </script>
<a class="vn-client-top" data-back-top href="#client-top" aria-label="بازگشت به ابتدای صفحه" hidden>↑</a>
</body>
</html>
