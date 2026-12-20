<?php

namespace VnServer\Core;

final class SalesCatalog
{
    private const PRODUCT_QUERY = 'SELECT p.*, g.slug AS group_slug, g.name AS group_name, g.module AS group_module,
            g.server_id AS custom_group_server_id, g.custom_preset_id, g.custom_settings,
            t.id AS custom_template_id, ' . ModuleRegistry::HARDWARE_COLUMNS . '
        FROM vn_products p ' . ModuleRegistry::PRODUCT_SERVER_JOIN . '
        LEFT JOIN vn_product_groups g ON g.id = p.group_id
        LEFT JOIN vn_pricing_templates t ON t.id = g.custom_pricing_template_id
            AND t.is_active = 1 AND g.allow_custom_specs = 1 AND p.is_onetime = 0 AND p.is_free = 0
            AND (g.module = \'none\' OR p.module = g.module)
            AND (g.custom_preset_id IS NULL OR (g.custom_preset_id = p.id AND p.module = g.module))
        WHERE p.is_active = 1 AND (p.group_id IS NULL OR g.is_active = 1)';

    private array $available = [];

    public function __construct(private Database $db) {}

    // Internal product identity for orders and services sold directly from a group.
    public static function syncGroupProducts(\PDO $pdo, ?int $groupId = null): void
    {
        $query = $pdo->prepare("INSERT INTO vn_products (group_id, name, slug, module, custom_only)
            SELECT id, name, CONCAT(':custom-group:', id), module, 1
            FROM vn_product_groups WHERE allow_custom_specs = 1 AND custom_preset_id IS NULL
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
        $standalone = !empty($product['custom_only']);
        $module = ModuleRegistry::classes()[$product['module']] ?? null;
        if ($standalone && (!$custom || !$module || !$module::supportsStandaloneCustomBuild())) {
            return false;
        }
        $registry = new ModuleRegistry($this->db);
        $target = $registry->target($product);
        $checkout = ModuleCheckout::for($product['module'], $this->db);
        if (!$target || !$registry->driver($target) || !($this->available[$target['id']] ??= Capacity::remaining($this->db, $target))) {
            return false;
        }
        if (!$checkout->ready()) {
            return false;
        }
        if ($standalone) {
            // Delivery settings are read from the target module at checkout.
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

    public function customProduct(array $product, mixed $server = null): ?array
    {
        if (empty($product['custom_template_id']) || ($server !== null && !is_string($server) && !is_int($server))) {
            return null;
        }
        $presetServer = (int)($product['server_id'] ?? 0);
        $groupServer = (int)($product['custom_group_server_id'] ?? 0);
        if ($presetServer && $groupServer && $presetServer !== $groupServer) {
            return null;
        }
        $pinnedServer = $groupServer ?: $presetServer;
        if ($server !== null && (!ctype_digit((string)$server) || (int)$server < 1 || ($pinnedServer && (int)$server !== $pinnedServer))) {
            return null;
        }
        $product['server_id'] = $pinnedServer ?: (int)$server;
        $target = (new ModuleRegistry($this->db))->target($product);
        if (!$target) {
            return null;
        }
        $product['server_id'] = (int)$target['id'];
        $product = ModuleRegistry::hardware($target) + $product;
        return $this->isReady($product, true) ? $product : null;
    }

    public function customProducts(mixed $group = ''): array
    {
        $products = [];
        $serversByModule = [];
        $byId = is_int($group);
        $query = self::PRODUCT_QUERY . ' AND t.id IS NOT NULL' . ($byId ? ' AND g.id = ?' : '') . ' ORDER BY p.custom_only, p.sort_order, p.id';
        foreach ($this->db->fetchAll($query, $byId ? [$group] : []) as $product) {
            if (!$byId && $group !== '' && !in_array($group, [$product['group_slug'], (string)$product['group_id']], true)) {
                continue;
            }
            $server = $product['custom_group_server_id'] ?: $product['server_id'];
            $module = $product['module'];
            $servers = $server ? [$server] : ($serversByModule[$module] ??= array_column(
                $this->db->fetchAll("SELECT id FROM vn_module_servers WHERE module = ? AND status = 'active' ORDER BY id DESC", [$module]),
                'id'
            ));
            foreach ($servers as $server) {
                $ready = $this->customProduct($product, $server);
                if ($ready !== null) {
                    $products[] = $ready;
                }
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
