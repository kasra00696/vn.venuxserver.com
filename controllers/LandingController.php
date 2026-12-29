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
use VnServer\Core\LandingOffers;
use VnServer\Core\PublicSite;
use VnServer\Core\VisitorAnalytics;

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
        $publicLandingShell = true;
        $page = $slug === '' ? 'index' : $slug;
        require dirname(__DIR__) . '/views/landing/' . $page . '.php';

        VisitorAnalytics::captureBot('/' . $slug);

        header('Vary: Cookie', false);
        header('Vary: Accept-Encoding', false);
        if (session_status() === PHP_SESSION_NONE && !isset($_COOKIE[session_name()]) && empty($_SESSION)) {
            header('Cache-Control: private, max-age=60');
        } else {
            header('Cache-Control: private, no-store');
        }
    }

    public static function offers(array $params): void
    {
        $slug = $params['slug'] ?? '';
        $path = '/' . $slug;
        if (!in_array($path, PublicSite::paths(), true)) {
            http_response_code(404);
            return;
        }
        header('Cache-Control: no-store');
        if (in_array($slug, PublicSite::COMING_SOON, true)) {
            http_response_code(204);
            return;
        }
        header('Content-Type: text/html; charset=UTF-8');
        $level = ob_get_level();
        ob_start();
        try {
            $offers = new LandingOffers(Database::getInstance(false, 2));
            $assignments = $offers->assignments();
            $landingOffers = isset($assignments[$path]) ? $offers->forGroup($assignments[$path]) : null;
            $plans = $landingOffers === null
                ? (json_decode(file_get_contents(dirname(__DIR__) . '/catalog/plans.json'), true)[$slug] ?? [])
                : $landingOffers['plans'];
            $customOrderUrl = $landingOffers['custom_url'] ?? null;
            require dirname(__DIR__) . '/views/landing/partials/live-offers.php';
        } catch (\Throwable $error) {
            if (ob_get_level() > $level) {
                ob_end_clean();
            }
            http_response_code(503);
            error_log('Landing offers unavailable: ' . get_class($error));
            return;
        }
        $html = ob_get_clean();
        header('Vary: Accept-Encoding', false);
        echo ini_get('zlib.output_compression') ? $html : \VnServer\Core\PublicSite::compressLanding($html);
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
            $custom = in_array($data['is_custom'] ?? false, [true, 1, '1'], true);
            if ($custom && $product) {
                $product = $catalog->customProduct($product, $data['custom_server_id'] ?? null);
            }
            if (!$product || !$catalog->isReady($product, $custom)) {
                throw new \DomainException('پلن انتخابی در حال حاضر قابل سفارش نیست.');
            }
            $quotes = new OrderQuote($this->pricingEngine);
            $price = $quotes->calculate($product, $custom ? $quotes->adjustCustomResources($product, $data) : $data,
                $_SESSION['venux_user']['id'] ?? null);
            if (empty($product['custom_only'])) {
                ModuleCheckout::for($product['module'], $this->db)->quote($product, $price);
            }
            $selection = [
                'product_id' => (int)$product['id'],
                'billing_cycle' => $price['billing_cycle'],
                'coupon' => $price['coupon_code'] ?? '',
            ];
            if ($custom) {
                $selection += ['is_custom' => '1', 'custom_server_id' => (string)$product['server_id']] + $price['specs'];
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

}
