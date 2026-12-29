-- Application schema. Example products, coupons and account data are omitted.
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `vn_users` (
  `id` BIGINT UNSIGNED NOT NULL,
  `core_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
  `username` VARCHAR(100) NULL,
  `display_name` VARCHAR(150) NULL,
  `email` VARCHAR(191) NULL,
  `phone` VARCHAR(50) NULL,
  `password` VARCHAR(255) NULL,
  `last_vnserver_login_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_resource_rates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resource_key` VARCHAR(50) NOT NULL UNIQUE COMMENT 'کلید منبع مانند: cpu_core, ram_gb, disk_ssd_gb, disk_nvme_gb, extra_ip, bandwidth_tb',
  `resource_name` VARCHAR(100) NOT NULL COMMENT 'نام فارسی منبع جهت نمایش به کاربر',
  `unit_label` VARCHAR(30) NOT NULL DEFAULT 'واحد' COMMENT 'واحد اندازه‌گیری: هسته، گیگابایت، عدد',
  `rate_monthly_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'نرخ هر واحد در ماه به ریال',
  `min_value` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'حداقل مقدار قابل انتخاب در اسلایدر',
  `max_value` INT UNSIGNED NOT NULL DEFAULT 128 COMMENT 'حداکثر مقدار قابل انتخاب در اسلایدر',
  `step_value` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'گام افزایش در اسلایدر',
  `icon` VARCHAR(50) DEFAULT 'cpu' COMMENT 'آیکون رابط کاربری',
  `description` TEXT NULL COMMENT 'توضیحات تکمیلی منبع',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_rates_resource_key` (`resource_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_product_groups` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL COMMENT 'نام گروه محصول (مانند سرور مجازی ابری)',
  `slug` VARCHAR(100) NOT NULL UNIQUE COMMENT 'شناسه آدرس گروه',
  `headline` VARCHAR(255) NULL COMMENT 'تیتر کوتاه تبلیغاتی',
  `description` TEXT NULL COMMENT 'توضیحات تکمیلی گروه',
  `allow_custom_specs` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'امکان ساخت سرور اختصاصی سفارشی',
  `custom_pricing_template_id` INT UNSIGNED NULL COMMENT 'تمپلیت نرخ برای محاسبه سرور اختصاصی',
  `custom_preset_id` INT UNSIGNED NULL,
  `custom_settings` JSON NULL,
  `custom_delivery_config` JSON NULL,
  `custom_config_ready` TINYINT(1) NOT NULL DEFAULT 0,
  `cpu_model` VARCHAR(100) NULL,
  `ram_type` VARCHAR(100) NULL,
  `custom_disk_type` ENUM('ssd', 'nvme') NULL,
  `module` VARCHAR(50) NOT NULL DEFAULT 'none' COMMENT 'ماژول پیش‌فرض گروه',
  `server_id` INT UNSIGNED NULL COMMENT 'سرور پیش‌فرض گروه',
  `icon` VARCHAR(50) DEFAULT 'server' COMMENT 'آیکون گروه',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_groups_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_pricing_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL COMMENT 'نام تمپلیت قیمت',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id` INT UNSIGNED NULL COMMENT 'شناسه گروه محصول',
  `pricing_template_id` INT UNSIGNED NULL COMMENT 'شناسه تمپلیت قیمت‌گذاری',
  `is_free` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'سوئیچ محصول کاملاً رایگان',
  `name` VARCHAR(150) NOT NULL COMMENT 'نام محصول یا پلن',
  `slug` VARCHAR(100) NOT NULL UNIQUE COMMENT 'شناسه آدرس محصول',
  `category` ENUM('gameserver', 'cloudvps', 'dedicated', 'webhosting') NOT NULL DEFAULT 'cloudvps',
  `module` VARCHAR(50) NOT NULL DEFAULT 'none' COMMENT 'شناسهٔ ماژول زیرساخت',
  `server_id` INT UNSIGNED NULL COMMENT 'شناسه سرور فیزیکی یا نود ماژول مقصد',
  `pricing_mode` ENUM('fixed', 'resource_formula') NOT NULL DEFAULT 'fixed' COMMENT 'مدل قیمت‌گذاری',
  `pricing_type` ENUM('template', 'manual') NOT NULL DEFAULT 'manual' COMMENT 'نوع قیمت‌گذاری: تمپلیت آماده یا دستی',
  `base_price_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت پایه ماهانه یا هزینه راه‌اندازی (BaseFee)',
  `price_monthly_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت ماهانه به ریال',
  `price_quarterly_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت ۳ ماهه به ریال',
  `price_semiannual_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت ۶ ماهه به ریال',
  `price_annual_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت سالانه به ریال',
  `price_onetime_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'قیمت یک‌بار پرداخت به ریال',
  `is_onetime` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'فقط پرداخت یک‌باره است',
  `default_cpu` INT UNSIGNED NOT NULL DEFAULT 2 COMMENT 'میزان CPU پیش‌فرض (هسته)',
  `default_ram_gb` INT UNSIGNED NOT NULL DEFAULT 4 COMMENT 'میزان RAM پیش‌فرض (گیگابایت)',
  `default_disk_gb` INT UNSIGNED NOT NULL DEFAULT 50 COMMENT 'میزان Disk پیش‌فرض (گیگابایت)',
  `default_ips` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'تعداد آی‌پی پیش‌فرض',
  `min_cpu` INT UNSIGNED NOT NULL DEFAULT 1,
  `max_cpu` INT UNSIGNED NOT NULL DEFAULT 32,
  `min_ram_gb` INT UNSIGNED NOT NULL DEFAULT 1,
  `max_ram_gb` INT UNSIGNED NOT NULL DEFAULT 64,
  `min_disk_gb` INT UNSIGNED NOT NULL DEFAULT 10,
  `max_disk_gb` INT UNSIGNED NOT NULL DEFAULT 1000,
  `disk_type` ENUM('ssd', 'nvme') NOT NULL DEFAULT 'nvme',
  `cpu_model` VARCHAR(100) NULL,
  `ram_type` VARCHAR(100) NULL,
  `module_config` JSON NULL COMMENT 'تنظیمات اختصاصی ماژول مانند Nest, Egg, OS Template, Plan ID',
  `features` JSON NULL COMMENT 'ویژگی‌های برجسته پلن جهت نمایش در کارتها',
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_products_group` (`group_id`),
  INDEX `idx_products_server` (`server_id`),
  INDEX `idx_products_category` (`category`),
  INDEX `idx_products_module` (`module`),
  INDEX `idx_products_pricing_type` (`pricing_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_discounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL UNIQUE COMMENT 'کد کوپن تخفیف (مانند VENUX20)',
  `type` ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent' COMMENT 'نوع تخفیف: درصدی یا مبلغ ثابت ریالی',
  `value` BIGINT UNSIGNED NOT NULL COMMENT 'مقدار تخفیف (درصد یا ریال)',
  `max_discount_irr` BIGINT UNSIGNED NULL COMMENT 'سقف حداکثر تخفیف به ریال',
  `min_order_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'حداقل مبلغ سفارش برای اعمال تخفیف',
  `product_id` INT UNSIGNED NULL COMMENT 'شناسه محصول یا سرویس مجاز (null یعنی همه سرویس‌ها)',
  `custom_order_only` TINYINT(1) NOT NULL DEFAULT 0,
  `usage_limit` INT UNSIGNED NULL COMMENT 'حداکثر دفعات مجاز استفاده (null یعنی نامحدود)',
  `times_used` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'تعداد دفعات استفاده‌شده',
  `first_order_only` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'فقط برای سفارش اول کاربر',
  `valid_from` DATETIME NULL,
  `valid_until` DATETIME NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_discounts_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` BIGINT UNSIGNED NOT NULL COMMENT 'شناسه کاربر در هسته ونوکس (Core user_id)',
  `product_id` INT UNSIGNED NOT NULL,
  `billing_cycle` VARCHAR(30) NOT NULL DEFAULT 'monthly',
  `specs` JSON NOT NULL COMMENT 'مشخصات درخواستی مانند cpu, ram, disk, os, hostname',
  `subtotal_irr` BIGINT UNSIGNED NOT NULL,
  `discount_id` INT UNSIGNED NULL,
  `discount_amount_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `total_amount_irr` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('pending_payment', 'processing', 'completed', 'cancelled', 'failed') NOT NULL DEFAULT 'pending_payment',
  `payment_method` VARCHAR(30) NOT NULL DEFAULT 'wallet',
  `core_invoice_num` VARCHAR(100) NULL COMMENT 'شماره فاکتور صادرشده در درگاه هسته مرکزی',
  `checkout_key` CHAR(64) NULL UNIQUE,
  `product_snapshot` JSON NULL,
  `delivery_state` VARCHAR(24) NULL,
  `delivery_error` VARCHAR(255) NULL,
  `delivery_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_orders_user_id` (`user_id`),
  INDEX `idx_orders_status` (`status`),
  CONSTRAINT `fk_vn_orders_product` FOREIGN KEY (`product_id`) REFERENCES `vn_products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NULL,
  `module_server_id` INT UNSIGNED NULL,
  `is_recurring` TINYINT(1) NOT NULL DEFAULT 1,
  `billing_notice_sent_at` DATETIME NULL,
  `staff_note` TEXT NULL,
  `renewal_override_irr` BIGINT UNSIGNED NULL,
  `skip_auto_suspend` TINYINT(1) NOT NULL DEFAULT 0,
  `skip_auto_terminate` TINYINT(1) NOT NULL DEFAULT 0,
  `user_id` BIGINT UNSIGNED NOT NULL COMMENT 'شناسه کاربر در هسته مرکزی',
  `product_id` INT UNSIGNED NOT NULL,
  `module` VARCHAR(50) NOT NULL COMMENT 'شناسهٔ ماژول زیرساخت',
  `server_name` VARCHAR(150) NOT NULL DEFAULT 'My Server',
  `hostname` VARCHAR(150) NULL,
  `ip_address` VARCHAR(45) NULL,
  `server_identifier` VARCHAR(100) NULL COMMENT 'شناسه یا UUID سرور در کنترل‌پنل ماژول',
  `status` ENUM('pending', 'active', 'suspended', 'terminated') NOT NULL DEFAULT 'pending',
  `specs` JSON NOT NULL COMMENT 'منابع سخت‌افزاری اختصاص‌یافته',
  `display_specs` JSON NULL COMMENT 'مشخصات نمایشی در پنل مشتری',
  `billing_cycle` VARCHAR(30) NOT NULL DEFAULT 'monthly',
  `current_monthly_rate_irr` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'آخرین نرخ شارژ شده برای این سرویس',
  `next_due_date` DATE NOT NULL COMMENT 'تاریخ سررسید بعدی',
  `auto_renew` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'تمدید خودکار از کیف پول',
  `suspended_at` DATETIME NULL,
  `suspend_reason` VARCHAR(255) NULL,
  `terminated_at` DATETIME NULL,
  `module_data` JSON NULL COMMENT 'اطلاعات اختصاصی کنترل‌پنل نظیر server_id, vps_id, node_id, port',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_services_user_id` (`user_id`),
  INDEX `idx_services_status` (`status`),
  INDEX `idx_services_due_date` (`next_due_date`),
  CONSTRAINT `fk_vn_services_product` FOREIGN KEY (`product_id`) REFERENCES `vn_products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NULL,
  `order_id` INT UNSIGNED NULL,
  `type` ENUM('new_service', 'renewal', 'upgrade', 'addon') NOT NULL DEFAULT 'new_service',
  `description` VARCHAR(255) NOT NULL,
  `amount_irr` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('unpaid', 'paid', 'cancelled', 'refunded') NOT NULL DEFAULT 'unpaid',
  `payment_method` VARCHAR(30) NULL DEFAULT 'wallet',
  `core_invoice_num` VARCHAR(100) NULL,
  `due_date` DATE NOT NULL,
  `paid_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_invoices_user_id` (`user_id`),
  INDEX `idx_invoices_service_id` (`service_id`),
  INDEX `idx_invoices_status` (`status`),
  CONSTRAINT `fk_vn_invoices_service` FOREIGN KEY (`service_id`) REFERENCES `vn_services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` BIGINT UNSIGNED NOT NULL COMMENT 'شناسه مشتری در هسته مرکزی',
  `service_id` INT UNSIGNED NULL COMMENT 'سرویس مرتبط (اختیاری)',
  `department` VARCHAR(50) NOT NULL DEFAULT 'general' COMMENT 'دپارتمان',
  `subject` VARCHAR(200) NOT NULL,
  `priority` ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
  `status` ENUM('open', 'customer_reply', 'answered', 'closed') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_tickets_user_id` (`user_id`),
  INDEX `idx_tickets_status` (`status`),
  INDEX `idx_tickets_department` (`department`),
  CONSTRAINT `fk_vn_tickets_service` FOREIGN KEY (`service_id`) REFERENCES `vn_services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_ticket_replies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL COMMENT 'نویسنده پیام',
  `is_admin` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'آیا پاسخ توسط پشتیبان/ادمین است؟',
  `message` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) NULL COMMENT 'آدرس فایل پیوست در صورت وجود',
  `attachments` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_ticket_replies_ticket` (`ticket_id`),
  CONSTRAINT `fk_vn_replies_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `vn_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_service_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_id` INT UNSIGNED NULL,
  `module` VARCHAR(50) NOT NULL,
  `action` VARCHAR(50) NOT NULL COMMENT 'provision, suspend, unsuspend, terminate, reboot, etc.',
  `status` ENUM('success', 'failed') NOT NULL DEFAULT 'success',
  `message` TEXT NOT NULL,
  `raw_request` TEXT NULL,
  `raw_response` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_logs_service_id` (`service_id`),
  INDEX `idx_logs_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_settings` (
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_module_servers` (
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
  `port_speed_mbps` INT UNSIGNED NULL,
  `anti_ddos` TINYINT(1) NULL,
  `custom_disk_type` ENUM('ssd', 'nvme') NULL,
  `cpu_model` VARCHAR(100) NULL,
  `ram_type` VARCHAR(100) NULL,
  `current_accounts` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active', 'disabled', 'error') NOT NULL DEFAULT 'active',
  `last_ping_ms` INT NULL,
  `last_ping_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_servers_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vn_system_logs` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `vn_news` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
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

CREATE TABLE IF NOT EXISTS vn_visitor_daily (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
