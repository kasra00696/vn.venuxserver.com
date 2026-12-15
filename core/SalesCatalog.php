<?php

namespace VnServer\Core;

final class SalesCatalog
{
    private const PRODUCT_QUERY = 'SELECT p.*, g.slug AS group_slug, g.name AS group_name, t.id AS custom_template_id
        FROM vn_products p
        LEFT JOIN vn_product_groups g ON g.id = p.group_id
        LEFT JOIN vn_pricing_templates t ON t.id = g.custom_pricing_template_id
            AND t.is_active = 1 AND g.allow_custom_specs = 1 AND p.is_onetime = 0 AND p.is_free = 0
        WHERE p.is_active = 1 AND (p.group_id IS NULL OR g.is_active = 1)';

    private array $available = [];

    public function __construct(private Database $db) {}

    public function products(): array
    {
        return array_values(array_filter(
            $this->db->fetchAll(self::PRODUCT_QUERY . ' ORDER BY p.sort_order, p.id'),
            $this->isReady(...)
        ));
    }

    public function find(mixed $id, mixed $slug = null): ?array
    {
        if (is_string($slug) && $slug !== '') {
            return $this->db->fetchOne(self::PRODUCT_QUERY . ' AND p.slug = ?', [$slug]);
        }
        if ((!is_string($id) && !is_int($id)) || !ctype_digit((string)$id)) {
            return null;
        }
        return $this->db->fetchOne(self::PRODUCT_QUERY . ' AND p.id = ?', [(int)$id]);
    }

    public function isReady(array $product): bool
    {
        $registry = new ModuleRegistry($this->db);
        $target = $registry->target($product);
        $checkout = ModuleCheckout::for($product['module'], $this->db);
        if (!$target || !$registry->driver($target) || !$checkout->ready() || !($this->available[$target['id']] ??= Capacity::remaining($this->db, $target))) {
            return false;
        }
        try {
            $price = ['total_irr' => 0, 'is_free' => false];
            $checkout->quote($product, $price);
            return true;
        } catch (\DomainException) {
            return false;
        }
    }

    public static function checkoutUrl(array $product): string
    {
        return '/order/checkout?' . http_build_query(['product' => $product['slug']]);
    }
}
