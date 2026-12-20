<?php
/**
 * vnserver - Database Configuration & PDO Factory
 * معماری مدرن و ماژولار ونوکس سرور - ارتباط امن و پایدار با دیتابیس vnserver
 */

if (!defined('VNSERVER_EXEC')) {
    define('VNSERVER_EXEC', true);
}

// ۱. بارگذاری فایل اطلاعات اعتباری اختصاصی (در صورت وجود)
$credentialsFile = (getenv('VNSERVER_CONFIG_DIR') ?: __DIR__) . '/database_credentials.php';
if (file_exists($credentialsFile)) {
    require_once $credentialsFile;
}

// ۲. بررسی متغیرهای محیطی یا پیش‌فرض‌ها در صورت تعریف نشدن
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: '');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: '');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');
if (!defined('DB_PREFIX')) define('DB_PREFIX', 'vn_');

/**
 * دریافت اتصال فعال PDO به دیتابیس MySQL با مدیریت خطای استاندارد
 *
 * @return PDO
 */
function getVnDatabaseConnection(bool $redirectOnFailure = true, ?int $connectTimeout = null): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    // اگر مشخصات دیتابیس هنوز تنظیم نشده است، هدایت به ویزارد نصب
    if (empty(DB_NAME) || empty(DB_USER)) {
        if (!$redirectOnFailure) {
            throw new \RuntimeException('Database credentials are not configured.');
        }
        handleUnconfiguredDatabase("مشخصات پایگاه داده تنظیم نشده است.");
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci"
    ];

    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = true;
    }
    if ($connectTimeout !== null) {
        $options[PDO::ATTR_TIMEOUT] = $connectTimeout;
    }

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if (!$redirectOnFailure) {
            throw $e;
        }
        // اگر دیتابیس پیدا نشد یا پسورد اشتباه بود، صفحه هدایت هوشمند به setup نمایش داده می‌شود
        handleUnconfiguredDatabase("خطا در اتصال به پایگاه داده MySQL: " . $e->getMessage());
    }

    return $pdo;
}

/**
 * نمایش صفحه راهنمای اتصال به دیتابیس و هدایت به setup.php
 */
function handleUnconfiguredDatabase(string $errorDetail): void
{
    $currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($currentScript === 'setup.php' || (isset($_GET['setup']) && $_GET['setup'] == 1)) {
        return;
    }

    if (php_sapi_name() === 'cli') {
        echo "\n[ERROR] Database is not configured.\nPlease run setup: php setup.php\nError: {$errorDetail}\n";
        exit(1);
    }

    // اگر درخواست تحت وب است و فایل setup.php وجود دارد
    if (file_exists(dirname(__DIR__) . '/setup.php')) {
        header('Location: /setup.php');
        exit;
    }

    http_response_code(503);
    echo '<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><title>اتصال پایگاه داده</title><style>body{font-family:sans-serif;background:#090d16;color:#f8fafc;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;} .box{background:#0f172a;border:1px solid #1e293b;padding:30px;border-radius:16px;max-width:500px;text-align:center;} a{display:inline-block;margin-top:15px;background:#0ea5e9;color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none;}</style></head><body><div class="box"><h2>پایگاه داده متصل نیست</h2><p>' . htmlspecialchars($errorDetail) . '</p><a href="/setup.php">ورود به ویزارد تنظیم دیتابیس &larr;</a></div></body></html>';
    exit;
}
