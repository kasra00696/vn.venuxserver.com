<?php
namespace VnServer\Modules\Pterodactyl;

use VnServer\Core\Database;
use VnServer\Core\Router;
use VnServer\Core\ModuleRegistry;

final class Admin
{
    public const LIVE_ENDPOINT = 'live-nests';
    public const REQUIRES_SECRET = false;
    public function __construct(private Database $db) {}

    public function config(callable $fail, bool $custom = false): array
    {
        $startup = $_POST['ptero_startup'] ?? '';
        $startup = is_string($startup) ? trim($startup) : '';
        $moduleConfig = [
            'nest_id'            => (int)($_POST['ptero_nest_id'] ?? ($custom ? 0 : 1)),
            'egg_id'             => (int)($_POST['ptero_egg_id'] ?? ($custom ? 0 : 1)),
            'swap_mb'            => (int)($_POST['ptero_swap_mb'] ?? 0),
            'io_weight'          => (int)($_POST['ptero_io_weight'] ?? 500),
            'docker_image'       => trim($_POST['ptero_docker_image'] ?? 'ghcr.io/pterodactyl/yolks:java_21'),
            'startup'            => $startup === '[object Object]' ? '' : $startup,
            'location_id'        => (int)($_POST['ptero_location_id'] ?? ($custom ? 0 : 1)),
            'dedicated_ip'       => !empty($_POST['ptero_dedicated_ip']) ? 1 : 0,
            'port_range_mode'    => trim($_POST['ptero_port_range_mode'] ?? 'random'),
            'port_ranges'        => trim($_POST['ptero_port_ranges'] ?? ''),
            'allocations'        => max(1, (int)($_POST['ptero_allocations'] ?? 1)),
            'databases'          => (int)($_POST['ptero_databases'] ?? 1),
            'backups'            => (int)($_POST['ptero_backups'] ?? 2),
            'disable_oom_killer' => !empty($_POST['ptero_disable_oom_killer']) ? 1 : 0,
            'default_variables'  => trim($_POST['ptero_default_variables'] ?? ''),
            'server_name_tpl'    => trim($_POST['ptero_server_name_tpl'] ?? 'Venux Game #{id}')
        ];
        if ($custom) {
            $type = $_POST['ptero_network_type'] ?? '';
            $max = filter_var($_POST['ptero_max_customer_ports'] ?? null, FILTER_VALIDATE_INT);
            $count = filter_var($_POST['ptero_allocations'] ?? null, FILTER_VALIDATE_INT);
            if (!in_array($type, ['port', 'ip'], true) || $max === false || $max < 0 || $max > 100
                || $count === false || $count < 1 || $count > 100 || ($type === 'port' && $max && $max < $count)) {
                $fail('نوع شبکه، تعداد پیش‌فرض و سقف پورت را بررسی کنید.');
            }
            $moduleConfig['network_type'] = $type;
            $moduleConfig['max_customer_ports'] = $max;
            return $moduleConfig;
        }
        foreach (['cpu_limit', 'memory_mb', 'disk_mb'] as $field) {
            $limit = filter_var($_POST['ptero_' . $field] ?? null, FILTER_VALIDATE_INT);
            if ($limit === false || $limit < 0) {
                $fail('سقف CPU، رم و دیسک را به‌صورت عدد صحیح نامنفی وارد کنید.');
            }
            $moduleConfig[$field] = $limit;
        }
        return $moduleConfig;
    }

    public function activate(array $moduleConfig, PterodactylModule $driver, callable $fail): array
    {
        if (min($moduleConfig['nest_id'], $moduleConfig['egg_id'], $moduleConfig['location_id']) < 1) {
            $fail('Nest، Egg و موقعیت سرور را مشخص کنید.');
        }
        $driver->prepareModuleConfig(
            ['module_config' => json_encode($moduleConfig, JSON_THROW_ON_ERROR)],
            custom: isset($moduleConfig['network_type'])
        );
        return $moduleConfig;
    }

    private function refreshedConfig(array $product, array $order, bool $custom): string
    {
        if ($custom) {
            $current = $this->db->fetchOne("SELECT module, server_id, custom_delivery_config AS module_config FROM vn_product_groups
                WHERE id = ? AND is_active = 1 AND allow_custom_specs = 1 AND custom_config_ready = 1", [$product['group_id'] ?? 0]);
        } else {
            $current = $this->db->fetchOne("SELECT module, server_id, module_config FROM vn_products
                WHERE id = ? AND archived_at IS NULL AND custom_only = 0", [$order['product_id']]);
        }
        $target = $current && $current['module'] === 'pterodactyl' ? (new ModuleRegistry($this->db))->target($current) : null;
        if (!$target || (int)$target['id'] !== (int)$product['server_id'] || empty($current['module_config'])) {
            throw new \DomainException('تنظیمات جدید فقط برای همان پلن یا گروه روی پنل مقصد سفارش قابل استفاده‌اند.');
        }
        return $current['module_config'];
    }

    public function retry(array $product, ?array $service, array $order, int $id, array &$patch): void
    {
        $driver = (new ModuleRegistry($this->db))->forService([
            'module' => $product['module'], 'module_server_id' => $product['server_id'],
        ]);
        if (!$driver instanceof PterodactylModule || !$service || $order['status'] !== 'processing'
            || $service['status'] !== 'pending' || $service['module'] !== $product['module']
            || (int)$service['module_server_id'] !== (int)$product['server_id']) {
            throw new \DomainException('سرویس یا پنل ثبت‌شده برای تلاش مجدد معتبر نیست.');
        }
        $found = $driver->lookupProvision($service, $http);
        if ($found) {
            $this->db->update('vn_services', [
                'server_identifier' => $found['identifier'],
                'module_data' => json_encode($found['data'], JSON_THROW_ON_ERROR),
            ], 'id = ? AND server_identifier IS NULL', [$service['id']]);
            $patch = ['delivery_state' => 'verifying'];
        } elseif ($http === 404) {
            $specs = json_decode($order['specs'], true, 512, JSON_THROW_ON_ERROR);
            $custom = !empty($specs['is_custom']);
            if (($_POST['refresh_group_config'] ?? '') === '1') {
                $product['module_config'] = $this->refreshedConfig($product, $order, $custom);
            }
            $corrections = $_POST['egg_corrections'] ?? '';
            if (!is_string($corrections) || strlen($corrections) > 8192) {
                throw new \DomainException('متن اصلاح متغیرهای Egg معتبر نیست.');
            }
            $product['module_config'] = json_encode(
                $driver->prepareModuleConfig($product, $corrections, custom: $custom),
                JSON_THROW_ON_ERROR
            );
            $patch['product_snapshot'] = json_encode($product, JSON_THROW_ON_ERROR);
        } else {
            throw new \DomainException("وجود سرور در پنل قابل بررسی نبود (HTTP $http).");
        }
        $patch['delivery_error'] = null;
        $this->db->insert('vn_system_logs', [
            'channel' => $product['module'], 'level' => 'info',
            'message' => "بررسی ساخت سفارش #$id",
            'details' => $found ? 'سرور موجود بازیابی شد.' : 'تنظیمات Egg تأیید شد و سفارش برای ساخت در صف قرار گرفت.',
            'user_id' => $order['user_id'],
        ]);
    }

    public function portError(int $port, bool $isSsl): ?string
    {
        return null;
    }

    public function test(string $hostname, int $port, bool $isSsl, string $apiKey, string $apiSecret): array
    {
        $scheme = $isSsl ? 'https://' : 'http://';
        $startTime = microtime(true);
        $success = false;
        $testUrl = "{$scheme}{$hostname}:{$port}/api/application/nodes";
        $ch = curl_init($testUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $apiKey,
                'Accept: application/json',
                'Content-Type: application/json'
            ]
        ]);
        $resp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);

        $latency = round((microtime(true) - $startTime) * 1000);

        if ($httpCode === 200) {
            $success = true;
            $message = 'اتصال به پتروداکتیل با موفقیت تایید شد.';
            if (str_starts_with($apiSecret, 'ptlc_')) {
                curl_setopt($ch, CURLOPT_URL, "{$scheme}{$hostname}:{$port}/api/client/account");
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $apiSecret, 'Accept: application/json']);
                $account = json_decode((string)curl_exec($ch), true);
                $success = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200 && !empty($account['attributes']['id']);
                $latency = round((microtime(true) - $startTime) * 1000);
                $message = $success ? 'اتصال به هر دو API مدیریت و کاربر تأیید شد.'
                    : 'اتصال مدیریت برقرار است اما کلید Client API تأیید نشد.';
            }
        } elseif ($httpCode === 401 || $httpCode === 403) {
            $message = 'کلید Application API پتروداکتیل نامعتبر است (HTTP ' . $httpCode . ').';
        } else {
            $message = !empty($err) ? "خطای ارتباط با پتروداکتیل: {$err}" : "کد خطای HTTP: {$httpCode}";
        }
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
                'message' => 'سرور پتروداکتیل یافت نشد. لطفاً ابتدا در بخش مدیریت سرورها، یک سرور پتروداکتیل با کلید API معتبر ثبت فرمایید.'
            ], 404);
        }

        if (isset($_GET['egg_id'])) {
            $driver = (new \VnServer\Core\ModuleRegistry($this->db))->driver($srv);
            if (!$driver instanceof PterodactylModule) {
                Router::json(['success' => false, 'message' => 'پنل Pterodactyl معتبر نیست.'], 400);
            }
            try {
                $variables = $driver->eggVariables((int)($_GET['nest_id'] ?? 0), (int)$_GET['egg_id']);
                $fields = array_flip(['env_variable', 'name', 'default_value', 'rules']);
                Router::json(['success' => true, 'variables' => array_map(
                    static fn (array $variable): array => array_intersect_key($variable, $fields),
                    $variables
                )]);
            } catch (\DomainException $error) {
                Router::json(['success' => false, 'message' => $error->getMessage()], 422);
            }
        }

        $scheme   = !empty($srv['is_ssl']) ? 'https://' : 'http://';
        $port     = (int)($srv['port'] ?? 443);
        $portPart = ($port && $port != 80 && $port != 443) ? ":{$port}" : '';
        $baseUrl  = rtrim("{$scheme}{$srv['hostname']}{$portPart}", '/');
        $apiKey   = $srv['api_key'];

        // ۱. استعلام Nests و Eggs
        $nestsUrl = "{$baseUrl}/api/application/nests?include=eggs";
        $ch = curl_init($nestsUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $apiKey,
                'Accept: application/json',
                'Content-Type: application/json'
            ]
        ]);
        $resp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);

        if ($httpCode !== 200 || empty($resp)) {
            Router::json([
                'success' => false,
                'message' => "خطا در اتصال به پتروداکتیل (کد HTTP {$httpCode}): " . (!empty($err) ? $err : 'پاسخ نامعتبر یا کلید API نامعتبر است.')
            ], 400);
        }

        $nestsData = json_decode($resp, true);
        $nests = [];
        if (!empty($nestsData['data'])) {
            foreach ($nestsData['data'] as $item) {
                $attr = $item['attributes'];
                $eggsList = [];
                if (!empty($attr['relationships']['eggs']['data'])) {
                    foreach ($attr['relationships']['eggs']['data'] as $eggItem) {
                        $eAttr = $eggItem['attributes'];
                        $startup = $eAttr['startup'] ?? $eAttr['config']['startup'] ?? '';
                        $eggsList[] = [
                            'id'           => $eAttr['id'],
                            'name'         => $eAttr['name'],
                            'description'  => $eAttr['description'] ?? '',
                            'docker_image' => $eAttr['docker_image'] ?? '',
                            'docker_images' => array_values(array_filter((array)($eAttr['docker_images'] ?? []), 'is_string')),
                            'startup'      => is_string($startup) && trim($startup) !== '[object Object]' ? $startup : ''
                        ];
                    }
                }
                $nests[] = [
                    'id'          => $attr['id'],
                    'name'        => $attr['name'],
                    'description' => $attr['description'] ?? '',
                    'eggs'        => $eggsList
                ];
            }
        }

        // ۲. استعلام Locations
        $locationsUrl = "{$baseUrl}/api/application/locations";
        $ch = curl_init($locationsUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $apiKey,
                'Accept: application/json'
            ]
        ]);
        $locResp = curl_exec($ch);
        $locationStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($locationStatus !== 200 || !$locResp) {
            Router::json(['success' => false, 'message' => "دریافت موقعیت‌ها ناموفق بود (HTTP $locationStatus). دسترسی کلید به Locations را بررسی کنید."], 422);
        }

        $locations = [];
        if (!empty($locResp)) {
            $locData = json_decode($locResp, true);
            if (!empty($locData['data'])) {
                foreach ($locData['data'] as $lItem) {
                    $lAttr = $lItem['attributes'];
                    $locations[] = [
                        'id'    => $lAttr['id'],
                        'short' => $lAttr['short'],
                        'long'  => $lAttr['long']
                    ];
                }
            }
        }

        Router::json([
            'success'     => true,
            'server_id'   => $srv['id'],
            'server_name' => $srv['name'],
            'nests'       => $nests,
            'locations'   => $locations
        ]);
    }
}
