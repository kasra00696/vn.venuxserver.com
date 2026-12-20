<?php

namespace VnServer\Core;

use DomainException;

final class CustomBuild
{
    public const RESOURCES = [
        'cpu' => ['پردازنده (هسته)', 'cpu_core', 'cpu', 1, 32],
        'ram_gb' => ['حافظه (گیگابایت)', 'ram_gb', 'ram_gb', 1, 64],
        'disk_gb' => ['فضای ذخیره‌سازی (گیگابایت)', null, 'disk_gb', 10, 1000],
    ];

    public const RATIOS = [
        'ram_cpu' => ['گیگابایت رم به ازای هر هسته', 'ram_gb', 'cpu'],
        'disk_cpu' => ['گیگابایت دیسک به ازای هر هسته', 'disk_gb', 'cpu'],
        'disk_ram' => ['گیگابایت دیسک به ازای هر گیگابایت رم', 'disk_gb', 'ram_gb'],
    ];

    public static function settings(array $product): array
    {
        return json_decode($product['custom_settings'] ?? '', true) ?: [];
    }

    public static function fromForm(array $input, string $module): array
    {
        $settings = [];
        foreach (['bounds' => self::RESOURCES, 'ratios' => self::RATIOS] as $section => $definitions) {
            foreach ($definitions as $key => [$label]) {
                foreach ($section === 'bounds' ? ['min', 'max', 'step', 'interval', 'default'] : ['min', 'max'] as $edge) {
                    $value = self::optionalInt($input[$section][$key][$edge] ?? '', 1, 65535, $label);
                    if ($value !== null) {
                        $settings[$section][$key][$edge] = $value;
                    }
                }
                $range = $settings[$section][$key] ?? [];
                if (isset($range['min'], $range['max']) && $range['min'] > $range['max']) {
                    throw new DomainException('حداقل نباید از حداکثر بیشتر باشد: ' . $label);
                }
            }
        }
        $driver = ModuleRegistry::classes()[$module] ?? BaseServiceModule::class;
        $fields = $driver::customBuildFields();
        foreach ($fields as $key => [$label, $type, $min, $max]) {
            $raw = $input['module_overrides'][$module][$key] ?? '';
            if ($type === 'text' || $type === 'textarea') {
                $invalid = $type === 'textarea' ? '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/' : '/[\x00-\x1f\x7f]/';
                if (!is_string($raw) || strlen(trim($raw)) > $max || preg_match($invalid, $raw)) {
                    throw new DomainException('متن واردشده معتبر نیست: ' . $label);
                }
                $value = trim($raw) !== '' ? trim($raw) : null;
            } elseif ($type === 'select') {
                $options = $fields[$key][4];
                if (!is_string($raw) || ($raw !== '' && !array_key_exists($raw, $options))) {
                    throw new DomainException('گزینهٔ نامعتبر برای ' . $label);
                }
                $value = $raw === '' ? null : $raw;
            } else {
                $value = self::optionalInt($raw, $min, $max, $label);
            }
            if ($value !== null) {
                $settings['module_overrides'][$key] = $value;
            }
        }
        return $settings;
    }

    private static function optionalInt(mixed $raw, int $min, int $max, string $label): ?int
    {
        if ($raw === '') {
            return null;
        }
        $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($value === false) {
            throw new DomainException('عدد واردشده معتبر نیست: ' . $label);
        }
        return $value;
    }

    public static function moduleConfig(array $product, string $diskType): string
    {
        $config = json_decode($product['module_config'] ?? '', true) ?: [];
        $driver = ModuleRegistry::classes()[$product['module']] ?? BaseServiceModule::class;
        return json_encode($driver::customBuildConfig($config, self::overrides($product), $diskType), JSON_THROW_ON_ERROR);
    }

    private static function overrides(array $product): array
    {
        return $product['module'] === ($product['group_module'] ?? null) ? (self::settings($product)['module_overrides'] ?? []) : [];
    }

    public static function diskType(array $product): string
    {
        return $product['disk_type'] ?? 'nvme';
    }

    public static function limits(array $product, array $rates, string $diskType): array
    {
        $bounds = self::settings($product)['bounds'] ?? [];
        $fields = [];
        foreach (self::RESOURCES as $key => [$label, $rateKey, $suffix, $min, $max]) {
            $rate = $rates[$rateKey ?? "disk_{$diskType}_gb"] ?? [];
            $range = $bounds[$key] ?? [];
            $origin = (int)($rate['min_value'] ?? 0);
            $baseStep = max(1, (int)($rate['step_value'] ?? 1));
            $step = $range['interval'] ?? ($baseStep * ($range['step'] ?? 1));
            if ($step % $baseStep !== 0) {
                return [];
            }
            $lower = max(1, $origin, (int)($product['min_' . $suffix] ?? $min), $range['min'] ?? 1);
            $productMax = (int)($product['max_' . $suffix] ?? $max);
            $upper = min($productMax, (int)($rate['max_value'] ?? $productMax), $range['max'] ?? PHP_INT_MAX);
            // Older groups use a multiplier anchored to the global minimum.
            $alignment = isset($range['interval']) ? $baseStep : $step;
            $min = $origin + self::ceilDiv($lower - $origin, $alignment) * $alignment;
            $max = $min <= $upper ? $min + intdiv($upper - $min, $step) * $step : $upper;
            if ($min > $max) {
                return [];
            }
            $value = self::nearest((int)($range['default'] ?? $product['default_' . $suffix] ?? $min), $min, $max, $step);
            $fields[$key] = compact('label', 'min', 'max', 'step', 'value');
        }
        return $fields;
    }

    public static function network(array $product): ?array
    {
        $driver = ModuleRegistry::classes()[$product['module']] ?? BaseServiceModule::class;
        return $driver::customNetwork(json_decode(self::moduleConfig($product, self::diskType($product)), true));
    }

    public static function ipOptions(array $product, array $rates): array
    {
        $ips = [1];
        $driver = ModuleRegistry::classes()[$product['module']] ?? BaseServiceModule::class;
        $max = $driver::customIpLimit($product);
        $rate = $rates['extra_ip'] ?? [];
        $step = max(1, (int)($rate['step_value'] ?? 1));
        $origin = max(0, (int)($rate['min_value'] ?? 0));
        for ($extra = $origin; $extra <= min($max - 1, 7, (int)($rate['max_value'] ?? 7)); $extra += $step) {
            if ($extra > 0) {
                $ips[] = $extra + 1;
            }
        }
        return $ips;
    }

    public static function validate(array $product, array $rates, array $input): array
    {
        $disk = self::diskType($product);
        if (empty($product['custom_template_id']) || ($input['disk_type'] ?? $disk) !== $disk) {
            throw new DomainException('سفارش سفارشی یا نوع دیسک برای این پلن در دسترس نیست.');
        }
        $limits = self::limits($product, $rates, $disk);
        $specs = [];
        foreach (self::RESOURCES as $key => [$label]) {
            $value = filter_var($input[$key] ?? '', FILTER_VALIDATE_INT);
            $range = $limits[$key] ?? null;
            if ($value === false || !$range || $value < $range['min'] || $value > $range['max'] || ($value - $range['min']) % $range['step'] !== 0) {
                throw new DomainException('مقدار یا گام با محدودهٔ فروش سازگار نیست: ' . $label);
            }
            $specs[$key] = $value;
        }
        $ips = filter_var($input['ips'] ?? '', FILTER_VALIDATE_INT);
        if (!in_array($ips, self::ipOptions($product, $rates), true)) {
            throw new DomainException('تعداد آی‌پی با محدودهٔ فروش سازگار نیست.');
        }
        $network = self::network($product);
        if ($network) {
            $specs['network_type'] = $network['type'];
            if ($network['type'] === 'port') {
                $ports = filter_var($input['ports'] ?? $network['default'], FILTER_VALIDATE_INT);
                if ($ports === false || $ports < $network['min'] || $ports > $network['max']) {
                    throw new DomainException('تعداد پورت با محدودهٔ فروش سازگار نیست.');
                }
                $specs['ports'] = $ports;
            } elseif (array_key_exists('ports', $input)) {
                throw new DomainException('این سفارش با آی‌پی اختصاصی تحویل داده می‌شود.');
            }
        }
        $ratios = self::settings($product)['ratios'] ?? [];
        foreach (self::RATIOS as $key => [$label, $numerator, $denominator]) {
            $ratio = $ratios[$key] ?? [];
            $low = ($ratio['min'] ?? 0) * $specs[$denominator];
            $high = isset($ratio['max']) ? $ratio['max'] * $specs[$denominator] : PHP_INT_MAX;
            if ($specs[$numerator] < $low || $specs[$numerator] > $high) {
                throw new DomainException('ترکیب منابع با این قاعده سازگار نیست: ' . $label);
            }
        }
        return $specs + ['ips' => $ips, 'disk_type' => $disk, 'pricing_template_id' => (int)$product['custom_template_id']];
    }

    /**
     * Find compatible resources while preserving the customer's last edited field.
     * CPU and RAM determine a contiguous disk range, so the disk values need no search.
     */
    public static function suggest(array $fields, array $ratios, array $wanted, string $fixed = ''): ?array
    {
        if (!$fields) {
            return null;
        }
        $desired = [];
        foreach ($fields as $key => $field) {
            $desired[$key] = self::nearest((int)($wanted[$key] ?? $field['value']), $field['min'], $field['max'], $field['step']);
        }
        if (!$ratios) {
            return $desired;
        }

        if (isset($fields[$fixed])) {
            $fields[$fixed]['min'] = $fields[$fixed]['max'] = $desired[$fixed];
        }
        $cpu = $fields['cpu'];
        $ram = $fields['ram_gb'];
        $disk = $fields['disk_gb'];

        $best = null;
        $bestScore = PHP_INT_MAX;
        for ($c = $cpu['min']; $c <= $cpu['max']; $c += $cpu['step']) {
            $ramLow = max($ram['min'], $c * ($ratios['ram_cpu']['min'] ?? 0));
            $ramHigh = min($ram['max'], self::ceiling($ratios['ram_cpu'] ?? [], $c));
            $firstRam = $ram['min'] + self::ceilDiv($ramLow - $ram['min'], $ram['step']) * $ram['step'];
            for ($r = $firstRam; $r <= $ramHigh; $r += $ram['step']) {
                $low = max($disk['min'], $c * ($ratios['disk_cpu']['min'] ?? 0), $r * ($ratios['disk_ram']['min'] ?? 0));
                $high = min($disk['max'], self::ceiling($ratios['disk_cpu'] ?? [], $c), self::ceiling($ratios['disk_ram'] ?? [], $r));
                $firstDisk = $disk['min'] + self::ceilDiv($low - $disk['min'], $disk['step']) * $disk['step'];
                if ($firstDisk > $high) {
                    continue;
                }
                $lastDisk = $firstDisk + intdiv($high - $firstDisk, $disk['step']) * $disk['step'];
                $d = self::nearest($desired['disk_gb'], $firstDisk, $lastDisk, $disk['step']);
                $score = intdiv(abs($c - $desired['cpu']), $cpu['step'])
                    + intdiv(abs($r - $desired['ram_gb']), $ram['step'])
                    + intdiv(abs($d - $desired['disk_gb']), $disk['step']);
                if ($score < $bestScore) {
                    $best = ['cpu' => $c, 'ram_gb' => $r, 'disk_gb' => $d];
                    $bestScore = $score;
                }
                if ($score === 0) {
                    return $best;
                }
            }
        }
        return $best;
    }

    private static function ceiling(array $ratio, int $amount): int
    {
        return isset($ratio['max']) ? $ratio['max'] * $amount : PHP_INT_MAX;
    }

    private static function ceilDiv(int $value, int $step): int
    {
        return intdiv($value + $step - 1, $step);
    }

    private static function nearest(int $value, int $min, int $max, int $step): int
    {
        return $min + (int)round((min($max, max($min, $value)) - $min) / $step) * $step;
    }
}
