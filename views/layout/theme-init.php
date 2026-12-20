<script>
(() => {
    let saved;
    try { saved = localStorage.getItem('venux_theme'); } catch {}
    const dark = saved === 'navy' || (saved !== 'cream' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.theme = dark ? 'navy' : 'cream';
})();
</script>
<style>
    :root {
        color-scheme: light;
        --bg-base: #f1f5fa;
        --bg-surface: #f8fafd;
        --bg-card: #ffffff;
        --border-subtle: #d5dfec;
        --border-hover: #2563eb;
        --text-primary: #0f172a;
        --text-secondary: #475569;
        --text-muted: #56677e;
        --accent-vivid: #1d4ed8;
        --accent-vivid-soft: #e8edff;
        --accent-primary: #0f172a;
        --status-live: #047857;
        --logout-ink: #9f4148;
        --logout-hover: #f9e4e3;
        --accent-hover: #1e293b;
        --gold-gradient: linear-gradient(135deg, #fde68a, #f59e0b);
        --gold-text: #78350f;
        --button-ink: #fff;
        --shadow: 0 18px 48px rgb(22 45 78 / 9%);
        --button-bg: var(--accent-vivid);
        background: var(--bg-base);
    }

    :root[data-theme="navy"] {
        color-scheme: dark;
        --bg-base: #091221;
        --bg-surface: #101d30;
        --bg-card: #15253b;
        --border-subtle: #30435d;
        --border-hover: #38bdf8;
        --text-primary: #f8fafc;
        --text-secondary: #b7c4d6;
        --text-muted: #a4b1c5;
        --accent-vivid: #55d9f3;
        --accent-vivid-soft: #15364a;
        --accent-primary: #0369a1;
        --status-live: #34d399;
        --logout-ink: #f6a4aa;
        --logout-hover: #382437;
        --accent-hover: #075985;
        --gold-gradient: linear-gradient(135deg, #1e293b, #0f172a);
        --gold-text: #f8fafc;
        --button-ink: #071621;
        --shadow: 0 18px 48px rgb(0 0 0 / 23%);
    }

    :root.theme-transition::view-transition-group(root),
    :root.theme-transition::view-transition-old(root) {
        animation: none;
    }
    :root.theme-transition::view-transition-old(root),
    :root.theme-transition::view-transition-new(root) {
        mix-blend-mode: normal;
    }
    :root.theme-transition::view-transition-new(root) {
        animation: theme-reveal 420ms ease-out both;
    }
    @keyframes theme-reveal {
        from { clip-path: circle(0 at var(--theme-origin)); }
        to { clip-path: circle(var(--theme-radius) at var(--theme-origin)); }
    }
</style>
<script>
function animateThemeChange(button, updateTheme) {
    const root = document.documentElement;
    if (typeof document.startViewTransition !== 'function' ||
        matchMedia('(prefers-reduced-motion: reduce)').matches) {
        updateTheme();
        return;
    }
    if (root.classList.contains('theme-transition')) return;

    const bounds = button.getBoundingClientRect();
    const x = bounds.left + bounds.width / 2;
    const y = bounds.top + bounds.height / 2;
    const radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    root.style.setProperty('--theme-origin', `${x}px ${y}px`);
    root.style.setProperty('--theme-radius', `${radius}px`);
    root.classList.add('theme-transition');

    const transition = document.startViewTransition(updateTheme);
    const clear = () => {
        root.classList.remove('theme-transition');
        root.style.removeProperty('--theme-origin');
        root.style.removeProperty('--theme-radius');
    };
    transition.finished.then(clear, clear);
}
</script>
