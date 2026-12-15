<?php

namespace VnServer\Core;

final class OrderQuote
{
    public function __construct(private PricingEngine $pricing) {}

    public function calculate(array $product, array $input, ?int $userId = null): array
    {
        $cycle = $input['billing_cycle'] ?? 'monthly';
        $coupon = $input['coupon'] ?? $input['coupon_code'] ?? '';
        if (!is_string($cycle) || !isset(PricingEngine::BILLING_CYCLES[$cycle]) || !is_string($coupon)) {
            throw new \DomainException('دورهٔ پرداخت یا کد تخفیف معتبر نیست.');
        }
        if (!empty($product['is_onetime'])) {
            $cycle = 'monthly';
        }

        $custom = in_array($input['is_custom'] ?? false, [true, 1, '1'], true);
        $specs = ['is_custom' => $custom];
        if ($custom) {
            $specs += $this->customSpecs($product, $input);
        }
        $price = $this->pricing->calculatePrice($product, $specs, $cycle, trim($coupon) ?: null, $userId);
        if ($custom && array_intersect_key($specs, $price['specs']) !== $price['specs']) {
            throw new \DomainException('منابع درخواستی از حدود محصول خارج است.');
        }
        if (!PricingEngine::payable($price['total_irr'], $price['is_free'])) {
            throw new \DomainException('قیمت این دوره یا مبلغ پس از تخفیف قابل پرداخت نیست. دوره یا کد تخفیف را تغییر دهید.');
        }
        return $price;
    }

    private function customSpecs(array $product, array $input): array
    {
        $disk = $input['disk_type'] ?? '';
        if (empty($product['custom_template_id']) || !in_array($disk, ['ssd', 'nvme'], true)) {
            throw new \DomainException('سفارش سفارشی برای این محصول در دسترس نیست یا نوع دیسک معتبر نیست.');
        }

        $rates = $this->pricing->getActiveRates();
        $specs = ['pricing_template_id' => (int)$product['custom_template_id']];
        foreach (['cpu' => 'cpu_core', 'ram_gb' => 'ram_gb', 'disk_gb' => "disk_{$disk}_gb", 'ips' => 'extra_ip'] as $field => $rateKey) {
            $number = filter_var($input[$field] ?? '', FILTER_VALIDATE_INT);
            if ($number === false || $number < 1) {
                throw new \DomainException('مقادیر منابع باید عدد صحیح مثبت باشند.');
            }
            $value = $field === 'ips' ? $number - 1 : $number;
            $rate = $rates[$rateKey] ?? [];
            $min = (int)($rate['min_value'] ?? 0);
            if (($field !== 'ips' || $value > 0) && ($value < $min || $value > (int)($rate['max_value'] ?? PHP_INT_MAX)
                || ($value - $min) % max(1, (int)($rate['step_value'] ?? 1)) !== 0)) {
                throw new \DomainException('مقدار یا گام منابع با محدودیت فروش تطبیق ندارد.');
            }
            $specs[$field] = $number;
        }
        return $specs + ['disk_type' => $disk];
    }

    public static function remember(array $selection, array $price): string
    {
        $now = time();
        $quotes = array_filter($_SESSION['price_quotes'] ?? [], static fn(array $quote) => $quote['expires'] >= $now);
        $key = bin2hex(random_bytes(16));
        $quotes[$key] = ['expires' => $now + 1800, 'selection' => $selection, 'amount' => $price['total_irr']];
        $_SESSION['price_quotes'] = array_slice($quotes, -40, null, true);
        return $key;
    }

    public static function recall(mixed $key): ?array
    {
        $quote = is_string($key) ? ($_SESSION['price_quotes'][$key] ?? null) : null;
        return $quote && $quote['expires'] >= time() ? $quote : null;
    }
}
