<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\PricingEngine;
use VnServer\Core\CustomBuild;
use VnServer\Core\LandingOffers;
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

        $offers = $activeGroup ? (new LandingOffers($this->db))->forGroup((int)$activeGroup['id']) : [];
        $planCards = array_filter($offers['plans'] ?? [], static fn(array $plan): bool => isset($plan['url']));
        $customOrderUrl = $offers['custom_url'] ?? null;
        $storeGroupSlug = $activeGroup['slug'] ?? '';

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
            $options = CustomBuild::initialFields($product, $rates);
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
        if (!$baseProduct) {
            http_response_code(404);
        }
        $pageTitle = 'سفارش سرور سفارشی' . ($group ? ' | ' . $group['name'] : '') . ' | پرتال ونوکس';
        require dirname(__DIR__, 2) . '/views/client/store_custom.php';
    }

}
