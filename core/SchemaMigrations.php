<?php

namespace VnServer\Core;

use PDO;

final class SchemaMigrations
{
    public function __construct(private PDO $pdo) {}

    public function run(): array
    {
        $locked = (int)$this->pdo->query("SELECT GET_LOCK(CONCAT('vnserver:', SHA1(DATABASE())), 15)")->fetchColumn();
        if ($locked !== 1) {
            throw new \RuntimeException('Schema migration lock could not be acquired.');
        }

        $applied = [];
        try {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS vn_schema_migrations (
                version INT UNSIGNED NOT NULL PRIMARY KEY,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB');
            $versions = $this->pdo->query('SELECT version FROM vn_schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
            $migrations = [
                1 => $this->upgradeLegacySchema(...),
                2 => $this->addServicePreferences(...),
                3 => fn() => $this->ensureColumns('vn_services', ['display_specs' => 'JSON NULL']),
                4 => $this->addBillingRecovery(...),
                5 => $this->operations(...),
                6 => $this->cancellation(...),
                7 => fn() => $this->ensureColumns('vn_products', ['archived_at' => 'DATETIME NULL']),
                8 => $this->addClientSessions(...),
                9 => fn() => $this->ensureColumns('vn_ticket_replies', ['attachments' => 'JSON NULL']),
                10 => $this->addTicketReads(...),
                11 => $this->addCustomBuildSettings(...),
                12 => function (): void {
                    $this->ensureColumns('vn_products', ['custom_only' => 'TINYINT(1) NOT NULL DEFAULT 0']);
                    SalesCatalog::syncGroupProducts($this->pdo);
                },
                13 => fn() => $this->ensureColumns('vn_module_servers', ['custom_disk_type' => "ENUM('ssd','nvme') NULL"]),
                14 => fn() => $this->ensureColumns('vn_discounts', ['custom_order_only' => 'TINYINT(1) NOT NULL DEFAULT 0']),
                15 => fn() => $this->ensureColumns('vn_product_groups', ['custom_cancel_policy' => 'VARCHAR(16) NULL']),
                16 => fn() => $this->ensureColumns('vn_services', ['auto_renew_limit_irr' => 'BIGINT UNSIGNED NULL']),
                17 => $this->neutralModuleDefaults(...),
                18 => function (): void {
                    $hardware = ['cpu_model' => 'VARCHAR(100) NULL', 'ram_type' => 'VARCHAR(100) NULL'];
                    $this->ensureColumns('vn_products', $hardware);
                    $this->ensureColumns('vn_product_groups', $hardware + ['custom_disk_type' => "ENUM('ssd','nvme') NULL"]);
                },
                19 => fn() => $this->ensureColumns('vn_module_servers', [
                    'cpu_model' => 'VARCHAR(100) NULL', 'ram_type' => 'VARCHAR(100) NULL',
                ]),
                20 => $this->independentCustomGroups(...),
                21 => fn() => $this->ensureColumns('vn_module_servers', ['port_speed_mbps' => 'INT UNSIGNED NULL']),
                22 => fn() => $this->ensureColumns('vn_module_servers', ['anti_ddos' => 'TINYINT(1) NULL']),
                23 => $this->serviceResizes(...),
                24 => function (): void {
                    $this->ensureColumns('vn_invoices', ['wallet_reference' => 'VARCHAR(100) NULL']);
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS vn_wallet_receipts (
                        reference_id VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
                        transaction_id BIGINT UNSIGNED NOT NULL UNIQUE,
                        user_id BIGINT UNSIGNED NOT NULL,
                        direction ENUM('deposit','withdraw') NOT NULL,
                        amount_irr BIGINT UNSIGNED NOT NULL,
                        recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        INDEX (recorded_at)
                    ) ENGINE=InnoDB");
                    // Pre-System payouts have no replayable reference. Require manual reconciliation.
                    foreach ([
                        'vn_orders' => "delivery_state = 'refund_pending'",
                        'vn_services' => "JSON_UNQUOTE(JSON_EXTRACT(cancellation, '$.state')) = 'pending'",
                        'vn_service_resizes' => "status IN ('credit','reverse')",
                    ] as $table => $where) {
                        $this->ensureColumns($table, ['legacy_refund_hold' => 'TINYINT NOT NULL DEFAULT 0']);
                        $this->pdo->exec("UPDATE $table SET legacy_refund_hold = 1 WHERE $where");
                    }
                },
                25 => fn() => $this->ensureColumns('vn_users', ['core_uuid' => 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE']),
                26 => fn() => $this->pdo->exec("CREATE TABLE IF NOT EXISTS vn_wallet_topups (
                    request_key VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
                    user_id BIGINT UNSIGNED NOT NULL,
                    amount_irr BIGINT UNSIGNED NOT NULL,
                    core_invoice_num VARCHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    check_after DATETIME NULL,
                    credited_at DATETIME NULL,
                    KEY wallet_topup_due (check_after, request_key)
                ) ENGINE=InnoDB"),
                // Existing orders must retry against the API that first received their idempotency key.
                27 => fn() => $this->ensureColumns('vn_orders', ['direct_checkout' => 'TINYINT(1) NOT NULL DEFAULT 0']),
                28 => fn() => $this->pdo->exec("CREATE TABLE IF NOT EXISTS vn_visitor_daily (
                    day DATE NOT NULL,
                    page VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                    event VARCHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                    visitor BINARY(16) NOT NULL,
                    os VARCHAR(24) NOT NULL,
                    browser VARCHAR(24) NOT NULL,
                    device VARCHAR(16) NOT NULL,
                    hits BIGINT UNSIGNED NOT NULL,
                    identified TINYINT(1) NOT NULL,
                    PRIMARY KEY (day, page, event, visitor, os, browser, device)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"),
            ];
            foreach ($migrations as $version => $migration) {
                if (in_array($version, array_map('intval', $versions), true)) {
                    continue;
                }
                try {
                    $migration();
                    $this->pdo->prepare('INSERT INTO vn_schema_migrations (version) VALUES (?)')->execute([$version]);
                } catch (\Throwable $error) {
                    throw new \RuntimeException("Migration $version failed: " . $error->getMessage(), 0, $error);
                }
                $applied[] = $version;
            }
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK(CONCAT('vnserver:', SHA1(DATABASE())))");
        }
        return $applied;
    }

    private function addCustomBuildSettings(): void
    {
        $this->ensureColumns('vn_product_groups', ['custom_preset_id' => 'INT UNSIGNED NULL', 'custom_settings' => 'JSON NULL']);
    }

    private function independentCustomGroups(): void
    {
        $this->ensureColumns('vn_product_groups', [
            'custom_delivery_config' => 'JSON NULL',
            'custom_config_ready' => 'TINYINT(1) NOT NULL DEFAULT 0',
        ]);
        $this->pdo->beginTransaction();
        try {
            $groups = $this->pdo->query('SELECT * FROM vn_product_groups
                WHERE (allow_custom_specs = 1 OR custom_settings IS NOT NULL OR custom_preset_id IS NOT NULL)
                  AND custom_delivery_config IS NULL FOR UPDATE')->fetchAll(PDO::FETCH_ASSOC);
            $findPreset = $this->pdo->prepare('SELECT * FROM vn_products WHERE id = ? AND group_id = ? AND module = ?');
            $findServer = $this->pdo->prepare('SELECT id, custom_disk_type FROM vn_module_servers WHERE id = ? AND module = ?');
            $findImplicit = $this->pdo->prepare('SELECT * FROM vn_products
                WHERE group_id = ? AND module = ? AND custom_only = 0 AND is_active = 1 AND archived_at IS NULL
                    AND is_free = 0 AND is_onetime = 0 AND (server_id IS NULL OR server_id = ?)
                ORDER BY sort_order, id LIMIT 1');
            $save = $this->pdo->prepare('UPDATE vn_product_groups
                SET server_id = ?, custom_settings = ?, custom_delivery_config = ?, custom_config_ready = ?, custom_preset_id = ? WHERE id = ?');
            foreach ($groups as $group) {
                $class = ModuleRegistry::classes()[$group['module']] ?? null;
                if (!$class || !$class::supportsStandaloneCustomBuild()) {
                    continue;
                }
                $findPreset->execute([$group['custom_preset_id'], $group['id'], $group['module']]);
                $preset = $findPreset->fetch(PDO::FETCH_ASSOC) ?: [];
                if (!$group['custom_preset_id'] && $group['server_id']) {
                    $findImplicit->execute([$group['id'], $group['module'], $group['server_id']]);
                    $preset = $findImplicit->fetch(PDO::FETCH_ASSOC) ?: [];
                }
                $server = $group['server_id'] ?: ($preset['server_id'] ?? null);
                $findServer->execute([$server, $group['module']]);
                $node = $findServer->fetch(PDO::FETCH_ASSOC);
                $settings = CustomBuild::settings($group);
                $base = json_decode($preset['module_config'] ?? '', true) ?: [];
                $overrides = $settings['module_overrides'] ?? [];
                try {
                    $config = $class::migrateCustomConfig($base, $overrides, (int)($preset['default_ips'] ?? 1), $node['custom_disk_type'] ?? 'nvme');
                    $complete = $class::customConfigComplete($config);
                } catch (\DomainException) {
                    $config = array_replace($base, $overrides);
                    $complete = false;
                }
                foreach (CustomBuild::RESOURCES as $key => [, , $suffix]) {
                    foreach (['min', 'max', 'default'] as $limit) {
                        $legacyLimit = $preset[$limit . '_' . $suffix] ?? null;
                        if ($legacyLimit !== null) {
                            $saved = $settings['bounds'][$key][$limit] ?? (int)$legacyLimit;
                            $settings['bounds'][$key][$limit] = match ($limit) {
                                'min' => max((int)$legacyLimit, $saved),
                                'max' => min((int)$legacyLimit, $saved),
                                default => $saved,
                            };
                        }
                    }
                }
                $validPreset = !$group['custom_preset_id'] || ($preset && empty($preset['archived_at'])
                    && (empty($preset['server_id']) || (int)$preset['server_id'] === (int)$server));
                $ready = $node && $validPreset && $complete;
                $save->execute([$node ? $server : $group['server_id'], json_encode($settings, JSON_THROW_ON_ERROR),
                    json_encode($config, JSON_THROW_ON_ERROR), (int)$ready, $group['custom_preset_id'] ?: ($preset['id'] ?? null), $group['id']]);
            }
            SalesCatalog::syncGroupProducts($this->pdo);
            $this->pdo->commit();
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    private function neutralModuleDefaults(): void
    {
        foreach (['vn_products', 'vn_product_groups'] as $table) {
            $this->pdo->exec("ALTER TABLE `$table` ALTER COLUMN `module` SET DEFAULT 'none'");
        }
    }

    private function addTicketReads(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS vn_ticket_reads (
            ticket_id INT UNSIGNED NOT NULL,
            viewer_id BIGINT UNSIGNED NOT NULL,
            is_staff TINYINT UNSIGNED NOT NULL,
            last_reply_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (ticket_id, viewer_id, is_staff),
            CONSTRAINT fk_vn_ticket_reads_ticket FOREIGN KEY (ticket_id) REFERENCES vn_tickets(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    private function addClientSessions(): void
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS vn_client_sessions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            device VARCHAR(80) NOT NULL,
            ip_address VARCHAR(45) NULL,
            created_at BIGINT UNSIGNED NOT NULL,
            last_seen_at BIGINT UNSIGNED NOT NULL,
            expires_at BIGINT UNSIGNED NOT NULL,
            INDEX (user_id, expires_at),
            INDEX (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    private function serviceResizes(): void
    {
        $this->ensureColumns('vn_product_groups', ['allow_resize' => 'TINYINT(1) NOT NULL DEFAULT 0']);
        $this->ensureColumns('vn_services', ['block_customer_resize' => 'TINYINT(1) NOT NULL DEFAULT 0']);
        // Where legacy products disagree, never expand refund permissions automatically.
        $this->pdo->exec("UPDATE vn_product_groups g LEFT JOIN (
            SELECT group_id, MIN(cancel_policy) policy, COUNT(DISTINCT cancel_policy) policies
            FROM vn_products WHERE custom_only = 0 GROUP BY group_id
        ) p ON p.group_id = g.id SET g.custom_cancel_policy = IF(p.policies = 1, p.policy, 'admin')
            WHERE g.custom_cancel_policy IS NULL");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS vn_service_resizes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            operation_key CHAR(32) NOT NULL UNIQUE,
            service_id INT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            invoice_id INT UNSIGNED NULL UNIQUE,
            quote JSON NOT NULL,
            amount_irr BIGINT NOT NULL,
            status VARCHAR(24) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (service_id, status), INDEX (status, updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function cancellation(): void
    {
        $this->ensureColumns('vn_products', ['cancel_policy' => "VARCHAR(16) NOT NULL DEFAULT 'admin'"]);
        $this->ensureColumns('vn_services', ['cancellation' => 'JSON NULL']);
        $this->ensureColumns('vn_invoices', ['period_start' => 'DATE NULL', 'period_end' => 'DATE NULL']);
    }

    private function operations(): void
    {
        $this->ensureColumns('vn_services', ['billing_day' => 'TINYINT UNSIGNED NULL']);
        $this->ensureColumns('vn_orders', [
            'delivery_since' => 'DATETIME NULL', 'check_after' => 'DATETIME NULL',
            'check_count' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        ]);
        $this->ensureColumns('vn_invoices', ['check_after' => 'DATETIME NULL']);
        foreach (['vn_orders' => 'delivery_state', 'vn_invoices' => 'type'] as $table => $column) {
            if (!$this->pdo->query("SHOW INDEX FROM $table WHERE Key_name = 'idx_payment_queue'")->fetch()) {
                $this->pdo->exec("ALTER TABLE $table ADD INDEX idx_payment_queue ($column, status, check_after, id)");
            }
        }
        $this->ensureColumns('vn_admin_users', ['last_otp_step' => 'BIGINT NOT NULL DEFAULT 0']);
        $this->pdo->exec("UPDATE vn_orders SET delivery_since = updated_at WHERE status = 'processing' AND delivery_since IS NULL");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS vn_login_limits (
            bucket BINARY(32) PRIMARY KEY, attempts INT UNSIGNED NOT NULL, expires_at DATETIME NOT NULL,
            INDEX (expires_at)
        ) ENGINE=InnoDB");
    }

    private function addBillingRecovery(): void
    {
        $this->ensureColumns('vn_services', ['pending_operation' => 'JSON NULL']);
        $this->ensureColumns('vn_orders', ['reservation_until' => 'DATETIME NULL']);
        $this->pdo->exec("UPDATE vn_orders SET reservation_until = DATE_ADD(created_at, INTERVAL 30 MINUTE)
            WHERE reservation_until IS NULL AND status = 'pending_payment' AND payment_method = 'gateway' AND core_invoice_num IS NULL");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS vn_renewal_attempts (
            reference VARBINARY(100) PRIMARY KEY,
            invoice_id BIGINT UNSIGNED NOT NULL,
            state VARCHAR(24) NOT NULL,
            checked_at DATETIME NULL,
            INDEX (invoice_id), INDEX (state, checked_at)
        ) ENGINE=InnoDB");
    }

    private function upgradeLegacySchema(): void
    {
        // Fresh installations use the same schema; existing tables are preserved.
        $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        if ($schema === false) {
            throw new \RuntimeException('Base schema could not be read.');
        }
        try {
            foreach (preg_split('/;\s*(?:\n|$)/', $schema, -1, PREG_SPLIT_NO_EMPTY) as $statement) {
                $this->pdo->exec($statement);
            }
        } finally {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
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
          `module` VARCHAR(50) NOT NULL DEFAULT 'none' COMMENT 'ماژول پیش‌فرض گروه',
          `server_id` INT UNSIGNED NULL COMMENT 'سرور پیش‌فرض گروه',
          `icon` VARCHAR(50) DEFAULT 'server',
          `sort_order` INT NOT NULL DEFAULT 0,
          `is_active` TINYINT(1) NOT NULL DEFAULT 1,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        // ارتقای ساختار جدول vn_product_groups در صورت نبود فیلدهای سرویس اختصاصی
        $grpColsStmt = $this->pdo->query("SHOW COLUMNS FROM `vn_product_groups`");
        $grpCols = $grpColsStmt ? $grpColsStmt->fetchAll(\PDO::FETCH_COLUMN) : [];

        if (!in_array('allow_custom_specs', $grpCols)) {
            $this->pdo->exec("ALTER TABLE `vn_product_groups` ADD `allow_custom_specs` TINYINT(1) NOT NULL DEFAULT 0 AFTER `description`");
        }
        if (!in_array('custom_pricing_template_id', $grpCols)) {
            $this->pdo->exec("ALTER TABLE `vn_product_groups` ADD `custom_pricing_template_id` INT UNSIGNED NULL AFTER `allow_custom_specs`");
        }
        if (!in_array('module', $grpCols)) {
            $this->pdo->exec("ALTER TABLE `vn_product_groups` ADD `module` VARCHAR(50) NOT NULL DEFAULT 'none' AFTER `custom_pricing_template_id`");
        }
        if (!in_array('server_id', $grpCols)) {
            $this->pdo->exec("ALTER TABLE `vn_product_groups` ADD `server_id` INT UNSIGNED NULL AFTER `module`");
        }

        // درج اولیه گروه‌ها فقط یک‌بار (عدم درج مجدد در صورت حذف توسط ادمین)
        $seeded = $this->pdo->query("SELECT `setting_value` FROM `vn_settings` WHERE `setting_key` = 'groups_seeded'")->fetchColumn();
        if (!$seeded) {
            $groupCount = (int)$this->pdo->query("SELECT COUNT(*) FROM `vn_product_groups`")->fetchColumn();
            if ($groupCount === 0) {
                $this->pdo->exec("INSERT INTO `vn_product_groups` (`name`, `slug`, `headline`, `icon`, `sort_order`, `is_active`) VALUES
                    ('سرور مجازی ابری (KVM Cloud VPS)', 'cloud-vps', 'زیرساخت ابری با منابع اختصاصی و هارد پرسرعت NVMe Gen4', 'cloud', 1, 1),
                    ('گیم‌سرور ماینکرفت (Minecraft Servers)', 'minecraft-servers', 'سرورهای بهینه‌شده با پردازنده Ryzen 9 و پنل مدیریت بازی', 'gamepad-2', 2, 1)
                ;");
            }
            $this->pdo->exec("INSERT INTO `vn_settings` (`setting_key`, `setting_value`) VALUES ('groups_seeded', '1') ON DUPLICATE KEY UPDATE `setting_value` = '1'");
        }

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

        // ارتقای خودکار ساختار جدول vn_products با فیلدهای جدید گروه، سرور و قیمت دستی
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

        // ارتقای ساختار جدول vn_discounts با فیلد product_id جهت تخصیص کوپن به سرویس خاص
        $discColsStmt = $this->pdo->query("SHOW COLUMNS FROM `vn_discounts`");
        $discCols = $discColsStmt ? $discColsStmt->fetchAll(\PDO::FETCH_COLUMN) : [];
        if (!in_array('product_id', $discCols)) {
            $this->pdo->exec("ALTER TABLE `vn_discounts` ADD `product_id` INT UNSIGNED NULL AFTER `min_order_irr`");
        }

        // ارتقای نوع ستون payment_method در جداول vn_orders و vn_invoices جهت جلوگیری از خطای Data truncated ENUM
        $this->ensureTextColumn('vn_orders', 'payment_method', 30, false, 'wallet');
        $this->ensureTextColumn('vn_invoices', 'payment_method', 30, true, 'wallet');

        // ارتقای نوع ستون department در جدول vn_tickets جهت پشتیبانی از دپارتمان‌های داینامیک جدید (tech, sales, ...)
        $this->ensureTextColumn('vn_tickets', 'department', 50, false, 'general');

        // ارتقای نوع ستون billing_cycle در جداول vn_orders و vn_services جهت پشتیبانی از دوره‌های یک‌باره یا سفارشی
        $this->ensureTextColumn('vn_orders', 'billing_cycle', 30, false, 'monthly');
        $this->ensureTextColumn('vn_services', 'billing_cycle', 30, false, 'monthly');

        // ارتقای جدول vn_services با ستون server_identifier جهت ذخیره شناسه کنترل‌پنل
        $srvCols = $this->pdo->query("SHOW COLUMNS FROM `vn_services`")->fetchAll(\PDO::FETCH_COLUMN);
        if (!in_array('server_identifier', $srvCols)) {
            $this->pdo->exec("ALTER TABLE `vn_services` ADD `server_identifier` VARCHAR(100) NULL AFTER `ip_address`");
        }

        // ایجاد جدول دپارتمان‌های تیکتینگ vn_ticket_departments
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
                ('پشتیبانی گیم‌سرورها', 'gameserver', 'پیکربندی پنل بازی، پورت‌ها، پلاگین‌ها و تنظیمات بازی', 'cpu', 3, 1),
                ('امور مالی و فاکتورها', 'billing', 'تایید واریزی، فاکتورهای رسمی، شارژ کیف پول و ارتقای پلن', 'credit-card', 4, 1),
                ('فروش و مشاوره قبل از خرید', 'sales', 'استعلام موجودی سرورهای اختصاصی و راهنمایی انتخاب کانفیگ', 'shopping-bag', 5, 1);
            ");
        }

        // ایجاد جدول اخبار و اطلاعیه‌ها vn_news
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

        // ایجاد جدول سیستم‌عامل‌ها و تمپلیت‌ها vn_os_templates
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

    }

    private function addServicePreferences(): void
    {
        $this->ensureColumns('vn_services', [
            'staff_note' => 'TEXT NULL',
            'renewal_override_irr' => 'BIGINT UNSIGNED NULL',
            'skip_auto_suspend' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'skip_auto_terminate' => 'TINYINT(1) NOT NULL DEFAULT 0',
        ]);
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

    private function ensureTextColumn(string $table, string $name, int $width, bool $nullable, string $default): void
    {
        $columns = $this->pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        $column = $columns[$name] ?? [];
        if (($column['Type'] ?? '') === "varchar($width)" && ($column['Null'] ?? '') === ($nullable ? 'YES' : 'NO')
            && trim((string)($column['Default'] ?? ''), "'") === $default) {
            return;
        }
        $null = $nullable ? 'NULL' : 'NOT NULL';
        $this->pdo->exec("ALTER TABLE `$table` MODIFY COLUMN `$name` VARCHAR($width) $null DEFAULT '$default'");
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
}
