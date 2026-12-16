<?php
/**
 * vnserver - Next-Generation Modular Hosting & Infrastructure Automation
 * Front Controller & Application Entry Point
 * VenuxServer Ecosystem (https://venuxserver.com)
 */

define('VNSERVER_EXEC', true);

// بافر خروجی جهت جلوگیری از هرگونه خطای Headers Already Sent
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => 1,
        'cookie_secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || in_array($_SERVER['SERVER_NAME'] ?? '', ['new.venuxserver.com', 'venuxserver.com'], true),
        'cookie_samesite' => 'Lax',
    ]);
}

// فعال‌سازی نمایش خطاها جهت عیب‌یابی شفاف و ممانعت از صفحه خاکستری HTTP 500
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'");
if (preg_match('~^/(admin|client|order|auth|api)(/|$)~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
}
error_reporting(E_ALL);

require_once __DIR__ . '/core/bootstrap.php';

use VnServer\Core\Router;

try {
    $router = new Router();

    require __DIR__ . '/routes/public.php';
    require __DIR__ . '/routes/orders.php';
    require __DIR__ . '/routes/auth.php';
    require __DIR__ . '/routes/client.php';
    require __DIR__ . '/routes/admin.php';

    // اجرای روتر و تحویل خروجی
    $router->dispatch();

} catch (\Throwable $e) {
    if (ob_get_level() > 0) {
        ob_clean();
    }

    http_response_code(500);

    // فقط در صورتی که جداول دیتابیس واقعاً ایجاد نشده باشند ویزارد را پیشنهاد دهد
    $isDbNotInstalled = (
        strpos($e->getMessage(), "doesn't exist") !== false || 
        strpos($e->getMessage(), 'Base table or view not found') !== false ||
        strpos($e->getMessage(), 'Unknown database') !== false
    );
    error_log((string)$e);
    $standaloneTitle = 'خطا در پردازش درخواست';
    $statusMessage = $isDbNotInstalled
        ? 'پایگاه داده هنوز راه‌اندازی نشده است.'
        : 'درخواست انجام نشد. کمی بعد دوباره تلاش کنید.';
    $statusLinks = $isDbNotInstalled ? ['/setup.php' => 'راه‌اندازی پایگاه داده'] : ['/' => 'بازگشت به سایت'];
    require __DIR__ . '/views/layout/status.php';
}

ob_end_flush();

