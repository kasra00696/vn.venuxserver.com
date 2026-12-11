<?php require __DIR__ . '/standalone.php'; ?>
  <main class="login-card status-card">
    <img src="/assets/images/logo.png" height="56" width="56" alt="ونوکس سرور">
    <h1><?= htmlspecialchars($standaloneTitle) ?></h1>
    <p><?= htmlspecialchars($statusMessage) ?></p>
    <nav class="status-actions" aria-label="مسیرهای پیشنهادی">
      <?php foreach ($statusLinks as $href => $label): ?>
        <a class="panel-button" href="<?= htmlspecialchars($href) ?>"><?= htmlspecialchars($label) ?></a>
      <?php endforeach; ?>
    </nav>
  </main>
</body>
</html>
