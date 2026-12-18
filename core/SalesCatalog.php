<?php

namespace VnServer\Core;

final class SalesCatalog
{
    private const PRODUCT_QUERY = 'SELECT p.*, g.slug AS group_slug, g.name AS group_name, g.module AS group_module,
            g.server_id AS custom_group_server_id, g.custom_preset_id, g.custom_settings, t.id AS custom_template_id
        FROM vn_products p
        LEFT JOIN vn_product_groups g ON g.id = p.group_id
        LEFT JOIN vn_pricing_templates t ON t.id = g.custom_pricing_template_id
            AND t.is_active = 1 AND g.allow_custom_specs = 1 AND p.is_onetime = 0 AND p.is_free = 0
            AND (g.module = \'none\' OR p.module = g.module)
            AND (g.custom_preset_id IS NULL OR (g.custom_preset_id = p.id AND p.module = g.module))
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

    public function customProduct(array $product, mixed $server = null): ?array
    {
        if (empty($product['custom_template_id']) || ($server !== null && !is_string($server) && !is_int($server))) {
            return null;
        }
        $target = (new ModuleRegistry($this->db))->target($product);
        if (!$target || ($server !== null && (string)$target['id'] !== (string)$server)
            || (!empty($product['custom_group_server_id']) && (int)$product['custom_group_server_id'] !== (int)$target['id'])) {
            return null;
        }
        $product['server_id'] = (int)$target['id'];
        return $this->isReady($product) ? $product : null;
    }

    public function customProducts(mixed $group = ''): array
    {
        $products = [];
        $byId = is_int($group);
        $query = self::PRODUCT_QUERY . ' AND t.id IS NOT NULL' . ($byId ? ' AND g.id = ?' : '') . ' ORDER BY p.sort_order, p.id';
        foreach ($this->db->fetchAll($query, $byId ? [$group] : []) as $product) {
            if (!$byId && $group !== '' && !in_array($group, [$product['group_slug'], (string)$product['group_id']], true)) {
                continue;
            }
            $ready = $this->customProduct($product);
            if ($ready !== null) {
                $products[$ready['group_id'] . ':' . $ready['server_id']] ??= $ready;
            }
        }
        return array_values($products);
    }

    public static function customUrl(string $slug, ?int $server = null): string
    {
        return '/client/store/custom/' . rawurlencode($slug) . ($server === null ? '' : '/' . $server);
    }

    public static function checkoutUrl(array $product): string
    {
        return '/order/checkout?' . http_build_query(['product' => $product['slug']]);
    }
}
