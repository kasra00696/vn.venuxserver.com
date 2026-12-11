<?php $navigation = require dirname(__DIR__).'/landing/catalog.php'; ?>
<nav class="sales-links" aria-label="دسته‌ها و محصولات">
<?php foreach ($navigation as $path=>$entry): ?>
<div><a class="group-link" href="/<?= $path ?>"><?= $entry[0] ?></a><ul><?php foreach ($entry[3] as $link=>$item): ?><li><a href="/<?= $link ?>"><?= $item[0] ?></a></li><?php endforeach; ?></ul></div>
<?php endforeach; ?></nav>
