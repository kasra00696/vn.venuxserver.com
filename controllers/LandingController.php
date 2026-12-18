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
use VnServer\Core\CustomBuild;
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

        header('Vary: Cookie', false);
        header('Vary: Accept-Encoding', false);
        if (session_status() === PHP_SESSION_NONE && !isset($_COOKIE[session_name()]) && empty($_SESSION)) {
            header('Cache-Control: private, max-age=60');
        } else {
            header('Cache-Control: private, no-store');
        }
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
            $fixed = $data['adjust_resource'] ?? null;
            $disk = $data['disk_type'] ?? null;
            if ($custom && is_string($fixed) && in_array($fixed, [...array_keys(CustomBuild::RESOURCES), 'disk_type'], true)
                && in_array($disk, CustomBuild::diskTypes($product), true)) {
                foreach (array_keys(CustomBuild::RESOURCES) as $key) {
                    if (filter_var($data[$key] ?? '', FILTER_VALIDATE_INT) === false) {
                        throw new \DomainException('مقادیر منابع باید عدد صحیح باشند.');
                    }
                }
                $fields = CustomBuild::limits($product, $this->pricingEngine->getActiveRates(), $disk);
                $proposal = CustomBuild::suggest($fields, CustomBuild::settings($product)['ratios'] ?? [], $data, $fixed);
                if ($proposal === null || ($fixed !== 'disk_type' && (string)$proposal[$fixed] !== (string)($data[$fixed] ?? ''))) {
                    throw new \DomainException('برای مقدار انتخاب‌شده ترکیب سازگار وجود ندارد.');
                }
                $data = array_replace($data, $proposal);
            }
            $price = (new OrderQuote($this->pricingEngine))->calculate($product, $data, $_SESSION['venux_user']['id'] ?? null);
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
