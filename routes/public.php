<?php

use VnServer\Controllers\LandingController;
use VnServer\Core\PublicSite;

foreach (PublicSite::paths() as $path) {
    $slug = ltrim($path, '/');
    $handler = static fn() => LandingController::show($slug);
    $router->get($path, $handler)->head($path, $handler);
}
$router->get('/sitemap.xml', [PublicSite::class, 'sitemap']);
$router->get('/robots.txt', [PublicSite::class, 'robots']);
$router->post('/api/pricing/calculate', [LandingController::class, 'calculateLivePrice']);

// مسیر مستقیم ویزارد نصب پایگاه داده
$router->any('/setup', function () {
    require_once dirname(__DIR__) . '/setup.php';
});
$router->any('/setup.php', function () {
    require_once dirname(__DIR__) . '/setup.php';
});
