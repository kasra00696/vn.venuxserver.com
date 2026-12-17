<script>
(() => {
    let saved;
    try { saved = localStorage.getItem('venux_theme'); } catch {}
    const dark = saved === 'navy' || (saved !== 'cream' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.theme = dark ? 'navy' : 'cream';
})();
</script>
<style>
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
