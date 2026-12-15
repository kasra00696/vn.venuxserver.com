<?php

namespace VnServer\Core;

use DomainException;

final class AdminServiceSettings
{
    public const MAX_RENEWAL_TOMAN = 1000000000;
    public const MANAGED_RESOURCE_KEYS = ['cpu', 'ram_gb', 'disk_gb'];

    public const RESOURCE_FIELDS = [
        'cpu' => ['هستهٔ پردازنده', 1, 1024],
        'ram_gb' => ['رم (گیگابایت)', 1, 65535],
        'disk_gb' => ['فضای دیسک (گیگابایت)', 1, 1048576],
        'ips' => ['تعداد IP', 0, 256],
    ];

    private const SECTIONS = [
        'profile' => ['server_name'],
        'connection' => ['hostname', 'ip_address', 'module_data'],
        'resources' => ['specs', 'module', 'module_server_id', 'server_identifier'],
        'display_resources' => ['display_specs', 'module'],
        'billing' => ['next_due_date', 'billing_cycle', 'is_recurring', 'renewal_override_irr'],
        'note' => ['staff_note'],
        'automation' => ['skip_auto_suspend', 'skip_auto_terminate'],
    ];

    public function __construct(private Database $db) {}

    public static function version(array $service, string $section): string
    {
        $fields = array_intersect_key($service, array_flip(self::SECTIONS[$section]));
        ksort($fields);
        return hash_hmac('sha256', serialize([(int)$service['id'], $section, $fields]), Csrf::token());
    }

    public function save(int $id, int $staffId, array $input): string
    {
        $section = $input['section'] ?? '';
        if ($staffId < 1 || !is_string($section) || !isset(self::SECTIONS[$section])) {
            throw new DomainException('بخش تنظیمات معتبر نیست.');
        }

        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$id]);
            if (!$service) {
                throw new DomainException('سرویس یافت نشد.');
            }
            ServiceOperation::guard($service);
            if ($section !== 'note' && !in_array($service['status'], ['active', 'suspended'], true)) {
                throw new DomainException('تنظیمات فقط برای سرویس فعال یا معلق قابل ویرایش است.');
            }
            if (!is_string($input['version'] ?? null) || !hash_equals(self::version($service, $section), $input['version'])) {
                throw new DomainException('تنظیمات تغییر کرده است. مقادیر تازه را بررسی و دوباره ذخیره کنید.');
            }
            if ($section === 'connection' && $service['module'] !== 'manual') {
                throw new DomainException('شبکهٔ این سرویس در کنترل‌پنل مقصد مدیریت می‌شود.');
            }

            $patch = match ($section) {
                'profile' => ['server_name' => self::field($input, 'server_name', 150, true)],
                'connection' => $this->connection($service, $input),
                'resources' => $this->resources($service, $input, $staffId),
                'display_resources' => $this->displayResources($service, $input),
                'billing' => $this->billing($service, $input),
                'note' => ['staff_note' => self::note($input)],
                'automation' => self::automation($service, $input),
            };
            $patch = array_filter($patch, static fn($value, $key) => $value !== $service[$key], ARRAY_FILTER_USE_BOTH);
            if ($patch) {
                $this->db->update('vn_services', $patch, 'id = ?', [$id]);
                $this->db->insert('vn_service_logs', [
                    'service_id' => $id,
                    'module' => $service['module'],
                    'action' => 'edit_' . $section,
                    'status' => 'success',
                    'message' => 'Staff ' . $staffId . ': ' . implode(', ', array_keys($patch)),
                ]);
            }
            $this->db->commit();
            if ($section === 'resources' && $service['module'] !== 'manual') {
                return 'منابع در پنل مقصد تأیید و در سایت ثبت شد.';
            }
            if ($section === 'display_resources' && $patch) {
                return 'مشخصات نمایشی پنل مشتری ذخیره شد.';
            }
            return $patch ? 'تنظیمات سرویس ذخیره شد.' : 'مقادیر از قبل ثبت شده‌اند.';
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function connection(array $service, array $input): array
    {
        $hostname = strtolower(self::field($input, 'hostname', 150));
        $ip = self::field($input, 'ip_address', 45);
        $username = self::field($input, 'access_user', 100);
        $password = $input['access_password'] ?? '';
        if ($hostname !== '' && !filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new DomainException('نام میزبان معتبر نیست.');
        }
        if ($ip !== '' && !filter_var($ip, FILTER_VALIDATE_IP)) {
            throw new DomainException('آدرس IPv4 یا IPv6 معتبر وارد کنید.');
        }
        if (!is_string($password) || strlen($password) > 255 || !mb_check_encoding($password, 'UTF-8') || str_contains($password, "\0")) {
            throw new DomainException('رمز اتصال معتبر نیست.');
        }

        $patch = ['hostname' => $hostname ?: null, 'ip_address' => $ip ?: null];
        $stored = self::decode($service['module_data']);
        if ($password !== '') {
            $access = ServiceCredentials::reveal($stored);
            if (!ServiceCredentials::available() || (isset($stored['credentials']) && $access === $stored)) {
                throw new DomainException('ذخیرهٔ امن رمز سرویس فعلاً در دسترس نیست.');
            }
            $access['root_password'] = $password;
            $stored = ServiceCredentials::seal($access);
        }
        if ($password !== '' || $username !== ($stored['root_user'] ?? '')) {
            $stored['root_user'] = $username;
            $patch['module_data'] = json_encode($stored, JSON_THROW_ON_ERROR);
        }
        return $patch;
    }

    public function preview(array $service, array $input): array
    {
        [$updated] = $this->resourceSelection($service, $input);
        $proposed = array_replace($service, ['specs' => json_encode($updated, JSON_THROW_ON_ERROR)]);
        $prices = new PricingEngine();
        $before = $after = null;
        if ($service['is_recurring']) {
            $before = $prices->renewalQuote($service)['total_irr'];
            $next = $prices->renewalQuote($proposed);
            $after = $next['total_irr'];
            if (!PricingEngine::payable($after, $next['is_free'])) {
                throw new DomainException('قیمت تمدید قابل پرداخت نیست. ابتدا نرخ تمدید را بررسی کنید.');
            }
        }
        $basis = !$service['is_recurring'] ? 'خرید یک‌باره' : ($service['renewal_override_irr'] !== null
            ? 'مبلغ ثابت سرویس' : (!empty($updated['is_custom']) ? 'نرخ منابع سفارشی با حدود پلن' : 'قیمت پایهٔ پلن'));
        $signature = hash_hmac('sha256', serialize([self::version($service, 'resources'), $updated, $before, $after,
            $service['billing_cycle'], $service['next_due_date'], $basis]), Csrf::token());
        return compact('before', 'after', 'basis', 'signature', 'updated');
    }

    private function resourceSelection(array $service, array $input): array
    {
        $specs = self::decode($service['specs']);
        $manual = $service['module'] === 'manual';
        $fields = $manual ? self::RESOURCE_FIELDS : array_intersect_key(self::RESOURCE_FIELDS, array_flip(self::MANAGED_RESOURCE_KEYS));
        $requested = [];
        foreach ($fields as $key => [$label, $min, $max]) {
            $raw = $input[$key] ?? '';
            if (!$manual && $raw === '') {
                continue;
            }
            $value = self::resourceValue($raw, $label, $min, $max);
            if (!$manual || !isset($specs[$key]) || (int)$specs[$key] !== $value) {
                $requested[$key] = $value;
            }
        }
        if ($manual) {
            $disk = $input['disk_type'] ?? '';
            if (!in_array($disk, ['ssd', 'nvme'], true)) {
                throw new DomainException('نوع دیسک را انتخاب کنید.');
            }
            $requested['disk_type'] = $disk;
        } elseif (!$requested || ($input['confirm_resize'] ?? '') !== '1') {
            throw new DomainException('حداقل یک مقدار جدید وارد کنید و تغییر منابع را تأیید کنید.');
        }
        $updated = array_replace($specs, $requested);
        return [$updated, $requested];
    }

    private function resources(array $service, array $input, int $staffId): array
    {
        $preview = $this->preview($service, $input);
        if (!is_string($input['quote_signature'] ?? null) || !hash_equals($preview['signature'], $input['quote_signature'])) {
            throw new DomainException('مبلغ یا مشخصات تغییر کرده است. پیش‌نمایش را دوباره بررسی کنید.');
        }
        [$updated, $requested] = $this->resourceSelection($service, $input);
        $specs = self::decode($service['specs']);
        $manual = $service['module'] === 'manual';
        if ($updated !== $specs && $service['is_recurring']) {
            $this->checkRenewal($service, $service['next_due_date']);
        }
        $patch = $updated === $specs ? [] : ['specs' => json_encode($updated, JSON_THROW_ON_ERROR)];
        if (!$manual) {
            $driver = (new ModuleRegistry($this->db))->forService($service);
            if (!$driver || !$driver->canResizeResources($service)) {
                throw new DomainException('تغییر منابع به سرویس فعال و اتصال معتبر به پنل مقصد نیاز دارد.');
            }
            ServiceOperation::run($this->db, $service, 'resize', $patch, static function () use ($driver, $service, $requested) {
                $driver->resizeResources($service, $requested);
                return true;
            }, $staffId);
            return [];
        }
        return $patch;
    }

    private function displayResources(array $service, array $input): array
    {
        if ($service['module'] === 'manual' || ModuleRegistry::supportsResourceResize($service['module'])) {
            throw new DomainException('ویرایش نمایشی برای ماژول‌هایی است که تغییر منابع از طریق API ندارند.');
        }
        $display = [];
        foreach (self::MANAGED_RESOURCE_KEYS as $key) {
            if (!array_key_exists($key, $input)) {
                throw new DomainException('فرم مشخصات نمایشی ناقص است.');
            }
            if ($input[$key] !== '') {
                [$label, $min, $max] = self::RESOURCE_FIELDS[$key];
                $display[$key] = self::resourceValue($input[$key], $label, $min, $max);
            }
        }
        if ($display === self::decode($service['display_specs'])) {
            return [];
        }
        return ['display_specs' => $display ? json_encode($display, JSON_THROW_ON_ERROR) : null];
    }

    private static function resourceValue(mixed $raw, string $label, int $min, int $max): int
    {
        $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($value === false) {
            throw new DomainException($label . ' باید عددی بین ' . $min . ' و ' . $max . ' باشد.');
        }
        return $value;
    }

    private function billing(array $service, array $input): array
    {
        if (!$service['is_recurring']) {
            throw new DomainException('این سرویس تمدید دوره‌ای ندارد.');
        }
        $due = self::field($input, 'next_due_date', 10, true);
        $cycle = $input['billing_cycle'] ?? '';
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $due);
        if (!$date || $date->format('Y-m-d') !== $due || !is_string($cycle) || !isset(PricingEngine::BILLING_CYCLES[$cycle])
            || ($due !== $service['next_due_date'] && $due < date('Y-m-d'))) {
            throw new DomainException('دورهٔ تمدید و تاریخ سررسید معتبر وارد کنید. تاریخ جدید باید امروز یا پس از آن باشد.');
        }
        $override = self::field($input, 'renewal_override_toman', 10);
        $amount = $override === '' ? null : filter_var($override, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => self::MAX_RENEWAL_TOMAN],
        ]);
        if ($amount === false || ($amount !== null && $amount !== 0 && $amount < 1000)) {
            throw new DomainException('مبلغ ثابت باید صفر یا عدد صحیح بین ۱٬۰۰۰ و ۱٬۰۰۰٬۰۰۰٬۰۰۰ تومان باشد.');
        }
        $overrideIrr = $amount === null ? null : $amount * 10;
        $stored = $service['renewal_override_irr'] === null ? null : (int)$service['renewal_override_irr'];
        if ($due === $service['next_due_date'] && $cycle === $service['billing_cycle'] && $overrideIrr === $stored) {
            return [];
        }
        $this->checkRenewal($service, $due);
        return ['billing_day' => $due === $service['next_due_date'] ? $service['billing_day'] : (int)substr($due, -2),
            'next_due_date' => $due, 'billing_cycle' => $cycle, 'renewal_override_irr' => $overrideIrr];
    }

    private static function note(array $input): ?string
    {
        $note = $input['staff_note'] ?? null;
        if (!is_string($note) || !mb_check_encoding($note, 'UTF-8')
            || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $note) || mb_strlen($note) > 2000) {
            throw new DomainException('یادداشت باید متن معتبر و حداکثر ۲۰۰۰ نویسه باشد.');
        }
        $note = trim(str_replace(["\r\n", "\r"], "\n", $note));
        return $note === '' ? null : $note;
    }

    private static function automation(array $service, array $input): array
    {
        if (!$service['is_recurring'] || $service['module'] === 'manual') {
            throw new DomainException('تعلیق و حذف خودکار فقط برای سرویس مدیریت‌شدهٔ دوره‌ای قابل تنظیم است.');
        }
        $patch = [];
        foreach (['skip_auto_suspend', 'skip_auto_terminate'] as $key) {
            $value = $input[$key] ?? '0';
            if (!in_array($value, ['0', '1'], true)) {
                throw new DomainException('گزینهٔ عملیات خودکار نامعتبر است.');
            }
            if ((int)$service[$key] !== (int)$value) {
                $patch[$key] = (int)$value;
            }
        }
        if (($patch['skip_auto_terminate'] ?? null) === 0 && $service['suspend_reason'] === 'billing_overdue') {
            $patch['billing_notice_sent_at'] = null;
        }
        return $patch;
    }

    private function checkRenewal(array $service, string $newDueDate): void
    {
        $current = $service['next_due_date'];
        if ($this->db->fetchOne(
            "SELECT id FROM vn_invoices WHERE service_id = ? AND type = 'renewal'
             AND ((due_date >= ? AND status IN ('unpaid', 'paid')) OR (? <> ? AND due_date = ?))
             LIMIT 1 FOR UPDATE",
            [$service['id'], $current, $current, $newDueDate, $newDueDate]
        )) {
            throw new DomainException('برای سررسید فعلی یا جدید فاکتور تمدید ثبت شده است. ابتدا وضعیت فاکتور را بررسی کنید.');
        }
    }

    private static function decode(?string $value): array
    {
        $result = json_decode($value ?? '', true);
        if ($value !== null && $value !== '' && !is_array($result)) {
            throw new DomainException('ساختار اطلاعات ذخیره‌شده برای ویرایش معتبر نیست.');
        }
        return $result ?? [];
    }

    private static function field(array $input, string $key, int $max, bool $required = false): string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x1f\x7f]/', $value)
            || mb_strlen(trim($value)) > $max || ($required && trim($value) === '')) {
            throw new DomainException('یکی از فیلدهای متنی خالی، طولانی یا نامعتبر است.');
        }
        return trim($value);
    }
}
