<?php

namespace VnServer\Core;

final class LandingOffers
{
    public const SETTING_KEY = 'landing_product_groups';

    public function __construct(private Database $db) {}

    public static function decode(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : null;
        return is_array($decoded) ? array_filter($decoded, static fn($id): bool => is_int($id) && $id > 0) : [];
    }

    public function assignments(): array
    {
        return self::decode($this->db->fetchColumn(
            'SELECT setting_value FROM vn_settings WHERE setting_key = ?', [self::SETTING_KEY]
        ));
    }

    public function validateAssignments(mixed $submitted): array
    {
        if (!is_array($submitted)) {
            throw new \DomainException('انتخاب گروه صفحهٔ فرود معتبر نیست.');
        }
        $groupIds = array_fill_keys(array_column($this->db->fetchAll('SELECT id FROM vn_product_groups'), 'id'), true);
        $paths = array_fill_keys(PublicSite::paths(), true);
        $assignments = [];
        foreach ($submitted as $path => $id) {
            if (!isset($paths[$path]) || !is_string($id) || ($id !== '' && !isset($groupIds[$id]))) {
                throw new \DomainException('آدرس یا گروه انتخابی صفحهٔ فرود معتبر نیست.');
            }
            if ($id !== '') {
                $assignments[$path] = (int)$id;
            }
        }
        return $assignments;
    }

    public function forGroup(int $groupId): array
    {
        $group = $this->db->fetchOne('SELECT id, name, allow_custom_specs FROM vn_product_groups WHERE id = ? AND is_active = 1', [$groupId]);
        if (!$group) {
            return ['group' => null, 'plans' => [], 'custom_url' => null];
        }
        $catalog = new SalesCatalog($this->db);
        $pricing = new PricingEngine();
        $plans = [];
        foreach ($catalog->groupProducts($groupId) as $product) {
            $monthly = $pricing->calculatePrice($product);
            $card = $this->card($product, $monthly['specs']);
            if ($catalog->isReady($product) && PricingEngine::payable($monthly['total_irr'], $monthly['is_free'])) {
                $checkout = ModuleCheckout::for($product['module'], $this->db);
                try {
                    $checkout->quote($product, $monthly);
                    if (PricingEngine::payable($monthly['total_irr'], $monthly['is_free'])) {
                        $card['url'] = SalesCatalog::checkoutUrl($product);
                        $card['monthly_toman'] = $monthly['total_toman'];
                        if (!$card['onetime'] && !$monthly['is_free']) {
                            $quarterly = $pricing->calculatePrice($product, [], 'quarterly');
                            $checkout->quote($product, $quarterly);
                            if (PricingEngine::payable($quarterly['total_irr'], $quarterly['is_free'])) {
                                $card['quarterly_toman'] = $quarterly['total_toman'];
                                $baseline = $monthly['total_toman'] * 3;
                                $card['quarterly_discount_percent'] = max(0, intdiv(($baseline - $quarterly['total_toman']) * 100, $baseline));
                            }
                        }
                    }
                } catch (\DomainException) {
                    // A product can still appear in the group when checkout is unavailable.
                }
            }
            $plans[] = $card;
        }
        $customUrl = !empty($group['allow_custom_specs'])
            ? $catalog->availableCustomUrl($groupId, $pricing->getActiveRates()) : null;
        return ['group' => $group, 'plans' => $plans, 'custom_url' => $customUrl];
    }

    private function card(array $product, array $resources): array
    {
        $specs = [
            'قدرت پردازنده' => $resources['cpu'] . ' هسته',
            'حافظهٔ رم' => $resources['ram_gb'] . ' گیگابایت',
            'فضای دیسک' => $resources['disk_gb'] . ' گیگابایت',
        ];
        foreach ([
            'مدل پردازنده' => $product['cpu_model'] ?? '',
            'نوع رم' => $product['ram_type'] ?? '',
            'نوع دیسک' => ['ssd' => 'SSD', 'nvme' => 'NVMe'][$product['disk_type'] ?? ''] ?? '',
        ] as $label => $value) {
            if ($value !== '') {
                $specs[$label] = $value;
            }
        }
        $features = array_filter((array)json_decode($product['features'] ?? '', true), 'is_string');
        return [
            'name' => $product['name'], 'specs' => $specs, 'features' => $features,
            'url' => null, 'onetime' => !empty($product['is_onetime']),
        ];
    }
}
