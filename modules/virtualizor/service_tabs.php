  <?php $hasResize ??= false; ?>
  <?php if ($hasVpsDashboard || $hasResize): ?>
    <nav aria-label="مدیریت سرور مجازی" class="flex flex-wrap items-center gap-2 text-sm font-bold">
      <?php foreach (['' => 'نمای کلی', 'settings' => 'تنظیمات سرور', 'virtualizor' => 'پنل اصلی Virtualizor'] + ($hasResize ? ['resize' => 'تغییر منابع'] : []) as $tab => $label): ?>
        <a href="<?= $servicePath . ($tab !== '' ? '?tab=' . $tab : '') ?>"
           <?= $vpsTab === $tab ? 'aria-current="page"' : '' ?>
           class="rounded-xl border border-[var(--border-subtle)] px-4 py-3 <?= $vpsTab === $tab ? 'bg-cyan-400/15 text-[var(--accent-vivid)]' : 'bg-[var(--bg-card)]' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if ($vpsTab === 'virtualizor'): ?>
    <section class="space-y-4 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-base font-bold">پنل اصلی Virtualizor</h2>
        <?php if ($vpsPanelUrl): ?>
          <a href="<?= htmlspecialchars($vpsPanelUrl, ENT_QUOTES) ?>" target="_blank" rel="noopener noreferrer"
             class="rounded-xl border border-[var(--border-subtle)] px-4 py-2 text-sm font-bold">باز کردن در تب جدید</a>
        <?php endif; ?>
      </div>
      <?php if ($vpsPanelUrl): ?>
        <iframe src="<?= htmlspecialchars($vpsPanelUrl, ENT_QUOTES) ?>" title="پنل کاربری Virtualizor" referrerpolicy="no-referrer"
          sandbox="allow-scripts allow-forms allow-same-origin allow-popups allow-downloads"
          class="min-h-[75vh] w-full rounded-xl border border-[var(--border-subtle)]"></iframe>
      <?php else: ?>
        <style>
          .vn-panel-stage { position:relative; background:var(--bg-surface); overflow:hidden; border-radius:12px; }
          .vn-panel-stage iframe { display:block; width:100%; height:max(80vh,760px); border:0; }
          .vn-panel-wait:not([hidden]) + iframe { visibility:hidden; position:absolute; inset:0; }
          .vn-panel-wait { display:grid; justify-items:center; align-content:center; gap:16px; min-height:clamp(220px,36vh,340px);
            background:radial-gradient(ellipse at center,var(--accent-vivid-soft),transparent 70%); }
          .vn-panel-wait[hidden], .vn-panel-wait:has(button:not([hidden])) .vn-panel-pulse { display:none; }
          .vn-panel-pulse { display:flex; gap:5px; height:36px; align-items:center; color:var(--accent-vivid); }
          .vn-panel-pulse i { width:5px; height:30px; border-radius:6px; background:currentColor; animation:vn-panel-wave 1.1s ease-in-out infinite alternate; }
          .vn-panel-pulse i:nth-child(2n) { animation-delay:-.4s; height:22px; }
          .vn-panel-pulse i:nth-child(3) { animation-delay:-.8s; height:36px; }
          @keyframes vn-panel-wave { from { transform:scaleY(.28); opacity:.4; } to { transform:scaleY(1); opacity:1; } }
          @media (prefers-reduced-motion:reduce) { .vn-panel-pulse i { animation:none; } }
        </style>
        <div class="vn-panel-stage" aria-busy="true">
          <div class="vn-panel-wait" id="panel-wait">
            <div class="vn-panel-pulse" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
            <p id="panel-state" role="status" class="text-sm text-[var(--text-secondary)]">در حال آماده‌سازی پنل Virtualizor…</p>
            <button type="button" hidden id="panel-retry" class="rounded-xl border border-[var(--border-hover)] px-4 py-2 text-sm font-bold">تلاش دوباره</button>
          </div>
          <iframe id="virtualizor-panel" title="پنل کاربری Virtualizor" sandbox="allow-scripts" referrerpolicy="no-referrer"></iframe>
        </div>
        <p id="panel-error" hidden role="alert" class="text-sm text-[var(--text-secondary)]"></p>
        <script>
        (() => {
          const frame = document.getElementById('virtualizor-panel');
          const state = document.getElementById('panel-state');
          const wait = document.getElementById('panel-wait');
          const retry = document.getElementById('panel-retry');
          const notice = document.getElementById('panel-error');
          retry.onclick = () => location.reload();
          function failed() {
            clearTimeout(timeout);
            state.textContent = 'پنل بارگذاری نشد. دوباره تلاش کنید.';
            retry.hidden = false;
            frame.parentElement.setAttribute('aria-busy', 'false');
          }
          const timeout = setTimeout(failed, 60000);
          async function request(query) {
            const response = await fetch('<?= $servicePath ?>/action/panel', {
              method: 'POST',
              headers: { 'X-CSRF-Token': <?= json_encode(\VnServer\Core\Csrf::token()) ?>, Accept: 'application/json' },
              body: new URLSearchParams([...query].filter(([key]) =>
                ['stats', 'page', 'show', 'customDates', 'do'].includes(key)).concat([['act', query.get('act')]])),
              signal: AbortSignal.timeout(25000)
            });
            if (!response.ok) throw new Error(String(response.status));
            return response.json();
          }
          // Fetch the first overview while the browser downloads the panel bundle.
          let initial = request(new URLSearchParams({ act: 'vpsmanage' })).catch(() => null);
          function connect(event) {
            if (event.source !== frame.contentWindow || event.origin !== 'null'
                || event.data !== 'virtualizor-ready' || !event.ports[0]) return;
            window.removeEventListener('message', connect);
            event.ports[0].onmessage = async ({ data, ports }) => {
              if (data === 'rendered') {
                clearTimeout(timeout);
                wait.hidden = true;
                frame.parentElement.setAttribute('aria-busy', 'false');
                return;
              }
              const reply = ports[0];
              if (!reply || typeof data !== 'string') return;
              try {
                const query = new URLSearchParams(data);
                const action = query.get('act');
                if (['start', 'stop', 'poweroff', 'restart'].includes(action)
                    && !confirm('فرمان ' + action + ' برای این سرور اجرا شود؟')) {
                  reply.postMessage({ status: 200, body: { error: ['Cancelled'] } });
                  return;
                }
                const first = action === 'vpsmanage' && !query.has('stats') && initial;
                if (first) initial = null;
                const body = await (first || request(query));
                if (!body) throw new Error('Unavailable');
                if (!query.has('stats')) notice.hidden = true;
                reply.postMessage({ status: 200, body });
              } catch (error) {
                if (!wait.hidden) failed();
                else {
                  notice.hidden = false;
                  notice.textContent = error.message === '422'
                    ? 'این عملیات در پنل داخلی فعال نیست.'
                    : 'درخواست Virtualizor ناموفق بود.';
                }
                reply.postMessage({ status: 503 });
              } finally {
                reply.close();
              }
            };
          }
          window.addEventListener('message', connect);
          const theme = document.documentElement.dataset.theme === 'navy' ? 'dark' : 'light';
          frame.src = '/assets/virtualizor-51cd0930-v2/index.html?theme=' + theme + '#act=vpsmanage';
        })();
        </script>
      <?php endif; ?>
    </section>
  <?php elseif ($vpsTab === 'settings'): ?>
    <?php
    $inputClass = 'block min-h-11 w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-3';
    $formClass = 'space-y-4 rounded-3xl border border-[var(--border-subtle)] bg-[var(--bg-card)] p-5';
    ?>
    <div class="grid gap-4 lg:grid-cols-2">
      <form method="post" action="<?= $servicePath ?>/action/guest-hostname" class="<?= $formClass ?>">
        <?= \VnServer\Core\Csrf::field() ?>
        <h2 class="font-bold">تغییر نام میزبان</h2>
        <label class="block space-y-2 text-sm">نام میزبان جدید
          <input name="new_hostname" dir="ltr" required maxlength="150" class="<?= $inputClass ?>"
                 value="<?= htmlspecialchars($service['hostname'] ?? '', ENT_QUOTES) ?>" placeholder="server.example.com">
        </label>
        <button type="submit" class="rounded-xl bg-cyan-400 px-4 py-2 text-sm font-bold text-slate-950">ذخیره نام میزبان</button>
      </form>
      <?php foreach (['guest-password' => 'تغییر رمز ورود سرور', 'guest-reinstall' => 'تغییر سیستم‌عامل'] as $operation => $title): ?>
        <?php $reinstall = $operation === 'guest-reinstall'; ?>
        <form method="post" action="<?= $servicePath . '/action/' . $operation ?>" class="<?= $formClass ?> <?= $reinstall ? 'lg:col-span-2' : '' ?>">
          <?= \VnServer\Core\Csrf::field() ?>
          <h2 class="font-bold"><?= $title ?></h2>
          <?php if ($reinstall && (!$reinstallAllowed || !$osTemplates)): ?>
            <p class="text-sm text-[var(--text-secondary)]"><?= $reinstallAllowed
                ? 'قالب‌های سیستم‌عامل نود در دسترس نیستند. صفحه را دوباره بارگذاری کنید.'
                : 'نصب مجدد برای پلن این سرویس فعال نیست.' ?></p>
          <?php else: ?>
            <?php if ($reinstall): ?>
              <label class="block space-y-2 text-sm">سیستم‌عامل جدید
                <select name="guest_os" required dir="ltr" class="<?= $inputClass ?>">
                  <option value="">انتخاب قالب سیستم‌عامل</option>
                  <?php foreach ($osTemplates as $osId => $template): ?>
                    <option value="<?= (int)$osId ?>"><?= htmlspecialchars($template['name'], ENT_QUOTES) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php endif; ?>
            <p class="text-xs text-[var(--text-secondary)]">۱۲ تا ۷۲ بایت، شامل حرف بزرگ، حرف کوچک، عدد و نشانه</p>
            <label class="block space-y-2 text-sm">رمز جدید
              <input type="password" name="guest_password" autocomplete="new-password" dir="ltr" minlength="12" maxlength="72" required class="<?= $inputClass ?>">
            </label>
            <label class="block space-y-2 text-sm">تکرار رمز جدید
              <input type="password" name="confirm_guest_password" autocomplete="new-password" dir="ltr" minlength="12" maxlength="72" required class="<?= $inputClass ?>">
            </label>
            <?php if ($reinstall): ?>
              <label class="flex items-start gap-2 text-sm text-rose-500">
                <input type="checkbox" name="confirm_reinstall" value="1" required>
                تأیید می‌کنم که نصب مجدد، اطلاعات دیسک اصلی سرور را پاک می‌کند.
              </label>
            <?php endif; ?>
            <button type="submit" class="rounded-xl px-4 py-2 text-sm font-bold <?= $reinstall ? 'bg-rose-600 text-white' : 'bg-cyan-400 text-slate-950' ?>">
              <?= $reinstall ? 'نصب مجدد سیستم‌عامل' : 'ثبت رمز جدید' ?>
            </button>
          <?php endif; ?>
        </form>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
