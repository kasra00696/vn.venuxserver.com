<?php

use VnServer\Controllers\LandingController;
use VnServer\Core\PublicSite;

foreach ($landingPaths ?? PublicSite::paths() as $path) {
    $slug = ltrim($path, '/');
    $handler = static fn() => LandingController::show($slug);
    $router->get($path, $handler)->head($path, $handler);
}
$redirectHosting = static function (): void {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: /app-servers' . ($query !== '' ? '?' . $query : ''), true, 301);
};
$router->get('/hosting', $redirectHosting)->head('/hosting', $redirectHosting);
$router->get('/sitemap.xml', [PublicSite::class, 'sitemap']);
$router->get('/robots.txt', [PublicSite::class, 'robots']);
$router->get('/api/landing/offers', static fn() => LandingController::offers([]));
$router->get('/api/landing/offers/{slug}', [LandingController::class, 'offers']);
$router->post('/api/landing/analytics', [\VnServer\Core\VisitorAnalytics::class, 'receive']);
$router->post('/api/pricing/calculate', [LandingController::class, 'calculateLivePrice']);

// مسیر مستقیم ویزارد نصب پایگاه داده
$router->any('/setup', function () {
    require_once dirname(__DIR__) . '/setup.php';
});
$router->any('/setup.php', function () {
    require_once dirname(__DIR__) . '/setup.php';
});
