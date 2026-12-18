<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\PricingEngine;
use VnServer\Core\CustomBuild;
use VnServer\Core\SalesCatalog;

final class StoreController extends ClientController
{
    public function store(): void
    {
        $userId = $this->requireAuth();
        $currentUser = $_SESSION['venux_user'] ?? [];

        // دریافت کلیه گروه‌های فعال محصولات به همراه تعداد محصولات
        $groups = $this->db->fetchAll("
            SELECT g.*,
                   pt.name as custom_template_name,
                   pt.is_free as custom_template_is_free,
                   pt.rate_cpu_core_irr,
                   pt.rate_ram_gb_irr,
                   pt.rate_disk_nvme_irr,
                   pt.rate_disk_ssd_irr,
                   pt.rate_extra_ip_irr,
                   pt.base_fee_irr,
                   (SELECT COUNT(*) FROM `vn_products` p WHERE p.group_id = g.id AND p.is_active = 1) as products_count
            FROM `vn_product_groups` g
            LEFT JOIN `vn_pricing_templates` pt ON g.custom_pricing_template_id = pt.id
            WHERE g.is_active = 1
            ORDER BY g.sort_order ASC, g.id ASC
        ");

        // تعیین گروه فعال (از روی slug یا id)
        $requestedGroup = is_string($_GET['group'] ?? null) ? trim($_GET['group']) : '';
        $activeGroup = null;

        if (!empty($requestedGroup)) {
            foreach ($groups as $g) {
                if ($g['slug'] === $requestedGroup || (string)$g['id'] === $requestedGroup) {
                    $activeGroup = $g;
                    break;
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
                       pt.base_fee_irr
                FROM `vn_products` p
                LEFT JOIN `vn_pricing_templates` pt ON p.pricing_template_id = pt.id
                WHERE p.group_id = ? AND p.is_active = 1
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

        // تمپلیت سرور اختصاصی گروه در صورت فعال بودن
        $customTemplate = null;
        if (!empty($activeGroup['allow_custom_specs']) && $catalog->customProducts((string)$activeGroup['id'])) {
            $customTemplate = $this->db->fetchOne("SELECT * FROM `vn_pricing_templates` WHERE `id` = ? AND is_active = 1", [$activeGroup['custom_pricing_template_id']]);
        }

        $pageTitle = 'خرید سرویس جدید' . ($activeGroup ? ' | ' . $activeGroup['name'] : '') . ' | پرتال ونوکس';
        require_once dirname(__DIR__, 2) . '/views/client/store.php';
    }

    /**
     * فرم سفارشی‌سازی و ساخت سرور اختصاصی توسط مشتری
     */

    public function customStore(array $params = []): void
    {
        $userId = $this->requireAuth();
        $currentUser = $_SESSION['venux_user'] ?? [];

        $requestedGroup = $params['group'] ?? ($_GET['group'] ?? '');
        $requestedGroup = is_string($requestedGroup) ? rawurldecode($requestedGroup) : null;
        $requestedServer = $params['server'] ?? null;
        $customProducts = (new SalesCatalog($this->db))->customProducts($requestedGroup);
        $rates = (new PricingEngine())->getActiveRates();
        $group = null;
        $baseProduct = null;
        $diskOptions = [];
        $ratios = [];
        $serverLinks = [];
        foreach ($customProducts as $product) {
            $productRatios = CustomBuild::settings($product)['ratios'] ?? [];
            $options = [];
            foreach (CustomBuild::diskTypes($product) as $diskType) {
                $limits = CustomBuild::limits($product, $rates, $diskType);
                $initial = CustomBuild::suggest($limits, $productRatios, []);
                if ($initial !== null) {
                    foreach ($initial as $key => $value) {
                        $limits[$key]['value'] = $value;
                    }
                    $options[$diskType] = $limits;
                }
            }
            if (!$options) continue;
            $serverLinks[] = [
                'id' => (int)$product['server_id'], 'group' => $product['group_name'],
                'url' => SalesCatalog::customUrl($product['group_slug'], (int)$product['server_id']),
            ];
            if ($baseProduct || ($requestedServer !== null && $requestedServer !== (string)$product['server_id'])) continue;
            $baseProduct = $product;
            $group = ['slug' => $product['group_slug'], 'name' => $product['group_name']];
            $diskOptions = $options;
            $ratios = $productRatios;
        }
        if (!$baseProduct && ($requestedGroup !== '' || $requestedServer !== null)) {
            http_response_code(404);
        }
        $pageTitle = 'سفارش سرور سفارشی | پرتال ونوکس';
        require dirname(__DIR__, 2) . '/views/client/store_custom.php';
    }

}
