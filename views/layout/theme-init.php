<script>
(() => {
    let saved;
    try { saved = localStorage.getItem('venux_theme'); } catch {}
    const dark = saved === 'navy' || (saved !== 'cream' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.dataset.theme = dark ? 'navy' : 'cream';
})();
</script>
