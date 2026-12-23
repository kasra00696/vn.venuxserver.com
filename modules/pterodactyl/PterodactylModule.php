<?php
/**
 * vnserver - Pterodactyl Game Server Module
 * یکپارچه‌سازی کامل گیم‌سرورها با کنترل‌پنل Pterodactyl Application & Client API
 * پشتیبانی از تنظیمات حرفه‌ای مشابه WHMCS: Nests, Eggs, Allocations, Port Ranges, Dedicated/Shared IP, OOM Killer
 */

namespace VnServer\Modules\Pterodactyl;

use VnServer\Core\BaseServiceModule;

class PterodactylModule extends BaseServiceModule
{
    private string $panelUrl;
    private string $apiKey;

    public const LABEL = 'پتروداکتیل (Pterodactyl Game Server)';
    public const ADMIN_ACTIONS = ['start' => 'روشن کردن', 'restart' => 'راه‌اندازی مجدد', 'stop' => 'خاموش کردن'];
    public const HTTP_PORT = '443';
    public const HTTPS_PORT = '443';
    public const KEY_LABEL = 'کلید اختصاصی اپلیکیشن پتروداکتیل';
    public const SECRET_LABEL = 'کلید Client API پنل اختصاصی (ptlc_)';

    private const RESOURCE_FIELDS = [
        'cpu' => ['cpu', 100, 'cpu_limit'],
        'ram_gb' => ['memory', 1024, 'memory_mb'],
        'disk_gb' => ['disk', 1024, 'disk_mb'],
    ];

    public static function connect(array $target, array $config): ?static
    {
        $secret = $target['api_secret'] ?? '';
        $config['client_api_key'] = getenv('VNSERVER_PTERODACTYL_CLIENT_KEY_' . (int)$target['id'])
            ?: (str_starts_with($secret, 'ptlc_') ? $secret : '');
        return new static($config);
    }

    public function __construct(array $moduleConfig = [])
    {
        parent::__construct($moduleConfig);
        $this->panelUrl = rtrim($moduleConfig['panel_url'] ?? getenv('PTERODACTYL_URL') ?: 'https://game.venuxserver.com', '/');
        $this->apiKey   = $moduleConfig['api_key'] ?? getenv('PTERODACTYL_API_KEY') ?: 'ptla_venux_pterodactyl_demo_key';
    }

    public function getManifest(): array
    {
        $jsonFile = __DIR__ . '/module.json';
        if (file_exists($jsonFile)) {
            return json_decode(file_get_contents($jsonFile), true) ?: [];
        }
        return [
            'name'    => 'Pterodactyl Game Server Engine',
            'slug'    => 'pterodactyl',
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
        return self::productFields();
    }

    private static function productFields(): array
    {
        return [
            'nest_id' => [
                'label'       => 'شناسه Nest (مجموعه بازی)',
                'type'        => 'number',
                'default'     => 1,
                'description' => 'شناسه Nest در پنل پتروداکتیل (مثال: ۱ برای ماینکرفت)'
            ],
            'egg_id' => [
                'label'       => 'شناسه Egg (کانفیگ بازی)',
                'type'        => 'number',
                'default'     => 2,
                'description' => 'شناسه Egg در پتروداکتیل (مثال: Paper یا Purpur)'
            ],
            'cpu_limit' => [
                'label'       => 'سقف درصد پردازنده (CPU Limit %)',
                'type'        => 'number',
                'default'     => 100,
                'description' => 'درصد توان پردازشی مجاز (۱۰۰ برای ۱ هسته، ۲۰۰ برای ۲ هسته، ۰ برای نامحدود)'
            ],
            'memory_mb' => [
                'label'       => 'حافظه RAM بر حسب مگابایت (Memory MB)',
                'type'        => 'number',
                'default'     => 2048,
                'description' => 'مقدار حافظه رم مجاز سرور بازی'
            ],
            'swap_mb' => [
                'label'       => 'حافظه مجازی (Swap MB)',
                'type'        => 'number',
                'default'     => 0,
                'description' => 'مقدار حافظه سواپ (۰ برای غیرفعال)'
            ],
            'disk_mb' => [
                'label'       => 'فضای دیسک (Disk Space MB)',
                'type'        => 'number',
                'default'     => 10240,
                'description' => 'میزان فضای هارد دیسک بر حسب مگابایت'
            ],
            'io_weight' => [
                'label'       => 'وزن دیسک (Block IO Weight)',
                'type'        => 'number',
                'default'     => 500,
                'description' => 'اولویت ورودی/خروجی دیسک (۱۰ الی ۱۰۰۰، پیش‌فرض ۵۰۰)'
            ],
            'docker_image' => [
                'label'       => 'ایمیج داکر (Docker Image)',
                'type'        => 'text',
                'default'     => 'ghcr.io/pterodactyl/yolks:java_21',
                'description' => 'آدرس مخزن داکر برای اجرای گیم‌سرور'
            ],
            'startup_cmd' => [
                'label'       => 'دستور راه‌اندازی (Startup Command)',
                'type'        => 'text',
                'default'     => 'java -Xms128M -XX:MaxRAMPercentage=95.0 -jar {{SERVER_JARFILE}}',
                'description' => 'دستور اجرای سرور بازی'
            ],
            'location_id' => [
                'label'       => 'شناسه لوکیشن دیتاسنتر (Location ID)',
                'type'        => 'number',
                'default'     => 1,
                'description' => 'شناسه موقعیت جغرافیایی نودها در پتروداکتیل'
            ],
            'dedicated_ip' => [
                'label'       => 'آی‌پی اختصاصی (Dedicated IP)',
                'type'        => 'boolean',
                'default'     => false,
                'description' => 'آیا سرور روی آی‌پی اختصاصی یا آی‌پی اشتراکی راه‌اندازی شود'
            ],
            'allocations' => [
                'label'       => 'تعداد کل پورت‌ها (Total Allocations)',
                'type'        => 'number',
                'default'     => 1,
                'description' => 'تعداد پورت‌های اختصاصی/اشتراکی به سرور (مثلاً ۲ پورت: یک پورت اصلی + یک پورت کمکی)'
            ],
            'port_ranges' => [
                'label'       => 'محدوده پورت (Port Ranges)',
                'type'        => 'text',
                'default'     => '',
                'description' => 'محدوده پورت مجاز (مثال: 25565-25600 یا خالی برای تخصیص خودکار از استخر پورت نود)'
            ],
            'databases' => [
                'label'       => 'سقف دیتابیس (Databases Limit)',
                'type'        => 'number',
                'default'     => 1,
                'description' => 'تعداد مجاز دیتابیس MySQL برای گیم‌سرور'
            ],
            'backups' => [
                'label'       => 'سقف بکاپ (Backups Limit)',
                'type'        => 'number',
                'default'     => 2,
                'description' => 'تعداد مجاز نسخه پشتیبان'
            ],
            'disable_oom_killer' => [
                'label'       => 'غیرفعال‌سازی OOM Killer',
                'type'        => 'boolean',
                'default'     => false,
                'description' => 'جلوگیری از بسته شدن اجباری سرور هنگام پر شدن رم'
            ]
        ];
    }

    /**
     * ساخت و تحویل خودکار گیم‌سرور در کنترل‌پنل Pterodactyl
     */
    public function validateProvisioning(array $product, array $specs): ?string
    {
        try {
            $this->prepareModuleConfig($product, custom: !empty($specs['is_custom']));
            return null;
        } catch (\DomainException $error) {
            return $error->getMessage();
        }
    }

    public function eggVariables(int $nest, int $egg): array
    {
        return array_column($this->eggDetails($nest, $egg)['relationships']['variables']['data'], 'attributes');
    }

    private function eggDetails(int $nest, int $egg): array
    {
        if ($nest < 1 || $egg < 1) {
            throw new \DomainException('شناسهٔ Nest و Egg را انتخاب کنید.');
        }
        $data = $this->callPanelApi('GET', $this->panelUrl . "/api/application/nests/$nest/eggs/$egg?include=variables",
            ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'], null, 8, $diagnostic)['attributes'] ?? [];
        $variables = $data['relationships']['variables']['data'] ?? null;
        if ((int)($data['id'] ?? 0) !== $egg || (int)($data['nest'] ?? $nest) !== $nest || !is_array($variables)) {
            throw new \DomainException($this->describeProvisionFailure('خواندن متغیرهای Egg', $diagnostic));
        }
        return $data;
    }

    public static function supportsStandaloneCustomBuild(): bool
    {
        return true;
    }

    public static function customBuildConfig(array $preset, array $overrides, string $diskType): array
    {
        foreach (['nest_id', 'egg_id'] as $key) {
            if (isset($overrides[$key]) && (int)$overrides[$key] !== (int)($preset[$key] ?? 0)) {
                unset($preset['startup'], $preset['startup_cmd'], $preset['docker_image'], $preset['resolved_environment'], $preset['default_variables']);
                break;
            }
        }
        if (isset($overrides['default_variables'])) {
            unset($preset['resolved_environment']);
            $overrides['default_variables'] = json_encode(self::parseEnvironment($overrides['default_variables'])
                + self::parseEnvironment($preset['default_variables'] ?? ''), JSON_THROW_ON_ERROR);
        }
        return parent::customBuildConfig($preset, $overrides, $diskType);
    }

    public static function allocationCount(array $config): int
    {
        return max(1, (int)($config['allocations'] ?? self::productFields()['allocations']['default']));
    }

    public static function migrateCustomConfig(array $preset, array $overrides, int $defaultIps, string $diskType): array
    {
        $config = self::customBuildConfig($preset, $overrides, $diskType);
        unset($config['cpu_limit'], $config['memory_mb'], $config['disk_mb']);
        return $config;
    }

    public static function customConfigComplete(array $config): bool
    {
        return min((int)($config['nest_id'] ?? 0), (int)($config['egg_id'] ?? 0), (int)($config['location_id'] ?? 0)) > 0;
    }

    public static function customNetwork(array $config): ?array
    {
        if (($config['network_type'] ?? 'port') === 'ip') {
            return ['type' => 'ip', 'field' => 'ips', 'label' => 'تعداد آی‌پی اختصاصی', 'min' => 1, 'max' => 1, 'default' => 1];
        }
        $default = self::allocationCount($config);
        $max = (int)($config['max_customer_ports'] ?? 0);
        return [
            'type' => 'port', 'field' => 'ports', 'label' => 'تعداد پورت',
            'min' => $max ? 1 : $default, 'max' => $max ?: $default, 'default' => $max ? min($max, $default) : $default,
        ];
    }

    public static function resourceLabels(): array
    {
        return ['cpu' => 'سهم CPU (معادل هسته)', 'disk_gb' => 'سقف فضای دیسک (گیگابایت)'];
    }

    public static function resizeConfirmation(): string
    {
        return 'تأیید می‌کنم که کاهش سهم منابع، به‌ویژه سقف فضای دیسک، ممکن است اجرای سرور بازی را متوقف کند.';
    }

    public function prepareOrder(array $product, array $specs): array
    {
        if (!empty($product['custom_only']) && !self::customConfigComplete(json_decode($product['module_config'] ?? '{}', true) ?: [])) {
            throw new \DomainException('تنظیمات تحویل این گروه کامل نیست. لطفاً به پشتیبانی اطلاع دهید.');
        }
        $product['module_config'] = json_encode(
            $this->prepareModuleConfig($product, custom: !empty($specs['is_custom'])),
            JSON_THROW_ON_ERROR
        );
        return $product;
    }

    public function prepareModuleConfig(array $product, string $corrections = '', bool $checkLocation = true, bool $custom = false): array
    {
        $config = json_decode($product['module_config'] ?? '{}', true) ?: [];
        $config['port_ranges'] = implode(',', self::portRanges($config));
        $egg = $this->eggDetails((int)($config['nest_id'] ?? 0), (int)($config['egg_id'] ?? 0));
        $variables = array_column($egg['relationships']['variables']['data'], 'attributes');
        $startup = trim((string)($config['startup'] ?? ''));
        if ($startup === '' || $startup === '[object Object]') {
            $startup = $egg['startup'] ?? $egg['config']['startup'] ?? null;
        }
        if (!is_string($startup) || trim($startup) === '' || $startup === '[object Object]') {
            throw new \DomainException('دستور اجرای Egg در دسترس نیست. Startup را در تنظیمات تحویل وارد کنید.');
        }
        $config['startup'] = $startup;
        $images = array_values(array_filter((array)($egg['docker_images'] ?? []), 'is_string'));
        $image = trim((string)($config['docker_image'] ?? ''));
        $config['docker_image'] = $image !== '' ? $image : ($images[0] ?? $egg['docker_image'] ?? '');
        if (empty($config['docker_image'])) {
            throw new \DomainException('ایمیج Docker را برای این Egg تعیین کنید.');
        }
        $overrides = self::parseEnvironment($corrections);
        $supplied = $overrides + ($config['resolved_environment'] ?? self::parseEnvironment($config['default_variables'] ?? ''));
        $environment = [];
        foreach ($variables as $variable) {
            $key = $variable['env_variable'] ?? '';
            if (!is_string($key) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $key)) {
                throw new \DomainException('نام یکی از متغیرهای Egg معتبر نیست.');
            }
            $value = $supplied[$key] ?? $variable['default_value'] ?? null;
            $rules = explode('|', (string)($variable['rules'] ?? ''));
            if (in_array('required', $rules, true) && ($value === null || $value === '')) {
                throw new \DomainException("متغیر الزامی Egg مقدار ندارد: $key");
            }
            if ($value !== null && !is_scalar($value)) {
                throw new \DomainException("مقدار متغیر Egg معتبر نیست: $key");
            }
            foreach ($rules as $rule) {
                if ($value === null || ($value === '' && in_array('nullable', $rules, true))) {
                    break;
                }
                [$kind, $argument] = array_pad(explode(':', $rule, 2), 2, '');
                $valid = match ($kind) {
                    'string' => is_string($value),
                    'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false,
                    'numeric' => is_numeric($value),
                    'in' => in_array((string)$value, str_getcsv($argument, ',', '"', ''), true),
                    default => true,
                };
                if (!$valid) {
                    throw new \DomainException("مقدار $key با قاعدهٔ $kind در Egg سازگار نیست.");
                }
            }
            if ($value !== null) {
                $environment[$key] = $value;
            }
        }
        if (array_diff_key($supplied, $environment)) {
            throw new \DomainException('حداقل یکی از متغیرهای واردشده در Egg تعریف نشده است.');
        }
        if ($checkLocation) {
            $location = (int)($config['location_id'] ?? 0);
            $data = $this->callPanelApi('GET', $this->panelUrl . "/api/application/locations/$location",
                ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'], null, 8, $diagnostic)['attributes'] ?? [];
            if ($location < 1 || (int)($data['id'] ?? 0) !== $location) {
                throw new \DomainException($this->describeProvisionFailure('بررسی موقعیت پلن', $diagnostic));
            }
        }
        $config['resolved_environment'] = $environment;
        if ($custom) {
            unset($config['cpu_limit'], $config['memory_mb'], $config['disk_mb']);
        } else {
            self::resourceLimits($config);
        }
        return $config;
    }

    private static function resourceLimits(array $config, array $specs = []): array
    {
        $limits = [
            'swap' => (int)($config['swap_mb'] ?? 0),
            'io' => (int)($config['io_weight'] ?? 500),
        ];
        foreach (self::RESOURCE_FIELDS as $key => [$field, $factor, $setting]) {
            if (!empty($specs['is_custom'])) {
                $quantity = filter_var($specs[$key] ?? null, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 1) {
                    throw new \DomainException('منابع ثبت‌شده برای سفارش سفارشی کامل نیست.');
                }
                $limits[$field] = $quantity * $factor;
                continue;
            }
            $limit = filter_var($config[$setting] ?? null, FILTER_VALIDATE_INT);
            if ($limit === false || $limit < 0) {
                throw new \DomainException('سقف CPU، رم و دیسک را در تنظیمات تحویل ماژول پتروداکتیل وارد کنید.');
            }
            $limits[$field] = $limit;
        }
        return $limits;
    }

    private static function portRanges(array $config): array
    {
        if (($config['port_range_mode'] ?? 'random') !== 'range') {
            return [];
        }
        $ranges = array_map('trim', explode(',', $config['port_ranges'] ?? ''));
        foreach ($ranges as $range) {
            if (!preg_match('/^([1-9]\d{0,4})(?:-([1-9]\d{0,4}))?$/D', $range, $matches)
                || ($matches[2] ?? $matches[1]) > 65535 || ($matches[2] ?? $matches[1]) < $matches[1]) {
                throw new \DomainException('پورت یا بازهٔ پورت نامعتبر است. نمونه 25565-25600,27015');
            }
        }
        return $ranges;
    }

    private static function parseEnvironment(string $raw): array
    {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return $json;
        }
        $variables = [];
        foreach (preg_split('/\R/', $raw) as $line) {
            if (trim($line) === '') {
                continue;
            }
            if (!str_contains($line, '=')) {
                throw new \DomainException('متغیرهای Egg را به‌صورت NAME=value وارد کنید.');
            }
            [$name, $value] = explode('=', $line, 2);
            $variables[trim($name)] = trim($value);
        }
        return $variables;
    }

    public function onProvision(array $serviceData): array
    {
        $specs = $serviceData['specs'] ?? [];
        $productConfig = json_decode($serviceData['product']['module_config'] ?? '{}', true) ?: [];

        // پیکربندی بازی
        try {
            // Older paid orders may predate the resolved Egg snapshot.
            if (empty($productConfig['startup']) || $productConfig['startup'] === '[object Object]'
                || empty($productConfig['docker_image']) || !isset($productConfig['resolved_environment'])) {
                $productConfig = $this->prepareModuleConfig($serviceData['product'], custom: !empty($specs['is_custom']));
            }
            $portRanges = self::portRanges($productConfig);
            $limits = self::resourceLimits($productConfig, $specs);
        } catch (\DomainException $error) {
            return ['success' => false, 'message' => $error->getMessage()];
        }
        $eggId = (int)$productConfig['egg_id'];
        $locationId = (int)$productConfig['location_id'];
        $startupCmd = $productConfig['startup'];
        $dockerImage = $productConfig['docker_image'];
        $envVariables = $productConfig['resolved_environment'];

        // پورت‌ها، شبکه و قابلیت‌ها
        $ipOrder = ($specs['network_type'] ?? $productConfig['network_type'] ?? '') === 'ip';
        $allocationsCount = $ipOrder ? 1 : ($specs['ports'] ?? self::allocationCount($productConfig));
        $dedicatedIp = $ipOrder || !empty($productConfig['dedicated_ip']);

        $databasesLimit   = (int)($productConfig['databases'] ?? 1);
        $backupsLimit     = (int)($productConfig['backups'] ?? 2);
        $oomDisabled      = !empty($productConfig['disable_oom_killer']);

        $serviceId  = (int)($serviceData['id'] ?? 0);
        $serverName = $serviceData['server_name'] ?: ('Venux Game #' . $serviceId);
        if (!empty($specs['is_custom']) && !empty($productConfig['server_name_tpl'])) {
            $serverName = strtr($productConfig['server_name_tpl'], ['{id}' => (string)$serviceId, '{name}' => $serverName]);
        }

        // ۱. ساخت یا دریافت شناسه کاربر در پتروداکتیل (همراه با تولید و ذخیره ایمن پسورد)
        $pteroUser = $this->getOrCreatePterodactylUser($serviceData);
        $pterodactylUserId = (int)($pteroUser['user_id'] ?? 0);
        if (!$pterodactylUserId) {
            return ['success' => false, 'message' => $pteroUser['message']];
        }
        $pteroUsername     = $pteroUser['username'];

        // ۲. ارسال درخواست ساخت سرور به Application API
        $payload = [
            'name'         => $serverName,
            'external_id'  => 'venux-service-' . $serviceId,
            'user'         => $pterodactylUserId,
            'egg'          => $eggId,
            'docker_image' => $dockerImage,
            'startup'      => $startupCmd,
            'environment'  => (object)$envVariables,
            'limits' => $limits,
            'feature_limits' => [
                'databases'   => $databasesLimit,
                'backups'     => $backupsLimit,
                'allocations' => $allocationsCount
            ],
            'deploy' => [
                'locations'    => [$locationId],
                'dedicated_ip' => $dedicatedIp,
                'port_range'   => $portRanges
            ],
            'start_on_completion' => true,
            'oom_disabled'        => $oomDisabled
        ];

        $apiUrl = $this->panelUrl . '/api/application/servers';
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        // Keep allocation selection and creation together across Venux delivery workers.
        $lockName = 'ptero-create:' . substr(hash('sha256', strtolower($this->panelUrl)), 0, 40);
        if ((int)$this->db->query('SELECT GET_LOCK(?, 10)', [$lockName])->fetchColumn() !== 1) {
            return ['success' => false, 'message' => 'ساخت سرور دیگری روی این پنل در جریان است. دوباره تلاش کنید.'];
        }
        try {
            if (!$ipOrder && (int)($specs['ports'] ?? 0) > 1) {
                $payload['allocation'] = $this->selectPortAllocations($payload, $headers);
                unset($payload['deploy']);
            }
            $res = $this->callPanelApi('POST', $apiUrl, $headers, $payload, 25, $diagnostic);
        } catch (\DomainException $error) {
            return ['success' => false, 'message' => $error->getMessage()];
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }

        if ($res === null || empty($res['attributes']['id']) || empty($res['attributes']['identifier'])) {
            return ['success' => false, 'message' => $this->describeProvisionFailure('ساخت سرور', $diagnostic)];
        }

        $attributes  = $res['attributes'];
        $serverId    = $attributes['id'];
        $identifier  = $attributes['identifier'];
        $allocations = $attributes['relationships']['allocations']['data'] ?? [];

        $primaryIp   = null;
        $primaryPort = null;
        $extraPorts  = [];

        if (!empty($allocations)) {
            foreach ($allocations as $idx => $allocItem) {
                $aAttr = $allocItem['attributes'] ?? [];
                if ($idx === 0) {
                    $primaryIp   = $aAttr['ip'] ?? $primaryIp;
                    $primaryPort = $aAttr['port'] ?? $primaryPort;
                } else {
                    if (!empty($aAttr['port'])) {
                        $extraPorts[] = $aAttr['port'];
                    }
                }
            }
        }

        $moduleData = [
            'pterodactyl_server_id' => $serverId,
            'pterodactyl_uuid'      => $identifier,
            'ip'                    => $primaryIp,
            'port'                  => $primaryPort,
            'extra_ports'           => $extraPorts,
            'connection_address'    => $primaryIp && $primaryPort ? "{$primaryIp}:{$primaryPort}" : null,
            'panel_url'             => $this->panelUrl . "/server/{$identifier}",
            'ptero_username'        => $pteroUsername,
            'panel_login_only'      => $pteroUser['panel_login_only'],
        ];

        $this->logServiceAction(
            $serviceId,
            'provision',
            'success',
            "سرور گیم پتروداکتیل ساخته شد: ID {$serverId} / UUID {$identifier}"
        );

        return [
            'success'           => true,
            'ip'                => $primaryIp,
            'server_identifier' => $identifier,
            'module_data'       => $moduleData,
            'message'           => 'گیم‌سرور با موفقیت در پتروداکتیل راه‌اندازی شد.'
        ];
    }

    private function selectPortAllocations(array $payload, array $headers): array
    {
        $deploy = $payload['deploy'];
        $count = (int)$payload['feature_limits']['allocations'];
        $nodes = $this->deploymentRecords('/nodes/deployable', [
            'location_ids' => $deploy['locations'],
            'memory' => $payload['limits']['memory'],
            'disk' => $payload['limits']['disk'],
        ], $headers);
        $ranges = array_map(static function (string $range): array {
            [$first, $last] = array_pad(explode('-', $range, 2), 2, null);
            return [(int)$first, (int)($last ?? $first)];
        }, $deploy['port_range']);

        foreach ($nodes as $node) {
            $nodeId = (int)($node['id'] ?? 0);
            if ($nodeId < 1 || !empty($node['maintenance_mode'])) {
                continue;
            }
            $portsByIp = [];
            $occupiedIps = [];
            foreach ($this->deploymentRecords("/nodes/$nodeId/allocations", [], $headers) as $allocation) {
                $ip = $allocation['ip'] ?? '';
                if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                    continue;
                }
                if (($allocation['assigned'] ?? null) !== false) {
                    $occupiedIps[$ip] = true;
                    continue;
                }
                $port = (int)($allocation['port'] ?? 0);
                $allocationId = (int)($allocation['id'] ?? 0);
                if ($allocationId > 0 && $port > 0 && $port <= 65535 && self::portInRanges($port, $ranges)) {
                    $portsByIp[$ip][$port] = $allocationId;
                }
            }
            foreach ($portsByIp as $ip => $ports) {
                if (count($ports) < $count || ($deploy['dedicated_ip'] && isset($occupiedIps[$ip]))) {
                    continue;
                }
                $ids = array_values($ports);
                if (!$ranges) {
                    shuffle($ids);
                }
                return ['default' => $ids[0], 'additional' => array_slice($ids, 1, $count - 1)];
            }
        }
        throw new \DomainException("برای تخصیص {$count} پورت روی یک آی‌پی، در موقعیت و محدودهٔ انتخاب‌شده پورت آزاد کافی وجود ندارد.");
    }

    private static function portInRanges(int $port, array $ranges): bool
    {
        foreach ($ranges as [$first, $last]) {
            if ($port >= $first && $port <= $last) {
                return true;
            }
        }
        return !$ranges;
    }

    private function deploymentRecords(string $path, array $filters, array $headers): \Generator
    {
        $url = $this->panelUrl . '/api/application' . $path;
        $page = 1;
        do {
            $query = http_build_query($filters + ['page' => $page, 'per_page' => 100]);
            $result = $this->callPanelApi('GET', "$url?$query", $headers, null, 8, $diagnostic);
            if (!is_array($result['data'] ?? null)) {
                throw new \DomainException($this->describeProvisionFailure('استعلام نودها و پورت‌های آزاد', $diagnostic));
            }
            foreach ($result['data'] as $record) {
                yield $record['attributes'] ?? [];
            }
            $page++;
        } while ($page <= (int)($result['meta']['pagination']['total_pages'] ?? 1));
    }

    public static function supportsResourceResize(): bool
    {
        return true;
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
        $data = json_decode($service['module_data'] ?? '', true) ?: [];
        $id = (int)($data['pterodactyl_server_id'] ?? 0);
        $external = 'venux-service-' . (int)$service['id'];
        $api = $this->panelUrl . '/api/application/servers/';
        $headers = ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json', 'Content-Type: application/json'];
        $lookup = $api . ($id ?: 'external/' . $external);
        $server = $this->callPanelApi('GET', $lookup, $headers, null, 8)['attributes'] ?? [];
        $matches = static fn(array $record): bool => (int)($record['id'] ?? 0) > 0
            && (!$id || (int)$record['id'] === $id)
            && ($record['identifier'] ?? '') === $service['server_identifier']
            && (($record['external_id'] ?? $external) === $external)
            && ($id || ($record['external_id'] ?? '') === $external);
        if (!$matches($server) || !empty($server['suspended'])) {
            throw new \DomainException('هویت یا وضعیت فعال سرور در Pterodactyl تأیید نشد.');
        }

        if ($checkOnly) {
            $saved = json_decode($service['specs'], true);
            $order = null;
            foreach (self::RESOURCE_FIELDS as $key => [$field, $factor, $setting]) {
                $limit = $server['limits'][$field] ?? null;
                if (is_numeric($limit) && (int)$limit === (int)$saved[$key] * $factor) {
                    continue;
                }
                // Provisioned limits can use finer units than the resources on the order.
                $order ??= $this->db->fetchOne(
                    'SELECT specs, product_snapshot FROM vn_orders WHERE id = ?', [$service['order_id'] ?? 0]
                ) ?? [];
                $ordered = json_decode($order['specs'] ?? '{}', true);
                $product = json_decode($order['product_snapshot'] ?? '{}', true);
                $config = json_decode($product['module_config'] ?? '{}', true);
                if (!is_numeric($limit) || !isset($ordered[$key], $config[$setting])
                    || (int)$ordered[$key] !== (int)$saved[$key] || (int)$config[$setting] !== (int)$limit) {
                    throw new \DomainException('منابع فعلی پنل بازی با سرویس یکسان نیست. با پشتیبانی تماس بگیرید.');
                }
            }
            if (isset($resources['disk_gb']) && ((int)$server['limits']['disk'] === 0
                || $resources['disk_gb'] * 1024 < (int)$server['limits']['disk'])) {
                throw new \DomainException('کاهش سقف فضای دیسک سرور از این مسیر مجاز نیست.');
            }
            if (isset($resources['ram_gb']) && ($server['resources']['memory_bytes'] ?? 0) > $resources['ram_gb'] * 1073741824) {
                throw new \DomainException('ابتدا مصرف رم بازی را کاهش دهید.');
            }
            if (!empty($server['node']) && (isset($resources['disk_gb']) || isset($resources['ram_gb']))) {
                $node = $this->callPanelApi('GET', $this->panelUrl . '/api/application/nodes/' . (int)$server['node'],
                    $headers, null, 8)['attributes'] ?? [];
                foreach (['memory' => 'ram_gb', 'disk' => 'disk_gb'] as $field => $key) {
                    $extra = isset($resources[$key]) ? $resources[$key] * 1024 - (int)$server['limits'][$field] : 0;
                    $over = $node[$field . '_overallocate'] ?? -1;
                    if ($extra > 0 && $over >= 0 && isset($node[$field], $node['allocated_resources'][$field])
                        && $node['allocated_resources'][$field] + $extra > $node[$field] * (1 + $over / 100)) {
                        throw new \DomainException('ظرفیت آزاد نود بازی برای این تغییر کافی نیست.');
                    }
                }
            }
        }
        $desired = [];
        foreach ($resources as $key => $value) {
            [$field, $factor] = self::RESOURCE_FIELDS[$key];
            $desired[$field] = $value * $factor;
        }
        $confirmed = static function (array $record) use ($matches, $desired): bool {
            $limits = $record['limits'] ?? [];
            foreach ($desired as $field => $value) {
                if (!is_numeric($limits[$field] ?? null) || (int)$limits[$field] !== $value) {
                    return false;
                }
            }
            return $matches($record);
        };
        if ($confirmed($server)) {
            return;
        }

        $limits = array_intersect_key($server['limits'] ?? [], array_flip(['cpu', 'memory', 'disk', 'swap', 'io', 'threads', 'oom_disabled']));
        $features = array_intersect_key($server['feature_limits'] ?? [], array_flip(['databases', 'allocations', 'backups']));
        $allocation = (int)($server['allocation'] ?? 0);
        if (!$allocation || !isset($limits['memory'], $limits['swap'], $limits['disk'], $limits['io'], $limits['cpu'])
            || count($features) !== 3) {
            throw new \DomainException('Pterodactyl اطلاعات کامل ساخت سرور را برنگرداند.');
        }
        if ($checkOnly) return;
        $endpoint = $api . (int)$server['id'];
        $payload = array_replace($limits, $desired) + ['allocation' => $allocation, 'feature_limits' => $features];
        $updated = $this->callPanelApi('PATCH', $endpoint . '/build', $headers, $payload, 15)['attributes'] ?? [];
        if (!$confirmed($updated) && !$confirmed($this->callPanelApi('GET', $endpoint, $headers, null, 8)['attributes'] ?? [])) {
            throw new \DomainException('Pterodactyl مقادیر جدید را تأیید نکرد. وضعیت را در پنل مقصد بررسی کنید.');
        }
    }

    public function confirmsAbsence(array $service): bool
    {
        return !$this->lookupProvision($service, $http) && $http === 404;
    }

    public function confirmsLifecycle(array $service, string $method): bool
    {
        $data = json_decode($service['module_data'] ?? '', true);
        $id = (int)($data['pterodactyl_server_id'] ?? 0);
        if (!$id) return false;
        $server = $this->callPanelApi('GET', $this->panelUrl . "/api/application/servers/$id", [
            'Authorization: Bearer ' . $this->apiKey, 'Accept: application/json',
        ], null, 8, $diagnostic)['attributes'] ?? [];
        if ($method === 'onTerminate') {
            return ($diagnostic['http'] ?? 0) === 404;
        }
        return ($server['identifier'] ?? '') === $service['server_identifier']
            && is_bool($server['suspended'] ?? null) && $server['suspended'] === ($method === 'onSuspend');
    }

    public function onSuspend(array $serviceData): array
    {
        $moduleData = is_array($serviceData['module_data']) ? $serviceData['module_data'] : (json_decode($serviceData['module_data'] ?? '{}', true) ?: []);
        $serverId = $moduleData['pterodactyl_server_id'] ?? null;
        $serviceId = (int)($serviceData['id'] ?? 0);

        if (!$serverId) {
            return ['success' => false, 'message' => 'شناسه سرور موجود نیست.'];
        }

        $apiUrl = $this->panelUrl . "/api/application/servers/{$serverId}/suspend";
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        $res = $this->callPanelApi('POST', $apiUrl, $headers, []);
        if ($res === null) {
            $this->logServiceAction($serviceId, 'suspend', 'failed', 'Infrastructure operation was not confirmed.');
            return ['success' => false, 'message' => 'تغییر وضعیت سرور تأیید نشد.'];
        }
        $this->logServiceAction($serviceId, 'suspend', 'success', "سرور {$serverId} در پتروداکتیل تعلیق شد.", null, $res);

        return ['success' => true, 'message' => 'گیم‌سرور به دلیل سررسید تعلیق شد.'];
    }

    public function onUnsuspend(array $serviceData): array
    {
        $moduleData = is_array($serviceData['module_data']) ? $serviceData['module_data'] : (json_decode($serviceData['module_data'] ?? '{}', true) ?: []);
        $serverId = $moduleData['pterodactyl_server_id'] ?? null;
        $serviceId = (int)($serviceData['id'] ?? 0);

        if (!$serverId) {
            return ['success' => false, 'message' => 'شناسه سرور موجود نیست.'];
        }

        $apiUrl = $this->panelUrl . "/api/application/servers/{$serverId}/unsuspend";
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        $res = $this->callPanelApi('POST', $apiUrl, $headers, []);
        if ($res === null) {
            $this->logServiceAction($serviceId, 'unsuspend', 'failed', 'Infrastructure operation was not confirmed.');
            return ['success' => false, 'message' => 'تغییر وضعیت سرور تأیید نشد.'];
        }
        $this->logServiceAction($serviceId, 'unsuspend', 'success', "سرور {$serverId} رفع تعلیق شد.", null, $res);

        return ['success' => true, 'message' => 'گیم‌سرور پس از تمدید مجدداً فعال شد.'];
    }

    public function onTerminate(array $serviceData): array
    {
        $moduleData = is_array($serviceData['module_data']) ? $serviceData['module_data'] : (json_decode($serviceData['module_data'] ?? '{}', true) ?: []);
        $serverId = $moduleData['pterodactyl_server_id'] ?? null;
        $serviceId = (int)($serviceData['id'] ?? 0);

        if (!$serverId) {
            return ['success' => false, 'message' => 'شناسه سرور موجود نیست.'];
        }

        $apiUrl = $this->panelUrl . "/api/application/servers/{$serverId}";
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json'
        ];

        $res = $this->callPanelApi('DELETE', $apiUrl, $headers);
        if ($res === null) {
            $this->logServiceAction($serviceId, 'terminate', 'failed', 'Infrastructure operation was not confirmed.');
            return ['success' => false, 'message' => 'تغییر وضعیت سرور تأیید نشد.'];
        }
        $this->logServiceAction($serviceId, 'terminate', 'success', "سرور {$serverId} از پتروداکتیل کاملاً پاکسازی شد.", null, $res);

        return ['success' => true, 'message' => 'سرور و منابع آن از پتروداکتیل پاکسازی گردید.'];
    }

    public function recoverProvision(array $serviceData): ?array
    {
        return $this->lookupProvision($serviceData, $http);
    }

    public function lookupProvision(array $serviceData, ?int &$http): ?array
    {
        $external = 'venux-service-' . (int)$serviceData['id'];
        $server = $this->callPanelApi('GET', $this->panelUrl . "/api/application/servers/external/$external", [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
        ], null, 8, $diagnostic)['attributes'] ?? [];
        $http = (int)$diagnostic['http'];
        if (($server['external_id'] ?? '') !== $external || empty($server['id']) || empty($server['identifier'])) {
            return null;
        }
        return [
            'identifier' => $server['identifier'],
            'data' => [
                'pterodactyl_server_id' => $server['id'],
                'panel_url' => $this->panelUrl,
            ],
        ];
    }

    public function readiness(array $serviceData): array
    {
        $data = json_decode($serviceData['module_data'] ?? '{}', true) ?: [];
        $id = (int)($data['pterodactyl_server_id'] ?? 0);
        if (!$id) {
            return ['ready' => false, 'reason' => 'شناسهٔ عددی سرور در پاسخ پتروداکتیل ثبت نشده است.'];
        }
        $server = $this->callPanelApi('GET', $this->panelUrl . "/api/application/servers/$id?include=allocations", [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
        ], null, 8, $diagnostic)['attributes'] ?? [];
        if (!$server) {
            return ['ready' => false, 'reason' => $this->describeProvisionFailure('بررسی نصب سرور', $diagnostic)];
        }
        if (($server['external_id'] ?? '') !== 'venux-service-' . $serviceData['id']) {
            return ['ready' => false, 'reason' => 'شناسهٔ خارجی سرور با سرویس سفارش مطابقت ندارد.'];
        }
        if (!array_key_exists('status', $server) || $server['status'] !== null || !empty($server['suspended'])) {
            $reason = match ($server['status'] ?? '') {
                'installing' => 'نصب سرور در پتروداکتیل در حال انجام است.',
                'install_failed' => 'نصب در پتروداکتیل شکست خورد. گزارش نصب Egg را در نود مقصد بررسی کنید.',
                default => 'پتروداکتیل آماده بودن سرور را تأیید نکرد. وضعیت نصب و تعلیق را بررسی کنید.',
            };
            return ['ready' => false, 'reason' => $reason];
        }
        $allocations = [];
        foreach ($server['relationships']['allocations']['data'] ?? [] as $item) {
            $allocation = $item['attributes'] ?? [];
            $port = (int)($allocation['port'] ?? 0);
            if (!empty($allocation['id']) && filter_var($allocation['ip'] ?? '', FILTER_VALIDATE_IP)
                && $port > 0 && $port <= 65535) {
                $allocations[(int)$allocation['id']] = ['ip' => $allocation['ip'], 'port' => $port];
            }
        }
        $primaryId = (int)($server['allocation'] ?? 0);
        $primary = $allocations[$primaryId] ?? null;
        if (!$primary) {
            return ['ready' => false, 'reason' => 'آی‌پی و پورت اصلی سرور در تخصیص‌های پتروداکتیل پیدا نشد.'];
        }
        unset($allocations[$primaryId]);
        $extraPorts = [];
        foreach ($allocations as $allocation) {
            if ($allocation['ip'] === $primary['ip'] && $allocation['port'] !== $primary['port']) {
                $extraPorts[$allocation['port']] = $allocation['port'];
            }
        }
        $specs = json_decode($serviceData['specs'] ?? '{}', true);
        $expected = (int)($specs['ports'] ?? 1);
        if (count($extraPorts) + 1 < $expected) {
            return ['ready' => false, 'reason' => "پتروداکتیل هنوز تخصیص همهٔ {$expected} پورت سفارش را تأیید نکرده است."];
        }
        $data['port'] = $primary['port'];
        $data['ip'] = $primary['ip'];
        $data['extra_ports'] = array_values($extraPorts);
        $host = str_contains($primary['ip'], ':') ? '[' . $primary['ip'] . ']' : $primary['ip'];
        $data['connection_address'] = $host . ':' . $primary['port'];
        return ['ready' => true, 'ip' => $primary['ip'], 'module_data' => $data];
    }

    public function clientPanelUrl(array $service): ?string
    {
        if (!in_array(parse_url($this->panelUrl, PHP_URL_SCHEME), ['http', 'https'], true) || empty($service['server_identifier'])) {
            return null;
        }

        return $this->panelUrl . '/server/' . rawurlencode($service['server_identifier']);
    }

    public function changeOwnerPassword(array $service, string $password): array
    {
        if ($this->clientPanelUrl($service) === null) {
            return ['success' => false, 'message' => 'آدرس پنل برای تنظیم رمز این سرویس در دسترس نیست.'];
        }

        $externalUser = 'venux-user-' . (int)$service['user_id'];
        $externalServer = 'venux-service-' . (int)$service['id'];
        $api = $this->panelUrl . '/api/application';
        $headers = ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json', 'Content-Type: application/json'];
        $user = $this->callPanelApi('GET', "$api/users/external/$externalUser", $headers, null, 8, $diagnostic)['attributes'] ?? [];
        if (!$user) {
            return ['success' => false, 'message' => $this->describeProvisionFailure('استعلام حساب', $diagnostic)];
        }
        $server = $this->callPanelApi('GET', "$api/servers/external/$externalServer", $headers, null, 8, $diagnostic)['attributes'] ?? [];
        if (!$server) {
            return ['success' => false, 'message' => $this->describeProvisionFailure('استعلام سرور', $diagnostic)];
        }
        $owner = (int)($user['id'] ?? 0);
        if (!$owner || ($user['external_id'] ?? '') !== $externalUser || ($user['root_admin'] ?? true) !== false
            || ($server['external_id'] ?? '') !== $externalServer || ($server['identifier'] ?? '') !== $service['server_identifier']
            || (int)($server['user'] ?? 0) !== $owner) {
            return ['success' => false, 'message' => 'مالکیت حساب و سرور در Pterodactyl مطابقت ندارد.'];
        }

        $payload = array_intersect_key($user, array_flip(['email', 'username', 'first_name', 'last_name']));
        $payload['password'] = $password;
        $updated = $this->callPanelApi('PATCH', "$api/users/$owner", $headers, $payload, 10, $diagnostic)['attributes'] ?? [];
        return (int)($updated['id'] ?? 0) === $owner
            ? ['success' => true, 'message' => 'رمز حساب Pterodactyl تغییر کرد.']
            : ['success' => false, 'message' => $this->describeProvisionFailure('تغییر رمز حساب', $diagnostic)];
    }

    public static function validPanelOrigin(string $origin): bool
    {
        return strlen($origin) <= 265 && filter_var($origin, FILTER_VALIDATE_URL)
            && preg_match('~\Ahttps://[a-zA-Z0-9.-]+(?::[1-9][0-9]{0,4})?/?\z~D', $origin);
    }

    public function enduserPanelUrl(array $service): ?string
    {
        $node = (int)($service['module_server_id'] ?? 0);
        $identifier = $service['server_identifier'] ?? '';
        if (($service['status'] ?? '') !== 'active' || !preg_match('/^[a-z0-9-]{8,36}$/iD', $identifier)) {
            return null;
        }
        $origin = $node > 0 ? (string)$this->db->fetchColumn(
            'SELECT setting_value FROM vn_settings WHERE setting_key = ?', ['ptero_panel_url_' . $node]
        ) : '';
        return self::validPanelOrigin($origin)
            ? rtrim($origin, '/') . '/server/' . $identifier
            : $this->clientPanelUrl($service);
    }

    public function getClientActions(array $serviceData): array
    {
        $url = $this->enduserPanelUrl($serviceData);
        $actions = $url ? [[
            'label' => 'پنل اختصاصی',
            'type' => 'link',
            'url' => $url,
            'target' => '_blank',
        ]] : [];
        if (!empty($this->moduleConfig['client_api_key'])) {
            $actions[] = ['action' => 'start', 'type' => 'button', 'icon' => 'play', 'label' => 'روشن کردن'];
            $actions[] = ['action' => 'restart', 'type' => 'button', 'icon' => 'rotate-cw', 'label' => 'راه‌اندازی مجدد'];
            $actions[] = ['action' => 'stop', 'type' => 'button', 'icon' => 'square', 'label' => 'خاموش کردن'];
        }
        return $actions;
    }

    public function actionStart(array $serviceData): array
    {
        return $this->power($serviceData, 'start');
    }

    public function actionRestart(array $serviceData): array
    {
        return $this->power($serviceData, 'restart');
    }

    public function actionStop(array $serviceData): array
    {
        return $this->power($serviceData, 'stop');
    }

    private function power(array $service, string $signal): array
    {
        $key = $this->moduleConfig['client_api_key'] ?? '';
        $identifier = $service['server_identifier'] ?? '';
        $response = $key !== '' && preg_match('/^[a-z0-9-]{8,36}$/iD', $identifier)
            ? $this->callPanelApi('POST', $this->panelUrl . '/api/client/servers/' . rawurlencode($identifier) . '/power', [
                'Authorization: Bearer ' . $key,
                'Content-Type: application/json',
                'Accept: application/json',
            ], ['signal' => $signal])
            : null;
        $success = (int)($response['http_code'] ?? 0) === 204;
        $message = $success ? 'پنل دریافت فرمان را تأیید کرد.' : 'اجرای فرمان در پنل تأیید نشد.';
        $this->logServiceAction((int)$service['id'], $signal, $success ? 'success' : 'failed', $message);
        return ['success' => $success, 'message' => $message];
    }

    private function panelOwner(array $user, string $externalId): array
    {
        if (($user['external_id'] ?? '') !== $externalId || (int)($user['id'] ?? 0) <= 0
            || empty($user['username']) || ($user['root_admin'] ?? true) !== false) {
            return ['message' => 'شناسه یا سطح دسترسی مالک در Pterodactyl برای تحویل سرویس معتبر نیست.'];
        }
        return [
            'user_id' => (int)$user['id'],
            'username' => $user['username'],
            'panel_login_only' => str_ends_with($user['email'] ?? '', '@venux.invalid'),
        ];
    }

    private function emailInUse(array $errors, string $url, array $headers, string $email): bool
    {
        foreach ($errors as $error) {
            $field = $error['source']['field'] ?? $error['meta']['source_field'] ?? $error['source']['pointer'] ?? '';
            if ($field !== 'email') {
                continue;
            }
            if (strcasecmp($error['meta']['rule'] ?? '', 'unique') === 0) {
                return true;
            }
            $query = http_build_query(['filter' => ['email' => $email]]);
            $matches = $this->callPanelApi('GET', "$url?$query", $headers, null, 8)['data'] ?? [];
            foreach ($matches as $match) {
                if (strcasecmp($match['attributes']['email'] ?? '', $email) === 0) {
                    return true;
                }
            }
            break;
        }
        return false;
    }

    private function getOrCreatePterodactylUser(array $serviceData): array
    {
        $userId = (int)$serviceData['user_id'];
        $email = trim($serviceData['product']['customer_email'] ?? '');
        if ($userId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['message' => 'ایمیل معتبر مالک در تنظیمات ثبت‌شدهٔ سفارش وجود ندارد.'];
        }
        $externalId = 'venux-user-' . $userId;
        $url = $this->panelUrl . '/api/application/users';
        $headers = ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json', 'Content-Type: application/json'];
        $existing = $this->callPanelApi('GET', "$url/external/$externalId", $headers, null, 25, $diagnostic)['attributes'] ?? [];
        if ($existing) {
            return $this->panelOwner($existing, $externalId);
        }
        if ($diagnostic['http'] !== 404) {
            return ['message' => $this->describeProvisionFailure('استعلام مالک', $diagnostic)];
        }
        $payload = [
            'external_id' => $externalId,
            'email' => $email,
            'username' => 'venux_' . $userId,
            'first_name' => 'Venux',
            'last_name' => 'Client',
            'password' => bin2hex(random_bytes(24)),
        ];
        $created = $this->callPanelApi('POST', $url, $headers, $payload, 25, $diagnostic)['attributes'] ?? [];
        if (in_array($diagnostic['http'], [409, 422], true)) {
            // A concurrent order may have just created our owner.
            $existing = $this->callPanelApi('GET', "$url/external/$externalId", $headers, null, 8, $lookup)['attributes'] ?? [];
            if ($existing) {
                return $this->panelOwner($existing, $externalId);
            }
            if ($lookup['http'] !== 404) {
                return ['message' => $this->describeProvisionFailure('بررسی دوبارهٔ مالک', $lookup)];
            }
            if ($this->emailInUse($diagnostic['errors'] ?? [], $url, $headers, $email)) {
                // Never grant access to an unrelated account or send resets to a guessed alias.
                $payload['email'] = $externalId . '-' . bin2hex(random_bytes(12)) . '@venux.invalid';
                $created = $this->callPanelApi('POST', $url, $headers, $payload, 25, $diagnostic)['attributes'] ?? [];
                if (!$created) {
                    return ['message' => $this->describeProvisionFailure('ساخت حساب جداگانه پس از تأیید ایمیل تکراری', $diagnostic)];
                }
            }
        }
        return $created ? $this->panelOwner($created, $externalId)
            : ['message' => $this->describeProvisionFailure('ساخت حساب مالک', $diagnostic)];
    }

    private function describeProvisionFailure(string $stage, array $diagnostic): string
    {
        $http = (int)$diagnostic['http'];
        $curl = (int)$diagnostic['curl'];
        if ($curl !== 0) {
            return "$stage در Pterodactyl: cURL $curl (" . curl_strerror($curl) . ')';
        }

        $errors = $diagnostic['errors'] ?? [];
        $fields = [];
        foreach (is_array($errors) ? $errors : [] as $error) {
            if (in_array($error['code'] ?? '', ['NoViableNodeException', 'NoViableAllocationException'], true)) {
                return "$stage در Pterodactyl (HTTP $http): نود یا تخصیص شبکهٔ مناسب برای منابع و موقعیت پلن در دسترس نیست.";
            }
            $field = $error['source']['field'] ?? $error['meta']['source_field'] ?? $error['source']['pointer'] ?? '';
            if (is_string($field) && preg_match('/\A(?:email|username|external_id|name|user|egg|startup|docker_image|environment|limits|feature_limits|deploy|allocation)(?:\.[A-Za-z0-9_]{1,24}){0,2}\z/D', $field)) {
                $fields[$field] = true;
            }
        }
        $detail = match ($http) {
            401 => 'کلید Application API پذیرفته نشد.',
            403 => 'کلید Application API مجوز این عملیات را ندارد.',
            404 => 'مسیر یا منبع در پنل مقصد پیدا نشد.',
            409 => 'درخواست با یک رکورد موجود در پنل تداخل دارد.',
            422 => $fields ? 'پنل این فیلدها را رد کرد: ' . implode(', ', array_slice(array_keys($fields), 0, 2)) : 'پنل داده‌های درخواست را رد کرد.',
            429 => 'پنل تعداد درخواست‌ها را محدود کرده است.',
            default => $http >= 200 && $http < 300 ? 'پاسخ پنل دادهٔ معتبر لازم برای این مرحله را نداشت.' : 'پنل پاسخ موفق نداد.',
        };
        return "$stage در Pterodactyl (HTTP $http): $detail";
    }
}
