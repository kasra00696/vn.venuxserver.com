<?php

namespace VnServer\Core;

final class SystemHealth
{
    public function __construct(private Database $db) {}

    public static function recordBillingSuccess(Database $db): void
    {
        $db->query(
            "INSERT INTO vn_settings (setting_key, setting_value) VALUES ('billing_last_success_at', ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            [(string)time()]
        );
    }

    public function stalled(): array
    {
        return $this->db->fetchAll("SELECT id, order_number, delivery_state,
            TIMESTAMPDIFF(MINUTE, COALESCE(delivery_since, created_at), NOW()) AS minutes
            FROM vn_orders WHERE status = 'processing'
              AND (delivery_state = 'review' OR COALESCE(delivery_since, created_at) <= NOW() - INTERVAL 15 MINUTE)
            ORDER BY minutes DESC, id LIMIT 51");
    }

    public function checks(): array
    {
        return [
            'پایگاه داده' => $this->check(function (): array {
                $start = hrtime(true);
                $this->db->query('SELECT 1');
                return ['پاسخ‌گو', sprintf('زمان پاسخ %.1f میلی‌ثانیه', (hrtime(true) - $start) / 1e6)];
            }),
            'ارتباط با ونوکس Core' => $this->check($this->coreReachability(...)),
            'ماژول‌های تحویل' => $this->check(function (): array {
                $registry = new ModuleRegistry($this->db);
                $servers = $this->db->fetchAll("SELECT * FROM vn_module_servers WHERE status = 'active'");
                $configured = 0;
                foreach ($servers as $server) {
                    if ($registry->driver($server) && ModuleCheckout::for($server['module'], $this->db)->ready()) {
                        ++$configured;
                    }
                }
                return [
                    $configured > 0 && $configured === count($servers) ? 'پیکربندی موجود' : 'نیازمند بررسی',
                    sprintf('%d از %d مقصد فعال دارای پیکربندی قابل‌بارگذاری است. ارتباط زندهٔ مقصد سنجیده نشده است.', $configured, count($servers)),
                ];
            }),
            'تحویل سفارش‌های پرداخت‌شده' => $this->check(function (): array {
                $rows = $this->stalled();
                return $rows ? ['نیازمند بررسی', 'تعداد سفارش‌های معطل یا ارجاع‌شده به پشتیبانی ' .
                    (count($rows) > 50 ? 'بیش از ۵۰' : count($rows)) . ' · قدیمی‌ترین مورد ' . $rows[0]['minutes'] . ' دقیقه']
                    : ['عادی', 'سفارشی در بررسی یا منتظر تحویل بیش از ۱۵ دقیقه نیست.'];
            }),
            'کران مالی' => $this->check(function (): array {
                $last = $this->db->fetchColumn("SELECT setting_value FROM vn_settings WHERE setting_key = 'billing_last_success_at'");
                if (!$last || !ctype_digit((string)$last) || (int)$last > time()) {
                    return ['نامشخص', 'هنوز اجرای موفق ثبت نشده است.'];
                }
                return [
                    time() - (int)$last <= 300 ? 'اجرای موفق اخیر' : 'نیازمند بررسی',
                    'آخرین اجرای موفق (به وقت تهران) · ' . PersianDate::display((int)$last, 'H:i:s'),
                ];
            }),
            'درگاه پرداخت' => ['نامشخص', 'آزمون پرداخت یا تأیید تراکنش اجرا نشده است.'],
        ];
    }

    private function coreReachability(): array
    {
        if (!function_exists('curl_init')) {
            return ['نامشخص', 'امکان سنجش ارتباط در PHP موجود نیست.'];
        }
        $request = curl_init(rtrim(VENUX_CORE_URL, '/') . '/');
        curl_setopt_array($request, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 750,
            CURLOPT_TIMEOUT_MS => 1500,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        ]);
        $response = curl_exec($request);
        $status = (int)curl_getinfo($request, CURLINFO_RESPONSE_CODE);
        curl_close($request);
        if ($response === false || $status === 0) {
            return ['پاسخ دریافت نشد', 'سنجش سبک ارتباط در مهلت مقرر موفق نبود.'];
        }
        return [
            $status < 500 ? 'در دسترس' : 'خطای پاسخ',
            "HTTP $status از وب‌سرور Core · عملکرد API در این سنجش بررسی نشده است.",
        ];
    }

    private function check(callable $check): array
    {
        try {
            return $check();
        } catch (\Throwable $error) {
            error_log('Health check failed: ' . get_class($error));
            return ['نامشخص', 'اندازه‌گیری انجام نشد.'];
        }
    }
}
