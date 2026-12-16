<?php
/**
 * vnserver - Landing Pages & Live Pricing Controller
 * مدیریت صفحات لندینگ (اصلی، سرور ابری KVM، گیم‌سرور ماینکرفت) و موتور قیمت‌گذاری زنده
 */

namespace VnServer\Controllers;

use VnServer\Core\Database;
use VnServer\Core\PricingEngine;
use VnServer\Core\Router;
use VnServer\Core\OrderQuote;
use VnServer\Core\ModuleCheckout;
use VnServer\Core\SalesCatalog;

class LandingController
{
    private Database $db;
    private PricingEngine $pricingEngine;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->pricingEngine = new PricingEngine();
    }

    public static function show(string $slug): void
    {
        $page = $slug === '' ? 'index' : $slug;
        require dirname(__DIR__) . '/views/landing/' . $page . '.php';
    }

    public function index(): void
    {
        $catalogProducts = (new SalesCatalog($this->db))->products();
        $customProducts = array_filter($catalogProducts, static fn(array $p) => !empty($p['custom_template_id']) && $p['module'] === 'virtualizor');
        $baseProduct = reset($customProducts) ?: null;
        $rates = $this->pricingEngine->getActiveRates();
        require dirname(__DIR__) . '/views/configure/index.php';
    }

    public function vps(): void
    {
        $catalogProducts = array_filter((new SalesCatalog($this->db))->products(), static fn(array $p) => $p['category'] === 'cloudvps' || $p['module'] === 'virtualizor');
        require dirname(__DIR__) . '/views/configure/vps.php';
    }

    public function minecraft(): void
    {
        $catalogProducts = array_filter((new SalesCatalog($this->db))->products(), static fn(array $p) => str_contains($p['slug'], 'minecraft'));
        require dirname(__DIR__) . '/views/configure/minecraft.php';
    }

    public function calculateLivePrice(): void
    {
        header('Cache-Control: no-store');
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        if (!is_array($data)) {
            Router::json(['success' => false, 'message' => 'ورودی استعلام معتبر نیست.'], 400);
            return;
        }

        try {
            $catalog = new SalesCatalog($this->db);
            $product = $catalog->find($data['product_id'] ?? null, $data['product'] ?? null);
            if (!$product || !$catalog->isReady($product)) {
                throw new \DomainException('پلن انتخابی در حال حاضر قابل سفارش نیست.');
            }
            $price = (new OrderQuote($this->pricingEngine))->calculate($product, $data, $_SESSION['venux_user']['id'] ?? null);
            ModuleCheckout::for($product['module'], $this->db)->quote($product, $price);
            $selection = [
                'product_id' => (int)$product['id'],
                'billing_cycle' => $price['billing_cycle'],
                'coupon' => $price['coupon_code'] ?? '',
            ];
            if (in_array($data['is_custom'] ?? false, [true, 1, '1'], true)) {
                $selection += ['is_custom' => '1'] + $price['specs'];
            }
            $key = OrderQuote::remember($selection, $price);
            Router::json($price + ['checkout_url' => '/order/checkout?quote=' . $key]);
        } catch (\DomainException $error) {
            Router::json(['success' => false, 'message' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            error_log('Price quote failed: ' . get_class($error));
            Router::json(['success' => false, 'message' => 'استعلام قیمت در دسترس نیست. دوباره تلاش کنید.'], 503);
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

