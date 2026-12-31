<?php
namespace VnServer\Modules\Virtualizor;

use VnServer\Core\BaseServiceModule;
use VnServer\Core\Router;

final class ServicePage extends \VnServer\Core\ServicePage
{
    public function context(?BaseServiceModule $moduleInstance, array $service, int $userId): array
    {
        $hasVpsDashboard = $moduleInstance instanceof VirtualizorModule
            && $service['status'] === 'active' && (int)($service['server_identifier'] ?? 0) > 0;
        $vpsTab = $hasVpsDashboard ? ($_GET['tab'] ?? '') : '';
        $vpsPanelUrl = $vpsTab === 'virtualizor' ? $moduleInstance->enduserPanelUrl($service) : null;
        $vpsConfig = $vpsTab === 'settings' ? $this->vpsConfig($service) : [];
        $reinstallAllowed = !empty($vpsConfig['allow_reinstall']);
        $osTemplates = $vpsTab === 'settings' && $reinstallAllowed
            ? ($moduleInstance->operatingSystemTemplates()[$vpsConfig['virt_type'] ?? $vpsConfig['virt'] ?? 'kvm'] ?? [])
            : [];
        return compact('hasVpsDashboard', 'vpsTab', 'vpsPanelUrl', 'reinstallAllowed', 'osTemplates') + [
            'moduleView' => __DIR__ . '/service_tabs.php',
            'accessView' => dirname(__DIR__, 2) . '/views/client/partials/service-password-access.php',
            'metricsView' => __DIR__ . '/service_metrics.php',
            'showOverview' => !in_array($vpsTab, ['settings', 'virtualizor'], true),
        ];
    }

    public function action(BaseServiceModule $moduleInstance, array $service, int $userId, string $action): void
    {
        $serviceId = (int)$service['id'];
        if ($action === 'panel' && $moduleInstance instanceof VirtualizorModule) {
            header('Cache-Control: no-store');
            session_write_close();
            try {
                $result = $moduleInstance->panelRequest($service, $_POST);
            } catch (\InvalidArgumentException $exception) {
                Router::json(['error' => ['Unsupported panel action']], 422);
            }
            Router::json($result ?? ['error' => ['Panel unavailable']], $result === null ? 502 : 200);
        }
        if ($action === 'metrics' && $moduleInstance instanceof VirtualizorModule) {
            header('Cache-Control: no-store');
            session_write_close();
            $metrics = $moduleInstance->clientMetrics($service);
            Router::json(['metrics' => $metrics], $metrics === null ? 503 : 200);
        }
        if ($moduleInstance instanceof VirtualizorModule
            && in_array($action, ['guest-password', 'guest-hostname', 'guest-reinstall'], true)) {
            try {
                $_SESSION['flash_success'] = $this->updateVpsSettings($moduleInstance, $service, $action);
            } catch (\DomainException $error) {
                $_SESSION['flash_error'] = $error->getMessage();
            }
            header('Cache-Control: no-store');
            header('Location: /client/services/' . $serviceId . '?tab=settings', true, 303);
            exit;
        }
    }

    private function vpsConfig(array $service): array
    {
        $snapshot = !empty($service['order_id'])
            ? $this->db->fetchColumn('SELECT product_snapshot FROM vn_orders WHERE id = ?', [$service['order_id']])
            : null;
        $product = json_decode((string)$snapshot, true) ?: [];
        $config = $product['module_config'] ?? $service['module_config']
            ?? $this->db->fetchColumn('SELECT module_config FROM vn_products WHERE id = ?', [$service['product_id']]);
        return is_array($config) ? $config : (json_decode((string)$config, true) ?: []);
    }

    private function updateVpsSettings(VirtualizorModule $driver, array $service, string $action): string
    {
        $id = (int)($service['server_identifier'] ?? 0);
        if ($id < 1) {
            throw new \DomainException('شناسهٔ سرور در Virtualizor در دسترس نیست.');
        }
        $serviceId = (int)$service['id'];
        if (($_SESSION['vps_settings_attempt'][$serviceId] ?? 0) > time() - 20) {
            throw new \DomainException('چند ثانیه صبر کنید و سپس دوباره تلاش کنید.');
        }

        if ($action === 'guest-hostname') {
            $hostname = is_string($_POST['new_hostname'] ?? null) ? strtolower(trim($_POST['new_hostname'])) : '';
            if (strlen($hostname) > 150 || !str_contains($hostname, '.') || str_ends_with($hostname, '.')
                || !filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                throw new \DomainException('نام میزبان کامل و معتبر وارد کنید، مانند server.example.com.');
            }
            if ($hostname === $service['hostname']) {
                return 'این نام میزبان از قبل برای سرور ثبت شده است.';
            }
            if ($this->db->fetchOne(
                "SELECT id FROM vn_services WHERE hostname = ? AND id <> ? AND status <> 'terminated' LIMIT 1",
                [$hostname, $serviceId]
            ) || $driver->hostnameExists($hostname) !== false) {
                throw new \DomainException('آزاد بودن نام میزبان در پنل مقصد تأیید نشد.');
            }
            $_SESSION['vps_settings_attempt'][$serviceId] = time();
            if (!$driver->changeGuestSettings($id, ['hostname' => $hostname])) {
                throw new \DomainException('Virtualizor تغییر نام میزبان را تأیید نکرد.');
            }
            $this->db->update('vn_services', ['hostname' => $hostname], 'id = ? AND server_identifier = ?', [$serviceId, $id]);
            return 'نام میزبان به‌روز شد.';
        }

        $password = $_POST['guest_password'] ?? null;
        $confirmation = $_POST['confirm_guest_password'] ?? null;
        if (!is_string($password) || !is_string($confirmation) || !hash_equals($password, $confirmation)
            || strlen($password) < 12 || strlen($password) > 72 || preg_match('/[\x00-\x20\x7f]/', $password)
            || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
            || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
            throw new \DomainException('رمز و تکرار آن باید یکسان باشند. از ۱۲ تا ۷۲ بایت شامل حرف بزرگ، حرف کوچک، عدد و نشانه استفاده کنید.');
        }
        $stored = json_decode($service['module_data'] ?? '{}', true) ?: [];
        $data = \VnServer\Core\ServiceCredentials::reveal($stored);
        if (!\VnServer\Core\ServiceCredentials::available() || (isset($stored['credentials']) && $data === $stored)) {
            throw new \DomainException('ذخیرهٔ امن اطلاعات ورود فعلاً در دسترس نیست.');
        }
        $data['root_password'] = $password;
        $reinstall = $action === 'guest-reinstall';
        if ($reinstall) {
            $config = $this->vpsConfig($service);
            if (empty($config['allow_reinstall']) || ($_POST['confirm_reinstall'] ?? null) !== '1') {
                throw new \DomainException('نصب مجدد به مجوز پلن و تأیید پاک‌شدن دیسک نیاز دارد.');
            }
            $osId = filter_var($_POST['guest_os'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $templates = $driver->operatingSystemTemplates();
            $template = $templates[$config['virt_type'] ?? $config['virt'] ?? 'kvm'][$osId] ?? null;
            if (!$osId || !$template) {
                throw new \DomainException('قالب سیستم‌عامل انتخاب‌شده در نود مقصد در دسترس نیست.');
            }
            $data['os_installed'] = (string)$osId;
            $data['root_user'] = preg_match('/windows|winserver/i', ($template['distro'] ?? '') . ' ' . $template['name'])
                ? 'Administrator' : 'root';
        }
        $encoded = json_encode(\VnServer\Core\ServiceCredentials::seal($data), JSON_THROW_ON_ERROR);
        $_SESSION['vps_settings_attempt'][$serviceId] = time();
        $account = $data['root_user'] ?? null;
        $accepted = $reinstall ? $driver->reinstallGuest($id, $osId, $password)
            : $driver->changeGuestPassword($service, $password, is_string($account) ? $account : null);
        if (!$accepted) {
            throw new \DomainException('Virtualizor درخواست را تأیید نکرد. پیش از تلاش مجدد وضعیت سرور را بررسی کنید.');
        }
        $this->db->update('vn_services', ['module_data' => $encoded], 'id = ? AND server_identifier = ?', [$serviceId, $id]);
        return $reinstall ? 'درخواست نصب مجدد ثبت شد. منتظر تکمیل نصب در Virtualizor بمانید.'
            : 'Virtualizor درخواست تغییر رمز را پذیرفت. ممکن است رمز جدید پس از روشن‌شدن بعدی سرور اعمال شود.';
    }
}
