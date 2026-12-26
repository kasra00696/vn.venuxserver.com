<?php
/**
 * vnserver - Order & Provisioning Controller
 * مدیریت ثبت سفارش، اسلایدر، کسر از کیف پول هسته، صدور فاکتور درگاه و تحویل خودکار سرور
 */

namespace VnServer\Controllers;

use VnServer\Core\Database;
use VnServer\Core\PricingEngine;
use VnServer\Core\VenuxCoreBridge;
use VnServer\Core\Router;
use VnServer\Core\ModuleRegistry;
use VnServer\Core\OrderDelivery;
use VnServer\Core\OrderQuote;
use VnServer\Core\SalesCatalog;
use VnServer\Core\CustomBuild;
use VnServer\Core\ModuleCheckout;

class OrderController
{
    private Database $db;
    private PricingEngine $pricingEngine;
    private SalesCatalog $catalog;
    private OrderQuote $quotes;
    private VenuxCoreBridge $coreBridge;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->pricingEngine = new PricingEngine();
        $this->catalog = new SalesCatalog($this->db);
        $this->quotes = new OrderQuote($this->pricingEngine);
        $this->coreBridge = new VenuxCoreBridge();
    }

    /**
     * صفحه تسویه‌حساب و تایید سفارش (Checkout Page)
     */
    public function checkout(): void
    {

        $preview = OrderQuote::recall($_GET['quote'] ?? null);
        if (isset($_GET['quote']) && !$preview) {
            $this->result(false, 'اعتبار پیش‌فاکتور پایان یافته است. دوباره قیمت را استعلام کنید.', '/client/store', 409);
        }
        $selection = $preview ? $preview['selection'] : $_GET;
        $selection['coupon'] = $_GET['coupon'] ?? $selection['coupon'] ?? '';
        $product = $this->catalog->find($selection['product_id'] ?? null, $selection['product'] ?? null);
        $isCustom = in_array($selection['is_custom'] ?? false, [true, 1, '1'], true);
        if ($isCustom && $product) {
            $product = $this->catalog->customProduct($product, $selection['custom_server_id'] ?? null);
        }
        if (!$product || !$this->catalog->isReady($product, $isCustom)) {
            $this->result(false, 'پلن انتخابی در حال حاضر قابل سفارش نیست.', '/client/store', 404);
        }

        if (empty($_SESSION['venux_user']['id']) || empty($_SESSION['venux_core_sso_confirmed_at'])) {
            $next = '/order/checkout?' . http_build_query($_GET);
            header('Location: /auth/login?next=' . rawurlencode($next));
            exit;
        }

        $checkout = ModuleCheckout::for($product['module'], $this->db);
        $userId = (int)$_SESSION['venux_user']['id'];

        // استعلام آخرین مانده زنده کیف پول از هسته مرکزی
        $walletBalanceIrr = $this->coreBridge->balance($userId);
        if ($walletBalanceIrr !== null) $_SESSION['venux_user']['balance_irr'] = $walletBalanceIrr;

        $standaloneConfig = null;
        $backUrl = $isCustom ? SalesCatalog::customUrl($product['group_slug'], (int)$product['server_id']) : '/client/store';
        try {
            $priceData = $this->quotes->calculate($product, $selection, $userId);
            if (!empty($product['custom_only'])) {
                if (!$checkout->ready()) {
                    throw new \DomainException('آماده‌سازی تحویل روی این سرور موقتاً در دسترس نیست.');
                }
                $standaloneConfig = $this->resolveCustomDelivery($product);
                $product['module_config'] = $standaloneConfig;
            }
            $requestedOs = is_string($_GET['os_template'] ?? null) ? $_GET['os_template'] : '';
            extract($checkout->quote($product, $priceData, $requestedOs), EXTR_SKIP);
            if (!PricingEngine::payable($priceData['total_irr'], $priceData['is_free'])) {
                throw new \DomainException('مبلغ نهایی با این سیستم‌عامل قابل پرداخت نیست.');
            }
            if ($preview && !isset($_GET['coupon']) && !isset($_GET['os_template']) && $preview['amount'] !== $priceData['total_irr']) {
                $_SESSION['flash_error'] = $standaloneConfig !== null
                    ? 'مبلغ نهایی شامل هزینهٔ سیستم‌عامل انتخابی است. مبلغ را قبل از ثبت سفارش بررسی کنید.'
                    : 'قیمت پیش‌فاکتور تغییر کرده است. قبل از ثبت سفارش مبلغ جدید را بررسی کنید.';
            }
        } catch (\DomainException $error) {
            $this->result(false, $error->getMessage(), $backUrl, 422);
        }
        $checkoutParams = ['product' => $product['slug'], 'billing_cycle' => $priceData['billing_cycle']];
        $network = $isCustom ? CustomBuild::network($product) : null;
        $portCount = $isCustom ? null : $checkout->portCount($product);
        if ($isCustom) {
            $checkoutParams += ['is_custom' => '1', 'custom_server_id' => $product['server_id']] + $priceData['specs'];
        }
        $checkoutParams += array_filter(['coupon' => $selection['coupon'], 'os_template' => $selectedOs ?? '']);
        $checkoutKey = $this->rememberCheckout($userId, $product, $priceData, $isCustom,
            $selectedOs ?? '', $standaloneConfig, $preview['expires'] ?? time() + 1800);
        $currentUser = $_SESSION['venux_user'] ?? [];
        $pageTitle = 'تکمیل سفارش و پرداخت نهایی (' . ($product['name'] ?? 'سرور ابری') . ') | پرتال مشتریان ونوکس';

        require dirname(__DIR__) . '/views/client/checkout.php';
    }

    public function customQuote(): void
    {
        header('Cache-Control: no-store');
        $userId = (int)($_SESSION['venux_user']['id'] ?? 0);
        if (!$userId || empty($_SESSION['venux_core_sso_confirmed_at'])) {
            Router::json(['success' => false, 'message' => 'نشست شما پایان یافته است. دوباره وارد حساب شوید.'], 401);
        }
        \VnServer\Core\Csrf::check();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input) || !is_string($input['os_template'] ?? '') || !is_string($input['coupon_code'] ?? '')) {
            Router::json(['success' => false, 'message' => 'ورودی استعلام معتبر نیست.'], 400);
        }

        try {
            $product = $this->catalog->find($input['product_id'] ?? null);
            $product = $product ? $this->catalog->customProduct($product, $input['custom_server_id'] ?? null) : null;
            if (!$product) {
                throw new \DomainException('سفارش سفارشی این سرور در دسترس نیست.');
            }
            $input['is_custom'] = '1';
            $input['coupon'] = trim($input['coupon_code'] ?? '');
            $price = $this->quotes->calculate($product, $this->quotes->adjustCustomResources($product, $input), $userId);
            if ($input['coupon'] !== '' && !$price['coupon_valid']) {
                throw new \DomainException($price['coupon_message'] ?? 'کد تخفیف معتبر نیست.');
            }
            $checkout = ModuleCheckout::for($product['module'], $this->db);
            if (!$checkout->ready()) {
                throw new \DomainException('آماده‌سازی تحویل روی این سرور موقتاً در دسترس نیست.');
            }
            $standaloneConfig = null;
            if (!empty($product['custom_only'])) {
                $standaloneConfig = $this->resolveCustomDelivery($product);
                $product['module_config'] = $standaloneConfig;
            }
            $options = $checkout->quote($product, $price, $input['os_template'] ?? '');
            if (!PricingEngine::payable($price['total_irr'], $price['is_free'])) {
                throw new \DomainException('مبلغ نهایی با این سیستم‌عامل قابل پرداخت نیست.');
            }
            $os = $options['selectedOs'] ?? '';
            $key = $this->rememberCheckout($userId, $product, $price, true, $os, $standaloneConfig, time() + 1800);
            Router::json($price + [
                'checkout_key' => $key,
                'selected_os' => $os,
                'operating_systems' => array_map(static fn(array $os) => [
                    'slug' => $os['slug'],
                    'name' => $os['name'] . (!empty($os['badge']) ? ' (' . $os['badge'] . ')' : ''),
                ], $options['osTemplates'] ?? []),
            ]);
        } catch (\DomainException $error) {
            Router::json(['success' => false, 'message' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            error_log('Custom order quote failed: ' . get_class($error));
            Router::json(['success' => false, 'message' => 'استعلام قیمت در دسترس نیست. دوباره تلاش کنید.'], 503);
        }
    }

    private function resolveCustomDelivery(array $product): string
    {
        $registry = new ModuleRegistry($this->db);
        $target = $registry->target($product);
        $driver = $target ? $registry->driver($target) : null;
        if (!$driver) {
            throw new \DomainException('آماده‌سازی تحویل روی این سرور موقتاً در دسترس نیست.');
        }
        $config = json_decode($product['custom_delivery_config'], true, 512, JSON_THROW_ON_ERROR);
        return json_encode($driver->resolveCustomDelivery($config), JSON_THROW_ON_ERROR);
    }

    private static function customConfigSignature(array $product): string
    {
        return hash('sha256', json_encode([
            $product['custom_delivery_config'], $product['custom_settings'],
            (int)$product['custom_template_id'], (int)$product['server_id'],
        ], JSON_THROW_ON_ERROR));
    }

    private function rememberCheckout(
        int $userId, array $product, array $price, bool $custom, string $os, ?string $standaloneConfig, int $expires
    ): string {
        $key = bin2hex(random_bytes(32));
        $now = time();
        $checkouts = array_filter($_SESSION['order_checkouts'] ?? [], static fn(array $quote) => $quote['expires'] >= $now);
        $checkouts[$key] = [
            'expires' => $expires, 'user' => $userId, 'product' => (int)$product['id'], 'module' => $product['module'],
            'amount' => $price['total_irr'], 'custom' => $custom, 'specs' => $price['specs'], 'hardware' => $price['hardware'],
            'cycle' => $price['billing_cycle'], 'coupon' => $price['coupon_code'],
            'os' => $os, 'custom_server_id' => $custom ? (string)$product['server_id'] : null,
            'custom_module_config' => $custom ? self::customConfigSignature($product) : null,
            'standalone_config' => $standaloneConfig,
        ];
        $_SESSION['order_checkouts'] = array_slice($checkouts, -20, null, true);
        return $key;
    }

    /**
     * پردازش پرداخت سفارش: کسر از کیف پول یا ارجاع به درگاه بانکی شاپرک
     */
    public function process(): void
    {
        $userId = (int)($_SESSION['venux_user']['id'] ?? 0);
        if (!$userId) {
            header('Location: /auth/login');
            exit;
        }
        \VnServer\Core\Csrf::check();

        $key = $_POST['checkout_key'] ?? '';
        $quote = is_string($key) ? ($_SESSION['order_checkouts'][$key] ?? null) : null;
        $order = is_string($key) && $key !== '' ? $this->db->fetchOne('SELECT * FROM vn_orders WHERE checkout_key = ? AND user_id = ?', [$key, $userId]) : null;
        if ($order) {
            $this->continuePayment($order);
        }
        if (!$quote || ($quote['user'] ?? 0) !== $userId || $quote['expires'] < time()) {
            $this->result(false, 'اعتبار فرم سفارش پایان یافته است. دوباره قیمت را بررسی کنید.', '/client/store', 400);
        }

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                $this->result(false, 'ورودی سفارش معتبر نیست.', '/client/store', 400);
            }
        }
        $cycle = $_POST['billing_cycle'] ?? '';
        $productId = (int)($_POST['product_id'] ?? 0);
        $product = $this->catalog->find($productId);
        if (!$product || $productId !== $quote['product'] || !isset(PricingEngine::BILLING_CYCLES[$cycle]) || (!empty($product['is_onetime']) && $cycle !== 'monthly')) {
            $this->result(false, 'محصول یا دورهٔ پرداخت معتبر نیست.', '/client/store', 400);
        }

        if (($quote['module'] ?? null) !== $product['module']) {
            $this->result(false, 'ماژول سفارش تغییر کرده است. پیش‌فاکتور جدید بگیرید.', '/client/store', 409);
        }
        $custom = !empty($_POST['is_custom']);
        $returnUrl = '/client/store';
        if ($custom !== $quote['custom']) {
            $this->result(false, 'نوع سفارش تغییر کرده است. قیمت را دوباره بررسی کنید.', '/client/store', 409);
        }
        if ($custom) {
            $returnUrl = isset($product['group_slug']) ? SalesCatalog::customUrl($product['group_slug'], (int)$quote['custom_server_id'] ?: null) : $returnUrl;
            $product = $this->catalog->customProduct($product, $quote['custom_server_id'] ?? null);
            if (!$product || empty($quote['custom_module_config'])) {
                $this->result(false, 'سرور یا پیش‌تنظیم سفارش تغییر کرده است. دوباره قیمت را بررسی کنید.', $returnUrl, 409);
            }
        }

        if (!empty($product['custom_only'])) {
            if (!$custom || (int)$product['id'] !== $productId || !is_string($quote['standalone_config'] ?? null)
                || !hash_equals($quote['custom_module_config'], self::customConfigSignature($product))) {
                $this->result(false, 'پیش‌فاکتور سفارش سفارشی را دوباره بگیرید.', $returnUrl, 409);
            }
            $product['module_config'] = $quote['standalone_config'];
        }

        $registry = new ModuleRegistry($this->db);
        $target = $registry->target($product);
        $driver = $target ? $registry->driver($target) : null;
        $checkout = \VnServer\Core\ModuleCheckout::for($product['module'], $this->db);
        if (!$target || ($product['module'] !== 'manual' && !$driver) || !$checkout->ready()) {
            $this->result(false, 'زیرساخت محصول در دسترس نیست.', $returnUrl, 503);
        }
        $product['server_id'] = (int)$target['id'];
        if ($checkout::NEEDS_EMAIL) {
            $identity = $this->coreBridge->verifyToken($_SESSION['venux_token'] ?? '', !empty($_SESSION['venux_file_identity']));
            if (($identity['error_code'] ?? '') === 'CORE_UNAVAILABLE') {
                $this->result(false, 'بررسی حساب ونوکس موقتاً در دسترس نیست. دوباره تلاش کنید.', $returnUrl, 503);
            }
            $email = $identity['user']['email'] ?? '';
            if ((int)($identity['user']['id'] ?? 0) !== $userId || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->result(false, 'برای تحویل سرور یک ایمیل معتبر در حساب ونوکس لازم است.', '/client/profile', 400);
            }
            $product['customer_email'] = $email;
        }

        $name = trim($_POST['server_name'] ?? '');
        $hostname = $checkout::NEEDS_HOSTNAME ? strtolower(trim($_POST['hostname'] ?? '')) : '';
        $name = $checkout->serverName($name, $product);
        if ($name === '' || strlen($name) > 150 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
            $this->result(false, 'نام سرور معتبر نیست.', $returnUrl, 400);
        }
        try {
            [$os, $osId] = $checkout->operatingSystem($product, $hostname);
        } catch (\DomainException $error) {
            $this->result(false, $error->getMessage(), $returnUrl, 400);
        }
        $coupon = trim($_POST['coupon_code'] ?? '');
        try {
            $calc = $this->quotes->calculate($product, $_POST, $userId);
        } catch (\DomainException $error) {
            $this->result(false, $error->getMessage(), $returnUrl, 422);
        }
        if ($coupon !== '' && empty($calc['coupon_valid'])) {
            $this->result(false, $calc['coupon_message'] ?? 'کوپن معتبر نیست.', $returnUrl, 400);
        }
        if ($calc['hardware'] !== ($quote['hardware'] ?? null) || $calc['specs'] !== $quote['specs'] || $cycle !== $quote['cycle']
            || $calc['coupon_code'] !== $quote['coupon'] || ($os['slug'] ?? '') !== $quote['os']) {
            $this->result(false, 'جزئیات سفارش تغییر کرده است. پیش‌فاکتور جدید بگیرید.', $returnUrl, 409);
        }
        $specs = array_replace(['is_custom' => $custom, 'pricing_template_id' => $custom ? $product['custom_template_id'] : null], $calc['specs'], [
            'server_name' => $name, 'hostname' => $hostname ?: null, 'os_template' => $osId ? (string)$osId : null, 'os_family' => $os['family'] ?? null,
        ]);
        try {
            $product = $driver?->prepareOrder($product, $specs) ?? $product;
        } catch (\DomainException $error) {
            $this->result(false, $error->getMessage(), $returnUrl, 503);
        }
        $amount = $calc['total_irr'] + PricingEngine::wholeToman((int)($os['price_extra_irr'] ?? 0));
        if ($amount !== (int)$quote['amount']) {
            if ($custom) {
                $this->result(false, 'قیمت سفارش تغییر کرده است. مبلغ جدید را در فرم سفارش بررسی کنید.', $returnUrl, 409);
            }
            $this->result(false, 'قیمت سفارش تغییر کرده است. قیمت جدید را تأیید کنید.', '/order/checkout?' . http_build_query([
                'product_id' => $productId, 'os_template' => $os['slug'] ?? '',
                'billing_cycle' => $cycle, 'coupon' => $coupon,
                'custom_server_id' => $custom ? $product['server_id'] : null,
            ] + array_intersect_key($_POST, array_flip(['is_custom', 'cpu', 'ram_gb', 'disk_gb', 'ips', 'disk_type']))), 409);
        }
        $free = $amount === 0 && (!empty($calc['is_free']) || $calc['coupon_discount_irr'] > 0);
        if (!PricingEngine::payable($amount, $free)) {
            $this->result(false, 'مبلغ سفارش برای درگاه معتبر نیست. قیمت را با پشتیبانی بررسی کنید.', $returnUrl, 400);
        }

        try {
            $id = (new \VnServer\Core\OrderPlacement($this->db, $this->pricingEngine))
                ->place($key, $userId, $product, $specs, $calc, $amount, $free, ($_POST['payment_method'] ?? '') === 'wallet');
        } catch (\Throwable $error) {
            $existing = $this->db->fetchOne('SELECT * FROM vn_orders WHERE checkout_key = ? AND user_id = ?', [$key, $userId]);
            if ($existing) {
                $this->continuePayment($existing);
            }
            if ($error instanceof \DomainException) {
                $this->result(false, $error->getMessage(), $returnUrl, 409);
            }
            throw $error;
        }

        $this->continuePayment($this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ?', [$id]));
    }

    public function resumePayment(array $params): void
    {
        \VnServer\Core\Csrf::check();
        $order = $this->db->fetchOne(
            'SELECT * FROM vn_orders WHERE id = ? AND user_id = ? AND checkout_key IS NOT NULL',
            [(int)$params['id'], (int)($_SESSION['venux_user']['id'] ?? 0)]
        );
        if (!$order) {
            $this->result(false, 'سفارش یافت نشد.', '/client/orders', 404);
        }
        $this->continuePayment($order);
    }

    private function continuePayment(array $order): never
    {
        $reference = $order['order_number'];
        if ($order['status'] !== 'pending_payment') {
            $this->result(true, "وضعیت سفارش $reference را در صفحهٔ پیگیری سفارش‌ها ببینید.", '/client/orders');
        }
        if ($order['payment_method'] === 'free') {
            $delivery = new OrderDelivery($this->db, $this->coreBridge);
            $delivery->recordPayment((int)$order['id']);
            $this->result(true, "سفارش $reference در صف تحویل است.", '/client/orders');
        }
        if ($order['payment_method'] === 'wallet') {
            $state = (new OrderDelivery($this->db, $this->coreBridge))->walletPayment((int)$order['id']);
            $message = match ($state) {
                'paid' => 'پرداخت کیف پول تأیید شد. وضعیت تحویل را در سفارش‌ها بررسی کنید.',
                'insufficient' => 'موجودی کافی نیست. برای پرداخت بانکی از ادامهٔ پرداخت استفاده کنید.',
                'expired' => 'مهلت رزرو سفارش پایان یافته است. اگر مبلغی از کیف پول کسر شده، رسید آن پیگیری می‌شود.',
                default => 'رسید پرداخت کیف پول در حال بررسی است.',
            };
            $this->result($state === 'paid', $message, '/client/orders');
        }
        if ($order['delivery_state'] === 'payment_expired') {
            $this->result(false, "مهلت فاکتور سفارش $reference پایان یافته است. اگر پرداخت کرده‌اید، نتیجه در همین پنل ثبت می‌شود.", '/client/orders', 409);
        }
        if ($order['core_invoice_num']) {
            $this->result(true, "فاکتور سفارش $reference صادر شده است.", $this->paymentUrl($order['core_invoice_num']));
        }
        $delivery = new OrderDelivery($this->db, $this->coreBridge);
        if (!$delivery->beginIssuance((int)$order['id'])) {
            $this->result(false, 'مهلت رزرو یا وضعیت سفارش تغییر کرده است.', '/client/orders', 409);
        }
        $direct = !empty($order['direct_checkout']);
        $response = $direct
            ? $this->coreBridge->createPurchase((int)$order['user_id'], (int)$order['total_amount_irr'], $reference)
            : $this->coreBridge->createInvoice(
                (int)$order['total_amount_irr'],
                "Order $reference",
                VNSERVER_BASE_URL . '/order/callback',
                $reference,
                (int)$order['user_id'],
                $reference
            );
        $invoice = $direct ? $response : ($response['invoice'] ?? []);
        if (empty($response['success']) || empty($invoice['invoice_num'])) {
            $this->result(false, "صدور فاکتور سفارش $reference تأیید نشد. از «ادامه پرداخت» در صفحهٔ پیگیری سفارش‌ها برای تلاش دوباره روی همین سفارش استفاده کنید.", '/client/orders', 503);
        }
        if (!$delivery->attachInvoice((int)$order['id'], $invoice['invoice_num'])) {
            $this->result(false, 'وضعیت رزرو تغییر کرده است. سفارش را در صفحهٔ پیگیری سفارش‌ها بررسی کنید.', '/client/orders', 409);
        }
        $url = $direct ? ($invoice['payment_url'] ?? null) : null;
        $this->result(true, "فاکتور سفارش $reference صادر شد.", $url ?? $this->paymentUrl($invoice['invoice_num']));
    }

    private function paymentUrl(string $invoice): string
    {
        return VENUX_CORE_URL . '/pay.php?' . http_build_query(['invoice' => $invoice]);
    }

    public function callback(): void
    {
        $number = $_GET['order_id'] ?? $_GET['client_order_id'] ?? '';
        $invoice = $_GET['invoice_num'] ?? '';
        if (!is_string($number) || !is_string($invoice) || $invoice === '') {
            $this->result(false, 'شناسه پرداخت معتبر نیست.', '/client/invoices', 400);
        }
        if (str_starts_with($number, 'INV-RSZ-')) {
            $request = $this->db->fetchOne("SELECT r.id, r.service_id FROM vn_service_resizes r
                JOIN vn_invoices i ON i.id = r.invoice_id WHERE i.invoice_number = ? AND i.core_invoice_num = ?",
                [$number, $invoice]);
            if (!$request) $this->result(false, 'فاکتور پیدا نشد.', '/client/invoices', 404);
            try {
                (new \VnServer\Core\ServiceResize($this->db, $this->coreBridge))->process((int)$request['id']);
            } catch (\Throwable $error) {
                error_log('Resize callback requires review: ' . $request['id']);
            }
            header('Location: /client/services/' . $request['service_id'] . '?tab=resize', true, 303);
            return;
        }
        if (str_starts_with($number, 'INV-REN-')) {
            (new Client\BillingController())->confirmRenewal($number, $invoice);
        }
        $funding = \VnServer\Core\WalletTopup::validRequest($number);
        if (($number === '' || $funding || preg_match('/^WALLET-[a-f0-9]{32}$/D', $number))
            && preg_match('/^INV-[a-f0-9]{32}$/D', $invoice)) {
            if ($number === '' || $funding) {
                $number = (new \VnServer\Core\WalletTopup($this->db, $this->coreBridge))->reconcileCallback($number, $invoice);
                if ($number === null) {
                    $this->result(false, 'فاکتور پیدا نشد.', '/client/wallet/topup', 404);
                }
            }
            header('Location: /client/wallet/topup?' . http_build_query(['order' => $number, 'invoice' => $invoice]), true, 303);
            return;
        }
        $order = $this->db->fetchOne(
            "SELECT * FROM vn_orders WHERE order_number = ? AND (core_invoice_num = ? OR core_invoice_num IS NULL) AND payment_method = 'gateway'",
            [$number, $invoice]
        );
        $delivery = new OrderDelivery($this->db, $this->coreBridge);
        if (!$order || !$delivery->confirmCallback($order, $invoice)) {
            $this->result(false, 'پرداخت هنوز تأیید نشده است.', '/client/orders', 409);
        }
        $delivery->recordPayment((int)$order['id']);
        $this->result(true, "پرداخت سفارش $number تأیید شد. وضعیت تحویل را در صفحهٔ پیگیری سفارش‌ها ببینید.", '/client/orders');
    }

    private function result(bool $success, string $message, string $url, int $status = 200): never
    {
        if (Router::isJsonRequest()) {
            Router::json(['success' => $success, 'message' => $message, 'redirect_url' => $url], $status);
        }
        $_SESSION[$success ? 'flash_success' : 'flash_error'] = $message;
        header('Location: ' . $url, true, 303);
        exit;
    }
}
