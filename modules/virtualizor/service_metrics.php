    <?php if ($hasVpsDashboard): ?>
      <section id="vps-live" aria-labelledby="vps-live-title" class="space-y-4" data-url="<?= $servicePath ?>/action/metrics">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 id="vps-live-title" class="text-base font-black">وضعیت زندهٔ سرور</h2>
            <p id="vps-live-state" role="status" class="mt-1 text-xs text-[var(--text-secondary)]">در حال دریافت از Virtualizor…</p>
          </div>
          <form id="vps-live-refresh" method="post" action="<?= $servicePath ?>/action/metrics">
            <?= \VnServer\Core\Csrf::field() ?>
            <button type="submit" class="rounded-xl border border-[var(--border-subtle)] px-4 py-2 text-xs font-bold disabled:opacity-50">به‌روزرسانی</button>
          </form>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <?php foreach (['cpu' => 'پردازنده', 'ram' => 'حافظه', 'disk' => 'فضای دیسک', 'bandwidth' => 'ترافیک'] as $metric => $label): ?>
            <div class="space-y-2 rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4">
              <h3 class="text-xs font-bold text-[var(--text-secondary)]"><?= $label ?></h3>
              <p dir="ltr" class="text-right font-mono text-sm font-bold" data-metric="<?= $metric ?>">—</p>
              <progress class="h-2 w-full accent-cyan-500" aria-label="<?= $label ?>" max="100" data-progress="<?= $metric ?>" hidden></progress>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
      <script>
        (() => {
          const panel = document.getElementById('vps-live');
          const refresh = document.getElementById('vps-live-refresh');
          const button = refresh.querySelector('button');
          const status = document.getElementById('vps-live-state');
          const format = new Intl.NumberFormat('en', { maximumFractionDigits: 2 });
          const states = { on: 'روشن', off: 'خاموش', suspended: 'معلق' };
          function renderMetrics(data) {
            for (const [key, unit] of Object.entries({ cpu: '%', ram: 'MB', disk: 'GB', bandwidth: 'GB' })) {
              const used = data['used_' + key];
              const total = key === 'cpu' ? 100 : data[key];
              const value = panel.querySelector('[data-metric="' + key + '"]');
              const bar = panel.querySelector('[data-progress="' + key + '"]');
              value.textContent = typeof used !== 'number' ? '—'
                : format.format(used) + (key !== 'cpu' && total > 0 ? ' / ' + format.format(total) : '') + ' ' + unit;
              bar.hidden = typeof used !== 'number' || !(total > 0);
              if (!bar.hidden) bar.value = Math.min(100, used / total * 100);
            }
          }
          async function update() {
            if (button.disabled || document.hidden) return;
            button.disabled = true;
            try {
              const response = await fetch(panel.dataset.url, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(refresh),
                cache: 'no-store',
                signal: AbortSignal.timeout(12000)
              });
              if (!response.ok) throw new Error('Metrics unavailable');
              const { metrics } = await response.json();
              status.textContent = states[metrics.state] ?? 'نامشخص';
              renderMetrics(metrics);
            } catch {
              status.textContent = 'وضعیت زنده در دسترس نیست. دوباره تلاش کنید.';
              renderMetrics({});
            } finally {
              button.disabled = false;
            }
          }
          refresh.addEventListener('submit', event => {
            event.preventDefault();
            update();
          });
          document.addEventListener('visibilitychange', () => { if (!document.hidden) update(); });
          update();
          window.setInterval(update, 30000);
        })();
      </script>
    <?php endif; ?>
