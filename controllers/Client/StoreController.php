<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\PricingEngine;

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

        $catalog = new \VnServer\Core\SalesCatalog($this->db);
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
        if (array_filter($products, static fn(array $p) => empty($p['is_free']) && empty($p['is_onetime']))
            && !empty($activeGroup['allow_custom_specs']) && !empty($activeGroup['custom_pricing_template_id'])) {
            $customTemplate = $this->db->fetchOne("SELECT * FROM `vn_pricing_templates` WHERE `id` = ? AND is_active = 1", [$activeGroup['custom_pricing_template_id']]);
        }

        $pageTitle = 'خرید سرویس جدید' . ($activeGroup ? ' | ' . $activeGroup['name'] : '') . ' | پرتال ونوکس';
        require_once dirname(__DIR__, 2) . '/views/client/store.php';
    }

    /**
     * فرم سفارشی‌سازی و ساخت سرور اختصاصی توسط مشتری
     */

    public function customStore(): void
    {
        $userId = $this->requireAuth();
        $currentUser = $_SESSION['venux_user'] ?? [];

        $requestedGroup = is_string($_GET['group'] ?? null) ? trim($_GET['group']) : '';
        $products = (new \VnServer\Core\SalesCatalog($this->db))->products();
        $customProducts = array_filter($products, static fn(array $p) => !empty($p['custom_template_id']));
        $group = null;
        $baseProduct = null;
        foreach ($customProducts as $product) {
            if ($requestedGroup === '' || in_array($requestedGroup, [$product['group_slug'], (string)$product['group_id']], true)) {
                $baseProduct = $product;
                $group = ['slug' => $product['group_slug'], 'name' => $product['group_name']];
                break;
            }
        }

        $rates = (new \VnServer\Core\PricingEngine())->getActiveRates();
        $pageTitle = 'سفارش سرور سفارشی | پرتال ونوکس';
        require_once dirname(__DIR__, 2) . '/views/client/store_custom.php';
    }

    /**
     * پردازش یا هدایت سفارش از پرتال فروشگاهی
     */

    public function storeCheckout(): void
    {
        $this->requireAuth();
        $params = $_POST ?: $_GET;
        header('Location: /order/checkout?' . http_build_query($params));
        exit;
    }

    /**
     * پیشخوان و داشبورد پرتال مشتری
     */
}
