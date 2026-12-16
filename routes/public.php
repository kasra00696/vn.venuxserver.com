<?php

use VnServer\Controllers\LandingController;
use VnServer\Core\PublicSite;

foreach (PublicSite::paths() as $path) {
    $slug = ltrim($path, '/');
    $router->get($path, static fn() => LandingController::show($slug));
}
$router->get('/sitemap.xml', [PublicSite::class, 'sitemap']);
$router->get('/robots.txt', [PublicSite::class, 'robots']);
$router->get('/configure', [LandingController::class, 'index']);
$router->get('/configure/vps', [LandingController::class, 'vps']);
$router->get('/configure/minecraft', [LandingController::class, 'minecraft']);
$router->post('/api/pricing/calculate', [LandingController::class, 'calculateLivePrice']);
$router->get('/api/pricing/rates', [LandingController::class, 'getRates']);

// مسیر مستقیم ویزارد نصب پایگاه داده
$router->any('/setup', function () {
    require_once dirname(__DIR__) . '/setup.php';
});
$router->any('/setup.php', function () {
    require_once dirname(__DIR__) . '/setup.php';
});
