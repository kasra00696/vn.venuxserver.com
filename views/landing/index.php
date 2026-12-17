<?php

$title = 'خرید سرور مجازی و گیم‌سرور';
$landingDescription = 'در ونوکس سرور، پلن‌های سرور مجازی ایران، هاست ماینکرفت، سرور VMP، کانتر و تیم‌اسپیک را مقایسه کنید و سرویس متناسب با پروژه یا بازی‌تان را سفارش دهید.';

require __DIR__ . '/partials/page-start.php';
require __DIR__ . '/partials/guide.php';
?>
<nav class="vn-section vn-category-links" id="choices" aria-label="دسته‌های سرویس">
  <?php foreach ($catalog as $path => $group): ?>
    <a class="vn-btn vn-btn-neutral" href="/<?= $escape($path) ?>"><?= $icon($familyIcons[$path]) ?><?= $escape($group[0]) ?></a>
  <?php endforeach; ?>
</nav>
<?php
require __DIR__ . '/partials/page-end.php';
