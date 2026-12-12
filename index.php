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
    session_start();
}

// فعال‌سازی نمایش خطاها جهت عیب‌یابی شفاف و ممانعت از صفحه خاکستری HTTP 500
ini_set('display_errors', '0');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// لودر خودکار ماژول‌ها و کلاس‌های فریمورک بر اساس PSR-4 استاندارد
spl_autoload_register(function ($class) {
    $prefix = 'VnServer\\';
    $baseDir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $parts = explode('\\', $relativeClass);

    // نگاشت نام لایه‌ها به دایرکتوری‌های واقعی
    $first = strtolower(array_shift($parts));
    if ($first === 'core') {
        $path = $baseDir . 'core/' . implode('/', $parts) . '.php';
    } elseif ($first === 'controllers') {
        $path = $baseDir . 'controllers/' . implode('/', $parts) . '.php';
    } elseif ($first === 'modules') {
        $moduleName = strtolower(array_shift($parts));
        $className = array_shift($parts);
        $path = $baseDir . 'modules/' . $moduleName . '/' . $className . '.php';
    } else {
        $path = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    }

    if (file_exists($path)) {
        require_once $path;
    }
});

// بارگذاری فایل‌های پیکربندی پایه
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/core_config.php';

use VnServer\Core\Router;
use VnServer\Controllers\LandingController;
use VnServer\Controllers\OrderController;
use VnServer\Controllers\ClientController;
use VnServer\Controllers\AdminController;

try {
    $router = new Router();

    // ==========================================
    // ۱. مسیرهای صفحات لندینگ اختصاصی (3 Dedicated Landing Pages)
    // ==========================================
    foreach (\VnServer\Core\PublicSite::paths() as $path) {
        $router->get($path, [LandingController::class, 'service']);
    }
    $router->get('/sitemap.xml', [\VnServer\Core\PublicSite::class, 'sitemap']);
    $router->get('/robots.txt', [\VnServer\Core\PublicSite::class, 'robots']);
    $router->get('/configure', [LandingController::class, 'index']);
    $router->get('/configure/vps', [LandingController::class, 'vps']);
    $router->get('/configure/minecraft', [LandingController::class, 'minecraft']);
    $router->post('/api/pricing/calculate', [LandingController::class, 'calculateLivePrice']);
    $router->get('/api/pricing/rates', [LandingController::class, 'getRates']);

    // مسیر مستقیم ویزارد نصب پایگاه داده
    $router->any('/setup', function () {
        require_once __DIR__ . '/setup.php';
    });
    $router->any('/setup.php', function () {
        require_once __DIR__ . '/setup.php';
    });

    // ==========================================
    // ۲. ثبت سفارش، اسلایدر و پرداخت (Orders & Provisioning)
    // ==========================================
    $router->get('/order/checkout', [OrderController::class, 'checkout']);
    $router->post('/order/process', [OrderController::class, 'process']);
    $router->get('/order/callback', [OrderController::class, 'callback']);

    // ==========================================
    // ۳. احراز هویت متمرکز (Venux Core)
    // ==========================================
    $router->get('/auth/login', [ClientController::class, 'startLogin']);
    $router->post('/auth/login', [ClientController::class, 'startLogin']);
    $router->get('/auth/register', [ClientController::class, 'startRegister']);
    $router->post('/auth/register', [ClientController::class, 'startRegister']);
    $router->get('/auth/forgot-password', [ClientController::class, 'forgotPassword']);
    $router->post('/auth/forgot-password', [ClientController::class, 'forgotPassword']);
    $router->get('/auth/callback', [ClientController::class, 'authCallback']);
    $router->get('/auth/logout', [ClientController::class, 'logout']);

    // ==========================================
    // ۴. پرتال کاربری مشتری (Client Portal)
    // ==========================================
    $router->get('/client', [ClientController::class, 'dashboard']);
    $router->get('/client/dashboard', [ClientController::class, 'dashboard']);
    $router->get('/client/store', [ClientController::class, 'store']);
    $router->get('/client/store/custom', [ClientController::class, 'customStore']);
    $router->post('/client/store/checkout', [ClientController::class, 'storeCheckout']);
    $router->get('/client/services', [ClientController::class, 'services']);
    $router->get('/client/services/{id}', [ClientController::class, 'serviceDetail']);
    $router->post('/client/services/{id}/action/{action}', [ClientController::class, 'performServiceAction']);

    // تیکتینگ مشتری
    $router->get('/ticket-attachments/{id}', [ClientController::class, 'downloadTicketAttachment']);
    $router->get('/client/tickets', [ClientController::class, 'tickets']);
    $router->get('/client/tickets/new', [ClientController::class, 'newTicketForm']);
    $router->post('/client/tickets/new', [ClientController::class, 'submitNewTicket']);
    $router->get('/client/tickets/{id}', [ClientController::class, 'ticketDetail']);
    $router->post('/client/tickets/{id}/reply', [ClientController::class, 'replyTicket']);

    // فاکتورهای مشتری
    $router->post('/client/orders/{id}/pay', [OrderController::class, 'resumePayment']);
    $router->get('/client/invoices', [ClientController::class, 'invoices']);
    $router->get('/client/wallet/topup', [ClientController::class, 'walletTopup']);
    $router->post('/client/wallet/topup', [ClientController::class, 'walletTopup']);
    $router->post('/client/invoices/{id}/pay', [ClientController::class, 'payRenewal']);

    // اخبار و اطلاعیه‌های مشتری
    $router->get('/client/news', [ClientController::class, 'news']);
    $router->get('/client/news/{id}', [ClientController::class, 'newsDetail']);

    // مشخصات و پروفایل کاربر (مشخصات من)
    $router->get('/client/profile', [ClientController::class, 'profile']);
    $router->post('/client/profile', [ClientController::class, 'updateProfile']);

    // ==========================================
    // ۵. پنل مدیریت مرکزی (Master Admin Panel - Hidden & Secure)
    // ==========================================
    $adminSlug = 'admin';

    // ورود و مدیریت حساب‌های مدیران
    $router->get('/' . $adminSlug . '/login', [AdminController::class, 'loginGate']);
    $router->post('/' . $adminSlug . '/login', [AdminController::class, 'loginGate']);
    $router->get('/admin/accounts', [AdminController::class, 'accounts']);
    $router->post('/admin/accounts', [AdminController::class, 'accounts']);
    $router->get('/vx-manage-x79/login', static function (): void {
        header('Location: /admin/login', true, 302);
    });
    $router->post('/' . $adminSlug . '/logout', [AdminController::class, 'logout']);

    // مسیرهای اختصاصی مدیریت زیرساخت vnserver
    $router->get('/' . $adminSlug, [AdminController::class, 'dashboard']);
    $router->get('/' . $adminSlug . '/config', [AdminController::class, 'config']);
    $router->post('/' . $adminSlug . '/config/save', [AdminController::class, 'saveConfig']);
    $router->get('/' . $adminSlug . '/servers', [AdminController::class, 'servers']);
    $router->post('/' . $adminSlug . '/servers/save', [AdminController::class, 'saveServer']);
    $router->post('/' . $adminSlug . '/servers/delete', [AdminController::class, 'deleteServer']);
    $router->post('/' . $adminSlug . '/servers/test-connection', [AdminController::class, 'testServerConnection']);
    $router->get('/' . $adminSlug . '/logs', [AdminController::class, 'logs']);
    $router->post('/' . $adminSlug . '/logs/clear', [AdminController::class, 'clearLogs']);
    $router->get('/' . $adminSlug . '/health', [AdminController::class, 'health']);
    $router->get('/' . $adminSlug . '/rates', [AdminController::class, 'rates']);
    $router->post('/' . $adminSlug . '/rates/update', [AdminController::class, 'updateRates']);
    $router->post('/' . $adminSlug . '/pricing-templates/save', [AdminController::class, 'savePricingTemplate']);
    $router->post('/' . $adminSlug . '/pricing-templates/delete', [AdminController::class, 'deletePricingTemplate']);
    $router->get('/' . $adminSlug . '/products', [AdminController::class, 'products']);
    $router->post('/' . $adminSlug . '/products/save', [AdminController::class, 'saveProduct']);
    $router->post('/' . $adminSlug . '/products/delete', [AdminController::class, 'deleteProduct']);
    $router->post('/' . $adminSlug . '/products/groups/save', [AdminController::class, 'saveGroup']);
    $router->post('/' . $adminSlug . '/products/groups/delete', [AdminController::class, 'deleteGroup']);
    $router->get('/' . $adminSlug . '/modules/{module}/{endpoint}', [AdminController::class, 'liveModuleData']);
    $router->get('/' . $adminSlug . '/services', [AdminController::class, 'services']);
    $router->post('/' . $adminSlug . '/services/{id}/action/{action}', [AdminController::class, 'serviceAction']);
    $router->get('/admin/customers', [AdminController::class, 'customers']);
    $router->post('/admin/orders/{id}/deliver', [AdminController::class, 'deliverOrder']);
    $router->post('/' . $adminSlug . '/orders/{id}/review', [AdminController::class, 'reviewOrder']);
    $router->get('/' . $adminSlug . '/tickets', [AdminController::class, 'tickets']);
    $router->get('/' . $adminSlug . '/tickets/{id}', [AdminController::class, 'ticketDetail']);
    $router->post('/' . $adminSlug . '/tickets/{id}/reply', [AdminController::class, 'replyTicket']);
    $router->get('/' . $adminSlug . '/discounts', [AdminController::class, 'discounts']);
    $router->post('/' . $adminSlug . '/discounts/save', [AdminController::class, 'saveDiscount']);
    $router->post('/' . $adminSlug . '/discounts/delete', [AdminController::class, 'deleteDiscount']);

    // مدیریت دپارتمان‌های تیکتینگ
    $router->get('/' . $adminSlug . '/departments', [AdminController::class, 'departments']);
    $router->post('/' . $adminSlug . '/departments/save', [AdminController::class, 'saveDepartment']);
    $router->post('/' . $adminSlug . '/departments/delete', [AdminController::class, 'deleteDepartment']);

    // مدیریت سیستم‌عامل‌ها و تمپلیت‌ها
    $router->get('/' . $adminSlug . '/os-templates', [AdminController::class, 'osTemplates']);
    $router->post('/' . $adminSlug . '/os-templates/save', [AdminController::class, 'saveOsTemplate']);
    $router->post('/' . $adminSlug . '/os-templates/delete', [AdminController::class, 'deleteOsTemplate']);

    // مدیریت اخبار و اطلاعیه‌ها
    $router->get('/' . $adminSlug . '/news', [AdminController::class, 'news']);
    $router->post('/' . $adminSlug . '/news/save', [AdminController::class, 'saveNews']);
    $router->post('/' . $adminSlug . '/news/delete', [AdminController::class, 'deleteNews']);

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

