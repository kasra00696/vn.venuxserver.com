<?php
/**
 * vnserver - Virtualizor Cloud & KVM Module
 * اتوماسیون کامل سرورهای ابری KVM با پشتیبانی از وب‌کنسول VNC، ریبوت زنده و مدیریت IP
 */

namespace VnServer\Modules\Virtualizor;

use VnServer\Core\BaseServiceModule;

class VirtualizorModule extends BaseServiceModule
{
    private string $panelUrl;
    private string $apiKey;
    private string $apiPass;

    public const LABEL = 'ویرچوالیزور (Virtualizor KVM)';
    public const ADMIN_ACTIONS = ['start' => 'روشن کردن', 'reboot' => 'راه‌اندازی مجدد', 'poweroff' => 'خاموش کردن'];
    public const HTTP_PORT = '4084';
    public const HTTPS_PORT = '4085';
    public const KEY_LABEL = 'کلید API ویتوالیژور';
    public const SECRET_LABEL = 'گذرواژه API ویتوالیژور';

    public static function connect(array $target, array $config): ?static
    {
        if (empty($config['api_pass'])) return null;
        $config['novnc_enabled'] = getenv('VNSERVER_VIRTUALIZOR_NOVNC_' . (int)$target['id']) === '1';
        return new static($config);
    }

    public function onPendingReadiness(array $service, array $ready): ?string
    {
        if (empty($ready['powered_off'])) return null;
        $data = json_decode($service['module_data'] ?? '{}', true, 512, JSON_THROW_ON_ERROR) ?: [];
        $createdAt = (int)($data['virtualizor_created_at'] ?? (strtotime($service['created_at'] ?? '') ?: 0));
        if (empty($data['virtualizor_start_requested']) && $createdAt && time() - $createdAt >= 300) {
            $data['virtualizor_start_requested'] = time();
            $claimed = $this->db->query(
                "UPDATE vn_services SET module_data = ? WHERE id = ? AND status = 'pending'
                   AND server_identifier = ? AND module_data = ?",
                [json_encode($data, JSON_THROW_ON_ERROR), $service['id'], $service['server_identifier'], $service['module_data']]
            )->rowCount();
            if ($claimed === 1) {
                $start = $this->actionStart($service);
                return !empty($start['success'])
                    ? 'درخواست روشن‌شدن به Virtualizor ارسال شد. وضعیت دوباره بررسی می‌شود.'
                    : 'Virtualizor روشن‌شدن سرور را تأیید نکرد.';
            }
        }
        return null;
    }

    public function __construct(array $moduleConfig = [])
    {
        parent::__construct($moduleConfig);
        $this->panelUrl = rtrim($moduleConfig['panel_url'] ?? getenv('VIRTUALIZOR_URL') ?: 'https://vps.venuxserver.com:4085', '/');
        $this->apiKey   = $moduleConfig['api_key'] ?? getenv('VIRTUALIZOR_KEY') ?: 'demo_virt_api_key';
        $this->apiPass  = $moduleConfig['api_pass'] ?? getenv('VIRTUALIZOR_PASS') ?: 'demo_virt_api_pass';
    }

    public function getManifest(): array
    {
        $jsonFile = __DIR__ . '/module.json';
        if (file_exists($jsonFile)) {
            return json_decode(file_get_contents($jsonFile), true) ?: [];
        }
        return [
            'name'    => 'Virtualizor Cloud & KVM Automation Engine',
            'slug'    => 'virtualizor',
            'version' => '2.5.0',
            'author'  => 'VenuxServer Engineering'
        ];
    }

    public function renderProductConfigForm(array $context = []): string
    {
        $servers = $context['servers'] ?? [];
        $adminSlug = $context['adminSlug'] ?? 'vx-manage-x79';
        $moduleSlug = $context['moduleSlug'] ?? ($this->getManifest()['slug'] ?? '');
        $custom = !empty($context['custom']);
        $prefix = $custom ? 'group-' : '';
        $moduleEndpoint = Admin::LIVE_ENDPOINT;
        ob_start();
        require __DIR__ . '/config_form.php';
        return ob_get_clean();
    }

    public function getProductConfigFields(): array
    {
        return [
            'plan_id' => [
                'label'       => 'شناسه پلن ویتوالیژور (Plan ID)',
                'type'        => 'number',
                'default'     => 1,
                'description' => 'شناسه پلن قالب‌بندی‌شده در سرور Virtualizor Master'
            ],
            'os_template' => [
                'label'       => 'سیستم‌عامل پیش‌فرض (OS Template)',
                'type'        => 'select',
                'options'     => [
                    'ubuntu-22.04'   => 'Ubuntu 22.04 LTS (Jammy)',
                    'ubuntu-24.04'   => 'Ubuntu 24.04 LTS (Noble)',
                    'debian-12'      => 'Debian 12 (Bookworm)',
                    'almalinux-9'    => 'AlmaLinux 9 (Enterprise)',
                    'windows-2022'   => 'Windows Server 2022 Standard'
                ],
                'default'     => 'ubuntu-22.04',
                'description' => 'تمپلیت اولیه جهت نصب خودکار بعد از تحویل'
            ],
            'virt' => [
                'label'       => 'نوع مجازی‌ساز',
                'type'        => 'select',
                'options'     => [
                    'kvm'     => 'KVM (تضمین ۱۰۰٪ منابع اختصاصی)',
                    'lxc'     => 'LXC Container',
                    'xen'     => 'XenServer'
                ],
                'default'     => 'kvm'
            ],
            'bandwidth_gb' => [
                'label'       => 'سقف ترافیک ماهانه (گیگابایت)',
                'type'        => 'number',
                'default'     => 5000,
                'description' => '0 برای نامحدود'
            ]
        ];
    }

    public function operatingSystemTemplates(): ?array
    {
        $data = $this->callVirtualizorApi($this->panelUrl . '/index.php?act=ostemplates&api=json');
        if (!is_array($data['oslist'] ?? null)) {
            return null;
        }
        $templates = [];
        foreach ($data['oslist'] as $virt => $items) {
            if (is_array($items)) {
                $templates[$virt] = self::indexOsTemplates($items);
            }
        }
        return $templates;
    }

    private static function indexOsTemplates(array $items): array
    {
        $templates = [];
        foreach ($items as $key => $item) {
            if (is_array($item) && !isset($item['name'])) {
                $templates += self::indexOsTemplates($item);
                continue;
            }
            $id = is_array($item) ? ($item['osid'] ?? $key) : $key;
            $name = is_array($item) ? $item['name'] : $item;
            if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1
                || !is_string($name) || trim($name) === ''
                || (is_array($item) && isset($item['active']) && !(bool)$item['active'])) {
                continue;
            }
            $templates[(int)$id] = is_array($item) ? $item : ['name' => $name];
        }
        return $templates;
    }

    public function resolveOsMap(array $templates, array $catalog, array $overrides): array
    {
        $normalize = static fn (string $value): string => trim(preg_replace('/[^a-z0-9.]+/', '-', strtolower($value)), '-');
        $map = [];
        foreach ($catalog as $os) {
            $slug = $os['slug'];
            $configured = $overrides[$slug] ?? null;
            if ($configured !== null) {
                if (!isset($templates[$configured])) {
                    throw new \DomainException("قالب انتخاب‌شده برای $slug روی نود مقصد موجود نیست.");
                }
                $map[$slug] = $configured;
                continue;
            }
            $matches = [];
            foreach ($templates as $id => $template) {
                $name = is_array($template) ? ($template['name'] ?? '') : $template;
                if (!ctype_digit((string)$id) || (int)$id < 1 || !is_string($name)) continue;
                $name = $normalize($name);
                if ($name === $normalize($os['name'])
                    || preg_match('/(?:^|-)'.preg_quote($normalize($slug), '/').'(?:-|$)/D', $name)) {
                    $matches[] = (int)$id;
                }
            }
            if (count($matches) === 1) {
                $map[$slug] = $matches[0];
            }
        }
        return $map;
    }

    public function validateProvisioning(array $product, array $specs): ?string
    {
        $config = json_decode($product['module_config'] ?? '{}', true) ?: [];
        $virt = $config['virt_type'] ?? $config['virt'] ?? 'kvm';
        $id = (int)($specs['os_template'] ?? 0);
        $templates = $this->operatingSystemTemplates();
        return $id > 0 && isset($templates[$virt][$id]) ? null : 'سیستم‌عامل در پنل مقصد تأیید نشد.';
    }

    public static function supportsStandaloneCustomBuild(): bool
    {
        return true;
    }

    public static function migrateCustomConfig(array $preset, array $overrides, int $defaultIps, string $diskType): array
    {
        $config = self::customBuildConfig($preset, $overrides, $diskType) + ['virt_type' => 'kvm', 'os_map' => []];
        $config['ips'] = $defaultIps;
        unset($config['plan_id'], $config['cores'], $config['ram_mb'], $config['space_gb']);
        return $config;
    }

    public function resolveCustomDelivery(array $config): array
    {
        return empty($config['os_map']) ? $this->withOperatingSystems($config) : $config;
    }

    public function withOperatingSystems(array $config): array
    {
        $liveTemplates = $this->operatingSystemTemplates();
        $templates = $liveTemplates[$config['virt_type']] ?? [];
        if (!$templates) {
            throw new \DomainException('قالب سیستم‌عامل از سرور مقصد دریافت نشد.');
        }
        $catalog = $this->db->fetchAll('SELECT slug, name FROM vn_os_templates WHERE is_active = 1');
        $map = $this->resolveOsMap($templates, $catalog, $config['os_map']);
        $mapped = array_flip($map);
        $additional = [];
        foreach ($templates as $id => $template) {
            if (isset($mapped[$id])) {
                continue;
            }
            $slug = 'virtualizor-os-' . $id;
            $map[$slug] = $id;
            $additional[$slug] = [
                'slug' => $slug,
                'name' => $template['name'],
                'family' => stripos(($template['distro'] ?? '') . ' ' . $template['name'], 'win') !== false
                    ? 'windows' : 'linux',
                'price_extra_irr' => 0,
            ];
        }
        $config['os_map'] = $config['os_map_overrides'] = $map;
        $config['virtualizor_os_templates'] = $additional;
        return $config;
    }

    public static function customBuildConfig(array $preset, array $overrides, string $diskType): array
    {
        if (isset($overrides['storage_' . $diskType])) {
            $preset['storage'] = $overrides['storage_' . $diskType];
        }
        unset($overrides['storage_ssd'], $overrides['storage_nvme']);
        return parent::customBuildConfig($preset, $overrides, $diskType);
    }

    public static function customNetwork(array $config): ?array
    {
        return [
            'type' => 'ip', 'field' => 'ips', 'label' => 'تعداد آی‌پی',
            'min' => 1, 'max' => max(1, min(8, (int)($config['max_customer_ips'] ?? 8))),
            'default' => (int)($config['ips'] ?? 1), 'rate' => 'extra_ip',
        ];
    }

    public static function resizeConfirmation(): string
    {
        return 'تأیید می‌کنم که تغییر ممکن است نیاز به راه‌اندازی مجدد VPS داشته باشد. دیسک فقط قابل افزایش است.';
    }

    public function onProvision(array $serviceData): array
    {
        $specs = $serviceData['specs'] ?? [];
        $productConfig = json_decode($serviceData['product']['module_config'] ?? '{}', true) ?: [];
        if (!empty($specs['is_custom'])) {
            unset($productConfig['cores'], $productConfig['ram_mb'], $productConfig['space_gb'], $productConfig['ips'], $productConfig['plan_id']);
        }

        $cores = (int)$specs['cpu'];
        $ramMb = (int)$specs['ram_gb'] * 1024;
        $diskGb = (int)$specs['disk_gb'];
        $ipsCount = (int)$specs['ips'];
        $virtType = $productConfig['virt_type'] ?? ($productConfig['virt'] ?? 'kvm');
        $planId   = $productConfig['plan_id'] ?? '';
        $storage  = $productConfig['storage'] ?? '';
        $bandwidth = (int)($productConfig['bandwidth_gb'] ?? 0);

        $osTemplate = $serviceData['os_template'] ?? ($productConfig['os_template'] ?? 'ubuntu-22.04');
        $hostname = $serviceData['hostname'] ?: ('vm-' . rand(1000, 9999) . '.venuxcloud.com');
        $serviceId = (int)($serviceData['id'] ?? 0);

        // تولید رمز عبور روت قدرتمند
        $email = $serviceData['product']['customer_email'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'مالک سرویس تأیید نشد.'];
        }
        // Persist the attempt marker and password before contacting the panel.
        $rootPass = 'Vx!' . bin2hex(random_bytes(18)) . '@9';
        $data = \VnServer\Core\ServiceCredentials::seal([
            'root_password' => $rootPass,
            'root_user' => ($specs['os_family'] ?? '') === 'windows' ? 'Administrator' : 'root',
            'hostname' => $hostname,
            'virtualizor_attempt' => time(),
            'virtualizor_owner_email' => $email,
            'os_installed' => $osTemplate,
        ]);
        $this->db->update('vn_services', ['module_data' => json_encode($data, JSON_THROW_ON_ERROR)],
            "id = ? AND status = 'pending' AND server_identifier IS NULL", [$serviceId]);

        $postData = [
            'addvps'       => 1,
            'user_email'   => $email,
            'user_pass'    => bin2hex(random_bytes(24)),
            'hostname'     => $hostname,
            'rootpass'     => $rootPass,
            'osid'         => $osTemplate,
            'cores'        => $cores,
            'ram'          => $ramMb,
            'space'        => $diskGb,
            'bandwidth'    => $bandwidth,
            'num_ips'      => $ipsCount,
            'swap'         => (int)($productConfig['swap_mb'] ?? 0),
            'speed'        => (int)($specs['port_speed_mbps'] ?? $productConfig['speed_mbps'] ?? 0),
            'cpu_percent'  => (int)($productConfig['cpu_percent'] ?? 100),
            'vnc'          => empty($productConfig['vnc']) ? 0 : 1,
            'virt'         => $virtType
        ];
        if (!empty($planId)) {
            $postData['plid'] = $planId;
        }
        if (!empty($storage)) {
            $postData['storage'] = $storage;
        }

        // ارسال به API ویرچوالیژور
        $apiUrl = $this->panelUrl . '/index.php?act=addvs&api=json&virt=' . rawurlencode($virtType);
        $diagnostic = [];
        $res = $this->callVirtualizorApi($apiUrl, $postData, $diagnostic);

        $vpsInfo = $res['newvs'] ?? $res['vs_info'] ?? [];
        if (empty($vpsInfo['vpsid'])) {
            $message = self::provisioningError($res ?? [], $diagnostic);
            $this->logServiceAction($serviceId, 'provision', 'failed', $message);
            return ['success' => false, 'message' => $message];
        }

        $vpsId = $vpsInfo['vpsid'];
        $ip = $this->primaryIp($vpsInfo);

        $this->logServiceAction(
            $serviceId,
            'provision',
            'success',
            "سرور KVM ایجاد شد: VPS ID {$vpsId} با IP {$ip}"
        );

        return [
            'success'           => true,
            'ip'                => $ip,
            'server_identifier' => (string)$vpsId,
            'module_data'       => [
                'virtualizor_vps_id' => $vpsId,
                'virtualizor_uuid'   => (string)($vpsInfo['uuid'] ?? ''),
                'virtualizor_created_at' => time(),
                'hostname'           => $hostname,
                'ip'                 => $ip,
                'root_user'          => $data['root_user'],
                'root_password'      => $rootPass,
                'vnc_port'           => $vpsInfo['vnc_port'] ?? 5900,
                'vnc_password'       => $vpsInfo['vncpass'] ?? '',
                'os_installed'       => $osTemplate,
                'panel_login_url'    => $this->panelUrl . "/index.php?act=vpsmanage&vpsid={$vpsId}"
            ],
            'message' => 'سرور مجازی با موفقیت نصب و تحویل گردید.'
        ];
    }

    public static function supportsResourceResize(): bool
    {
        return true;
    }

    public function canResizeResources(array $service): bool
    {
        return parent::canResizeResources($service)
            && filter_var($service['server_identifier'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    public function validateResourceResize(array $service, array $resources): void
    {
        $this->resize($service, $resources, true);
    }

    public function resizeResources(array $service, array $resources): void
    {
        $this->resize($service, $resources, false);
    }

    private function resize(array $service, array $resources, bool $checkOnly): void
    {
        $id = (int)$service['server_identifier'];
        $data = json_decode($service['module_data'] ?? '', true) ?: [];
        $uuid = $data['virtualizor_uuid'] ?? '';
        $url = $this->panelUrl . '/index.php?' . http_build_query(['act' => 'editvs', 'vpsid' => $id, 'api' => 'json']);
        $current = $this->callVirtualizorApi($url, [], $diagnostic, 'GET')['vps'] ?? [];
        $hostname = (string)($service['hostname'] ?: ($data['hostname'] ?? ''));
        $address = (string)($service['ip_address'] ?: ($data['ip'] ?? ''));
        $matches = function (array $record) use ($id, $uuid, $hostname, $address): bool {
            return (int)($record['vpsid'] ?? 0) === $id
                && ($uuid === '' || ($record['uuid'] ?? '') === $uuid)
                && ($uuid !== '' || ($hostname !== '' && strcasecmp((string)($record['hostname'] ?? ''), $hostname) === 0)
                    || ($address !== '' && $this->primaryIp($record) === $address));
        };
        if (!$matches($current) || !empty($current['suspended']) || empty($current['uid']) || empty($current['hostname'])
            || (int)($data['virtualizor_vps_id'] ?? $id) !== $id || ($current['virt'] ?? '') !== 'kvm') {
            throw new \DomainException('هویت یا وضعیت VPS در Virtualizor تأیید نشد. تغییر منابع در این بخش برای VPS فعال KVM است.');
        }

        $disk = $this->resizeDiskSize($current);
        if ($checkOnly) {
            $saved = json_decode($service['specs'], true);
            if ((int)($current['cores'] ?? 0) !== (int)$saved['cpu']
                || (int)($current['ram'] ?? 0) !== (int)$saved['ram_gb'] * 1024
                || (isset($resources['disk_gb']) && $disk !== (float)$saved['disk_gb'])) {
                throw new \DomainException('منابع فعلی پنل مجازی‌سازی با سرویس یکسان نیست. با پشتیبانی تماس بگیرید.');
            }
            if (isset($resources['ram_gb']) && $resources['ram_gb'] < $saved['ram_gb']) {
                $metrics = $this->clientMetrics($service);
                if (($metrics['used_ram'] ?? 0) > $resources['ram_gb'] * 1024) {
                    throw new \DomainException('ابتدا مصرف رم سرور را کاهش دهید.');
                }
            }
        }
        $desired = [];
        if (isset($resources['cpu'])) {
            $desired['cores'] = $resources['cpu'];
        }
        if (isset($resources['ram_gb'])) {
            $desired['ram'] = $resources['ram_gb'] * 1024;
        }
        if (isset($resources['disk_gb']) && ($disk === null || $resources['disk_gb'] < $disk)) {
            throw new \DomainException('افزایش دیسک فقط وقتی مجاز است که اندازهٔ فعلی دیسک اصلی در Virtualizor قابل‌تأیید باشد.');
        }
        $confirmed = function (array $record) use ($matches, $desired, $resources): bool {
            foreach ($desired as $field => $value) {
                if (!is_numeric($record[$field] ?? null) || (int)$record[$field] !== $value) {
                    return false;
                }
            }
            return $matches($record) && (!isset($resources['disk_gb']) || $this->resizeDiskSize($record) === (float)$resources['disk_gb']);
        };
        if ($confirmed($current)) {
            return;
        }

        if (!isset($current['space'], $current['cores'], $current['ram'], $current['bandwidth'])
            || (!is_array($current['space']) && count((array)($current['disks'] ?? [])) > 1)) {
            throw new \DomainException('Virtualizor اطلاعات کامل دیسک یا فرم ویرایش VPS را برنگرداند.');
        }

        // The edit endpoint uses a full VPS form. Preserve the settings read from that form.
        $post = array_diff_key($current, array_flip(['rootpass', 'root_password', 'password', 'vncpass', 'vnc_passwd', 'vnc_password']));
        if (isset($current['ips6']) && !isset($post['ipv6'])) {
            $post['ipv6'] = $current['ips6'];
        }
        if (isset($current['ips6_subnet']) && !isset($post['ipv6_subnet'])) {
            $post['ipv6_subnet'] = $current['ips6_subnet'];
        }
        if (isset($current['swap']) && !isset($post['swapram'])) {
            $post['swapram'] = $current['swap'];
        }
        $post = array_replace($post, $desired, ['editvps' => 1]);
        if (isset($resources['disk_gb']) && (float)$resources['disk_gb'] !== $disk) {
            if (is_array($current['space']) && count($current['space']) === 1) {
                $index = array_key_first($current['space']);
                $post['space'][$index]['size'] = $resources['disk_gb'];
            } elseif (is_numeric($current['space'] ?? null) && count((array)($current['disks'] ?? [])) <= 1) {
                $post['space'] = $resources['disk_gb'];
            } else {
                throw new \DomainException('افزایش فضای VPS چنددیسکی را از پنل Virtualizor انجام دهید.');
            }
        }
        if ($checkOnly) return;
        if (!empty($current['uuid'])) {
            $url .= '&vps_uuid=' . rawurlencode($current['uuid']);
        }
        $this->callVirtualizorApi($url, $post);
        if (!$confirmed($this->callVirtualizorApi($url, [], $diagnostic, 'GET')['vps'] ?? [])) {
            throw new \DomainException('Virtualizor مقادیر جدید را تأیید نکرد. وضعیت را در پنل مقصد بررسی کنید.');
        }
    }

    private function resizeDiskSize(array $record): ?float
    {
        $space = $record['space'] ?? null;
        if (is_array($space) && count($space) === 1) {
            $space = reset($space)['size'] ?? null;
        }
        $disks = $record['disks'] ?? [];
        if (is_array($disks) && count($disks) === 1) {
            $disk = reset($disks);
            if (is_numeric($disk['size'] ?? null) && in_array(strtolower((string)($disk['size_unit'] ?? '')), ['', 'g', 'gb', 'gib'], true)) {
                $space = $disk['size'];
            }
        }
        return is_numeric($space) && (float)$space > 0 ? (float)$space : null;
    }

    public function confirmsAbsence(array $service): bool
    {
        return !empty($service['hostname']) && $this->hostnameExists($service['hostname']) === false;
    }

    public function confirmsLifecycle(array $service, string $method): bool
    {
        $id = (int)$service['server_identifier'];
        $servers = $this->findServers(['vpsid' => $id]);
        if ($method === 'onTerminate') {
            return $id > 0 && $servers === [];
        }
        foreach ($servers ?? [] as $server) {
            if ((int)($server['vpsid'] ?? 0) === $id && isset($server['suspended'])) {
                return (string)$server['suspended'] === ($method === 'onSuspend' ? '1' : '0');
            }
        }
        return false;
    }

    public function onSuspend(array $serviceData): array
    {
        $moduleData = is_array($serviceData['module_data']) ? $serviceData['module_data'] : (json_decode($serviceData['module_data'] ?? '{}', true) ?: []);
        $vpsId = $moduleData['virtualizor_vps_id'] ?? null;
        $serviceId = (int)($serviceData['id'] ?? 0);

        if (!$vpsId) {
            return ['success' => false, 'message' => 'شناسه سرور موجود نیست.'];
        }

        $url = $this->panelUrl . "/index.php?act=suspend&vpsid={$vpsId}&api=json";
        $res = $this->callVirtualizorApi($url, []);
        if ($res === null || !empty($res['error']) || empty($res['done'])) {
            $this->logServiceAction($serviceId, 'suspend', 'failed', 'Infrastructure operation was not confirmed.');
            return ['success' => false, 'message' => 'تغییر وضعیت سرور تأیید نشد.'];
        }
        $this->logServiceAction($serviceId, 'suspend', 'success', "سرور ابری VPS ID {$vpsId} ساسپند شد.", null, $res);

        return ['success' => true, 'message' => 'سرور ابری به علت سررسید با موفقیت تعلیق شد.'];
    }

    public function onUnsuspend(array $serviceData): array
    {
        $moduleData = is_array($serviceData['module_data']) ? $serviceData['module_data'] : (json_decode($serviceData['module_data'] ?? '{}', true) ?: []);
        $vpsId = $moduleData['virtualizor_vps_id'] ?? null;
        $serviceId = (int)($serviceData['id'] ?? 0);

        if (!$vpsId) {
            return ['success' => false, 'message' => 'شناسه سرور موجود نیست.'];
        }

        $url = $this->panelUrl . "/index.php?act=unsuspend&vpsid={$vpsId}&api=json";
        $res = $this->callVirtualizorApi($url, []);
        if ($res === null || !empty($res['error']) || empty($res['done'])) {
            $this->logServiceAction($serviceId, 'unsuspend', 'failed', 'Infrastructure operation was not confirmed.');
            return ['success' => false, 'message' => 'تغییر وضعیت سرور تأیید نشد.'];
        }
        $this->logServiceAction($serviceId, 'unsuspend', 'success', "سرور ابری VPS ID {$vpsId} رفع تعلیق شد.", null, $res);

        return ['success' => true, 'message' => 'سرور ابری با موفقیت فعال شد.'];
    }

    public function onTerminate(array $serviceData): array
    {
        $moduleData = is_array($serviceData['module_data']) ? $serviceData['module_data'] : (json_decode($serviceData['module_data'] ?? '{}', true) ?: []);
        $vpsId = $moduleData['virtualizor_vps_id'] ?? null;
        $serviceId = (int)($serviceData['id'] ?? 0);

        if (!$vpsId) {
            return ['success' => false, 'message' => 'شناسه سرور موجود نیست.'];
        }

        $url = $this->panelUrl . "/index.php?act=vs&delete={$vpsId}&api=json";
        $res = $this->callVirtualizorApi($url, []);
        if ($res === null || !empty($res['error']) || empty($res['done'])) {
            $this->logServiceAction($serviceId, 'terminate', 'failed', 'Infrastructure operation was not confirmed.');
            return ['success' => false, 'message' => 'تغییر وضعیت سرور تأیید نشد.'];
        }
        $this->logServiceAction($serviceId, 'terminate', 'success', "سرور ابری VPS ID {$vpsId} کاملاً حذف شد.", null, $res);

        return ['success' => true, 'message' => 'سرور ابری و حافظه ذخیره‌سازی آن با موفقیت پاکسازی شد.'];
    }

    public function getClientActions(array $serviceData): array
    {
        $moduleData = is_array($serviceData['module_data']) ? $serviceData['module_data'] : (json_decode($serviceData['module_data'] ?? '{}', true) ?: []);
        $vpsId = $moduleData['virtualizor_vps_id'] ?? 0;

        $actions = [
            [
                'action'  => 'reboot',
                'label'   => 'راه‌اندازی مجدد (Reboot)',
                'icon'    => 'rotate-cw',
                'type'    => 'button',
                'confirm' => 'آیا مایلید سرور ابری ریبوت شود؟'
            ],
            [
                'action'  => 'poweroff',
                'label'   => 'خاموش کردن سرور (Power Off)',
                'icon'    => 'power',
                'type'    => 'button',
                'confirm' => 'سرور خاموش خواهد شد. ادامه می‌دهید؟'
            ],
            [
                'action' => 'start',
                'label'  => 'روشن کردن (Power On)',
                'icon'   => 'play',
                'type'   => 'button'
            ],
        ];
        if (!empty($this->moduleConfig['novnc_enabled'])) {
            $actions[] = ['action' => 'vnc', 'type' => 'button', 'icon' => 'monitor', 'label' => 'باز کردن کنسول VNC'];
        }
        return $actions;
    }

    public function actionVnc(array $serviceData): array
    {
        $id = (int)($serviceData['server_identifier'] ?? 0);
        if (!$id || empty($this->moduleConfig['novnc_enabled'])) {
            return ['success' => false, 'message' => 'کنسول این سرویس در دسترس نیست.'];
        }
        $response = $this->callVirtualizorApi($this->panelUrl . "/index.php?act=vnc&vpsid=$id&novnc=$id&do=add&api=json");
        $url = $response['novnc_url'] ?? $response['info']['novnc_url'] ?? '';
        $parts = is_string($url) ? parse_url($url) : false;
        $host = parse_url($this->panelUrl, PHP_URL_HOST);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== $host
            || (isset($parts['user']) || isset($parts['pass'])) || preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            || !preg_match('~(?:^|/)(?:vnc(?:_lite)?\.html|novnc)(?:/|$)~i', $parts['path'] ?? '')
            || preg_match('/(?:api.?key|api.?pass|admin.?key|admin.?pass)/i', urldecode($parts['query'] ?? ''))) {
            return ['success' => false, 'message' => 'پنل نشانی کنسول مجاز را ارائه نکرد.'];
        }
        return ['success' => true, 'message' => 'نشست کنسول آماده است.', 'redirect_url' => $url];
    }

    private function primaryIp(array $server): ?string
    {
        foreach (array_merge([$server['ip'] ?? null], (array)($server['ips'] ?? []), (array)($server['ips6'] ?? [])) as $address) {
            if (is_string($address) && filter_var($address, FILTER_VALIDATE_IP)) {
                return $address;
            }
        }
        return null;
    }

    private function findServers(array $filters): ?array
    {
        $url = $this->panelUrl . '/index.php?act=vs&api=json&' . http_build_query($filters);
        $response = $this->callVirtualizorApi($url);
        return empty($response['error']) && is_array($response['vs'] ?? null) ? $response['vs'] : null;
    }

    public function hostnameExists(string $hostname): ?bool
    {
        $servers = $this->findServers(['vpshostname' => $hostname]);
        if ($servers === null) {
            return null;
        }
        foreach ($servers as $server) {
            if (is_array($server) && strcasecmp((string)($server['hostname'] ?? ''), $hostname) === 0) {
                return true;
            }
        }
        return false;
    }

    public function recoverProvision(array $serviceData): ?array
    {
        $data = json_decode($serviceData['module_data'] ?? '', true) ?: [];
        $attempt = (int)($data['virtualizor_attempt'] ?? 0);
        $hostname = $data['hostname'] ?? '';
        if (!$attempt || $hostname === '' || $hostname !== $serviceData['hostname'] || empty($data['virtualizor_owner_email'])) {
            return null;
        }
        $matches = [];
        foreach ($this->findServers(['vpshostname' => $hostname]) ?? [] as $server) {
            $created = (int)($server['time'] ?? 0);
            if (($server['hostname'] ?? '') === $hostname && $created >= $attempt - 120
                && $created <= $attempt + 900 && !empty($server['vpsid'])
                && strcasecmp((string)($server['email'] ?? $server['user_email'] ?? ''), (string)$data['virtualizor_owner_email']) === 0) {
                $matches[] = $server;
            }
        }
        if (count($matches) !== 1) {
            return null;
        }
        $server = $matches[0];
        $id = (int)$server['vpsid'];
        unset($data['virtualizor_owner_email'], $data['virtualizor_attempt']);
        $data['virtualizor_vps_id'] = $id;
        $data['virtualizor_uuid'] = (string)($server['uuid'] ?? '');
        $data['ip'] = $this->primaryIp($server);
        return ['identifier' => (string)$id, 'data' => $data];
    }

    public function readiness(array $serviceData): array
    {
        $id = (int)$serviceData['server_identifier'];
        if (!$id) {
            return ['ready' => false];
        }
        $address = $serviceData['ip_address'];
        $data = json_decode($serviceData['module_data'] ?? '{}', true) ?: [];
        if (!filter_var($address ?? '', FILTER_VALIDATE_IP)) {
            foreach ($this->findServers(['vpsid' => $id]) ?? [] as $server) {
                if ((int)($server['vpsid'] ?? 0) === $id && ($server['hostname'] ?? '') === $serviceData['hostname']) {
                    $address = $this->primaryIp($server);
                    break;
                }
            }
        }
        if (!$address) {
            return ['ready' => false];
        }
        $diagnostic = [];
        $status = $this->liveStatus($id, $diagnostic)['status'] ?? null;
        $reason = match ((string)$status) {
            '0' => 'Virtualizor سرور را خاموش گزارش می‌کند.',
            '2' => 'Virtualizor سرور را معلق گزارش می‌کند.',
            default => 'Virtualizor وضعیت روشن‌بودن VPS را برنگرداند (HTTP ' . (int)($diagnostic['http'] ?? 0) . ').',
        };
        return [
            'ready' => (string)$status === '1',
            'powered_off' => (string)$status === '0',
            'ip' => $address,
            'module_data' => array_replace($data, ['ip' => $address]),
            'reason' => $reason,
        ];
    }

    private function liveStatus(int $id, array &$diagnostic): ?array
    {
        $query = http_build_query(['act' => 'vs', 'vs_status' => $id, 'api' => 'json']);
        $response = $this->callVirtualizorApi($this->panelUrl . '/index.php?' . $query, [], $diagnostic, 'GET');
        $data = $response['status'][$id] ?? $response[$id] ?? $response['vs_status'][$id] ?? null;
        return is_array($data) ? $data : null;
    }

    public function clientMetrics(array $service): ?array
    {
        $id = (int)($service['server_identifier'] ?? 0);
        if ($id < 1) {
            return null;
        }
        $diagnostic = [];
        $data = $this->liveStatus($id, $diagnostic);
        $state = match ((string)($data['status'] ?? '')) {
            '0' => 'off',
            '1' => 'on',
            '2' => 'suspended',
            default => null,
        };
        if ($state === null) {
            return null;
        }
        $metrics = ['state' => $state];
        foreach (['used_cpu', 'used_ram', 'ram', 'used_disk', 'disk', 'used_bandwidth', 'bandwidth'] as $field) {
            $value = $data[$field] ?? null;
            $metrics[$field] = is_numeric($value) && is_finite((float)$value) && $value >= 0 ? (float)$value : null;
        }
        return $metrics;
    }

    public function actionReboot(array $serviceData): array
    {
        return $this->power('restart', $serviceData);
    }

    public function actionPoweroff(array $serviceData): array
    {
        return $this->power('poweroff', $serviceData);
    }

    public function actionStart(array $serviceData): array
    {
        return $this->power('start', $serviceData);
    }

    private function power(string $action, array $serviceData): array
    {
        $id = (int)($serviceData['server_identifier'] ?? 0);
        $response = $id ? $this->callVirtualizorApi($this->panelUrl . "/index.php?act=vs&action=$action&vpsid=$id&api=json") : null;
        $success = !empty($response['done']) && empty($response['error']);
        $message = $success ? 'پنل دریافت فرمان را تأیید کرد.' : 'اجرای فرمان در پنل تأیید نشد.';
        $this->logServiceAction((int)$serviceData['id'], $action, $success ? 'success' : 'failed', $message);
        return ['success' => $success, 'message' => $message];
    }

    // The WHMCS UI speaks the end-user API. Never forward a browser-selected
    // target, account, credential, or arbitrary query to the node.
    public function panelRequest(array $service, array $input): ?array
    {
        $action = $input['act'] ?? '';
        $fields = match ($action) {
            'vpsmanage' => ['stats'],
            'monitor', 'bandwidth' => ['show', 'customDates'],
            'ctasks', 'logs', 'statuslogs' => ['page'],
            'hvmsettings', 'ips', 'firewallplan', 'addfirewallplan', 'ostemplate' => [],
            'start', 'stop', 'restart', 'poweroff' => ['do'],
            default => throw new \InvalidArgumentException(),
        };
        $query = ['act' => $action];
        foreach ($fields as $field) {
            $value = $input[$field] ?? null;
            if ($value === null || $value === '' || $value === 'undefined') continue;
            if (!is_string($value) || !preg_match('~^[a-zA-Z0-9 ,:/_.-]{1,80}$~D', $value)) {
                throw new \InvalidArgumentException();
            }
            $query[$field] = $value;
        }

        $result = $this->enduserRequest($service, $query);
        if ($result === null) return null;
        if ($action === 'vpsmanage' && empty($query['stats'])) {
            $vps = $result['info']['vps'] ?? [];
            if (!$vps || (empty($vps['vpsid']) && empty($result['vpsid']) && empty($result['info']['vpsid']))) {
                return null;
            }
            $result['preferences'] ??= [];
            $result['info']['vps']['vnc'] = 0;
        }
        unset($result['info']['novnc'], $result['info']['flags']['novnc'], $result['info']['flags']['vm_pass'],
            $result['vs'], $result['redirect'], $result['goto'], $result['apikey'], $result['apipass']);
        $result['uid'] = 0;
        return $result;
    }

    private function enduserRequest(array $service, array $params, array $post = []): ?array
    {
        $id = (int)($service['server_identifier'] ?? 0);
        $host = parse_url($this->panelUrl, PHP_URL_HOST);
        if (!$host || $id < 1 || $service['status'] !== 'active' || !empty($service['pending_operation'])) {
            return null;
        }
        $stored = json_decode($service['module_data'] ?? '{}', true) ?: [];
        $uuid = $stored['virtualizor_uuid'] ?? '';
        $nonce = bin2hex(random_bytes(4));
        $query = [
            'api' => 'json', 'svs' => $id,
            'adminapikey' => $this->apiKey,
            'apikey' => $nonce . md5($this->apiPass . $nonce),
            'skip_callback' => 'whmcs',
        ] + $params;
        if ($uuid !== '') {
            $query['vm_uuid'] = $uuid;
            $post['uuid'] = $uuid;
        }
        $secure = parse_url($this->panelUrl, PHP_URL_SCHEME) === 'https';
        $endpoint = $secure ? "https://$host:4083" : "http://$host:4082";
        $url = $endpoint . '/index.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $body = $post ? http_build_query($post) : null;
        $result = $this->callPanelApi($body === null ? 'GET' : 'POST', $url,
            ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json', 'User-Agent: Softaculous'], $body, 20);
        if (!$result || isset($result['raw_body'])) return null;
        $vps = $result['info']['vps'] ?? [];
        foreach ([$result['vpsid'] ?? null, $result['info']['vpsid'] ?? null, $vps['vpsid'] ?? null] as $returnedId) {
            if ($returnedId !== null && (int)$returnedId !== $id) return null;
        }
        if ($uuid !== '' && isset($vps['uuid']) && $vps['uuid'] !== $uuid) return null;
        $secrets = [$this->apiKey, $this->apiPass, $query['apikey']];
        array_walk_recursive($result, static function (&$value) use ($secrets) {
            if (is_string($value)) $value = str_replace($secrets, '', $value);
        });
        return $result;
    }

    public function enduserPanelUrl(array $service): ?string
    {
        $nodeId = (int)($service['module_server_id'] ?? 0);
        $configured = getenv('VNSERVER_VIRTUALIZOR_ENDUSER_URL_' . $nodeId);
        $parts = $configured ? parse_url($configured) : false;
        if ($parts && ($parts['scheme'] ?? '') === 'https' && isset($parts['host'])
            && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['query']) && !isset($parts['fragment'])
            && !preg_match('/[\x00-\x20\x7f\\\\]/', $configured)) {
            return rtrim($configured, '/') . '/';
        }
        if (parse_url($this->panelUrl, PHP_URL_SCHEME) !== 'https') return null;
        $host = parse_url($this->panelUrl, PHP_URL_HOST);
        if (!is_string($host) || !str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }
        return 'https://' . $host . ':4083/';
    }

    public function changeGuestPassword(array $service, string $password, ?string $account): bool
    {
        $post = ['changepass' => 1, 'newpass' => $password, 'conf' => $password];
        if (in_array($account, ['root', 'Administrator', 'administrator'], true)) {
            $post['vm_admin_name'] = $account;
        }
        $response = $this->enduserRequest($service, ['act' => 'changepassword'], $post);
        return ($response['act'] ?? 'changepassword') === 'changepassword'
            && empty($response['error']) && empty($response['errors']) && !empty($response['done']);
    }

    public function changeGuestSettings(int $id, array $settings): bool
    {
        $response = $this->callVirtualizorApi(
            $this->panelUrl . '/index.php?act=managevps&vpsid=' . $id . '&api=json',
            ['vpsid' => $id] + $settings
        );
        return empty($response['error']) && empty($response['errors']) && !empty($response['done']);
    }

    public function reinstallGuest(int $id, int $osId, string $password): bool
    {
        $response = $this->callVirtualizorApi($this->panelUrl . '/index.php?act=rebuild&api=json', [
            'vpsid' => $id, 'osid' => $osId, 'newpass' => $password, 'conf' => $password,
            'format_primary' => 1, 'reos' => 1,
        ]);
        return empty($response['error']) && empty($response['errors']) && !empty($response['done']);
    }

    private static function provisioningError(array $response, array $diagnostic): string
    {
        $errors = json_encode($response['error'] ?? $response['errors'] ?? $diagnostic['errors'] ?? []);
        foreach ([
            '/user.pass|user_email|invalid user|select.*user/i' => 'Virtualizor مشخصات حساب مالک را برای ساخت VPS نپذیرفت.',
            '/storage|disk space/i' => 'Virtualizor تنظیمات فضای ذخیره‌سازی یا ظرفیت دیسک را نپذیرفت.',
            '/ip.pool|ipv4|no ips?|not enough ips?/i' => 'Virtualizor نتوانست IP موردنیاز را تخصیص دهد.',
            '/osid|template|operating system/i' => 'Virtualizor قالب سیستم‌عامل درخواست را نپذیرفت.',
            '/permission|access.denied|unauthorized|api.key/i' => 'Virtualizor مجوز ساخت VPS را تأیید نکرد.',
        ] as $pattern => $message) {
            if (preg_match($pattern, $errors ?: '')) {
                return $message;
            }
        }
        return 'Virtualizor ساخت VPS را تأیید نکرد (HTTP ' . (int)($diagnostic['http'] ?? 0)
            . '، cURL ' . (int)($diagnostic['curl'] ?? 0) . ').';
    }

    private function callVirtualizorApi(string $url, array $postData = [], ?array &$diagnostic = null, string $method = 'POST'): ?array
    {
        // امضای هش احراز هویت Virtualizor Admin API
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query([
            'adminapikey' => $this->apiKey,
            'adminapipass' => $this->apiPass,
        ], '', '&', PHP_QUERY_RFC3986);

        return $this->callPanelApi($method, $url, ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
            http_build_query($postData, '', '&', PHP_QUERY_RFC3986), 25, $diagnostic);
    }
}
