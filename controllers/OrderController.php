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

class OrderController
{
    private Database $db;
    private PricingEngine $pricingEngine;
    private VenuxCoreBridge $coreBridge;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->pricingEngine = new PricingEngine();
        $this->coreBridge = new VenuxCoreBridge();
    }

    /**
     * صفحه تسویه‌حساب و تایید سفارش (Checkout Page)
     */
    public function checkout(): void
    {
        $productId    = (int)($_GET['product_id'] ?? 1);
        $cpu          = (int)($_GET['cpu'] ?? 2);
        $ramGb        = (int)($_GET['ram_gb'] ?? 4);
        $diskGb       = (int)($_GET['disk_gb'] ?? 40);
        $ips          = (int)($_GET['ips'] ?? 1);
        $diskType     = $_GET['disk_type'] ?? 'nvme';
        $billingCycle = $_GET['billing_cycle'] ?? 'monthly';
        $couponCode   = trim($_GET['coupon'] ?? '');
        $isCustom     = !empty($_GET['is_custom']) && $_GET['is_custom'] !== '0';
        $templateId   = null;
        $billingCycle = is_string($billingCycle) && isset(PricingEngine::BILLING_CYCLES[$billingCycle]) ? $billingCycle : 'monthly';

        // ورود اجباری به پرتال مشتری قبل از تکمیل سفارش (همراه با حفظ پارامترهای خرید)
        if (empty($_SESSION['venux_user']['id']) || empty($_SESSION['venux_core_sso_confirmed_at'])) {
            $_SESSION['pending_order_params'] = $_GET;
            $next = '/order/checkout?' . http_build_query($_GET);
            header('Location: ' . VENUX_SSO_LOGIN_URL . '?next=' . rawurlencode($next));
            exit;
        }

        $product = $this->findAvailableProduct($productId);
        if (!$product) {
            $_SESSION['flash_error'] = 'پلن یا محصول انتخابی در حال حاضر غیرفعال می‌باشد.';
            header('Location: /client/store');
            exit;
        }

        $checkout = \VnServer\Core\ModuleCheckout::for($product['module'], $this->db);
        $registry = new ModuleRegistry($this->db);
        $target = $registry->target($product);
        if (!$target || !$registry->driver($target) || !$checkout->ready()) {
            $this->result(false, 'زیرساخت محصول در دسترس نیست.', '/client/store', 503);
        }

        if (!empty($product['is_onetime'])) {
            $billingCycle = 'monthly';
        }
        $userId = (int)$_SESSION['venux_user']['id'];
        $userToken = $_SESSION['venux_token'] ?? null;

        // استعلام آخرین مانده زنده کیف پول از هسته مرکزی
        $walletBalanceIrr = 0;
        if ($userToken) {
            $verifyRes = $this->coreBridge->verifyToken($userToken);
            if (!empty($verifyRes['success']) && isset($verifyRes['user']['balance_irr'])) {
                $walletBalanceIrr = (int)$verifyRes['user']['balance_irr'];
                $_SESSION['venux_user']['balance_irr'] = $walletBalanceIrr;
            }
        }

        // محاسبه دقیق قیمت در بک‌اند
        $priceData = $this->pricingEngine->calculatePrice(
            $product,
            [
                'cpu'                 => $cpu,
                'ram_gb'              => $ramGb,
                'disk_gb'             => $diskGb,
                'ips'                 => $ips,
                'disk_type'           => $diskType,
                'is_custom'           => $isCustom,
                'pricing_template_id' => $templateId
            ],
            $billingCycle,
            $couponCode ?: null,
            $userId
        );

        try {
            extract($checkout->quote($product, $priceData), EXTR_SKIP);
        } catch (\DomainException $error) {
            $this->result(false, $error->getMessage(), '/client/store', 503);
        }
        $checkoutKey = bin2hex(random_bytes(32));
        $now = time();
        $checkouts = array_filter($_SESSION['order_checkouts'] ?? [], static fn(array $checkout) => $checkout['expires'] >= $now);
        $checkouts[$checkoutKey] = ['expires' => $now + 1800, 'product' => $productId, 'amount' => $priceData['total_irr'], 'custom' => $isCustom];
        $_SESSION['order_checkouts'] = array_slice($checkouts, -20, null, true);
        $currentUser = $_SESSION['venux_user'] ?? [];
        $pageTitle = 'تکمیل سفارش و پرداخت نهایی (' . ($product['name'] ?? 'سرور ابری') . ') | پرتال مشتریان ونوکس';

        require_once dirname(__DIR__) . '/views/client/checkout.php';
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

        $key = $_POST['checkout_key'] ?? '';
        $quote = is_string($key) ? ($_SESSION['order_checkouts'][$key] ?? null) : null;
        if (!$quote || $quote['expires'] < time()) {
            $this->result(false, 'اعتبار فرم سفارش پایان یافته است. دوباره قیمت را بررسی کنید.', '/client/store', 400);
        }

        $order = $this->db->fetchOne('SELECT * FROM vn_orders WHERE checkout_key = ? AND user_id = ?', [$key, $userId]);
        if ($order) {
            $this->continuePayment($order);
        }

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                $this->result(false, 'ورودی سفارش معتبر نیست.', '/client/store', 400);
            }
        }
        $cycle = $_POST['billing_cycle'] ?? '';
        $productId = (int)($_POST['product_id'] ?? 0);
        $product = $this->findAvailableProduct($productId);
        if (!$product || $productId !== $quote['product'] || !isset(PricingEngine::BILLING_CYCLES[$cycle]) || (!empty($product['is_onetime']) && $cycle !== 'monthly')) {
            $this->result(false, 'محصول یا دورهٔ پرداخت معتبر نیست.', '/client/store', 400);
        }

        $registry = new ModuleRegistry($this->db);
        $target = $registry->target($product);
        $driver = $target ? $registry->driver($target) : null;
        $checkout = \VnServer\Core\ModuleCheckout::for($product['module'], $this->db);
        if (!$driver || !$checkout->ready()) {
            $this->result(false, 'زیرساخت محصول در دسترس نیست.', '/client/store', 503);
        }
        $product['server_id'] = (int)$target['id'];
        if ($checkout::NEEDS_EMAIL) {
            $identity = $this->coreBridge->verifyToken($_SESSION['venux_token'] ?? '');
            $email = $identity['user']['email'] ?? '';
            if ((int)($identity['user']['id'] ?? 0) !== $userId || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->result(false, 'برای تحویل سرور یک ایمیل معتبر در حساب ونوکس لازم است.', '/client/profile', 400);
            }
            $product['customer_email'] = $email;
        }

        $custom = !empty($_POST['is_custom']);
        if ($custom !== $quote['custom']) {
            $this->result(false, 'نوع سفارش تغییر کرده است. قیمت را دوباره بررسی کنید.', '/client/store', 409);
        }
        $specs = ['is_custom' => $custom];
        if ($custom) {
            $group = $this->db->fetchOne(
                'SELECT t.id FROM vn_product_groups g JOIN vn_pricing_templates t ON t.id = g.custom_pricing_template_id
                 WHERE g.id = ? AND g.is_active = 1 AND g.allow_custom_specs = 1 AND t.is_active = 1',
                [$product['group_id']]
            );
            if (!$group || !in_array($_POST['disk_type'] ?? '', ['ssd', 'nvme'], true)) {
                $this->result(false, 'طرح سفارشی یا نوع دیسک معتبر نیست.', '/client/store', 400);
            }
            $specs['pricing_template_id'] = (int)$group['id'];
            $specs['disk_type'] = $_POST['disk_type'];
            foreach (['cpu', 'ram_gb', 'disk_gb', 'ips'] as $field) {
                $number = filter_var($_POST[$field] ?? '', FILTER_VALIDATE_INT);
                if ($number === false || $number < 1) {
                    $this->result(false, 'مقادیر منابع باید عدد صحیح مثبت باشند.', '/client/store', 400);
                }
                $specs[$field] = $number;
            }
        }

        $name = trim($_POST['server_name'] ?? '');
        $hostname = strtolower(trim($_POST['hostname'] ?? ''));
        $name = $checkout->serverName($name, $product);
        if ($name === '' || strlen($name) > 150 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
            $this->result(false, 'نام سرور معتبر نیست.', '/client/store', 400);
        }
        try {
            [$os, $osId] = $checkout->operatingSystem($product, $hostname);
        } catch (\DomainException $error) {
            $this->result(false, $error->getMessage(), '/client/store', 400);
        }
        $coupon = trim($_POST['coupon_code'] ?? '');
        $calc = $this->pricingEngine->calculatePrice($product, $specs, $cycle, $coupon ?: null, $userId);
        if ($coupon !== '' && empty($calc['coupon_valid'])) {
            $this->result(false, $calc['coupon_message'] ?? 'کوپن معتبر نیست.', '/client/store', 400);
        }
        foreach (['cpu', 'ram_gb', 'disk_gb', 'ips'] as $field) {
            if ($custom && $specs[$field] !== $calc['specs'][$field]) {
                $this->result(false, 'منابع درخواستی از حدود محصول خارج است.', '/client/store', 400);
            }
        }
        if ($custom) {
            $diskKey = $specs['disk_type'] === 'ssd' ? 'disk_ssd_gb' : 'disk_nvme_gb';
            $rates = $this->pricingEngine->getActiveRates();
            foreach (['cpu' => 'cpu_core', 'ram_gb' => 'ram_gb', 'disk_gb' => $diskKey, 'ips' => 'extra_ip'] as $field => $rateKey) {
                $rate = $rates[$rateKey] ?? [];
                $value = $field === 'ips' ? $specs[$field] - 1 : $specs[$field];
                $min = (int)($rate['min_value'] ?? 0);
                if (($field !== 'ips' || $value > 0) && ($value < $min || $value > (int)($rate['max_value'] ?? PHP_INT_MAX)
                    || ($value - $min) % max(1, (int)($rate['step_value'] ?? 1)) !== 0)) {
                    $this->result(false, 'مقدار یا گام منابع با محدودیت فروش تطبیق ندارد.', '/client/store', 400);
                }
            }
        }
        $specs = array_replace($specs, $calc['specs'], [
            'server_name' => $name, 'hostname' => $hostname ?: null, 'os_template' => $osId ? (string)$osId : null, 'os_family' => $os['family'] ?? null,
        ]);
        if ($driver instanceof \VnServer\Modules\Pterodactyl\PterodactylModule) {
            try {
                $product['module_config'] = json_encode($driver->prepareModuleConfig($product), JSON_THROW_ON_ERROR);
                $providerError = null;
            } catch (\DomainException $error) {
                $providerError = $error->getMessage();
            }
        } else {
            $providerError = $driver->validateProvisioning($product, $specs);
        }
        if ($providerError !== null) {
            $this->result(false, $providerError, '/client/store', 503);
        }
        $amount = $calc['total_irr'] + (int)($os['price_extra_irr'] ?? 0);
        if ($amount !== (int)$quote['amount']) {
            $this->result(false, 'قیمت سفارش تغییر کرده است. قیمت جدید را تأیید کنید.', '/order/checkout?' . http_build_query([
                'product_id' => $productId, 'os_template' => $os['slug'] ?? '',
                'billing_cycle' => $cycle, 'coupon' => $coupon,
            ] + array_intersect_key($_POST, array_flip(['is_custom', 'cpu', 'ram_gb', 'disk_gb', 'ips', 'disk_type']))), 409);
        }
        $free = $amount === 0 && (!empty($calc['is_free']) || $calc['coupon_discount_irr'] > 0);
        if (!$free && ($amount < 10000 || $amount % 10 !== 0)) {
            $this->result(false, 'مبلغ سفارش برای درگاه معتبر نیست. قیمت را با پشتیبانی بررسی کنید.', '/client/store', 400);
        }

        $this->db->beginTransaction();
        try {
            $this->db->query('INSERT INTO vn_users (id) VALUES (?) ON DUPLICATE KEY UPDATE id = VALUES(id)', [$userId]);
            $this->db->fetchOne('SELECT id FROM vn_users WHERE id = ? FOR UPDATE', [$userId]);
            // Serialize stock, hostname and coupon reservations across concurrent checkouts.
            $lockedTarget = $this->db->fetchOne('SELECT * FROM vn_module_servers WHERE id = ? FOR UPDATE', [$target['id']]);
            $capacity = (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM vn_orders WHERE status IN ('pending_payment', 'processing') AND COALESCE(delivery_state, '') <> 'payment_expired' AND JSON_UNQUOTE(JSON_EXTRACT(product_snapshot, '$.server_id')) = ?",
                [(string)$target['id']]
            ) + (int)$this->db->fetchColumn(
                "SELECT COUNT(*) FROM vn_services WHERE module_server_id = ? AND status IN ('active', 'suspended')",
                [$target['id']]
            );
            if (!$lockedTarget || $lockedTarget['status'] !== 'active' || $capacity >= (int)$lockedTarget['max_accounts']) {
                throw new \DomainException('ظرفیت پنل برای سفارش جدید کافی نیست.');
            }
            if ($hostname !== '' && ($this->db->fetchOne(
                "SELECT id FROM vn_services WHERE hostname = ? AND status <> 'terminated' LIMIT 1", [$hostname]
            ) || $this->db->fetchOne(
                "SELECT id FROM vn_orders WHERE status IN ('pending_payment', 'processing') AND COALESCE(delivery_state, '') <> 'payment_expired' AND JSON_UNQUOTE(JSON_EXTRACT(specs, '$.hostname')) = ? LIMIT 1", [$hostname]
            ))) {
                throw new \DomainException('نام میزبان قبلاً رزرو شده است.');
            }

            $discount = $calc['coupon_code']
                ? $this->db->fetchOne('SELECT * FROM vn_discounts WHERE code = ? FOR UPDATE', [$calc['coupon_code']])
                : null;
            if ($calc['coupon_code']) {
                $checked = $this->pricingEngine->validateCoupon($calc['coupon_code'], $calc['subtotal_irr'], $userId, $productId);
                $reserved = $discount ? count($this->db->fetchAll(
                    "SELECT id FROM vn_orders WHERE discount_id = ? AND status = 'pending_payment' AND COALESCE(delivery_state, '') <> 'payment_expired' FOR UPDATE", [$discount['id']]
                )) : 0;
                if (!empty($discount['first_order_only']) && $this->db->fetchOne(
                    "SELECT id FROM vn_orders WHERE user_id = ? AND status IN ('pending_payment', 'processing', 'completed') AND COALESCE(delivery_state, '') <> 'payment_expired' LIMIT 1 FOR UPDATE",
                    [$userId]
                )) {
                    throw new \DomainException('قبلاً برای این حساب سفارشی ثبت شده است.');
                }
                if (!$discount || !$checked['valid'] || (int)($checked['discount_amount_irr'] ?? -1) !== $calc['coupon_discount_irr']
                    || ((int)$discount['usage_limit'] > 0 && $reserved + (int)$discount['times_used'] >= (int)$discount['usage_limit'])) {
                    throw new \DomainException('اعتبار یا ظرفیت کوپن تغییر کرده است.');
                }
            }
            $id = $this->db->insert('vn_orders', [
                'order_number' => 'ORD-' . bin2hex(random_bytes(16)),
                'checkout_key' => $key,
                'user_id' => $userId,
                'product_id' => $productId,
                'product_snapshot' => json_encode($product, JSON_THROW_ON_ERROR),
                'billing_cycle' => $cycle,
                'specs' => json_encode($specs, JSON_THROW_ON_ERROR),
                'subtotal_irr' => $calc['subtotal_irr'] + (int)($os['price_extra_irr'] ?? 0),
                'discount_id' => $discount['id'] ?? null,
                'discount_amount_irr' => $calc['coupon_discount_irr'],
                'total_amount_irr' => $amount,
                'payment_method' => $free ? 'free' : 'gateway',
            ]);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            $existing = $this->db->fetchOne('SELECT * FROM vn_orders WHERE checkout_key = ? AND user_id = ?', [$key, $userId]);
            if ($existing) {
                $this->continuePayment($existing);
            }
            if ($error instanceof \DomainException) {
                $this->result(false, $error->getMessage(), '/client/store', 409);
            }
            throw $error;
        }

        $this->continuePayment($this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ?', [$id]));
    }

    private function findAvailableProduct(int $productId): ?array
    {
        return $this->db->fetchOne(
            'SELECT p.* FROM vn_products p LEFT JOIN vn_product_groups g ON g.id = p.group_id
             WHERE p.id = ? AND p.is_active = 1 AND (p.group_id IS NULL OR g.is_active = 1)',
            [$productId]
        );
    }

    public function resumePayment(array $params): void
    {
        \VnServer\Core\Csrf::check();
        $order = $this->db->fetchOne(
            'SELECT * FROM vn_orders WHERE id = ? AND user_id = ? AND checkout_key IS NOT NULL',
            [(int)$params['id'], (int)($_SESSION['venux_user']['id'] ?? 0)]
        );
        if (!$order) {
            $this->result(false, 'سفارش یافت نشد.', '/client/invoices', 404);
        }
        $this->continuePayment($order);
    }

    private function continuePayment(array $order): never
    {
        $reference = $order['order_number'];
        if ($order['status'] !== 'pending_payment') {
            $this->result(true, "وضعیت سفارش $reference را در فاکتورها ببینید.", '/client/invoices');
        }
        if ($order['payment_method'] === 'free') {
            $delivery = new OrderDelivery($this->db, $this->coreBridge);
            $delivery->recordPayment((int)$order['id']);
            $this->result(true, "سفارش $reference در صف تحویل است.", '/client/invoices');
        }
        if ($order['delivery_state'] === 'payment_expired') {
            $this->result(false, "مهلت فاکتور سفارش $reference پایان یافته است. اگر پرداخت کرده‌اید، نتیجه در همین پنل ثبت می‌شود.", '/client/invoices', 409);
        }
        if ($order['core_invoice_num']) {
            $this->result(true, "فاکتور سفارش $reference صادر شده است.", $this->paymentUrl($order['core_invoice_num']));
        }
        $response = $this->coreBridge->createInvoice(
            (int)$order['total_amount_irr'],
            "Order $reference",
            VNSERVER_BASE_URL . '/order/callback',
            $reference,
            $_SESSION['venux_token'] ?? null,
            (int)$order['user_id'],
            $reference
        );
        $invoice = $response['invoice'] ?? [];
        if (empty($response['success']) || empty($invoice['invoice_num'])) {
            $this->result(false, "صدور فاکتور سفارش $reference تأیید نشد. برای ادامه همین فرم را دوباره ارسال کنید.", '/client/invoices', 503);
        }
        $this->db->update('vn_orders', ['core_invoice_num' => $invoice['invoice_num']], 'id = ? AND core_invoice_num IS NULL', [$order['id']]);
        $this->result(true, "فاکتور سفارش $reference صادر شد.", $this->paymentUrl($invoice['invoice_num']));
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
        if (str_starts_with($number, 'INV-REN-')) {
            (new ClientController())->confirmRenewal($number, $invoice);
        }
        if (preg_match('/^WALLET-[a-f0-9]{32}$/D', $number) && preg_match('/^INV-[a-f0-9]{32}$/D', $invoice)) {
            header('Location: /client/wallet/topup?' . http_build_query(['order' => $number, 'invoice' => $invoice]), true, 303);
            return;
        }
        $order = $this->db->fetchOne(
            "SELECT * FROM vn_orders WHERE order_number = ? AND core_invoice_num = ? AND payment_method = 'gateway'",
            [$number, $invoice]
        );
        $delivery = new OrderDelivery($this->db, $this->coreBridge);
        if (!$order || !$delivery->gatewayPaid($order)) {
            $this->result(false, 'پرداخت هنوز تأیید نشده است.', '/client/invoices', 409);
        }
        $delivery->recordPayment((int)$order['id']);
        $this->result(true, "پرداخت سفارش $number تأیید شد. وضعیت تحویل در فاکتورها قابل پیگیری است.", '/client/invoices');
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
