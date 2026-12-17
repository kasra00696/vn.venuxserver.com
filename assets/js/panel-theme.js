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

function toggleTheme(button) {
  animateThemeChange(button, () => {
    const current = document.documentElement.dataset.theme || 'cream';
    const next = current === 'cream' ? 'navy' : 'cream';
    applyTheme(next);
    try { localStorage.setItem('venux_theme', next); } catch {}
  });
}

applyTheme(document.documentElement.dataset.theme || 'cream');
