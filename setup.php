<?php
/**
 * vnserver - Web Database Setup & Migration Wizard
 * دستیار تحت وب تست، اتصال و راه‌اندازی خودکار جداول دیتابیس vnserver
 * سازگاری کامل با cPanel، لایت‌اسپید، آپاچی و کلودفلر/آروان‌کلاد
 */

if (!defined('VNSERVER_EXEC')) {
    define('VNSERVER_EXEC', true);
}

ini_set('display_errors', '0');
error_reporting(E_ALL);

$credentialsFile = __DIR__ . '/config/database_credentials.php';
$lockFile        = __DIR__ . '/config/installed.lock';
$isLocked        = file_exists($lockFile);

if ($isLocked || file_exists($credentialsFile)) {
    $standaloneTitle = 'پایگاه داده قبلاً تنظیم شده است';
    $statusMessage = 'تنظیمات اتصال پایگاه داده ثبت شده است.';
    $statusLinks = ['/' => 'صفحهٔ اصلی'];
    require __DIR__ . '/views/layout/status.php';
    exit;
}

$host     = trim($_POST['db_host'] ?? 'localhost');
$port     = trim($_POST['db_port'] ?? '3306');
$dbName   = trim($_POST['db_name'] ?? '');
$dbUser   = trim($_POST['db_user'] ?? '');
$dbPass   = $_POST['db_pass'] ?? '';

$errorMessage   = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($host) || empty($dbName) || empty($dbUser) || !filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])) {
        $errorMessage = 'لطفاً هاست، نام پایگاه داده و نام کاربری MySQL را وارد فرمایید.';
    } else {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbName);
            $pdo = new PDO($dsn, $dbUser, $dbPass, $options);

            // اجرای اسکریپت ساخت جداول و نرخ‌های اولیه
            $schemaFile = __DIR__ . '/database_vnserver.sql';
            $sqlContent = is_readable($schemaFile) ? file_get_contents($schemaFile) : false;
            if (!$sqlContent) {
                throw new RuntimeException('Schema file missing');
            }
            runSqlStatements($pdo, $sqlContent);

            // ذخیره فایل اطلاعات اعتباری
            $credContent = "<?php\n"
                . "/**\n * vnserver Database Credentials\n * Generated automatically by setup wizard\n */\n"
                . "define('DB_HOST', " . var_export($host, true) . ");\n"
                . "define('DB_PORT', " . var_export($port, true) . ");\n"
                . "define('DB_NAME', " . var_export($dbName, true) . ");\n"
                . "define('DB_USER', " . var_export($dbUser, true) . ");\n"
                . "define('DB_PASS', " . var_export($dbPass, true) . ");\n"
                . "define('DB_CHARSET', 'utf8mb4');\n"
                . "define('DB_PREFIX', 'vn_');\n";

            if (!is_dir(__DIR__ . '/config')) {
                @mkdir(__DIR__ . '/config', 0755, true);
            }
            if (file_put_contents($credentialsFile, $credContent, LOCK_EX) === false
                || file_put_contents($lockFile, date('Y-m-d H:i:s'), LOCK_EX) === false) {
                throw new RuntimeException('ذخیره تنظیمات نصب ممکن نبود.');
            }

            $successMessage = 'ارتباط با موفقیت برقرار شد، کلیه جداول و داده‌های نرخ‌های سخت‌افزار ایجاد گردیدند!';
        } catch (RuntimeException $e) {
            error_log('vnserver setup failed: ' . $e->getMessage());
            $errorMessage = 'راه‌اندازی پایگاه داده انجام نشد. تنظیمات اتصال و گزارش خطای سرور را بررسی کنید.';
        }
    }
}

/**
 * اجرای قطعه‌قطعه کدهای SQL به صورت ایمن
 */
function runSqlStatements(PDO $pdo, string $sql): void
{
    // حذف کامنت‌های چندخطی
    $sql = preg_replace('!/\*.*?\*/!s', '', $sql);
    $lines = explode("\n", $sql);
    $query = '';

    foreach ($lines as $line) {
        $trimmed = trim($line);
        // نادیده گرفتن کامنت‌های تک‌خطی
        if ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '#') === 0) {
            continue;
        }

        $query .= $line . "\n";
        if (substr(rtrim($trimmed), -1) === ';') {
            $pdo->exec($query);
            $query = '';
        }
    }

    if (trim($query) !== '') {
        $pdo->exec($query);
    }
}
$standaloneTitle = 'راه‌اندازی پایگاه داده';
require __DIR__ . '/views/layout/standalone.php';
?>
<main class="login-card setup-card">
    <img src="/assets/images/logo.png" width="56" height="56" alt="ونوکس سرور">
    <h1>راه‌اندازی پایگاه داده</h1>
    <p>مشخصات اتصال MySQL را وارد کنید. در cPanel، نام پایگاه داده و نام کاربری معمولاً پیشوند حساب هاست دارند.</p>

    <?php if ($errorMessage): ?>
        <div class="login-error" role="alert">
            <strong>خطا:</strong> <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($successMessage): ?>
        <div class="setup-success" role="status">
            <h3 style="font-size: 1rem; margin-bottom: 6px;">راه‌اندازی کامل شد</h3>
            <p><?= htmlspecialchars($successMessage) ?></p>
            <a href="/" class="panel-button">
                ورود به صفحه اصلی vnserver &larr;
            </a>
        </div>
    <?php else: ?>
        <form method="POST">
            <div class="setup-grid">
                <div class="form-group">
                    <label for="db_host">آدرس سرور MySQL (Host):</label>
                    <input type="text" name="db_host" id="db_host" class="panel-field" dir="ltr" value="<?= htmlspecialchars($host) ?>" required>
                </div>
                <div class="form-group">
                    <label for="db_port">پورت:</label>
                    <input type="text" name="db_port" id="db_port" class="panel-field" dir="ltr" value="<?= htmlspecialchars($port) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="db_name">نام دیتابیس (Database Name):</label>
                <input type="text" name="db_name" id="db_name" class="panel-field" dir="ltr" placeholder="مثال: venux_vnserver" value="<?= htmlspecialchars($dbName) ?>" required>
            </div>

            <div class="form-group">
                <label for="db_user">نام کاربری دیتابیس (Username):</label>
                <input type="text" name="db_user" id="db_user" class="panel-field" dir="ltr" placeholder="مثال: venux_user" value="<?= htmlspecialchars($dbUser) ?>" required>
            </div>

            <div class="form-group">
                <label for="db_pass">رمز عبور کاربر دیتابیس (Password):</label>
                <input type="password" name="db_pass" id="db_pass" class="panel-field" dir="ltr" placeholder="رمز عبور دیتابیس در cPanel">
            </div>

            <button type="submit" class="panel-button">
                تست اتصال و نصب خودکار دیتابیس
            </button>
        </form>
    <?php endif; ?>
</main>

</body>
</html>
