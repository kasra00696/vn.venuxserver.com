<?php
/**
 * vnserver - Venux Core Bridge Configuration & Security Constants
 * پیکربندی اتصال به هسته مرکزی ونوکس و کلیدهای امنیتی پنل مخفی ادمین
 */

if (!defined('VNSERVER_EXEC')) {
    define('VNSERVER_EXEC', true);
}

// ۱. آدرس هسته مرکزی ونوکس
if (!defined('VENUX_CORE_URL')) {
    $envCoreUrl = getenv('VENUX_CORE_URL');
    if ($envCoreUrl) {
        define('VENUX_CORE_URL', rtrim($envCoreUrl, '/'));
    } else {
        define('VENUX_CORE_URL', 'https://core.venuxserver.com');
    }
}

// ۲. مشخصات شناسایی سیستم vnserver در هسته
if (!defined('VENUX_CLIENT_ID')) {
    define('VENUX_CLIENT_ID', 'vnserver');
}

if (!defined('VENUX_API_SECRET')) {
    $secret = getenv('VENUX_API_SECRET') ?: '';
    $localSecret = (getenv('VNSERVER_CONFIG_DIR') ?: __DIR__) . '/core_secrets.local.php';
    if ($secret === '' && is_file($localSecret)) {
        $secret = require $localSecret;
    }
    define('VENUX_API_SECRET', is_string($secret) ? trim($secret) : '');
    unset($secret, $localSecret);
}

// ۳. زمان انتظار درخواست‌های شبکه به هسته (ثانیه)
if (!defined('VENUX_CORE_TIMEOUT')) {
    define('VENUX_CORE_TIMEOUT', 15);
}

// ۴. مسیر کاملاً مخفی و امن پنل مدیریت (Hidden Security Admin Route)
// مسیر عمومی /admin کاملاً مسدود و ۴۰۴ می‌شود و تنها این آدرس فعال خواهد بود
if (!defined('ADMIN_SECRET_SLUG')) {
    define('ADMIN_SECRET_SLUG', getenv('ADMIN_SECRET_SLUG') ?: 'vx-manage-x79');
}

// رمز امنیتی دوم (PIN Gate) جهت ورود به محیط ادمین
if (!defined('ADMIN_GATE_PIN')) {
    define('ADMIN_GATE_PIN', getenv('VNSERVER_ADMIN_PIN') ?: '');
}

if (!defined('VNSERVER_BASE_URL')) {
    define('VNSERVER_BASE_URL', rtrim(getenv('VNSERVER_BASE_URL') ?: 'https://new.venuxserver.com', '/'));
}

if (!defined('VENUX_SSO_LOGIN_URL')) {
    define('VENUX_SSO_LOGIN_URL', '/auth/login');
}

if (!defined('VENUX_SSO_REGISTER_URL')) {
    define('VENUX_SSO_REGISTER_URL', '/auth/register');
}
