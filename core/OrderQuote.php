<?php

namespace VnServer\Core;

final class OrderQuote
{
    public function __construct(private PricingEngine $pricing) {}

    public function adjustCustomResources(array $product, array $input): array
    {
        $fixed = $input['adjust_resource'] ?? null;
        if (!is_string($fixed) || !array_key_exists($fixed, CustomBuild::RESOURCES)) {
            return $input;
        }
        foreach (array_keys(CustomBuild::RESOURCES) as $key) {
            if (filter_var($input[$key] ?? '', FILTER_VALIDATE_INT) === false) {
                throw new \DomainException('مقادیر منابع باید عدد صحیح باشند.');
            }
        }
        $fields = CustomBuild::limits($product, $this->pricing->getActiveRates(), CustomBuild::diskType($product));
        $proposal = CustomBuild::suggest($fields, CustomBuild::settings($product)['ratios'] ?? [], $input, $fixed);
        if ($proposal === null || (string)$proposal[$fixed] !== (string)$input[$fixed]) {
            throw new \DomainException('برای مقدار انتخاب‌شده ترکیب سازگار وجود ندارد.');
        }
        return array_replace($input, $proposal);
    }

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
            $specs += CustomBuild::validate($product, $this->pricing->getActiveRates(), $input);
        }
        $price = $this->pricing->calculatePrice($product, $specs, $cycle, trim($coupon) ?: null, $userId);
        if ($custom && array_intersect_key($specs, $price['specs']) !== $price['specs']) {
            throw new \DomainException('منابع درخواستی از حدود محصول خارج است.');
        }
        if ($custom) {
            $price['specs'] += array_diff_key($specs, ['is_custom' => true, 'pricing_template_id' => true]);
        }
        if (!PricingEngine::payable($price['total_irr'], $price['is_free'])) {
            throw new \DomainException('قیمت این دوره یا مبلغ پس از تخفیف قابل پرداخت نیست. دوره یا کد تخفیف را تغییر دهید.');
        }
        $price['hardware'] = [
            'cpu_model' => $product['cpu_model'] ?? null,
            'ram_type' => $product['ram_type'] ?? null,
            'disk_type' => $product['disk_type'] ?? null,
        ];
        return $price;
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
