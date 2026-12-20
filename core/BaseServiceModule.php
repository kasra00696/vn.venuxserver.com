<?php
/**
 * vnserver - Base Service Module Interface & Abstract Class
 * معماری درایورمحور برای اتصال انواع کنترل‌پنل‌ها
 */

namespace VnServer\Core;

abstract class BaseServiceModule
{
    public const LABEL = 'ماژول';
    /** Extra keys in module_data that must be encrypted at rest. */
    public const CREDENTIAL_FIELDS = [];
    /** Client buttons explicitly allowed in the staff service panel, keyed by action. */
    public const ADMIN_ACTIONS = [];

    final public function adminActions(array $service): array
    {
        $buttons = [];
        foreach ($this->getClientActions($service) as $item) {
            $action = $item['action'] ?? '';
            if (($item['type'] ?? '') === 'button' && preg_match('/^[a-z][a-z0-9_]{0,43}$/D', $action)) {
                $buttons[$action] = true;
            }
        }
        return array_intersect_key(static::ADMIN_ACTIONS, $buttons);
    }
    public const HTTP_PORT = 80;
    public const HTTPS_PORT = 443;
    public const KEY_LABEL = 'کلید API';
    public const SECRET_LABEL = 'رمز API';

    protected Database $db;
    protected array $moduleConfig = [];

    public static function connect(array $target, array $config): ?static
    {
        return new static($config);
    }

    public function confirmsAbsence(array $service): bool
    {
        return false;
    }

    public function confirmsLifecycle(array $service, string $method): bool
    {
        return false;
    }

    public function onPendingReadiness(array $service, array $ready): ?string
    {
        return null;
    }

    public function __construct(array $moduleConfig = [])
    {
        $this->db = Database::getInstance();
        $this->moduleConfig = $moduleConfig;
    }

    /**
     * مشخصات و متادیتای ماژول (نام، نسخه، نیازمندی‌ها، لوگو و سازنده)
     */
    abstract public function getManifest(): array;

    /**
     * فیلدهای تنظیماتی اختصاصی ماژول برای پنل ادمین موقع تعریف یا ویرایش محصول
     * مثال: Nest ID و Egg ID برای پتروداکتیل، Plan ID و OS Template برای ویتوالیژور
     */
    abstract public function getProductConfigFields(): array;

    public function renderProductConfigForm(array $context = []): string
    {
        return '';
    }

    /**
     * ساخت و تحویل خودکار سرور در کنترل‌پنل پس از پرداخت موفق سفارش
     *
     * @param array $serviceData اطلاعات سرویس شامل specs, user_id, product, hostname, etc.
     * @return array [ 'success' => bool, 'module_data' => [...], 'ip' => string, 'message' => string ]
     */
    abstract public function onProvision(array $serviceData): array;

    public function validateProvisioning(array $product, array $specs): ?string
    {
        return null;
    }

    public function prepareOrder(array $product, array $specs): array
    {
        $error = $this->validateProvisioning($product, $specs);
        if ($error !== null) {
            throw new \DomainException($error);
        }
        return $product;
    }

    /** @return array<string, array{0:string, 1:string, 2:int, 3:int, 4?:array}> label, type, min, max, optional choices. */
    public static function customBuildFields(): array
    {
        return [];
    }

    public static function customBuildHints(): array
    {
        return [];
    }

    public static function supportsStandaloneCustomBuild(): bool
    {
        return false;
    }

    public function standaloneCustomConfig(): array
    {
        throw new \DomainException('تنظیمات تحویل این ماژول به پلن پایه نیاز دارد.');
    }

    public static function customBuildDefaults(array $product): array
    {
        $config = json_decode($product['module_config'] ?? '', true) ?: [];
        return array_intersect_key($config, static::customBuildFields());
    }

    public static function customBuildConfig(array $preset, array $overrides, string $diskType): array
    {
        return array_replace($preset, $overrides);
    }

    public static function customIpLimit(array $product): int
    {
        return 1;
    }

    public static function customNetwork(array $config): ?array
    {
        return null;
    }

    public static function resourceLabels(): array
    {
        return [];
    }

    public static function resizeConfirmation(): string
    {
        return 'تأیید می‌کنم که تغییر منابع ممکن است در دسترسی به سرویس وقفه ایجاد کند.';
    }

    public function recoverProvision(array $serviceData): ?array
    {
        return null;
    }

    public function readiness(array $serviceData): array
    {
        return ['ready' => false];
    }

    /** Module capability, independent of a particular service or API connection. */
    public static function supportsResourceResize(): bool
    {
        return false;
    }

    public function canResizeResources(array $service): bool
    {
        return static::supportsResourceResize() && $service['status'] === 'active' && !empty($service['server_identifier']);
    }

    /** Apply and verify the requested subset of cpu, ram_gb and disk_gb. */
    public function resizeResources(array $service, array $resources): void
    {
        throw new \DomainException('این ماژول تغییر منابع را پشتیبانی نمی‌کند.');
    }

    /**
     * تعلیق خودکار سرور به علت عدم پرداخت یا پایان مهلت سررسید
     *
     * @param array $serviceData
     * @return array [ 'success' => bool, 'message' => string ]
     */
    abstract public function onSuspend(array $serviceData): array;

    /**
     * خروج از تعلیق و فعال‌سازی مجدد سرور پس از پرداخت فاکتور تمدید
     *
     * @param array $serviceData
     * @return array [ 'success' => bool, 'message' => string ]
     */
    abstract public function onUnsuspend(array $serviceData): array;

    /**
     * حذف دائمی و پاکسازی سرور و دیسک از کنترل‌پنل
     *
     * @param array $serviceData
     * @return array [ 'success' => bool, 'message' => string ]
     */
    abstract public function onTerminate(array $serviceData): array;

    /**
     * لیست ابزارها و دکمه‌های کنترل سرور در پرتال مشتری (ریبوت، کنسول وب، استارت، استاپ)
     *
     * @param array $serviceData
     * @return array لیست دکمه‌ها و فرم‌های اکشن در فرانت‌اند
     */
    abstract public function getClientActions(array $serviceData): array;

    /**
     * اجرای یک دستور درخواستی مشتری (مانند reboot, start, stop, vnc)
     *
     * @param string $action نام عملیات
     * @param array $serviceData اطلاعات سرور
     * @return array [ 'success' => bool, 'message' => string, 'data' => [...] ]
     */
    public function executeClientAction(string $action, array $serviceData): array
    {
        $method = 'action' . ucfirst($action);
        $actions = array_column(array_filter(
            $this->getClientActions($serviceData),
            static fn(array $item): bool => ($item['type'] ?? '') === 'button'
        ), 'action');
        if (in_array($action, $actions, true) && method_exists($this, $method)) {
            return $this->$method($serviceData);
        }

        return [
            'success' => false,
            'message' => "عملیات '{$action}' توسط ماژول پشتیبانی نمی‌شود."
        ];
    }

    /**
     * ثبت لاگ عملیات ماژول در جدول vn_service_logs
     */
    protected function logServiceAction(?int $serviceId, string $action, string $status, string $message, $rawRequest = null, $rawResponse = null): void
    {
        $manifest = $this->getManifest();
        $moduleKey = $manifest['slug'] ?? 'unknown';

        try {
            $this->db->insert('vn_service_logs', [
            'service_id'   => $serviceId,
            'module'       => $moduleKey,
            'action'       => $action,
            'status'       => $status === 'success' ? 'success' : 'failed',
            'message'      => $message,
            'created_at'   => date('Y-m-d H:i:s')
            ]);
        } catch (\Throwable $error) {
            error_log('Service operation log could not be saved');
        }
    }

    /**
     * ارسال امن درخواست‌های cURL به وب‌سرویس‌های کنترل‌پنل‌ها
     */
    protected function callPanelApi(string $method, string $url, array $headers = [], $body = null, int $timeout = 25, ?array &$diagnostic = null): ?array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(5, $timeout));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        $method = strtoupper($method);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? json_encode($body) : $body);
            }
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) ? json_encode($body) : $body);
            }
        }

        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlCode = curl_errno($ch);

        $diagnostic = ['http' => $httpCode, 'curl' => $curlCode];
        if ($res === false) {
            error_log("BaseServiceModule cURL error {$curlCode}");
            return null;
        }

        $decoded = json_decode($res, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $diagnostic['errors'] = $decoded['errors'] ?? [];
            return null;
        }
        return is_array($decoded) ? $decoded : ['raw_body' => $res, 'http_code' => $httpCode];
    }
}
