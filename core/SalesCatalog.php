<?php

namespace VnServer\Core;

final class SalesCatalog
{
    private const PRODUCT_QUERY = 'SELECT p.*, g.slug AS group_slug, g.name AS group_name, g.module AS group_module,
            g.server_id AS custom_group_server_id, g.custom_settings,
            CASE WHEN p.custom_only = 1 THEN g.custom_delivery_config END AS custom_delivery_config,
            t.id AS custom_template_id, ' . ModuleRegistry::HARDWARE_COLUMNS . '
        FROM vn_products p ' . ModuleRegistry::PRODUCT_SERVER_JOIN . '
        LEFT JOIN vn_product_groups g ON g.id = p.group_id
        LEFT JOIN vn_pricing_templates t ON t.id = g.custom_pricing_template_id
            AND t.is_active = 1 AND g.allow_custom_specs = 1 AND p.is_onetime = 0 AND p.is_free = 0
            AND p.custom_only = 1 AND p.module = g.module AND g.custom_config_ready = 1
        WHERE p.is_active = 1 AND (p.group_id IS NULL OR g.is_active = 1)';

    private array $available = [];
    private array $checkouts = [];

    public function __construct(private Database $db) {}

    // Internal product identity for orders and services sold directly from a group.
    public static function syncGroupProducts(\PDO $pdo, ?int $groupId = null): void
    {
        $query = $pdo->prepare("INSERT INTO vn_products (group_id, name, slug, module, custom_only)
            SELECT id, name, CONCAT(':custom-group:', id), module, 1
            FROM vn_product_groups WHERE allow_custom_specs = 1
                AND (? IS NULL OR id = ?)
            ON DUPLICATE KEY UPDATE name = IF(vn_products.custom_only = 1, VALUES(name), vn_products.name),
                module = IF(vn_products.custom_only = 1, VALUES(module), vn_products.module)");
        $query->execute([$groupId, $groupId]);
    }

    public function products(): array
    {
        return array_values(array_filter(
            $this->db->fetchAll(self::PRODUCT_QUERY . ' ORDER BY p.sort_order, p.id'),
            $this->isReady(...)
        ));
    }

    public function groupProducts(int $groupId): array
    {
        return $this->db->fetchAll(self::PRODUCT_QUERY
            . ' AND p.group_id = ? AND p.custom_only = 0 AND p.archived_at IS NULL ORDER BY p.sort_order, p.id', [$groupId]);
    }

    public function availableCustomUrl(int $groupId, array $rates): ?string
    {
        foreach ($this->customProducts($groupId) as $product) {
            if (CustomBuild::initialFields($product, $rates)) {
                return self::customUrl($product['group_slug']);
            }
        }
        return null;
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

    public function isReady(array $product, bool $custom = false): bool
    {
        $checkout = $this->checkoutIfAvailable($product, $custom);
        if (!$checkout) {
            return false;
        }
        if (!empty($product['custom_only'])) {
            return true;
        }
        try {
            $price = ['total_irr' => 0, 'is_free' => false];
            $checkout->quote($product, $price);
            return true;
        } catch (\DomainException) {
            return false;
        }
    }

    public function checkoutIfAvailable(array $product, bool $custom = false): ?ModuleCheckout
    {
        $standalone = !empty($product['custom_only']);
        $slug = $product['module'];
        $module = ModuleRegistry::classes()[$slug] ?? null;
        if ($standalone && (!$custom || !$module || !$module::supportsStandaloneCustomBuild())) {
            return null;
        }
        $registry = new ModuleRegistry($this->db);
        $target = $registry->target($product);
        if (!$target || ($slug !== 'manual' && !$registry->driver($target))
            || !($this->available[$target['id']] ??= Capacity::remaining($this->db, $target))) {
            return null;
        }
        $checkout = $this->checkouts[$slug] ?? ModuleCheckout::for($slug, $this->db);
        if (!$checkout->ready()) {
            return null;
        }
        return $this->checkouts[$slug] = $checkout;
    }

    public function customProduct(array $product, mixed $server = null): ?array
    {
        if (empty($product['custom_only'])) {
            // Older custom checkout links may still carry a regular product ID.
            $legacyModule = $product['module'];
            $product = empty($product['group_id']) ? null : $this->db->fetchOne(
                self::PRODUCT_QUERY . ' AND p.custom_only = 1 AND g.id = ? AND p.module = ?', [$product['group_id'], $legacyModule]
            );
        }
        if (!$product || empty($product['custom_template_id']) || empty($product['custom_delivery_config'])
            || !(int)$product['custom_group_server_id'] || ($server !== null &&
                ((!is_string($server) && !is_int($server)) || (string)$server !== (string)$product['custom_group_server_id']))) {
            return null;
        }
        $product['server_id'] = (int)$product['custom_group_server_id'];
        $target = (new ModuleRegistry($this->db))->target($product);
        if (!$target) {
            return null;
        }
        $product = ModuleRegistry::hardware($target) + CustomBuild::GROUP_RESOURCE_DEFAULTS + $product;
        $config = json_decode($product['custom_delivery_config'], true, 512, JSON_THROW_ON_ERROR);
        $product['default_ips'] = (int)($config['ips'] ?? 1);
        return $this->isReady($product, true) ? $product : null;
    }

    public function customProducts(mixed $group = ''): array
    {
        $products = [];
        $byId = is_int($group);
        $query = self::PRODUCT_QUERY . ' AND t.id IS NOT NULL' . ($byId ? ' AND g.id = ?' : '') . ' ORDER BY g.sort_order, p.id';
        foreach ($this->db->fetchAll($query, $byId ? [$group] : []) as $product) {
            if (!$byId && $group !== '' && !in_array($group, [$product['group_slug'], (string)$product['group_id']], true)) {
                continue;
            }
            $ready = $this->customProduct($product);
            if ($ready) {
                $products[] = $ready;
            }
        }
        return $products;
    }

    public function customCouponProducts(?int $id = null): array
    {
        // Keep the coupon target available to admins even when the server is out of stock.
        return $this->db->fetchAll(
            self::PRODUCT_QUERY . ' AND t.id IS NOT NULL AND p.archived_at IS NULL'
                . ($id === null ? ' ORDER BY g.sort_order, g.id, p.sort_order, p.id' : ' AND p.id = ?'),
            $id === null ? [] : [$id]
        );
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
