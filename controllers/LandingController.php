<?php
/**
 * vnserver - Landing Pages & Live Pricing Controller
 * مدیریت صفحات لندینگ (اصلی، سرور ابری KVM، گیم‌سرور ماینکرفت) و موتور قیمت‌گذاری زنده
 */

namespace VnServer\Controllers;

use VnServer\Core\Database;
use VnServer\Core\PricingEngine;
use VnServer\Core\Router;

class LandingController
{
    private Database $db;
    private PricingEngine $pricingEngine;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->pricingEngine = new PricingEngine();
    }

    /**
     * ۱. صفحه اصلی پلتفرم (Main Landing Page)
     */
    public static function service(): void
    {
        require dirname(__DIR__) . '/views/landing/service.php';
    }

    public function index(): void
    {
        $rates = $this->pricingEngine->getActiveRates();
        $products = $this->db->fetchAll("SELECT * FROM `vn_products` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC");

        // استخراج پلن سرور مجازی و پلن گیم‌سرور برای مقایسه
        $vpsProducts = array_filter($products, fn($p) => $p['category'] === 'cloudvps' || $p['module'] === 'virtualizor');
        $gameProducts = array_filter($products, fn($p) => $p['category'] === 'gameserver' || $p['module'] === 'pterodactyl');

        $sliderProduct = null;
        foreach ($products as $p) {
            if ($p['pricing_mode'] === 'resource_formula') {
                $sliderProduct = $p;
                break;
            }
        }
        if (!$sliderProduct && !empty($products)) {
            $sliderProduct = $products[0];
        }

        require_once dirname(__DIR__) . '/views/landing/index.php';
    }

    /**
     * ۲. صفحه اختصاصی فروش سرور مجازی ابری (Dedicated Cloud VPS Landing)
     */
    public function vps(): void
    {
        $rates = $this->pricingEngine->getActiveRates();
        $vpsProducts = $this->db->fetchAll("
            SELECT * FROM `vn_products` 
            WHERE (`category` = 'cloudvps' OR `module` = 'virtualizor') AND `is_active` = 1 
            ORDER BY `sort_order` ASC, `id` ASC
        ");

        // انتخاب پلن اسلایدر KVM
        $vpsSlider = null;
        foreach ($vpsProducts as $p) {
            if ($p['pricing_mode'] === 'resource_formula') {
                $vpsSlider = $p;
                break;
            }
        }
        if (!$vpsSlider && !empty($vpsProducts)) {
            $vpsSlider = $vpsProducts[0];
        }

        require_once dirname(__DIR__) . '/views/landing/vps.php';
    }

    /**
     * ۳. صفحه اختصاصی فروش گیم‌سرور ماینکرفت (Dedicated Minecraft Landing)
     */
    public function minecraft(): void
    {
        $rates = $this->pricingEngine->getActiveRates();
        $minecraftProducts = $this->db->fetchAll("
            SELECT * FROM `vn_products` 
            WHERE (`category` = 'gameserver' OR `module` = 'pterodactyl' OR `slug` LIKE '%minecraft%') AND `is_active` = 1 
            ORDER BY `sort_order` ASC, `id` ASC
        ");

        $mcSlider = null;
        foreach ($minecraftProducts as $p) {
            if ($p['pricing_mode'] === 'resource_formula') {
                $mcSlider = $p;
                break;
            }
        }
        if (!$mcSlider && !empty($minecraftProducts)) {
            $mcSlider = $minecraftProducts[0];
        }

        require_once dirname(__DIR__) . '/views/landing/minecraft.php';
    }

    /**
     * اندپوینت AJAX محاسبه زنده قیمت بر اساس تغییر اسلایدرها (Live Price API)
     */
    public function calculateLivePrice(): void
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;

        $productId    = (int)($data['product_id'] ?? 0);
        $cpu          = (int)($data['cpu'] ?? 2);
        $ramGb        = (int)($data['ram_gb'] ?? 4);
        $diskGb       = (int)($data['disk_gb'] ?? 40);
        $ips          = (int)($data['ips'] ?? 1);
        $diskType     = $data['disk_type'] ?? 'nvme';
        $billingCycle = $data['billing_cycle'] ?? 'monthly';
        $couponCode   = trim($data['coupon_code'] ?? '');
        $userId       = $_SESSION['venux_user']['id'] ?? null;

        try {
            $result = $this->pricingEngine->calculatePrice(
                $productId,
                [
                    'cpu'       => $cpu,
                    'ram_gb'    => $ramGb,
                    'disk_gb'   => $diskGb,
                    'ips'       => $ips,
                    'disk_type' => $diskType,
                    'is_custom' => !empty($data['is_custom']),
                ],
                $billingCycle,
                $couponCode ?: null,
                $userId
            );

            Router::json($result);
        } catch (\Throwable $e) {
            Router::json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * استعلام زنده نرخ‌های سخت‌افزار
     */
    public function getRates(): void
    {
        $rates = $this->pricingEngine->getActiveRates(true);
        Router::json([
            'success' => true,
            'rates'   => $rates
        ]);
    }
}

