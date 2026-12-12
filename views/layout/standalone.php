<!doctype html>
<html lang="fa" dir="rtl" data-theme="cream">
<head>
  <meta charset="utf-8">
  <style>
    html { color-scheme: light; background-color: #EFE7DB; }
    html[data-theme="navy"] { color-scheme: dark; background-color: #070B16; }
  </style>
  <script>
    (() => {
      let saved;
      try { saved = localStorage.getItem('venux_theme'); } catch {}
      const dark = saved === 'navy' || (saved !== 'cream' && window.matchMedia('(prefers-color-scheme: dark)').matches);
      document.documentElement.dataset.theme = dark ? 'navy' : 'cream';
    })();
  </script>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($standaloneTitle) ?> | ونوکس سرور</title>
  <link rel="icon" href="/assets/images/logo.png">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;600;700&display=swap">
  <link rel="stylesheet" href="/assets/panel-forms.css?v=2">
  </head>
<body class="admin-login">
