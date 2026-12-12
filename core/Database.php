<?php
/**
 * vnserver - Database Singleton & Query Helper
 * فراهم‌کننده دسترسی شی‌گرا، سریع و ایمن به پایگاه داده با Prepared Statements
 */

namespace VnServer\Core;

use PDO;
use PDOStatement;
use Exception;

class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        require_once dirname(__DIR__) . '/config/database.php';
        $this->pdo = getVnDatabaseConnection();
        $this->ensureSchema();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * اجرای یک کوئری با مقادیر آماده (Prepared Statement)
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (Exception $e) {
            error_log("Database Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            throw $e;
        }
    }

    /**
     * دریافت یک رکورد
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * دریافت لیست رکوردها
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * دریافت مقدار یک ستون واحد
     */
    public function fetchColumn(string $sql, array $params = [], int $colIndex = 0)
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn($colIndex);
    }

    /**
     * درج سریع یک سطر در جدول و بازگرداندن شناسه ثبت‌شده
     */
    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $fields = implode('`, `', $columns);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = "INSERT INTO `{$table}` (`{$fields}`) VALUES ({$placeholders})";
        $this->query($sql, array_values($data));

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * به‌روزرسانی سطرها در جدول با شرط
     */
    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $setClauses = [];
        $values = [];

        foreach ($data as $column => $value) {
            $setClauses[] = "`{$column}` = ?";
            $values[] = $value;
        }

        $sql = "UPDATE `{$table}` SET " . implode(', ', $setClauses) . " WHERE {$where}";
        $stmt = $this->query($sql, array_merge($values, $whereParams));

        return $stmt->rowCount();
    }

    /**
     * حذف سطرها
     */
    public function delete(string $table, string $where, array $whereParams = []): int
    {
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        $stmt = $this->query($sql, $whereParams);
        return $stmt->rowCount();
    }

    /**
     * شروع تراکنش مالی/سیستمی
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * اطمینان از وجود جداول پایه vnserver در صورت راه‌اندازی تازه
     */
    private function ensureSchema(): void
    {
        try {
            $check = $this->pdo->query("SELECT 1 FROM `vn_resource_rates` LIMIT 1");
            if (!$check) {
                $this->loadSchemaFile();
            }
        } catch (\Throwable $t) {
            $this->loadSchemaFile();
        }

        $this->ensureLifecycleSchema();

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS vn_admin_users (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(64) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            must_change_password TINYINT(1) NOT NULL DEFAULT 0,
            session_version INT UNSIGNED NOT NULL DEFAULT 1,
            `role` ENUM('full', 'support') NOT NULL DEFAULT 'full',
            department_ids JSON NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureColumns('vn_admin_users', [
            'role' => "ENUM('full', 'support') NOT NULL DEFAULT 'full'",
            'department_ids' => 'JSON NULL',
            'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
        ]);

        // تضمین وجود جداول سرورهای ماژول، لاگ‌های سیستم و گروه‌های محصولات
        try {
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `vn_module_servers` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(150) NOT NULL,
              `module` VARCHAR(50) NOT NULL,
              `hostname` VARCHAR(255) NOT NULL,
              `ip_address` VARCHAR(45) NULL,
              `port` INT UNSIGNED NOT NULL DEFAULT 443,
              `is_ssl` TINYINT(1) NOT NULL DEFAULT 1,
              `api_key` VARCHAR(255) NOT NULL,
              `api_secret` TEXT NULL,
              `max_accounts` INT UNSIGNED NOT NULL DEFAULT 100,
              `current_accounts` INT UNSIGNED NOT NULL DEFAULT 0,
              `status` ENUM('active', 'disabled', 'error') NOT NULL DEFAULT 'active',
              `last_ping_ms` INT NULL,
              `last_ping_at` DATETIME NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              INDEX `idx_servers_module` (`module`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `vn_system_logs` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `channel` VARCHAR(50) NOT NULL DEFAULT 'system',
              `level` ENUM('info', 'warning', 'error', 'debug') NOT NULL DEFAULT 'info',
              `message` VARCHAR(255) NOT NULL,
              `details` TEXT NULL,
              `ip_address` VARCHAR(45) NULL,
              `user_id` BIGINT UNSIGNED NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              INDEX `idx_syslog_channel` (`channel`),
              INDEX `idx_syslog_level` (`level`),
              INDEX `idx_syslog_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            // جدول گروه‌های محصولات (Product Groups)
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `vn_product_groups` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(150) NOT NULL,
              `slug` VARCHAR(100) NOT NULL UNIQUE,
              `headline` VARCHAR(255) NULL,
              `description` TEXT NULL,
              `allow_custom_specs` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'امکان ساخت سرور اختصاصی سفارشی',
              `custom_pricing_template_id` INT UNSIGNED NULL COMMENT 'تمپلیت نرخ برای محاسبه سرور اختصاصی',
              `module` VARCHAR(50) NOT NULL DEFAULT 'virtualizor' COMMENT 'ماژول پیش‌فرض گروه',
              `server_id` INT UNSIGNED NULL COMMENT 'سرور پیش‌فرض گروه',
              `icon` VARCHAR(50) DEFAULT 'server',
              `sort_order` INT NOT NULL DEFAULT 0,
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            // ارتقای ساختار جدول vn_product_groups در صورت نبود فیلدهای سرویس اختصاصی
            try {
                $grpColsStmt = $this->pdo->query("SHOW COLUMNS FROM `vn_product_groups`");
                $grpCols = $grpColsStmt ? $grpColsStmt->fetchAll(\PDO::FETCH_COLUMN) : [];

                if (!in_array('allow_custom_specs', $grpCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_product_groups` ADD `allow_custom_specs` TINYINT(1) NOT NULL DEFAULT 0 AFTER `description`");
                }
                if (!in_array('custom_pricing_template_id', $grpCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_product_groups` ADD `custom_pricing_template_id` INT UNSIGNED NULL AFTER `allow_custom_specs`");
                }
                if (!in_array('module', $grpCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_product_groups` ADD `module` VARCHAR(50) NOT NULL DEFAULT 'virtualizor' AFTER `custom_pricing_template_id`");
                }
                if (!in_array('server_id', $grpCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_product_groups` ADD `server_id` INT UNSIGNED NULL AFTER `module`");
                }
            } catch (\Throwable $gtc) {}

            // درج اولیه گروه‌ها فقط یک‌بار (عدم درج مجدد در صورت حذف توسط ادمین)
            try {
                $seeded = $this->pdo->query("SELECT `setting_value` FROM `vn_settings` WHERE `setting_key` = 'groups_seeded'")->fetchColumn();
                if (!$seeded) {
                    $groupCount = (int)$this->pdo->query("SELECT COUNT(*) FROM `vn_product_groups`")->fetchColumn();
                    if ($groupCount === 0) {
                        $this->pdo->exec("INSERT INTO `vn_product_groups` (`name`, `slug`, `headline`, `icon`, `sort_order`, `is_active`) VALUES
                            ('سرور مجازی ابری (KVM Cloud VPS)', 'cloud-vps', 'زیرساخت ابری با منابع اختصاصی و هارد پرسرعت NVMe Gen4', 'cloud', 1, 1),
                            ('گیم‌سرور ماینکرفت (Minecraft Servers)', 'minecraft-servers', 'سرورهای بهینه‌شده با پردازنده Ryzen 9 و پنل پتروداکتیل', 'gamepad-2', 2, 1)
                        ;");
                    }
                    $this->pdo->exec("INSERT INTO `vn_settings` (`setting_key`, `setting_value`) VALUES ('groups_seeded', '1') ON DUPLICATE KEY UPDATE `setting_value` = '1'");
                }
            } catch (\Throwable $gt) {}

            // جدول تمپلیت‌های نرخ منابع سخت‌افزاری و قیمت‌گذاری (Pricing Templates)
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS `vn_pricing_templates` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(150) NOT NULL COMMENT 'نام نمایشی شخصی‌سازی‌شده تمپلیت',
              `slug` VARCHAR(100) NOT NULL UNIQUE COMMENT 'شناسه تمپلیت',
              `description` VARCHAR(255) NULL,
              `is_free` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'سوئیچ کاملاً رایگان',
              `rate_cpu_core_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'نرخ هر هسته پردازنده به ریال',
              `rate_ram_gb_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'نرخ هر گیگابایت رم به ریال',
              `rate_disk_nvme_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'نرخ هر گیگابایت دیسک NVMe به ریال',
              `rate_disk_ssd_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'نرخ هر گیگابایت دیسک SSD به ریال',
              `rate_extra_ip_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'نرخ هر آی‌پی اضافه به ریال',
              `base_fee_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'هزینه پایه ماهانه به ریال',
              `price_monthly_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت ۱ ماهه ریال',
              `price_quarterly_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت ۳ ماهه ریال',
              `price_semiannual_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت ۶ ماهه ریال',
              `price_annual_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت ۱۲ ماهه ریال',
              `price_onetime_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت یک‌بار پرداخت ریال',
              `is_onetime` TINYINT(1) NOT NULL DEFAULT 0,
              `is_active` TINYINT(1) NOT NULL DEFAULT 1,
              `sort_order` INT NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

            // ارتقای ساختار ستون‌های جدول vn_pricing_templates
            try {
                $tmplColsStmt = $this->pdo->query("SHOW COLUMNS FROM `vn_pricing_templates`");
                $tmplCols = $tmplColsStmt ? $tmplColsStmt->fetchAll(\PDO::FETCH_COLUMN) : [];

                if (!in_array('is_free', $tmplCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_pricing_templates` ADD `is_free` TINYINT(1) NOT NULL DEFAULT 0 AFTER `description`");
                }
                if (!in_array('rate_cpu_core_irr', $tmplCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_pricing_templates` ADD `rate_cpu_core_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `is_free`");
                }
                if (!in_array('rate_ram_gb_irr', $tmplCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_pricing_templates` ADD `rate_ram_gb_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `rate_cpu_core_irr`");
                }
                if (!in_array('rate_disk_nvme_irr', $tmplCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_pricing_templates` ADD `rate_disk_nvme_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `rate_ram_gb_irr`");
                }
                if (!in_array('rate_disk_ssd_irr', $tmplCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_pricing_templates` ADD `rate_disk_ssd_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `rate_disk_nvme_irr`");
                }
                if (!in_array('rate_extra_ip_irr', $tmplCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_pricing_templates` ADD `rate_extra_ip_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `rate_disk_ssd_irr`");
                }
                if (!in_array('base_fee_irr', $tmplCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_pricing_templates` ADD `base_fee_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `rate_extra_ip_irr`");
                }
            } catch (\Throwable $tcol) {}

            // مقداردهی اولیه یا به‌روزرسانی نرخ‌های منابع در تمپلیت‌های پیش‌فرض
            try {
                $seededRates = $this->pdo->query("SELECT `setting_value` FROM `vn_settings` WHERE `setting_key` = 'pricing_templates_resource_seeded'")->fetchColumn();
                if (!$seededRates) {
                    // به‌روزرسانی سرور مجازی اقتصادی با نرخ ۲۰ هزار تومان به ازای هر هسته (طبق درخواست دقیق کاربر)
                    $this->pdo->exec("UPDATE `vn_pricing_templates` SET 
                        `rate_cpu_core_irr` = 200000, 
                        `rate_ram_gb_irr` = 150000, 
                        `rate_disk_nvme_irr` = 20000, 
                        `rate_disk_ssd_irr` = 10000, 
                        `rate_extra_ip_irr` = 400000, 
                        `base_fee_irr` = 0,
                        `is_free` = 0 
                        WHERE `slug` = 'vps-starter'");

                    // درج تمپلیت تست رایگان در صورت نبود
                    $freeCheck = $this->pdo->query("SELECT id FROM `vn_pricing_templates` WHERE `slug` = 'free-starter'")->fetchColumn();
                    if (!$freeCheck) {
                        $this->pdo->exec("INSERT INTO `vn_pricing_templates` (`name`, `slug`, `description`, `is_free`, `rate_cpu_core_irr`, `rate_ram_gb_irr`, `rate_disk_nvme_irr`, `rate_disk_ssd_irr`, `rate_extra_ip_irr`, `base_fee_irr`, `sort_order`, `is_active`) VALUES
                            ('تمپلیت آزمایشی و تست (پلن کاملاً رایگان)', 'free-starter', 'پلن هدیه و تست اولیه با منابع رایگان', 1, 0, 0, 0, 0, 0, 0, 1, 1)");
                    }

                    // به‌روزرسانی گیم‌سرور حرفه‌ای
                    $this->pdo->exec("UPDATE `vn_pricing_templates` SET 
                        `rate_cpu_core_irr` = 800000, 
                        `rate_ram_gb_irr` = 450000, 
                        `rate_disk_nvme_irr` = 30000, 
                        `rate_disk_ssd_irr` = 15000, 
                        `rate_extra_ip_irr` = 400000, 
                        `base_fee_irr` = 1000000,
                        `is_free` = 0 
                        WHERE `slug` = 'pro-gaming'");

                    $this->pdo->exec("INSERT INTO `vn_settings` (`setting_key`, `setting_value`) VALUES ('pricing_templates_resource_seeded', '1') ON DUPLICATE KEY UPDATE `setting_value` = '1'");
                }
            } catch (\Throwable $sr) {}

            // ارتقای خودکار ساختار جدول vn_products با فیلدهای جدید گروه، سرور و قیمت دستی
            try {
                $colsStmt = $this->pdo->query("SHOW COLUMNS FROM `vn_products`");
                $existingCols = $colsStmt ? $colsStmt->fetchAll(\PDO::FETCH_COLUMN) : [];

                if (!in_array('group_id', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `group_id` INT UNSIGNED NULL AFTER `id`");
                }
                if (!in_array('pricing_template_id', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `pricing_template_id` INT UNSIGNED NULL AFTER `group_id`");
                }
                if (!in_array('is_free', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `is_free` TINYINT(1) NOT NULL DEFAULT 0 AFTER `pricing_template_id`");
                }
                if (!in_array('server_id', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `server_id` INT UNSIGNED NULL AFTER `module`");
                }
                if (!in_array('pricing_type', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `pricing_type` ENUM('template', 'manual', 'resource_template', 'manual_cycles') NOT NULL DEFAULT 'manual' AFTER `pricing_mode`");
                }
                if (!in_array('price_monthly_irr', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `price_monthly_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `base_price_irr`");
                }
                if (!in_array('price_quarterly_irr', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `price_quarterly_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `price_monthly_irr`");
                }
                if (!in_array('price_semiannual_irr', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `price_semiannual_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `price_quarterly_irr`");
                }
                if (!in_array('price_annual_irr', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `price_annual_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `price_semiannual_irr`");
                }
                if (!in_array('price_onetime_irr', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `price_onetime_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `price_annual_irr`");
                }
                if (!in_array('is_onetime', $existingCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_products` ADD `is_onetime` TINYINT(1) NOT NULL DEFAULT 0 AFTER `price_onetime_irr`");
                }
            } catch (\Throwable $pt) {}

            // ارتقای ساختار جدول vn_discounts با فیلد product_id جهت تخصیص کوپن به سرویس خاص
            try {
                $discColsStmt = $this->pdo->query("SHOW COLUMNS FROM `vn_discounts`");
                $discCols = $discColsStmt ? $discColsStmt->fetchAll(\PDO::FETCH_COLUMN) : [];
                if (!in_array('product_id', $discCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_discounts` ADD `product_id` INT UNSIGNED NULL AFTER `min_order_irr`");
                }
            } catch (\Throwable $dt) {}

            // ارتقای نوع ستون payment_method در جداول vn_orders و vn_invoices جهت جلوگیری از خطای Data truncated ENUM
            try {
                $this->pdo->exec("ALTER TABLE `vn_orders` MODIFY COLUMN `payment_method` VARCHAR(30) NOT NULL DEFAULT 'wallet'");
            } catch (\Throwable $ot) {}
            try {
                $this->pdo->exec("ALTER TABLE `vn_invoices` MODIFY COLUMN `payment_method` VARCHAR(30) NULL DEFAULT 'wallet'");
            } catch (\Throwable $it) {}

            // ارتقای نوع ستون department در جدول vn_tickets جهت پشتیبانی از دپارتمان‌های داینامیک جدید (tech, sales, ...)
            try {
                $this->pdo->exec("ALTER TABLE `vn_tickets` MODIFY COLUMN `department` VARCHAR(50) NOT NULL DEFAULT 'general'");
            } catch (\Throwable $tdErr) {}

            // ارتقای نوع ستون billing_cycle در جداول vn_orders و vn_services جهت پشتیبانی از دوره‌های یک‌باره یا سفارشی
            try {
                $this->pdo->exec("ALTER TABLE `vn_orders` MODIFY COLUMN `billing_cycle` VARCHAR(30) NOT NULL DEFAULT 'monthly'");
            } catch (\Throwable $bc1) {}
            try {
                $this->pdo->exec("ALTER TABLE `vn_services` MODIFY COLUMN `billing_cycle` VARCHAR(30) NOT NULL DEFAULT 'monthly'");
            } catch (\Throwable $bc2) {}

            // ارتقای جدول vn_services با ستون server_identifier جهت ذخیره شناسه کنترل‌پنل
            try {
                $srvCols = $this->pdo->query("SHOW COLUMNS FROM `vn_services`")->fetchAll(\PDO::FETCH_COLUMN);
                if (!in_array('server_identifier', $srvCols)) {
                    $this->pdo->exec("ALTER TABLE `vn_services` ADD `server_identifier` VARCHAR(100) NULL AFTER `ip_address`");
                }
            } catch (\Throwable $scErr) {}

            // ایجاد جدول دپارتمان‌های تیکتینگ vn_ticket_departments
            try {
                $this->pdo->exec("
                    CREATE TABLE IF NOT EXISTS `vn_ticket_departments` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `name` VARCHAR(100) NOT NULL,
                        `slug` VARCHAR(50) NOT NULL UNIQUE,
                        `description` TEXT NULL,
                        `icon` VARCHAR(50) NOT NULL DEFAULT 'life-buoy',
                        `sort_order` INT NOT NULL DEFAULT 0,
                        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                ");

                $deptCount = (int)$this->pdo->query("SELECT COUNT(*) FROM `vn_ticket_departments`")->fetchColumn();
                if ($deptCount === 0) {
                    $this->pdo->exec("
                        INSERT INTO `vn_ticket_departments` (`name`, `slug`, `description`, `icon`, `sort_order`, `is_active`) VALUES
                        ('پشتیبانی فنی و شبکه', 'tech', 'پاسخگویی به مسائل شبکه، پایداری زیرساخت و ارتباطات سرور', 'life-buoy', 1, 1),
                        ('پشتیبانی سرور ابری KVM', 'cloud', 'امور سیستم‌عامل، کنسول VNC، کانفیگ لینوکس و ویندوز', 'server', 2, 1),
                        ('پشتیبانی گیم‌سرورها', 'gameserver', 'پیکربندی پتروداکتیل، پورت‌ها، پلاگین‌ها و تنظیمات بازی', 'cpu', 3, 1),
                        ('امور مالی و فاکتورها', 'billing', 'تایید واریزی، فاکتورهای رسمی، شارژ کیف پول و ارتقای پلن', 'credit-card', 4, 1),
                        ('فروش و مشاوره قبل از خرید', 'sales', 'استعلام موجودی سرورهای اختصاصی و راهنمایی انتخاب کانفیگ', 'shopping-bag', 5, 1);
                    ");
                }
            } catch (\Throwable $depErr) {}

            // ایجاد جدول اخبار و اطلاعیه‌ها vn_news
            try {
                $this->pdo->exec("
                    CREATE TABLE IF NOT EXISTS `vn_news` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `title` VARCHAR(255) NOT NULL,
                        `author_admin_id` BIGINT UNSIGNED NULL,
                        `slug` VARCHAR(150) NOT NULL UNIQUE,
                        `category` VARCHAR(50) NOT NULL DEFAULT 'general',
                        `content` LONGTEXT NOT NULL,
                        `excerpt` TEXT NULL,
                        `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
                        `is_published` TINYINT(1) NOT NULL DEFAULT 1,
                        `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                        `published_at` DATETIME NULL,
                        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                ");

                $this->ensureColumns('vn_news', ['author_admin_id' => 'BIGINT UNSIGNED NULL']);
                $newsCount = (int)$this->pdo->query("SELECT COUNT(*) FROM `vn_news`")->fetchColumn();
                if ($newsCount === 0) {
                    $this->pdo->exec("
                        INSERT INTO `vn_news` (`title`, `slug`, `category`, `content`, `excerpt`, `is_pinned`, `is_published`, `views_count`, `published_at`) VALUES
                        ('راه‌اندازی نودهای جدید سرور ابری پرسرعت نسل ۴ ونوکس با ذخیره‌سازی NVMe Gen4', 'launch-new-gen4-nvme-nodes', 'update', 'با خوشحالی به اطلاع کاربران و توسعه‌دهندگان گرامی می‌رسانیم که کلاستر جدید سرورهای ابری KVM ونوکس سرور مجهز به دیسک‌های فوق سریع Enterprise NVMe Gen4 و پردازنده‌های فرکانس بالا در دو موقعیت دیتاسنتر تهران و هتزنر آلمان با موفقیت به مدار سرویس‌دهی اضافه شدند. امکان تحویل آنی و سفارشی‌سازی سخت‌افزار برای تمامی سرویس‌ها فراهم می‌باشد.', 'افزایش ظرفیت پردازشی و ذخیره‌سازی فوق سریع ابری با تحویل خودکار چنددقیقه‌ای', 1, 1, 148, NOW()),
                        ('برنامه ارتقای زیرساخت و پایداری شبکه فایروال Anti-DDoS', 'infrastructure-upgrade-antiddos', 'maintenance', 'عملیات بهینه‌سازی و به‌روزرسانی قوانین فیلترینگ حملات سخت‌افزاری شبکه جهت ارائه پایداری حداکثری و تاخیر مینیمم با موفقیت و بدون هیچ‌گونه قطعی روی تمامی نودها به پایان رسید.', 'به‌روزرسانی شیلد محافظتی و مانیتورینگ بلادرنگ ترافیک شبکه', 0, 1, 92, NOW());
                    ");
                }
            } catch (\Throwable $newsErr) {}

            // ایجاد جدول سیستم‌عامل‌ها و تمپلیت‌ها vn_os_templates
            try {
                $this->pdo->exec("
                    CREATE TABLE IF NOT EXISTS `vn_os_templates` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `name` VARCHAR(100) NOT NULL,
                        `slug` VARCHAR(50) NOT NULL UNIQUE,
                        `family` VARCHAR(50) NOT NULL DEFAULT 'linux',
                        `version` VARCHAR(30) NULL,
                        `badge` VARCHAR(50) NULL,
                        `icon_letter` VARCHAR(10) NOT NULL DEFAULT 'U',
                        `color_class` VARCHAR(50) NOT NULL DEFAULT 'orange',
                        `price_extra_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                        `sort_order` INT NOT NULL DEFAULT 0,
                        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                ");

                $osCount = (int)$this->pdo->query("SELECT COUNT(*) FROM `vn_os_templates`")->fetchColumn();
                if ($osCount === 0) {
                    $this->pdo->exec("
                        INSERT INTO `vn_os_templates` (`name`, `slug`, `family`, `version`, `badge`, `icon_letter`, `color_class`, `sort_order`, `is_active`) VALUES
                        ('Ubuntu 22.04 LTS', 'ubuntu-22.04', 'linux', '22.04', 'LTS 64-bit', 'U', 'orange', 1, 1),
                        ('Ubuntu 24.04 LTS', 'ubuntu-24.04', 'linux', '24.04', 'Latest LTS', 'U', 'orange', 2, 1),
                        ('Debian 12', 'debian-12', 'linux', '12', 'Bookworm 64-bit', 'D', 'rose', 3, 1),
                        ('AlmaLinux 9', 'almalinux-9', 'linux', '9', 'RHEL Compatible', 'A', 'cyan', 4, 1),
                        ('Windows Server 2022', 'windows-2022', 'windows', '2022', 'Server Datacenter', 'W', 'blue', 5, 1),
                        ('Windows Server 2019', 'windows-2019', 'windows', '2019', 'Server Standard', 'W', 'blue', 6, 1);
                    ");
                }
            } catch (\Throwable $osErr) {}

        } catch (\Throwable $t) {
            error_log("Ensure tables error: " . $t->getMessage());
        }
    }

    private function ensureLifecycleSchema(): void
    {
        $columns = [
            'vn_users' => ['last_vnserver_login_at' => 'DATETIME NULL'],
            'vn_orders' => [
                'delivery_error' => 'VARCHAR(255) NULL',
                'checkout_key' => 'CHAR(64) NULL UNIQUE',
                'product_snapshot' => 'JSON NULL',
                'delivery_state' => 'VARCHAR(24) NULL',
                'delivery_attempts' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            ],
            'vn_services' => [
                'module_server_id' => 'INT UNSIGNED NULL',
                'is_recurring' => 'TINYINT(1) NOT NULL DEFAULT 1',
                'billing_notice_sent_at' => 'DATETIME NULL',
            ],
        ];

        foreach ($columns as $table => $definitions) {
            $this->ensureColumns($table, $definitions);
        }
    }

    private function ensureColumns(string $table, array $definitions): void
    {
        $existing = array_column($this->pdo->query("SHOW COLUMNS FROM $table")->fetchAll(), 'Field');
        foreach ($definitions as $name => $definition) {
            if (!in_array($name, $existing, true)) {
                try {
                    $this->pdo->exec("ALTER TABLE `$table` ADD COLUMN `$name` $definition");
                } catch (\PDOException $error) {
                    if ((int)($error->errorInfo[1] ?? 0) !== 1060) {
                        throw $error;
                    }
                }
            }
        }
    }

    private function loadSchemaFile(): void
    {
        $schemaFile = dirname(__DIR__) . '/database_vnserver.sql';
        if (file_exists($schemaFile)) {
            $sqlContent = file_get_contents($schemaFile);
            if (!empty($sqlContent)) {
                $this->executeSqlScript($sqlContent);
            }
        }
    }

    /**
     * اجرای تکه‌تکه اسکریپت SQL جهت جلوگیری از خطای چنددستوری در PDO
     */
    public function executeSqlScript(string $sql): void
    {
        $sql = preg_replace('!/\*.*?\*/!s', '', $sql);
        $lines = explode("\n", $sql);
        $query = '';

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '#') === 0) {
                continue;
            }

            $query .= $line . "\n";
            if (substr(rtrim($trimmed), -1) === ';') {
                try {
                    $this->pdo->exec($query);
                } catch (\Throwable $t) {
                    error_log("SQL Exec Notice: " . $t->getMessage());
                }
                $query = '';
            }
        }

        if (trim($query) !== '') {
            try {
                $this->pdo->exec($query);
            } catch (\Throwable $t) {}
        }
    }
}
