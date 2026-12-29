<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\BillingDates;
use VnServer\Core\DatabaseBackup;
use VnServer\Core\LandingOffers;
use VnServer\Core\SsoServiceKey;

final class SystemController extends AdminController
{
    public function config(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $serversCount      = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_module_servers`");
        $productsCount     = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_products` WHERE archived_at IS NULL AND custom_only = 0");
        $discountsCount    = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_discounts`");
        $departmentsCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_ticket_departments`");
        $osTemplatesCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_os_templates`");
        $newsCount         = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_news`");

        // بارگذاری داده‌های کلیه بخش‌های پیکربندی جهت مدیریت یکپارچه
        $servers   = $this->db->fetchAll("SELECT * FROM `vn_module_servers` ORDER BY `id` DESC");
        $groups    = $this->db->fetchAll("
            SELECT g.*, (SELECT COUNT(*) FROM `vn_products` p WHERE p.group_id = g.id AND p.custom_only = 0) as products_count
            FROM `vn_product_groups` g
            ORDER BY g.sort_order ASC, g.id ASC
        ");
        $products  = $this->db->fetchAll("
            SELECT p.*, g.name as group_name, g.slug as group_slug, node.name as server_name, t.name as template_name, " . \VnServer\Core\ModuleRegistry::HARDWARE_COLUMNS . "
            FROM `vn_products` p
            LEFT JOIN `vn_product_groups` g ON p.group_id = g.id
            " . \VnServer\Core\ModuleRegistry::PRODUCT_SERVER_JOIN . "
            LEFT JOIN `vn_pricing_templates` t ON p.pricing_template_id = t.id
            WHERE p.archived_at IS NULL AND p.custom_only = 0
            ORDER BY p.sort_order ASC, p.id ASC
        ");
        $pricingTemplates = $this->db->fetchAll("
            SELECT t.*, (SELECT COUNT(*) FROM `vn_products` p WHERE p.pricing_template_id = t.id) as products_count
            FROM `vn_pricing_templates` t
            ORDER BY t.sort_order ASC, t.id ASC
        ");
        $rates     = $this->db->fetchAll("SELECT * FROM `vn_resource_rates` ORDER BY `id` ASC");
        $discounts = $this->db->fetchAll("SELECT * FROM `vn_discounts` ORDER BY `id` DESC");

        $rawSettings = $this->db->fetchAll("SELECT * FROM `vn_settings`");
        $settings = [];
        foreach ($rawSettings as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $systemLogs = $this->db->fetchAll("SELECT * FROM `vn_system_logs` ORDER BY `id` DESC LIMIT 50");
        $activeTab  = (!empty($_GET['tab']) && $_GET['tab'] !== 'overview') ? $_GET['tab'] : '';

        if ($activeTab === 'general') {
            $receipts = $this->db->fetchAll('SELECT * FROM vn_wallet_receipts ORDER BY recorded_at DESC, transaction_id DESC LIMIT 10');
            $holds = $this->db->fetchAll("SELECT 'سفارش' AS kind, id FROM vn_orders WHERE legacy_refund_hold = 1
                UNION ALL SELECT 'سرویس', id FROM vn_services WHERE legacy_refund_hold = 1
                UNION ALL SELECT 'تغییر منابع', id FROM vn_service_resizes WHERE legacy_refund_hold = 1
                UNION ALL SELECT 'تمدید', id FROM vn_invoices WHERE payment_method = 'wallet_pending'
                    AND wallet_reference IS NULL AND status = 'unpaid'");
        }
        require_once dirname(__DIR__, 2) . '/views/admin/config.php';
    }

    public function saveSsoKey(): void
    {
        $this->requireAdminAuth();
        $input = $_POST['sso_key'] ?? '';
        $replacement = is_string($input) ? trim($input) : null;
        $key = $replacement === '' ? VENUX_API_SECRET : $replacement;
        $smsStatus = null;
        $status = is_string($key) && SsoServiceKey::valid($key) ? $this->coreBridge->checkSsoServiceKey($key, $smsStatus) : null;
        $error = match ($status) {
            null => 'کلید SSO باید ۶۴ رقم یا حرف کوچک از 0 تا 9 و a تا f باشد.',
            401 => 'Core اعتبارنامهٔ سرویس vnserver را نپذیرفت. هش همان کلید و مجوز فرم داخلی را در Core بررسی کنید.',
            403 => 'Core نشانی بازگشت ورود این سایت را برای سرویس vnserver نپذیرفت.',
            400, 404, 405 => 'Core به بررسی کلید پاسخ نداد. نسخهٔ جدید Core را Deploy کنید.',
            200 => null,
            default => 'ارتباط با Core برای بررسی کلید برقرار نشد.',
        };
        if ($error === null && $replacement !== '' && !SsoServiceKey::save($key)) {
            $error = 'Core کلید را تأیید کرد، اما فایل خصوصی تنظیمات قابل ذخیره نبود.';
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        } else {
            $_SESSION['flash_success'] = $replacement === ''
                ? 'Core کلید فعلی و نشانی بازگشت را تأیید کرد.' : 'Core کلید جدید را تأیید کرد و کلید ذخیره شد.';
            $_SESSION['flash_success'] .= match ($smsStatus) {
                'disabled' => ' ورود پیامکی برای vnserver در Core غیرفعال است.',
                'gateway_unavailable' => ' تنظیمات درگاه پیامک Core کامل نیست.',
                'ready' => ' ورود پیامکی در تنظیمات Core فعال است.',
                default => '',
            };
        }
        header('Location: /' . $this->adminSlug . '/config?tab=general#sso-key', true, 303);
    }

    public function saveConfig(): void
    {
        $this->requireAdminAuth();
        $submitted = is_array($_POST['settings'] ?? null) ? $_POST['settings'] : [];
        $redirectTab = $_POST['redirect_tab'] ?? 'automation';
        unset($submitted[LandingOffers::SETTING_KEY]);

        if (array_key_exists('landing_groups', $_POST)) {
            try {
                $assignments = (new LandingOffers($this->db))->validateAssignments($_POST['landing_groups']);
                $submitted[LandingOffers::SETTING_KEY] = json_encode($assignments, JSON_THROW_ON_ERROR);
            } catch (\DomainException $error) {
                $_SESSION['flash_error'] = $error->getMessage();
                header('Location: /' . $this->adminSlug . '/config?tab=general#landing-groups', true, 303);
                exit;
            }
        }

        if (array_key_exists(BillingDates::RENEWAL_DAYS_KEY, $submitted)) {
            $days = BillingDates::parseRenewalDays($submitted[BillingDates::RENEWAL_DAYS_KEY]);
            if ($days === null) {
                $_SESSION['flash_error'] = 'مهلت تمدید باید عددی بین ۰ و ۳۶۵ روز باشد.';
                header('Location: /' . $this->adminSlug . '/config?tab=general', true, 303);
                exit;
            }
            $submitted[BillingDates::RENEWAL_DAYS_KEY] = (string)$days;
        }

        if (array_key_exists('ticket_reply_sms', $submitted) && !in_array($submitted['ticket_reply_sms'], ['0', '1'], true)) {
            $_SESSION['flash_error'] = 'برای پیامک پاسخ تیکت یکی از گزینه‌های روشن یا خاموش را انتخاب کنید.';
            header('Location: /' . $this->adminSlug . '/config?tab=general', true, 303);
            exit;
        }

        if (array_key_exists('enamad_url', $submitted)) {
            $url = is_string($submitted['enamad_url']) ? trim($submitted['enamad_url']) : null;
            if ($url === null || ($url !== '' && !\VnServer\Core\PublicSite::validEnamadUrl($url))) {
                $_SESSION['flash_error'] = 'لینک اینماد باید یک آدرس HTTPS از دامنه enamad.ir باشد.';
                header('Location: /' . $this->adminSlug . '/config?tab=general');
                exit;
            }
            $submitted['enamad_url'] = $url;
        }

        unset($submitted['system_api_key']);
        $key = $_POST['system_api_key'] ?? '';
        if (!is_string($key) || (trim($key) !== '' && (!$this->coreBridge->acceptsSystemKey(trim($key))
            || !\VnServer\Core\SystemKey::save(trim($key))))) {
            $_SESSION['flash_error'] = 'استعلام رسید با کلید جدید یا ذخیرهٔ آن انجام نشد. مجوز و اتصال به CORE و دسترسی پوشه را بررسی کنید. کلید قبلی حفظ شد.';
            header('Location: /admin/config?tab=general', true, 303);
            exit;
        }

        foreach ($submitted as $k => $v) {
            $this->db->query("
                INSERT INTO `vn_settings` (`setting_key`, `setting_value`)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)
            ", [$k, $v]);
        }

        $_SESSION['flash_success'] = 'تنظیمات پیکربندی پلتفرم با موفقیت ذخیره شدند.';
        $location = isset($submitted[LandingOffers::SETTING_KEY])
            ? 'general#landing-groups' : urlencode($redirectTab);
        header('Location: /' . $this->adminSlug . '/config?tab=' . $location, true, 303);
        exit;
    }

    /**
     * مدیریت سرورها و نودهای متصل به ماژول‌ها
     */

    public function logs(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;
        $filter = $_GET['filter'] ?? 'all';

        $sql = "SELECT * FROM `vn_system_logs`";
        $params = [];
        if ($filter === 'modules') {
            $params = array_merge(['module'], array_keys(\VnServer\Core\ModuleRegistry::classes()));
            $sql .= ' WHERE channel IN (' . implode(',', array_fill(0, count($params), '?')) . ')
                OR channel IN (SELECT module FROM vn_module_servers)
                OR channel IN (SELECT module FROM vn_services)';
        } elseif ($filter === 'cron') {
            $sql .= " WHERE `channel` = 'cron'";
        } elseif ($filter === 'errors') {
            $sql .= " WHERE `level` = 'error'";
        }
        $sql .= " ORDER BY `id` DESC LIMIT 100";
        try {
            $logs = $this->db->fetchAll($sql, $params);
        } catch (\Throwable $t) {
            $logs = [];
            $logFailed = true;
            error_log('System log listing failed: ' . $t->getMessage());
        }

        require_once dirname(__DIR__, 2) . '/views/admin/logs.php';
    }

    public function clearLogs(): void
    {
        $this->requireAdminAuth();
        $this->db->query("TRUNCATE TABLE `vn_service_logs`");
        try {
            $this->db->query("TRUNCATE TABLE `vn_system_logs`");
        } catch (\Throwable $t) {}

        $_SESSION['flash_success'] = 'کلیه لاگ‌های سیستمی با موفقیت پاکسازی شدند.';
        header('Location: /' . $this->adminSlug . '/logs');
        exit;
    }

    /**
     * سلامت، دیاگنوستیک و پایش سیستم
     */

    public function health(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $checks = (new \VnServer\Core\SystemHealth($this->db))->checks();
        $checkedAt = time();

        require_once dirname(__DIR__, 2) . '/views/admin/health.php';
    }

    public function downloadDatabase(): void
    {
        $this->requireAdminAuth();
        $file = tmpfile();
        try {
            if ($file === false) {
                throw new \RuntimeException('Could not open temporary backup file.');
            }
            (new DatabaseBackup($this->db->getPdo()))->export($file);
            rewind($file);
            $filename = 'vnserver-' . gmdate('Y-m-d-His') . '.jsonl';
            header('Cache-Control: no-store');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            fpassthru($file);
        } catch (\Throwable $error) {
            error_log('Database backup failed: ' . $error::class . ' (' . $error->getCode() . ')');
            $_SESSION['flash_error'] = 'تهیهٔ فایل پشتیبان دیتابیس انجام نشد.';
            header('Location: /admin/health#database', true, 303);
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
    }

    public function restoreDatabase(): void
    {
        $this->requireAdminAuth();
        $upload = $_FILES['backup'] ?? [];
        $file = false;
        try {
            if (($_POST['confirm_restore'] ?? '') !== '1') {
                throw new \DomainException('جایگزینی دیتابیس را تأیید کنید.');
            }
            if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null)
                || !is_uploaded_file($upload['tmp_name'])) {
                throw new \DomainException('بارگذاری فایل کامل نشد. فایل و محدودیت حجم سرور را بررسی کنید.');
            }
            $file = fopen($upload['tmp_name'], 'rb');
            if ($file === false) {
                throw new \RuntimeException('Could not open uploaded backup.');
            }
            (new DatabaseBackup($this->db->getPdo()))->restore($file);
            unset($_SESSION['vn_local_admin'], $_SESSION['csrf']);
            $_SESSION['database_restored'] = true;
            header('Location: /admin/login', true, 303);
            return;
        } catch (\DomainException $error) {
            $_SESSION['flash_error'] = $error->getMessage();
        } catch (\Throwable $error) {
            error_log('Database restore failed: ' . $error::class . ' (' . $error->getCode() . ')');
            $_SESSION['flash_error'] = 'بازیابی دیتابیس انجام نشد.';
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
        header('Location: /admin/health#database', true, 303);
    }
}
