<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\PricingEngine;
use VnServer\Core\CustomBuild;
use VnServer\Core\SalesCatalog;

final class StoreController extends ClientController
{
    public function store(): void
    {
        $this->requireAuth();
        $currentUser = $_SESSION['venux_user'] ?? [];

        $groups = $this->db->fetchAll("
            SELECT * FROM vn_product_groups WHERE is_active = 1 ORDER BY sort_order, id
        ");

        // تعیین گروه فعال (از روی slug یا id)
        $requestedGroup = is_string($_GET['group'] ?? null) ? trim($_GET['group']) : '';
        $activeGroup = null;

        if (!empty($requestedGroup)) {
            foreach ($groups as $g) {
                if ($g['slug'] === $requestedGroup) {
                    $activeGroup = $g;
                    break;
                }
                if ((string)$g['id'] === $requestedGroup) {
                    $activeGroup = $g;
                }
            }
        }

        // اگر گروه مشخص نشده بود یا پیدا نشد، اولین گروه انتخاب می‌شود
        if (!$activeGroup && !empty($groups)) {
            $activeGroup = $groups[0];
        }

        // استخراج محصولات فعال گروه جاری
        $products = [];
        if ($activeGroup) {
            $products = $this->db->fetchAll("
                SELECT p.*,
                       pt.name as template_name,
                       pt.is_free as template_is_free,
                       pt.rate_cpu_core_irr,
                       pt.rate_ram_gb_irr,
                       pt.rate_disk_nvme_irr,
                       pt.rate_disk_ssd_irr,
                       pt.rate_extra_ip_irr,
                       pt.base_fee_irr, " . \VnServer\Core\ModuleRegistry::HARDWARE_COLUMNS . "
                FROM `vn_products` p " . \VnServer\Core\ModuleRegistry::PRODUCT_SERVER_JOIN . "
                LEFT JOIN `vn_pricing_templates` pt ON p.pricing_template_id = pt.id
                WHERE p.group_id = ? AND p.is_active = 1 AND p.custom_only = 0
                ORDER BY p.sort_order ASC, p.id ASC
            ", [$activeGroup['id']]);
        }

        $catalog = new SalesCatalog($this->db);
        $prices = new PricingEngine();
        $products = array_values(array_filter($products, $catalog->isReady(...)));
        foreach ($products as $index => $product) {
            $price = $prices->calculatePrice($product);
            if (!PricingEngine::payable($price['total_irr'], $price['is_free'])) {
                unset($products[$index]);
                continue;
            }
            $products[$index]['store_price'] = $price;
        }

        $customOrderUrl = null;
        if (!empty($activeGroup['allow_custom_specs'])) {
            foreach ($catalog->customProducts((int)$activeGroup['id']) as $preset) {
                $ratios = CustomBuild::settings($preset)['ratios'] ?? [];
                if (self::resourceFields($preset, $prices->getActiveRates(), $ratios)) {
                    $customOrderUrl = SalesCatalog::customUrl($activeGroup['slug']);
                    break;
                }
            }
        }

        $pageTitle = 'خرید سرویس جدید' . ($activeGroup ? ' | ' . $activeGroup['name'] : '') . ' | پرتال ونوکس';
        require_once dirname(__DIR__, 2) . '/views/client/store.php';
    }

    /**
     * فرم سفارشی‌سازی و ساخت سرور اختصاصی توسط مشتری
     */

    public function customStore(array $params = []): void
    {
        $legacyGroup = $_GET['group'] ?? '';
        $requestedGroup = isset($params['group']) ? rawurldecode($params['group']) : (is_string($legacyGroup) ? trim($legacyGroup) : '');
        if (!isset($params['group'])) {
            $location = $requestedGroup === '' ? '/client/store' : SalesCatalog::customUrl($requestedGroup);
            header('Location: ' . $location, true, 302);
            return;
        }

        $this->requireAuth();
        $currentUser = $_SESSION['venux_user'] ?? [];

        $group = $this->db->fetchOne(
            'SELECT id, slug, name FROM vn_product_groups WHERE is_active = 1 AND (slug = ? OR id = ?)
             ORDER BY (slug = ?) DESC LIMIT 1',
            [$requestedGroup, ctype_digit($requestedGroup) ? (int)$requestedGroup : 0, $requestedGroup]
        );
        $requestedServer = $params['server'] ?? null;
        $customProducts = $group ? (new SalesCatalog($this->db))->customProducts((int)$group['id']) : [];
        $rates = (new PricingEngine())->getActiveRates();
        $baseProduct = null;
        $fields = [];
        $serverLinks = [];
        foreach ($customProducts as $product) {
            $serverId = (int)$product['server_id'];
            if (isset($serverLinks[$serverId])) {
                continue;
            }
            $productRatios = CustomBuild::settings($product)['ratios'] ?? [];
            $options = self::resourceFields($product, $rates, $productRatios);
            if (!$options) {
                continue;
            }
            $serverLinks[$serverId] = SalesCatalog::customUrl($product['group_slug'], $serverId);
            if ($baseProduct || ($requestedServer !== null && $requestedServer !== (string)$serverId)) {
                continue;
            }
            $baseProduct = $product;
            $fields = $options;
        }
        $checkout = $baseProduct ? \VnServer\Core\ModuleCheckout::for($baseProduct['module'], $this->db) : null;
        $needsHostname = $checkout && $checkout::NEEDS_HOSTNAME;
        $portCount = $checkout?->portCount($baseProduct, true);
        if (!$baseProduct) {
            http_response_code(404);
        }
        $pageTitle = 'سفارش سرور سفارشی' . ($group ? ' | ' . $group['name'] : '') . ' | پرتال ونوکس';
        require dirname(__DIR__, 2) . '/views/client/store_custom.php';
    }

    private static function resourceFields(array $product, array $rates, array $ratios): array
    {
        $fields = CustomBuild::limits($product, $rates, CustomBuild::diskType($product));
        $initial = CustomBuild::suggest($fields, $ratios, []);
        if ($initial === null) {
            return [];
        }
        foreach ($initial as $key => $value) {
            $fields[$key]['value'] = $value;
        }
        return $fields;
    }
}
