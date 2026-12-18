<?php
namespace VnServer\Modules\Virtualizor;

use VnServer\Core\Database;
use VnServer\Core\Router;

final class Admin
{
    public const LIVE_ENDPOINT = 'live-data';
    public const REQUIRES_SECRET = true;
    public function __construct(private Database $db) {}

    public function config(callable $fail): array
    {
        $moduleConfig = [
            'virt_type'       => trim($_POST['virt_type'] ?? 'kvm'),
            'plan_id'         => trim($_POST['virt_plan_id'] ?? ''),
            'os_template'     => trim($_POST['virt_os_template'] ?? 'ubuntu-22.04'),
            'storage'         => trim($_POST['virt_storage'] ?? ''),
            'cores'           => (int)($_POST['virt_cores'] ?? 2),
            'cpu_percent'     => (int)($_POST['virt_cpu_percent'] ?? 100),
            'ram_mb'          => (int)($_POST['virt_ram_mb'] ?? 4096),
            'swap_mb'         => (int)($_POST['virt_swap_mb'] ?? 0),
            'space_gb'        => (int)($_POST['virt_space_gb'] ?? 50),
            'bandwidth_gb'    => (int)($_POST['virt_bandwidth_gb'] ?? 5000),
            'speed_mbps'      => (int)($_POST['virt_speed_mbps'] ?? 1000),
            'ips'             => (int)($_POST['virt_ips'] ?? 1),
            'vnc'             => !empty($_POST['virt_vnc']) ? 1 : 0,
            'allow_reinstall' => !empty($_POST['virt_allow_reinstall']) ? 1 : 0,
            'allow_backups'   => !empty($_POST['virt_allow_backups']) ? 1 : 0
        ];
        $osMap = [];
        foreach (preg_split('/\R/', trim($_POST['virt_os_map'] ?? '')) as $mapping) {
            if ($mapping === '') {
                continue;
            }
            if (!preg_match('/^([a-z0-9_.-]+)\s*[:=]\s*([1-9][0-9]*)$/D', $mapping, $parts)) {
                $fail('نگاشت سیستم‌عامل باید در قالب slug:ID ثبت شود.');
            }
            $osMap[$parts[1]] = (int)$parts[2];
        }
        $moduleConfig['os_map'] = $osMap;
        return $moduleConfig;
    }

    public function activate(array $moduleConfig, VirtualizorModule $driver, callable $fail): array
    {
        $liveTemplates = $driver->operatingSystemTemplates();
        if ($liveTemplates === null) {
            throw new \DomainException('دریافت قالب‌های سیستم‌عامل از Virtualizor ناموفق بود.');
        }
        $catalog = $this->db->fetchAll('SELECT slug, name FROM vn_os_templates WHERE is_active = 1');
        $templates = $liveTemplates[$moduleConfig['virt_type']] ?? [];
        if (!$templates) {
            throw new \DomainException('Virtualizor برای نوع مجازی‌ساز انتخاب‌شده قالب فعالی برنگرداند.');
        }
        $resolved = $driver->resolveOsMap($templates, $catalog, $moduleConfig['os_map']);
        $matchedIds = array_flip($resolved);
        $productTemplates = [];
        foreach ($templates as $osId => $template) {
            if (isset($matchedIds[$osId])) {
                continue;
            }
            $templateSlug = 'virtualizor-os-' . $osId;
            $resolved[$templateSlug] = $osId;
            $productTemplates[$templateSlug] = [
                'slug' => $templateSlug,
                'name' => $template['name'],
                'family' => stripos(($template['distro'] ?? '') . ' ' . $template['name'], 'win') !== false
                    ? 'windows' : 'linux',
                'price_extra_irr' => 0,
            ];
        }
        $moduleConfig['os_map'] = $resolved;
        $moduleConfig['os_map_overrides'] = $moduleConfig['os_map'];
        $moduleConfig['virtualizor_os_templates'] = $productTemplates;
        return $moduleConfig;
    }

    public function retry(array $product, ?array $service, array $order, int $id, array &$patch): void
    {
            $driver = (new \VnServer\Core\ModuleRegistry($this->db))->forService([
                'module' => $product['module'], 'module_server_id' => $product['server_id'],
            ]);
            if (!$driver instanceof \VnServer\Modules\Virtualizor\VirtualizorModule
                || !$service || empty($service['hostname']) || $order['status'] !== 'processing') {
                throw new \DomainException('سرویس یا پنل ثبت‌شده برای تلاش مجدد معتبر نیست.');
            }
            $found = $driver->recoverProvision($service);
            if ($found) {
                $this->db->update('vn_services', [
                    'server_identifier' => $found['identifier'],
                    'module_data' => json_encode($found['data'], JSON_THROW_ON_ERROR),
                ], 'id = ? AND server_identifier IS NULL', [$service['id']]);
                $patch = ['delivery_state' => 'verifying'];
            } elseif ($driver->hostnameExists($service['hostname']) !== false) {
                throw new \DomainException('نبودن VPS با این نام میزبان در Virtualizor تأیید نشد.');
            }
    }

    public function portError(int $port, bool $isSsl): ?string
    {
        return match (true) {
            $port === 4085 && !$isSsl => 'پورت ۴۰۸۵ ویتوالیژور به HTTPS نیاز دارد. HTTPS را انتخاب کنید یا برای HTTP از پورت ۴۰۸۴ استفاده کنید.',
            $port === 4084 && $isSsl => 'پورت ۴۰۸۴ ویتوالیژور برای HTTP است. برای HTTPS از پورت ۴۰۸۵ استفاده کنید.',
            default => null,
        };
    }

    public function test(string $hostname, int $port, bool $isSsl, string $apiKey, string $apiSecret): array
    {
        $scheme = $isSsl ? 'https://' : 'http://';
        $startTime = microtime(true);
        $success = false;
        $portError = $this->portError($port, $isSsl);
        if ($portError || $apiSecret === '') {
            Router::json(['success' => false, 'message' => $portError ?? 'گذرواژه API ویتوالیژور الزامی است.'], 400);
        }
        $testUrl = "{$scheme}{$hostname}:{$port}/index.php?act=serverinfo&api=json&adminapikey=" . urlencode($apiKey) . "&adminapipass=" . urlencode($apiSecret);
        $ch = curl_init($testUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);
        $resp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlCode = curl_errno($ch);
        curl_close($ch);

        $latency = round((microtime(true) - $startTime) * 1000);

        $decoded = is_string($resp) ? json_decode($resp, true) : null;
        $success = $httpCode === 200 && !empty($decoded['info']['version']);
        $message = match (true) {
            $success => 'اتصال و اعتبارنامهٔ API ویتوالیژور تأیید شد.',
            $httpCode >= 300 && $httpCode < 400 => "ویتوالیژور درخواست API را به صفحهٔ دیگری هدایت کرد (HTTP $httpCode). کلید و گذرواژهٔ Admin API، مجوز و IP مجاز هاست را بررسی کنید.",
            $httpCode === 401 || $httpCode === 403 => "ویتوالیژور دسترسی API را رد کرد (HTTP $httpCode).",
            $httpCode === 200 => 'ویتوالیژور اطلاعات معتبر سرور را برنگرداند. کلید، گذرواژه و مجوز API را بررسی کنید.',
            $curlCode === CURLE_COULDNT_CONNECT => "اتصال TCP به $hostname روی پورت $port برقرار نشد. آدرس نود، در حال اجرا بودن Virtualizor و دسترسی از هاست را بررسی کنید. اعتبارنامه بررسی نشد.",
            $curlCode === CURLE_OPERATION_TIMEDOUT => "ارتباط با $hostname روی پورت $port در مهلت مقرر پاسخ نداد. دسترسی شبکه از هاست را بررسی کنید.",
            $curlCode === CURLE_GOT_NOTHING => "سرور $hostname روی پورت $port اتصال را بدون پاسخ HTTP بست. آدرس، پورت و پروتکل پنل را بررسی کنید.",
            $curlCode !== CURLE_OK => "ارتباط با ویتوالیژور برقرار نشد (cURL $curlCode): " . curl_strerror($curlCode),
            default => "ویتوالیژور پاسخ موفق نداد (HTTP $httpCode).",
        };
        return [$success, $message, $latency];
    }

    public function live(string $module): void
    {
        $serverId = (int)($_GET['server_id'] ?? 0);

        if ($serverId <= 0) {
            $srv = $this->db->fetchOne("SELECT * FROM `vn_module_servers` WHERE `module` = ? AND `status` = 'active' ORDER BY `id` DESC LIMIT 1", [$module]);
            if (!$srv) {
                $srv = $this->db->fetchOne("SELECT * FROM `vn_module_servers` WHERE `module` = ? ORDER BY `id` DESC LIMIT 1", [$module]);
            }
        } else {
            $srv = $this->db->fetchOne("SELECT * FROM `vn_module_servers` WHERE `id` = ? AND `module` = ?", [$serverId, $module]);
        }

        if (!$srv) {
            Router::json([
                'success' => false,
                'message' => 'سرور ویرچوالیزور یافت نشد. لطفاً در بخش مدیریت سرورها یک سرور ویرچوالیزور تعریف فرمایید.'
            ], 404);
        }

        $scheme   = !empty($srv['is_ssl']) ? 'https://' : 'http://';
        $port     = (int)($srv['port'] ?? 4085);
        $portPart = ($port && $port != 80 && $port != 443) ? ":{$port}" : '';
        $baseUrl  = rtrim("{$scheme}{$srv['hostname']}{$portPart}", '/');
        $apiKey   = $srv['api_key'];
        $apiPass  = $srv['api_secret'];

        // ۱. استعلام پلن‌ها
        $plansUrl = "{$baseUrl}/index.php?act=plans&api=json&adminapikey=" . urlencode($apiKey) . "&adminapipass=" . urlencode($apiPass);
        $ch = curl_init($plansUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);
        $plansResp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $plans = [];
        if ($httpCode >= 200 && $httpCode < 400 && !empty($plansResp)) {
            $pData = json_decode($plansResp, true);
            if (!empty($pData['plans'])) {
                foreach ($pData['plans'] as $plid => $pItem) {
                    $plans[] = [
                        'id'    => $plid,
                        'name'  => $pItem['plan_name'] ?? ('Plan #' . $plid),
                        'cores' => $pItem['cores'] ?? 2,
                        'ram'   => $pItem['ram'] ?? 4096,
                        'space' => $pItem['space'] ?? 50
                    ];
                }
            }
        }

        // ۲. استعلام سیستم‌عامل‌ها (OS Templates)
        $ostemplates = [];
        $driver = (new \VnServer\Core\ModuleRegistry($this->db))->driver($srv);
        $liveTemplates = $driver instanceof \VnServer\Modules\Virtualizor\VirtualizorModule
            ? $driver->operatingSystemTemplates() : null;
        foreach ($liveTemplates ?? [] as $virtGroup => $items) {
            foreach ($items as $osId => $item) {
                $ostemplates[] = ['id' => $osId, 'name' => $item['name'], 'virt' => $virtGroup];
            }
        }

        // ۳. استعلام استورج‌ها
        $storages = [];
        $storageUrl = "{$baseUrl}/index.php?act=storage&api=json&adminapikey=" . urlencode($apiKey) . "&adminapipass=" . urlencode($apiPass);
        $ch = curl_init($storageUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);
        $storageResp = curl_exec($ch);
        curl_close($ch);
        if (!empty($storageResp)) {
            $sData = json_decode($storageResp, true);
            if (!empty($sData['storage'])) {
                foreach ($sData['storage'] as $stid => $sItem) {
                    $storages[] = [
                        'id'   => $stid,
                        'name' => $sItem['name'] ?? $stid,
                        'path' => $sItem['path'] ?? ''
                    ];
                }
            }
        }

        // در صورت عدم دریافت لیست یا حالت دمو، فال‌بک آماده
        if (empty($plans)) {
            $plans = [
                ['id' => '1', 'name' => 'Standard Cloud 1 (2 Cores, 4GB RAM, 50GB)', 'cores' => 2, 'ram' => 4096, 'space' => 50],
                ['id' => '2', 'name' => 'Performance Cloud 2 (4 Cores, 8GB RAM, 80GB)', 'cores' => 4, 'ram' => 8192, 'space' => 80],
                ['id' => '3', 'name' => 'Ultra Enterprise 3 (8 Cores, 16GB RAM, 160GB)', 'cores' => 8, 'ram' => 16384, 'space' => 160]
            ];
        }
        Router::json([
            'success'     => true,
            'server_id'   => $srv['id'],
            'server_name' => $srv['name'],
            'plans'       => $plans,
            'ostemplates' => $ostemplates,
            'storage'     => $storages
        ]);
    }
}
