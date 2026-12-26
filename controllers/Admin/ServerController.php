<?php

namespace VnServer\Controllers\Admin;

use VnServer\Core\Router;
use VnServer\Core\ModuleRegistry;

final class ServerController extends AdminController
{
    public function osTemplates(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;
        $osTemplates = $this->db->fetchAll("SELECT * FROM `vn_os_templates` ORDER BY `sort_order` ASC, `id` ASC");
        require_once dirname(__DIR__, 2) . '/views/admin/os_templates.php';
    }

    public function saveOsTemplate(): void
    {
        $this->requireAdminAuth();
        $id            = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name          = trim($_POST['name'] ?? '');
        $slug          = trim($_POST['slug'] ?? '') ?: strtolower(preg_replace('/[^a-zA-Z0-9_.-]/', '-', $name));
        $slug          = trim($slug, '-');
        $family        = trim($_POST['family'] ?? 'linux');
        $version       = trim($_POST['version'] ?? '');
        $badge         = trim($_POST['badge'] ?? '');
        $iconLetter    = trim($_POST['icon_letter'] ?? strtoupper(substr($name, 0, 1)));
        $colorClass    = trim($_POST['color_class'] ?? 'orange');
        $priceExtraIrr = (int)($_POST['price_extra_irr'] ?? 0);
        $sortOrder     = (int)($_POST['sort_order'] ?? 0);
        $isActive      = isset($_POST['is_active']) ? 1 : 0;

        $data = [
            'name'            => $name,
            'slug'            => $slug,
            'family'          => $family,
            'version'         => $version,
            'badge'           => $badge,
            'icon_letter'     => $iconLetter,
            'color_class'     => $colorClass,
            'price_extra_irr' => $priceExtraIrr,
            'sort_order'      => $sortOrder,
            'is_active'       => $isActive
        ];

        if ($id) {
            $this->db->update('vn_os_templates', $data, 'id = ?', [$id]);
            $_SESSION['flash_success'] = "سیستم‌عامل '{$name}' به‌روزرسانی شد.";
        } else {
            $this->db->insert('vn_os_templates', $data);
            $_SESSION['flash_success'] = "سیستم‌عامل '{$name}' به گزینه‌های انتخاب سرور اضافه گردید.";
        }

        header('Location: /' . $this->adminSlug . '/os-templates');
        exit;
    }

    public function deleteOsTemplate(): void
    {
        $this->requireAdminAuth();
        $id = (int)($_POST['id'] ?? 0);
        $this->db->delete('vn_os_templates', 'id = ?', [$id]);
        $_SESSION['flash_success'] = 'سیستم‌عامل با موفقیت حذف گردید.';
        header('Location: /' . $this->adminSlug . '/os-templates');
        exit;
    }

    /**
     * مدیریت اخبار و اطلاعیه‌ها
     */

    public function servers(): void
    {
        $this->requireAdminAuth();
        $adminSlug = $this->adminSlug;

        $servers = $this->db->fetchAll("
            SELECT s.*, (SELECT setting_value FROM vn_settings WHERE setting_key = CONCAT('ptero_panel_url_', s.id)) AS panel_origin,
                   (SELECT COUNT(*) FROM `vn_products` p WHERE p.server_id = s.id AND p.archived_at IS NULL) as products_count,
                   (SELECT COUNT(*) FROM vn_product_groups g WHERE g.server_id = s.id) AS groups_count,
                   (SELECT COUNT(*) FROM vn_services srv JOIN vn_products pr ON srv.product_id = pr.id
                    WHERE srv.module_server_id = s.id OR (srv.module_server_id IS NULL AND pr.server_id = s.id)) AS services_count
            FROM `vn_module_servers` s
            ORDER BY s.id DESC
        ");
        require_once dirname(__DIR__, 2) . '/views/admin/servers.php';
    }

    public function saveServer(): void
    {
        $this->requireAdminAuth();

        $serverId    = (int)($_POST['server_id'] ?? $_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $module      = trim($_POST['module'] ?? '');
        $isManual    = $module === 'manual';
        $hostname    = trim($_POST['hostname'] ?? '');
        $isSsl       = (int)($_POST['is_ssl'] ?? 1);
        $port        = (int)($_POST['port'] ?? ModuleRegistry::defaultPort($module, (bool)$isSsl));
        $apiKey      = trim($_POST['api_key'] ?? '');
        $apiSecret   = trim($_POST['api_secret'] ?? '');
        $maxAccounts = (int)($_POST['max_accounts'] ?? 100);
        $diskType = $_POST['custom_disk_type'] ?? null;
        $status = $_POST['manual_status'] ?? 'active';
        if ($isManual) {
            // Manual nodes use the hostname field for their display-only location.
            $hostname = trim($_POST['manual_location'] ?? '');
            $port = $isSsl = 0;
            $apiKey = $apiSecret = '';
        }
        $origin = $module === 'pterodactyl' ? ($_POST['panel_origin'] ?? null) : null;
        if ($origin !== null) {
            $origin = is_string($origin) ? trim($origin) : null;
            if ($origin === null || ($origin !== '' && !\VnServer\Modules\Pterodactyl\PterodactylModule::validPanelOrigin($origin))) {
                $_SESSION['flash_error'] = 'آدرس پنل کاربر باید با https:// شروع شود و فقط شامل دامنه و پورت اختیاری باشد.';
                header('Location: /' . $this->adminSlug . '/servers', true, 303);
                exit;
            }
        }

        $hardware = [];
        if (array_key_exists('anti_ddos', $_POST)) {
            $protection = $_POST['anti_ddos'];
            if (!is_string($protection) || !isset(ModuleRegistry::ANTI_DDOS_LABELS[$protection])) {
                $_SESSION['flash_error'] = 'وضعیت Anti-DDoS معتبر نیست.';
                header('Location: /' . $this->adminSlug . '/servers', true, 303);
                exit;
            }
            $hardware['anti_ddos'] = $protection === '' ? null : (int)$protection;
        }
        $speed = $_POST['port_speed_mbps'] ?? '';
        if ($speed !== '' && (!is_string($speed) || !isset(ModuleRegistry::PORT_SPEEDS[$speed]))) {
            $_SESSION['flash_error'] = 'سرعت پورت شبکه را از گزینه‌های موجود انتخاب کنید.';
            header('Location: /' . $this->adminSlug . '/servers', true, 303);
            exit;
        }
        $hardware['port_speed_mbps'] = $speed === '' ? null : (int)$speed;
        foreach (['cpu_model', 'ram_type'] as $field) {
            $value = $_POST[$field] ?? '';
            if (!is_string($value) || !preg_match('/\A[^\x00-\x1f\x7f]{0,100}\z/u', $value)) {
                $_SESSION['flash_error'] = 'مدل پردازنده و نوع رم باید تک‌خطی و حداکثر ۱۰۰ نویسه باشند.';
                header('Location: /' . $this->adminSlug . '/servers', true, 303);
                exit;
            }
            $hardware[$field] = trim($value) === '' ? null : trim($value);
        }
        if (!in_array($diskType, ['ssd', 'nvme'], true)) {
            $_SESSION['flash_error'] = 'نوع دیسک سرور را انتخاب کنید.';
            header('Location: /' . $this->adminSlug . '/servers', true, 303);
            exit;
        }

        $moduleAdmin = (new ModuleRegistry($this->db))->admin($module);
        $validConnection = $isManual
            ? strlen($hostname) <= 255 && in_array($status, ['active', 'disabled'], true)
            : $moduleAdmin && $hostname !== '' && ($serverId || $apiKey !== '') && $port >= 1 && $port <= 65535
                && (!$moduleAdmin::REQUIRES_SECRET || $serverId || $apiSecret !== '');
        if ($name === '' || strlen($name) > 150 || $maxAccounts < 1 || !$validConnection) {
            $_SESSION['flash_error'] = $isManual ? 'نام، موقعیت، وضعیت و ظرفیت سرور دستی را بررسی کنید.' : 'نام، آدرس سرور و کلید API الزامی می‌باشند.';
            header('Location: /' . $this->adminSlug . '/servers');
            exit;
        }

        if (($portError = $moduleAdmin?->portError($port, (bool)$isSsl))) {
            $_SESSION['flash_error'] = $portError;
            header('Location: /' . $this->adminSlug . '/servers', true, 303);
            exit;
        }

        if ($serverId > 0) {
            $saved = $this->db->fetchOne('SELECT * FROM vn_module_servers WHERE id = ?', [$serverId]);
            if (!$saved || $saved['module'] !== $module || (!$isManual && ($saved['hostname'] !== $hostname
                || (int)$saved['port'] !== $port || (bool)$saved['is_ssl'] !== (bool)$isSsl))) {
                $_SESSION['flash_error'] = 'برای تغییر مقصد اتصال، یک پنل جدا ثبت کنید.';
                header('Location: /' . $this->adminSlug . '/servers', true, 303);
                exit;
            }
            if (!$isManual && (($apiKey === '' && empty($saved['api_key']))
                || ($moduleAdmin::REQUIRES_SECRET && $apiSecret === '' && empty($saved['api_secret'])))) {
                $_SESSION['flash_error'] = 'اعتبارنامه‌های مورد نیاز ماژول را وارد کنید.';
                header('Location: /' . $this->adminSlug . '/servers', true, 303);
                exit;
            }
            $updateData = [
                'name'         => $name,
                'module'       => $module,
                'hostname'     => $hostname,
                'port'         => $port,
                'is_ssl'       => $isSsl,
                'max_accounts' => $maxAccounts,
                'custom_disk_type' => $diskType,
                ...$hardware,
            ];
            if ($isManual) {
                $updateData['status'] = $status;
            }
            if ($apiKey !== '') {
                $updateData['api_key'] = $apiKey;
            }
            if ($apiSecret !== '') {
                $updateData['api_secret'] = $apiSecret;
            }

            $this->db->update('vn_module_servers', $updateData, 'id = ?', [$serverId]);
            $_SESSION['flash_success'] = "مشخصات سرور {$name} با موفقیت ویرایش و بروزرسانی شد.";
        } else {
            $serverId = $this->db->insert('vn_module_servers', [
                'name'         => $name,
                'module'       => $module,
                'hostname'     => $hostname,
                'port'         => $port,
                'is_ssl'       => $isSsl,
                'api_key'      => $apiKey,
                'api_secret'   => $apiSecret,
                'max_accounts' => $maxAccounts,
                'custom_disk_type' => $diskType,
                ...$hardware,
                'status'       => $isManual ? $status : 'active',
                'created_at'   => date('Y-m-d H:i:s')
            ]);
            $_SESSION['flash_success'] = "سرور {$name} با موفقیت ذخیره شد.";
        }

        if ($origin !== null) {
            $this->db->query('INSERT INTO vn_settings (setting_key, setting_value) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', ['ptero_panel_url_' . $serverId, rtrim($origin, '/')]);
        }
        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=servers' : '/' . $this->adminSlug . '/servers';
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function deleteServer(): void
    {
        $this->requireAdminAuth();
        $serverId = (int)($_POST['server_id'] ?? 0);
        if ($serverId > 0) {
            // بررسی اتصال سرویس‌ها و محصولات
            $usedInGroups = (int)$this->db->fetchColumn('SELECT COUNT(*) FROM vn_product_groups WHERE server_id = ?', [$serverId]);
            $usedInProducts = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_products` WHERE `server_id` = ? AND archived_at IS NULL", [$serverId]);
            $usedInServices = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services` s JOIN `vn_products` p ON s.product_id = p.id WHERE s.module_server_id = ? OR (s.module_server_id IS NULL AND p.server_id = ?)", [$serverId, $serverId]);

            $usedInOrders = (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM vn_orders WHERE status IN ('pending_payment', 'processing') AND COALESCE(delivery_state, '') <> 'payment_expired' AND JSON_UNQUOTE(JSON_EXTRACT(product_snapshot, '$.server_id')) = ?",
                [(string)$serverId]
            );
            if ($usedInGroups > 0 || $usedInProducts > 0 || $usedInServices > 0 || $usedInOrders > 0) {
                $_SESSION['flash_error'] = "امکان حذف این سرور وجود ندارد؛ {$usedInServices} سرویس، {$usedInProducts} محصول، {$usedInGroups} گروه و {$usedInOrders} سفارش باز به این سرور متصل‌اند.";
                $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=servers' : '/' . $this->adminSlug . '/servers';
                header('Location: ' . $redirectUrl);
                exit;
            }

            $this->db->delete('vn_module_servers', 'id = ?', [$serverId]);
            $this->db->delete('vn_settings', 'setting_key = ?', ['ptero_panel_url_' . $serverId]);
            $_SESSION['flash_success'] = 'سرور با موفقیت حذف گردید.';
        }
        $redirectUrl = !empty($_POST['from_config']) ? '/' . $this->adminSlug . '/config?tab=servers' : '/' . $this->adminSlug . '/servers';
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * متد تست زنده اتصال به سرور و اعتبارسنجی API (AJAX JSON)
     */

    public function testServerConnection(): void
    {
        $this->requireAdminAuth();

        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true) ?: $_POST;

        $serverId = (int)($data['server_id'] ?? 0);
        if ($serverId > 0) {
            $saved = $this->db->fetchOne('SELECT * FROM vn_module_servers WHERE id = ?', [$serverId]);
            if (!$saved) {
                Router::json(['success' => false, 'message' => 'سرور مورد نظر یافت نشد.'], 404);
            }
            if (isset($data['hostname']) && ($saved['module'] !== ($data['module'] ?? '')
                || $saved['hostname'] !== trim($data['hostname']) || (int)$saved['port'] !== (int)($data['port'] ?? 0)
                || (bool)$saved['is_ssl'] !== !empty($data['is_ssl']))) {
                Router::json(['success' => false, 'message' => 'برای تغییر مقصد اتصال، یک پنل جدا ثبت کنید.'], 400);
            }
            $data = array_intersect_key($data, ['api_key'=>true, 'api_secret'=>true]) + $saved;
        }
        $module = trim($data['module'] ?? '');
        $hostname = trim($data['hostname'] ?? '');
        $isSsl = !empty($data['is_ssl']);
        $port = (int)($data['port'] ?? ModuleRegistry::defaultPort($module, $isSsl));
        $apiKey = trim($data['api_key'] ?? '');
        $apiSecret = trim($data['api_secret'] ?? '');
        if ($serverId > 0) {
            if ($apiKey === '') $apiKey = $saved['api_key'];
            if ($apiSecret === '') $apiSecret = $saved['api_secret'] ?? '';
        }

        if (empty($hostname) || empty($apiKey)) {
            Router::json(['success' => false, 'message' => 'آدرس سرور و کلید API الزامی هستند.'], 400);
        }

        $handler = (new ModuleRegistry($this->db))->admin($module);
        if (!$handler) Router::json(['success' => false, 'message' => 'ماژول معتبر نیست.'], 400);
        if ($handler::REQUIRES_SECRET && $apiSecret === '') {
            Router::json(['success' => false, 'message' => 'رمز API این ماژول الزامی است.'], 400);
        }
        if ($portError = $handler->portError($port, (bool)$isSsl)) {
            Router::json(['success' => false, 'message' => $portError], 400);
        }
        [$success, $message, $latency] = $handler->test($hostname, $port, (bool)$isSsl, $apiKey, $apiSecret);

        // به‌روزرسانی وضعیت در دیتابیس
        if ($serverId > 0 && $success) {
            $this->db->update('vn_module_servers', [
                'last_ping_ms' => $latency,
                'last_ping_at' => date('Y-m-d H:i:s'),
                'status'       => 'active'
            ], 'id = ?', [$serverId]);
        }

        try {
            $this->db->insert('vn_system_logs', [
                'channel'    => 'module',
                'level'      => $success ? 'info' : 'error',
                'message'    => "تست اتصال به سرور {$hostname} ({$module}) - " . ($success ? "موفق ({$latency}ms)" : "ناموفق"),
                'details'    => $message,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Throwable $t) {}

        Router::json([
            'success'    => $success,
            'latency_ms' => $latency,
            'message'    => $message,
            'module'     => $module
        ]);
    }

    /**
     * لاگ‌ها و رویدادهای سیستم
     */

    public function liveModuleData(array $params): void
    {
        $this->requireAdminAuth();
        $module = $params['module'] ?? '';
        $handler = (new ModuleRegistry($this->db))->admin($module);
        if (!$handler || !defined($handler::class . '::LIVE_ENDPOINT') || !is_callable([$handler, 'live'])
            || $handler::LIVE_ENDPOINT !== ($params['endpoint'] ?? null)) {
            Router::json(['success' => false], 404);
            return;
        }
        $handler->live($module);
    }
}
