<?php
/**
 * vnserver - Next-Generation Modular Hosting & Infrastructure Automation
 * Front Controller & Application Entry Point
 * VenuxServer Ecosystem (https://venuxserver.com)
 */

define('VNSERVER_EXEC', true);

// بافر خروجی جهت جلوگیری از هرگونه خطای Headers Already Sent
ob_start();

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
use VnServer\Core\PublicSite;
use VnServer\Core\ClientSessions;

$publicLanding = false;
try {
    $requestPath = Router::requestPath();
    $publicLanding = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)
        && in_array($requestPath, PublicSite::paths(), true);
    $landingOffersRequest = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
        && ($requestPath === '/api/landing/offers' || str_starts_with($requestPath, '/api/landing/offers/'));
    $analyticsRequest = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $requestPath === '/api/landing/analytics';
    $hasSessionCookie = isset($_COOKIE[session_name()]);

    if (!$landingOffersRequest && !$analyticsRequest && session_status() === PHP_SESSION_NONE && (!$publicLanding || $hasSessionCookie)) {
        session_start([
            'use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => 1,
            'cookie_secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || in_array($_SERVER['SERVER_NAME'] ?? '', ['new.venuxserver.com', 'venuxserver.com'], true),
            'cookie_samesite' => 'Lax', 'cookie_domain' => '',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        if ($publicLanding) {
            try {
                if (!empty($_SESSION['venux_user'])) {
                    \VnServer\Core\Database::getInstance(false, 2);
                    ClientSessions::refreshCurrent();
                }
                session_write_close();
            } catch (\Exception $error) {
                session_abort();
                $_SESSION = [];
            }
        } elseif (!$landingOffersRequest && !$analyticsRequest && $requestPath !== '/auth/logout') {
            ClientSessions::refreshCurrent();
        }
    }

    $router = new Router();

    // Only the catalog-validated path can become a landing template.
    $landingPaths = $publicLanding ? [$requestPath] : [];
    $section = explode('/', $requestPath, 3)[1];
    $routeFile = $publicLanding ? 'public' : match ($section) {
        'admin' => 'admin',
        'client', 'ticket-attachments' => 'client',
        'auth' => 'auth',
        'order' => 'orders',
        default => 'public',
    };
    $customerRequest = in_array($routeFile, ['client', 'orders'], true)
        && $section !== 'ticket-attachments' && $requestPath !== '/order/callback'
        && !preg_match('~^/client/news(?:/|$)~D', $requestPath);
    if ($customerRequest && ClientSessions::verifyCurrent() === 'unavailable') {
        require __DIR__ . '/views/client/core_unavailable.php';
    } else {
        require __DIR__ . '/routes/' . $routeFile . '.php';
        $router->dispatch();
    }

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
    require __DIR__ . '/views/errors/500.php';
}

if ($publicLanding && empty($_SESSION['venux_user']) && http_response_code() === 200 && !ini_get('zlib.output_compression')) {
    $html = ob_get_clean();
    echo PublicSite::compressLanding($html);
} else {
    ob_end_flush();
}

if ($publicLanding && http_response_code() === 200) {
    \VnServer\Core\VisitorAnalytics::captureBot($requestPath);
}

