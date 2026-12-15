<?php
/**
 * vnserver - Client Portal & Customer Operations Controller
 * مدیریت داشبورد کاربر، سرویس‌های فعال، اکشن‌های سرور (ریبوت/کنسول) و سامانه تیکتینگ
 */

namespace VnServer\Controllers;

use VnServer\Core\Database;
use VnServer\Core\Csrf;
use VnServer\Core\AccountCaptcha;
use VnServer\Core\PricingEngine;
use VnServer\Core\PageWindow;
use VnServer\Core\VenuxCoreBridge;
use VnServer\Core\Router;

class ClientController
{
    private Database $db;
    private VenuxCoreBridge $coreBridge;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->coreBridge = new VenuxCoreBridge();
    }

    /**
     * بررسی احراز هویت مشتری
     */
    private function requireAuth(): int
    {
        $next = $_SERVER['REQUEST_URI'] ?? '/client';
        if (empty($_SESSION['venux_user']['id']) || empty($_SESSION['venux_core_sso_confirmed_at'])) {
            header('Location: /auth/login?next=' . rawurlencode($next));
            exit;
        }
        return (int)$_SESSION['venux_user']['id'];
    }

    public function startLogin(): void
    {
        $this->accountForm(false);
    }

    public function startRegister(): void
    {
        $this->accountForm(true);
    }

    private function accountForm(bool $register): void
    {
        header('Cache-Control: no-store');
        $next = $this->accountNext();
        $captchaAction = $register ? 'register' : 'login';
        $browser = $_SESSION['venux_browser_check'] ?? [];
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && self::acceptsBrowserCallback()
            && ($browser['expires'] ?? 0) <= time()) {
            $this->checkCoreBrowser($next, $register ? '/auth/register' : '/auth/login');
            return;
        }
        $fields = [];
        $error = '';
        $notice = $_SESSION['account_notice'] ?? '';
        unset($_SESSION['account_notice']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::check();
            $password = $this->formValue('password');
            if ($register) {
                foreach (['username', 'display_name', 'email', 'phone'] as $name) {
                    $fields[$name] = trim($this->formValue($name));
                }
                $fields['phone'] = self::asciiDigits($fields['phone']);
            } else {
                $fields['identifier'] = trim($this->formValue('identifier'));
            }

            $captchaValid = AccountCaptcha::consume(
                $captchaAction,
                $this->formValue('captcha_id'),
                self::asciiDigits(trim($this->formValue('captcha_answer')))
            );
            if ($this->formValue('refresh_captcha') === '1') {
                $captcha = AccountCaptcha::issue($captchaAction);
                require __DIR__ . '/../views/client/auth.php';
                return;
            }
            $state = bin2hex(random_bytes(32));
            $handoff = $this->coreBridge->canCreateBrowserSession()
                && !empty($browser['challenge']) && $browser['expires'] > time()
                ? ['browser_handoff' => ['redirect_uri' => $this->coreBridge->browserCallback(),
                    'browser_challenge' => $browser['challenge'], 'state' => $state]]
                : [];
            if (!$captchaValid) {
                $result = ['message' => 'کد تصویر اشتباه است یا مهلت آن تمام شده است. کد جدید را وارد کنید.'];
            } elseif ($this->coreBridge->canCreateBrowserSession()
                && !empty($browser['challenge']) && $browser['expires'] <= time()) {
                $_SESSION['account_notice'] = 'مهلت فرم تمام شد. لطفاً اطلاعات ورود را دوباره وارد کنید.';
                $this->checkCoreBrowser($next, $register ? '/auth/register' : '/auth/login');
                return;
            } elseif ($register) {
                $result = $password === $this->formValue('password_confirmation')
                    ? $this->coreBridge->register($fields + ['password' => $password], $handoff)
                    : ['message' => 'رمز عبور و تکرار آن یکسان نیستند.'];
            } else {
                $result = $this->coreBridge->login($fields['identifier'], $password, $handoff);
            }

            if (($result['success'] ?? false) === true) {
                $token = $result['token_data']['token'] ?? '';
                if (is_string($token) && $token !== '' && $this->openAccountSession($token)) {
                    $code = $result['browser_handoff']['code'] ?? null;
                    if ($handoff && is_string($code) && preg_match('/^[a-f0-9]{64}$/D', $code)) {
                        $_SESSION['venux_handoff'] = ['state' => $state, 'next' => $next, 'expires' => time() + 90];
                        $this->sendCoreHandoff($code, $state);
                        return;
                    }
                    if ($handoff) {
                        error_log('Venux SSO: Core did not issue a browser handoff.');
                    }
                    header('Location: ' . $next, true, 303);
                    return;
                }
                if ($register) {
                    $_SESSION['account_notice'] = 'حساب ساخته شد. برای ادامه وارد شوید.';
                    header('Location: /auth/login?' . http_build_query(['next' => $next]), true, 303);
                    return;
                }
            }
            $error = !empty($result['success'])
                ? 'نشست ورود ایجاد نشد. دوباره تلاش کنید.'
                : ($result['message'] ?? 'درخواست حساب انجام نشد.');
        }
        $captcha = AccountCaptcha::issue($captchaAction);
        require __DIR__ . '/../views/client/auth.php';
    }

    private function formValue(string $name): string
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? $value : '';
    }

    public static function shouldCheckPublicSession(): bool
    {
        return self::acceptsBrowserCallback() && empty($_SESSION['venux_user']) && empty($_SESSION['venux_sso_paused'])
            && ($_SESSION['venux_sso_retry_at'] ?? 0) <= time();
    }

    private static function acceptsBrowserCallback(): bool
    {
        $site = parse_url(VNSERVER_BASE_URL);
        $host = ($site['host'] ?? '') . (isset($site['port']) ? ':' . $site['port'] : '');
        return ($site['scheme'] ?? '') === 'https' && $host !== ''
            && strcasecmp($_SERVER['HTTP_HOST'] ?? '', $host) === 0;
    }

    public function checkPublicSession(): void
    {
        header('Cache-Control: no-store');
        $next = $this->accountNext('/');
        if (str_starts_with($next, '/auth/')) {
            $next = '/';
        }
        if (!self::shouldCheckPublicSession()) {
            header('Location: ' . $next, true, 303);
            return;
        }
        $_SESSION['venux_sso_retry_at'] = time() + 30;
        $this->checkCoreBrowser($next, null);
    }

    private function checkCoreBrowser(string $next, ?string $form): void
    {
        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(32));
        $now = time();
        $flows = array_filter($_SESSION['venux_sso_flows'] ?? [], static fn(array $flow): bool => $flow['expires'] > $now);
        $flows[$state] = ['next' => $next, 'form' => $form, 'verifier' => $verifier, 'expires' => $now + 120];
        $_SESSION['venux_sso_flows'] = array_slice($flows, -8, null, true);
        session_write_close();
        header('Location: ' . $this->coreBridge->browserSessionUrl() . '?' . http_build_query([
            'prompt' => 'none',
            'redirect_uri' => $this->coreBridge->browserCallback(),
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ]), true, 303);
    }

    private function sendCoreHandoff(string $code, string $state): void
    {
        $url = $this->coreBridge->browserSessionUrl();
        $callback = $this->coreBridge->browserCallback();
        $nonce = base64_encode(random_bytes(18));
        header('Referrer-Policy: origin');
        header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self' "
            . $url . "; script-src 'nonce-" . $nonce . "'");
        session_write_close();
        require __DIR__ . '/../views/client/core_handoff.php';
    }

    private static function asciiDigits(string $value): string
    {
        return strtr($value, array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        ));
    }

    private function accountNext(string $default = '/client'): string
    {
        $next = $_GET['next'] ?? $default;
        if (!is_string($next) || !preg_match('~^/(?!/)[^\\\\\x00-\x20\x7f]*$~D', $next)) {
            $next = $default;
        }

        return $next;
    }

    public function forgotPassword(): void
    {
        header('Cache-Control: no-store');
        $next = $this->accountNext();
        $query = '?' . http_build_query(['next' => $next]);
        $url = '/auth/forgot-password' . $query;
        $flow = $_SESSION['account_reset'] ?? [];
        if (($flow['expires'] ?? 0) <= time()) {
            unset($_SESSION['account_reset']);
            $flow = [];
        }
        $step = isset($flow['token']) ? 'complete_reset' : (isset($flow['id']) ? 'verify_otp' : 'request_otp');
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::check();
            $action = $this->formValue('action');
            if ($action === 'restart') {
                unset($_SESSION['account_reset']);
                header('Location: ' . $url, true, 303);
                return;
            }
            $password = $this->formValue('new_password');
            $result = match (true) {
                $action !== $step => ['message' => 'مرحلهٔ بازیابی تغییر کرده است. فرم را دوباره تکمیل کنید.'],
                $step === 'request_otp' => $this->coreBridge->resetPassword($step, [
                    'identifier' => trim($this->formValue('identifier')),
                    'channel' => $this->formValue('channel'),
                ]),
                $step === 'verify_otp' => $this->coreBridge->resetPassword($step, [
                    'request_id' => $flow['id'],
                    'code' => self::asciiDigits(trim($this->formValue('code'))),
                ]),
                $password !== $this->formValue('password_confirmation') => [
                    'message' => 'رمز عبور و تکرار آن یکسان نیستند.',
                ],
                default => $this->coreBridge->resetPassword($step, [
                    'reset_token' => $flow['token'],
                    'new_password' => $password,
                ]),
            };

            if (($result['success'] ?? false) === true) {
                if ($step === 'request_otp' && (int)($result['request_id'] ?? 0) > 0) {
                    $_SESSION['account_reset'] = [
                        'id' => (int)$result['request_id'],
                        'destination' => (string)($result['masked_destination'] ?? ''),
                        'expires' => time() + max(1, (int)($result['expires_in_seconds'] ?? 300)),
                    ];
                    header('Location: ' . $url, true, 303);
                    return;
                }
                if ($step === 'verify_otp' && !empty($result['reset_token'])) {
                    $_SESSION['account_reset'] = ['token' => $result['reset_token'], 'expires' => time() + 900];
                    header('Location: ' . $url, true, 303);
                    return;
                }
                if ($step === 'complete_reset') {
                    unset($_SESSION['account_reset'], $_SESSION['venux_user'], $_SESSION['venux_token'],
                        $_SESSION['venux_core_sso_confirmed_at'], $_SESSION['wallet_topups']);
                    $_SESSION['account_notice'] = 'رمز عبور تغییر کرد. با رمز جدید وارد شوید.';
                    header('Location: /auth/login' . $query, true, 303);
                    return;
                }
            }
            $error = $result['message'] ?? 'بازیابی انجام نشد. دوباره تلاش کنید.';
        }
        require __DIR__ . '/../views/client/forgot_password.php';
    }

    public function walletTopup(): void
    {
        $this->requireAuth();
        header('Cache-Control: no-store');
        $token = (string)($_SESSION['venux_token'] ?? '');
        $error = '';
        $amount = '';
        $balance = null;
        $invoiceStatus = '';
        $invoice = $_GET['invoice'] ?? '';
        $order = $_GET['order'] ?? '';
        if (is_string($invoice) && is_string($order) && preg_match('/^INV-[a-f0-9]{32}$/D', $invoice)
            && preg_match('/^WALLET-[a-f0-9]{32}$/D', $order) && $token !== '') {
            $status = $this->coreBridge->getInvoiceStatus($invoice, $token);
            if (($status['success'] ?? false) === true && ($status['client_order_id'] ?? '') === $order) {
                $invoiceStatus = match ($status['status'] ?? '') {
                    'paid' => 'پرداخت تأیید شد و کیف پول شارژ شد.',
                    'expired' => 'مهلت پرداخت فاکتور تمام شده است.',
                    'failed', 'canceled', 'cancelled' => 'پرداخت انجام نشد.',
                    default => 'پرداخت هنوز تأیید نشده است.',
                };
            } else {
                $error = 'وضعیت این فاکتور قابل تأیید نیست. برای استعلام دوباره صفحه را تازه‌سازی کنید.';
            }
        }

        $intents = array_filter($_SESSION['wallet_topups'] ?? [], static fn(array $intent): bool => $intent['expires'] > time());
        $key = $this->formValue('request_key');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::check();
            $amount = self::asciiDigits(trim($this->formValue('amount')));
            $toman = filter_var($amount, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1000, 'max_range' => intdiv(PHP_INT_MAX, 10)],
            ]);
            if (!isset($intents[$key])) {
                $error = 'مهلت این فرم تمام شده است. دوباره مبلغ را وارد کنید.';
            } elseif ($toman === false) {
                $error = 'مبلغ را به تومان کامل و حداقل ۱٬۰۰۰ تومان وارد کنید.';
            } elseif (isset($intents[$key]['amount']) && $intents[$key]['amount'] !== $toman) {
                unset($intents[$key]);
                $error = 'مبلغ درخواست قبلی تغییر کرده است. برای مبلغ جدید دوباره ادامه دهید.';
            } elseif ($token === '') {
                $error = 'برای شارژ کیف پول دوباره وارد حساب شوید.';
            } else {
                $intents[$key]['amount'] = $toman;
                $_SESSION['wallet_topups'] = $intents;
                $result = $this->coreBridge->createInvoice(
                    $toman * 10, 'شارژ کیف پول ونوکس سرور', VNSERVER_BASE_URL . '/order/callback',
                    $key, $token, idempotencyKey: $key, paymentKind: 'wallet_topup'
                );
                $number = $result['invoice_num'] ?? '';
                if (($result['success'] ?? false) === true && is_string($number) && preg_match('/^INV-[a-f0-9]{32}$/D', $number)) {
                    header('Location: ' . VENUX_CORE_URL . '/pay.php?' . http_build_query(['invoice' => $number]), true, 303);
                    return;
                }
                $error = $result['message'] ?? 'فاکتور شارژ صادر نشد. دوباره تلاش کنید.';
            }
        }
        if (!isset($intents[$key])) {
            $key = 'WALLET-' . bin2hex(random_bytes(16));
            $intents[$key] = ['expires' => time() + 1800];
        }
        $_SESSION['wallet_topups'] = array_slice($intents, -10, null, true);

        if ($token !== '') {
            $profile = $this->coreBridge->verifyToken($token);
            if ((int)($profile['user']['id'] ?? 0) === (int)$_SESSION['venux_user']['id']) {
                $_SESSION['venux_user'] = $profile['user'];
                $balance = $profile['user']['balance_irr'] ?? null;
            }
        }
        require __DIR__ . '/../views/client/wallet_topup.php';
    }

    public function authCallback(): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $code = $_GET['code'] ?? '';
        $state = $_GET['state'] ?? '';
        $handoff = $_SESSION['venux_handoff'] ?? [];
        if (is_string($state) && isset($handoff['state']) && hash_equals($handoff['state'], $state)) {
            unset($_SESSION['venux_handoff']);
            if (($handoff['expires'] ?? 0) < time() || ($_GET['session'] ?? '') !== 'created') {
                error_log('Venux SSO: Core browser handoff did not complete.');
            }
            header('Location: ' . $handoff['next'], true, 303);
            return;
        }
        $flow = [];
        if (is_string($state) && preg_match('/^[a-f0-9]{64}$/D', $state)) {
            $legacyFlow = $_SESSION['venux_sso'] ?? [];
            $flow = $_SESSION['venux_sso_flows'][$state] ?? [];
            if (!$flow && hash_equals($legacyFlow['state'] ?? '', $state)) {
                $flow = $legacyFlow;
            }
        }
        if (($flow['expires'] ?? 0) < time()) {
            $_SESSION['flash_error'] = 'درخواست ورود معتبر نیست. لطفاً دوباره وارد شوید.';
            header('Location: /');
            exit;
        }

        unset($_SESSION['venux_sso_flows'][$state], $_SESSION['venux_sso']);
        if (array_key_exists('form', $flow)) {
            $challenge = $_GET['browser_challenge'] ?? '';
            $validChallenge = is_string($challenge) && preg_match('/^[a-f0-9]{64}$/D', $challenge);
            $_SESSION['venux_browser_check'] = ['challenge' => $validChallenge ? $challenge : '',
                'expires' => time() + ($validChallenge ? 840 : 120)];
        }
        $exchange = is_string($code) && preg_match('/^[a-f0-9]{64}$/D', $code)
            && empty($_SESSION['venux_sso_paused'])
            ? $this->coreBridge->exchangeCode($code, $flow['verifier'] ?? null) : [];
        $token = ($exchange['success'] ?? false) === true
            ? ($exchange['token_data']['token'] ?? $exchange['token'] ?? $exchange['access_token'] ?? '')
            : '';
        if (is_string($token) && $token !== '' && $this->openAccountSession($token)) {
            header('Location: ' . $flow['next'], true, 303);
            return;
        }
        if (array_key_exists('form', $flow)) {
            $destination = $flow['form'] === null ? $flow['next']
                : $flow['form'] . '?' . http_build_query(['next' => $flow['next']]);
            header('Location: ' . $destination, true, 303);
            return;
        }
        if (!is_string($token) || $token === '') {
            $_SESSION['flash_error'] = 'تبادل کد ورود با هسته ونوکس انجام نشد. لطفاً از دکمه ورود دوباره شروع کنید.';
            header('Location: /');
            exit;
        }

        $_SESSION['flash_error'] = 'اعتبارسنجی توکن با شکست مواجه شد. لطفاً مجدداً وارد شوید.';
        header('Location: /');
    }

    private function openAccountSession(string $token): bool
    {
        $res = $this->coreBridge->verifyToken($token);
        if (!empty($res['success']) && !empty($res['user']['id'])) {
            session_regenerate_id(true);
            unset($_SESSION['account_reset'], $_SESSION['wallet_topups'], $_SESSION['csrf'],
                $_SESSION['venux_sso_paused'], $_SESSION['venux_sso_flows'], $_SESSION['venux_handoff']);
            $_SESSION['venux_core_sso_confirmed_at'] = time();
            $_SESSION['venux_token'] = $token;
            $_SESSION['venux_user']  = $res['user'];
            try {
                $this->db->query(
                    'INSERT INTO vn_users (id, username, display_name, email, phone, last_vnserver_login_at) VALUES (?, ?, ?, ?, ?, NOW())
                     ON DUPLICATE KEY UPDATE username = VALUES(username), display_name = VALUES(display_name),
                         email = VALUES(email), phone = VALUES(phone), last_vnserver_login_at = NOW()',
                    [(int)$res['user']['id'], $res['user']['username'] ?? null, $res['user']['display_name'] ?? null,
                        $res['user']['email'] ?? null, $res['user']['phone'] ?? null]
                );
            } catch (\Throwable $error) {
                error_log('Local profile contact synchronization failed');
            }
            return true;
        }

        return false;
    }

    /**
     * خروج از حساب کاربری
     */
    public function logout(): void
    {
        Csrf::check();
        $_SESSION = ['venux_sso_paused' => true];
        session_regenerate_id(true);
        header('Location: /');
        exit;
    }

    /**
     * فروشگاه سرویس‌های جدید (Store / New Order)
     */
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
        require_once dirname(__DIR__) . '/views/client/store.php';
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
        require_once dirname(__DIR__) . '/views/client/store_custom.php';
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
    public function dashboard(): void
    {
        $userId = $this->requireAuth();
        $userToken = $_SESSION['venux_token'] ?? '';

        // به‌روزرسانی زنده موجودی کیف پول از هسته
        if ($userToken) {
            $vRes = $this->coreBridge->verifyToken($userToken);
            if (!empty($vRes['success']) && isset($vRes['user']['balance_irr'])) {
                $_SESSION['venux_user']['balance_irr'] = (int)$vRes['user']['balance_irr'];
            }
        }

        $servicesCount = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services` WHERE `user_id` = ? AND `status` = 'active'", [$userId]);
        $ticketsCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_tickets` WHERE `user_id` = ? AND `status` != 'closed'", [$userId]);
        $unpaidInvoicesCount = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_invoices` WHERE `user_id` = ? AND `status` = 'unpaid'", [$userId]);
        $totalInvoicesCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_invoices` WHERE `user_id` = ?", [$userId]);

        $upcoming = $this->db->fetchAll("SELECT id, server_name, next_due_date FROM vn_services
            WHERE user_id = ? AND is_recurring = 1 AND status IN ('active','suspended')
            AND next_due_date <= CURDATE() + INTERVAL 7 DAY ORDER BY next_due_date, id LIMIT 5", [$userId]);
        $recentServices = $this->db->fetchAll("
            SELECT s.*, p.name as product_name, p.category 
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            WHERE s.user_id = ? AND s.status <> 'terminated'
            ORDER BY s.id DESC LIMIT 5
        ", [$userId]);

        $recentTickets = $this->db->fetchAll("
            SELECT * FROM `vn_tickets` WHERE `user_id` = ? ORDER BY `updated_at` DESC LIMIT 5
        ", [$userId]);

        $latestNews = $this->db->fetchAll("
            SELECT * FROM `vn_news` WHERE `is_published` = 1 ORDER BY `is_pinned` DESC, `id` DESC LIMIT 3
        ");

        $currentUser = $_SESSION['venux_user'] ?? [];
        require_once dirname(__DIR__) . '/views/client/dashboard.php';
    }

    /**
     * لیست تمام سرویس‌های کاربر
     */
    public function services(): void
    {
        $userId = $this->requireAuth();

        $window = new PageWindow($_GET['page'] ?? null);
        $services = $window->rows($this->db->fetchAll("
            SELECT s.*, p.name as product_name, p.category, p.pricing_mode
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            WHERE s.user_id = ? AND s.status <> 'terminated'
            ORDER BY s.id DESC " . $window->limitSql(), [$userId]));

        require_once dirname(__DIR__) . '/views/client/services.php';
    }

    /**
     * مشاهده جزئیات یک سرور و ابزارهای کنترلی (کنسول VNC، ریبوت و ...)
     */
    public function serviceDetail(array $params): void
    {
        $userId = $this->requireAuth();
        $serviceId = (int)($params['id'] ?? 0);

        $service = $this->db->fetchOne("
            SELECT s.*, p.name as product_name, p.category, p.pricing_mode, p.disk_type, p.module_config
            FROM `vn_services` s
            JOIN `vn_products` p ON s.product_id = p.id
            WHERE s.id = ? AND s.user_id = ? AND s.status <> 'terminated'
        ", [$serviceId, $userId]);

        if (!$service) {
            $_SESSION['flash_error'] = 'سرویس مورد نظر یافت نشد.';
            header('Location: /client/services');
            exit;
        }

        $specs = json_decode($service['specs'] ?? '{}', true) ?: [];
        if ($service['module'] !== 'manual' && !\VnServer\Core\ModuleRegistry::supportsResourceResize($service['module'])) {
            $displaySpecs = json_decode($service['display_specs'] ?? '', true);
            if (is_array($displaySpecs)) {
                foreach (['cpu', 'ram_gb', 'disk_gb'] as $key) {
                    if (isset($displaySpecs[$key]) && is_int($displaySpecs[$key]) && $displaySpecs[$key] > 0) {
                        $specs[$key] = $displaySpecs[$key];
                    }
                }
            }
        }
        $moduleData = \VnServer\Core\ServiceCredentials::reveal(json_decode($service['module_data'] ?? '{}', true) ?: []);

        // بارگذاری ماژول درایور جهت استخراج دکمه‌های کنترلی فرانت‌اند
        $moduleInstance = (new \VnServer\Core\ModuleRegistry($this->db))->forService($service);
        $clientActions = [];
        if ($moduleInstance && empty($service['pending_operation']) && $service['status'] === 'active') {
            $clientActions = $moduleInstance->getClientActions($service);
        }

        $renewalInfo = null;
        if ($service['is_recurring']) {
            $invoice = $this->db->fetchOne("SELECT amount_irr, status FROM vn_invoices WHERE service_id = ? AND user_id = ?
                AND due_date = ? AND type = 'renewal' AND status IN ('unpaid','paid') ORDER BY id DESC LIMIT 1",
                [$serviceId, $userId, $service['next_due_date']]);
            try {
                $quote = $invoice ? null : (new PricingEngine())->renewalQuote($service);
                if ($invoice || PricingEngine::payable($quote['total_irr'], $quote['is_free'])) {
                    $renewalInfo = ['amount' => $invoice['amount_irr'] ?? $quote['total_irr'],
                        'label' => $invoice ? ($invoice['status'] === 'paid' ? 'پرداخت شده، در انتظار اعمال' : 'فاکتور تمدید')
                            : ($service['renewal_override_irr'] !== null ? 'نرخ ثابت تمدید' : 'برآورد تمدید با نرخ امروز')];
                }
            } catch (\Throwable $error) {
                error_log("Renewal estimate unavailable for service $serviceId");
            }
        }
        $page = \VnServer\Core\ServicePage::for($service['module'], $this->db);
        header('Cache-Control: no-store');
        extract($page->context($moduleInstance, $service, $userId), EXTR_SKIP);
        require_once dirname(__DIR__) . '/views/client/service_detail.php';
    }

    /**
     * اجرای دستور کاربر روی سرور (Reboot, Stop, Start, ...)
     */
    public function performServiceAction(array $params): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $serviceId = (int)($params['id'] ?? 0);
        $action = $params['action'] ?? '';

        $service = $this->db->fetchOne("SELECT * FROM `vn_services` WHERE `id` = ? AND `user_id` = ?", [$serviceId, $userId]);
        if (!$service) {
            Router::json(['success' => false, 'message' => 'سرویس یافت نشد.'], 404);
        }

        if (!empty($service['pending_operation'])) {
            Router::json(['success' => false, 'message' => 'وضعیت سرویس در دست بررسی است.'], 409);
        }
        if ($action === 'rename') {
            $input = $_POST['server_name'] ?? null;
            $name = is_string($input) ? preg_replace('/^\s+|\s+$/u', '', $input) : null;
            if ($service['status'] === 'terminated') {
                $_SESSION['flash_error'] = 'نام سرویس خاتمه‌یافته قابل تغییر نیست.';
            } elseif ($name === null || !preg_match('/\A[^\p{Cc}]{1,150}\z/u', $name)) {
                $_SESSION['flash_error'] = 'نام سرویس باید بین ۱ تا ۱۵۰ کاراکتر باشد.';
            } else {
                $this->db->update('vn_services', ['server_name' => $name], "id = ? AND user_id = ? AND status <> 'terminated'", [$serviceId, $userId]);
                $_SESSION['flash_success'] = 'نام سرویس به‌روز شد.';
            }
            header('Location: /client/services/' . $serviceId, true, 303);
            exit;
        }

        if ($service['status'] !== 'active') {
            http_response_code(409);
            return;
        }

        $moduleInstance = (new \VnServer\Core\ModuleRegistry($this->db))->forService($service);
        if (!$moduleInstance) {
            Router::json(['success' => false, 'message' => 'ماژول این سرویس یافت نشد.'], 400);
        }

        \VnServer\Core\ServicePage::for($service['module'], $this->db)
            ->action($moduleInstance, $service, $userId, $action);

        $service['module_data'] = json_decode($service['module_data'] ?? '{}', true) ?: [];
        $result = $moduleInstance->executeClientAction($action, $service);

        if (!empty($result['success']) && !empty($result['redirect_url']) && !Router::isJsonRequest()) {
            header('Referrer-Policy: no-referrer');
            header('Cache-Control: no-store');
            header('Location: ' . $result['redirect_url'], true, 303);
            exit;
        }
        if (Router::isJsonRequest()) {
            Router::json($result);
        } else {
            if ($result['success']) {
                $_SESSION['flash_success'] = $result['message'];
            } else {
                $_SESSION['flash_error'] = $result['message'];
            }
            header('Location: /client/services/' . $serviceId);
            exit;
        }
    }

    /**
     * لیست تیکت‌های پشتیبانی
     */
    public function tickets(): void
    {
        $userId = $this->requireAuth();

        $window = new PageWindow($_GET['page'] ?? null);
        $tickets = $window->rows($this->db->fetchAll("
            SELECT t.*, s.server_name, d.name as department_name
            FROM `vn_tickets` t
            LEFT JOIN `vn_services` s ON t.service_id = s.id
            LEFT JOIN `vn_ticket_departments` d ON t.department = d.slug
            WHERE t.user_id = ?
            ORDER BY t.updated_at DESC, t.id DESC " . $window->limitSql(), [$userId]));

        require_once dirname(__DIR__) . '/views/client/tickets.php';
    }

    /**
     * فرم ایجاد تیکت جدید
     */
    public function newTicketForm(): void
    {
        $userId = $this->requireAuth();

        $userServices = $this->db->fetchAll("
            SELECT id, server_name, ip_address FROM `vn_services` WHERE `user_id` = ? AND `status` != 'terminated'
        ", [$userId]);

        $departments = $this->db->fetchAll("
            SELECT * FROM `vn_ticket_departments` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC
        ");

        require_once dirname(__DIR__) . '/views/client/new_ticket.php';
    }

    /**
     * ثبت تیکت جدید
     */
    public function submitNewTicket(): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();

        $subject    = (is_string($_POST['subject'] ?? null) ? trim($_POST['subject']) : '');
        $department = $_POST['department'] ?? 'general';
        $priority   = $_POST['priority'] ?? 'normal';
        $serviceId  = !empty($_POST['service_id']) ? (int)$_POST['service_id'] : null;
        $message    = (is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '');

        if ($subject === '' || strlen($subject) > 255 || $message === '' || strlen($message) > 16000) {
            $_SESSION['flash_error'] = 'عنوان و متن تیکت نمی‌تواند خالی باشد.';
            header('Location: /client/tickets/new');
            exit;
        }

        if (!is_string($department) || !$this->db->fetchOne('SELECT id FROM vn_ticket_departments WHERE slug = ? AND is_active = 1', [$department])
            || !in_array($priority, ['low', 'normal', 'high', 'urgent'], true)
            || ($serviceId && !$this->db->fetchOne("SELECT id FROM vn_services WHERE id = ? AND user_id = ? AND status <> 'terminated'", [$serviceId, $userId]))) {
            $_SESSION['flash_error'] = 'دپارتمان، اولویت یا سرویس انتخاب‌شده معتبر نیست.';
            header('Location: /client/tickets/new');
            exit;
        }

        // آپلود فایل پیوست در صورت وجود
        $attachmentPath = null;
        try {
            $attachmentPath = $this->handleFileUpload();
            $this->db->beginTransaction();

        $ticketNumber = 'TK-' . date('Ymd') . '-' . bin2hex(random_bytes(6));
        $ticketId = $this->db->insert('vn_tickets', [
            'ticket_number' => $ticketNumber,
            'user_id'       => $userId,
            'service_id'    => $serviceId,
            'department'    => $department,
            'subject'       => $subject,
            'priority'      => $priority,
            'status'        => 'open',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s')
        ]);

        $this->db->insert('vn_ticket_replies', [
            'ticket_id'       => $ticketId,
            'user_id'         => $userId,
            'is_admin'        => 0,
            'message'         => $message,
            'attachment_path' => $attachmentPath,
            'created_at'      => date('Y-m-d H:i:s')
        ]);

            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            if ($attachmentPath) {
                @unlink(dirname(__DIR__) . $attachmentPath);
            }
            $_SESSION['flash_error'] = $error instanceof \DomainException ? $error->getMessage() : 'ثبت پیام یا پیوست انجام نشد.';
            header('Location: ' . '/client/tickets/new', true, 303);
            exit;
        }
        $_SESSION['flash_success'] = "تیکت شما با شماره {$ticketNumber} با موفقیت ثبت شد و کارشناسان در اسرع وقت پاسخ خواهند داد.";
        header('Location: /client/tickets/' . $ticketId);
        exit;
    }

    /**
     * نمایش صفحه تیکت و گفت‌وگوها
     */
    public function ticketDetail(array $params): void
    {
        $userId = $this->requireAuth();
        $ticketId = (int)($params['id'] ?? 0);

        $ticket = $this->db->fetchOne("
            SELECT t.*, s.server_name, s.ip_address
            FROM `vn_tickets` t
            LEFT JOIN `vn_services` s ON t.service_id = s.id
            WHERE t.id = ? AND t.user_id = ?
        ", [$ticketId, $userId]);

        if (!$ticket) {
            $_SESSION['flash_error'] = 'تیکت مورد نظر یافت نشد.';
            header('Location: /client/tickets');
            exit;
        }

        $window = new PageWindow($_GET['page'] ?? null);
        $replies = array_reverse($window->rows($this->db->fetchAll(
            "SELECT * FROM vn_ticket_replies WHERE ticket_id = ? ORDER BY id DESC " . $window->limitSql(), [$ticketId])));

        require_once dirname(__DIR__) . '/views/client/ticket_detail.php';
    }

    /**
     * ارسال پاسخ جدید مشتری در تیکت
     */
    public function replyTicket(array $params): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $ticketId = (int)($params['id'] ?? 0);
        if (!$this->db->fetchOne("SELECT id FROM vn_tickets WHERE id = ? AND user_id = ? AND status <> 'closed'", [$ticketId, $userId])) {
            http_response_code(404);
            return;
        }
        $message = (is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '');

        if ($message === '' || strlen($message) > 16000) {
            $_SESSION['flash_error'] = 'متن پاسخ نمی‌تواند خالی باشد.';
            header('Location: /client/tickets/' . $ticketId);
            exit;
        }

        $attachmentPath = null;
        try {
            $attachmentPath = $this->handleFileUpload();
            $this->db->beginTransaction();
            if (!$this->db->fetchOne("SELECT id FROM vn_tickets WHERE id = ? AND user_id = ? AND status <> 'closed' FOR UPDATE", [$ticketId, $userId])) {
                throw new \DomainException('تیکت برای پاسخ‌گویی در دسترس نیست.');
            }

        $this->db->insert('vn_ticket_replies', [
            'ticket_id'       => $ticketId,
            'user_id'         => $userId,
            'is_admin'        => 0,
            'message'         => $message,
            'attachment_path' => $attachmentPath,
            'created_at'      => date('Y-m-d H:i:s')
        ]);

        // تغییر وضعیت به پاسخ مشتری
        $this->db->update('vn_tickets', [
            'status'     => 'customer_reply',
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$ticketId]);

            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            if ($attachmentPath) {
                @unlink(dirname(__DIR__) . $attachmentPath);
            }
            $_SESSION['flash_error'] = $error instanceof \DomainException ? $error->getMessage() : 'ثبت پیام یا پیوست انجام نشد.';
            header('Location: ' . '/client/tickets/' . $ticketId, true, 303);
            exit;
        }
        $_SESSION['flash_success'] = 'پاسخ شما با موفقیت ارسال شد.';
        header('Location: /client/tickets/' . $ticketId);
        exit;
    }

    /**
     * لیست فاکتورهای مالی مشتری
     */
    public function invoices(): void
    {
        $userId = $this->requireAuth();

        $page = new \VnServer\Core\PageWindow($_GET['page'] ?? null);
        $orderPage = new \VnServer\Core\PageWindow($_GET['orders_page'] ?? null);
        $status = is_string($_GET['status'] ?? null) && in_array($_GET['status'], ['paid', 'unpaid', 'cancelled', 'refunded'], true)
            ? $_GET['status'] : '';
        $invoices = $page->rows($this->db->fetchAll("
            SELECT i.*, s.server_name, s.status AS service_status, s.next_due_date, s.suspend_reason, s.is_recurring, s.pending_operation
            FROM vn_invoices i
            LEFT JOIN vn_services s ON i.service_id = s.id
            WHERE i.user_id = ? AND (? = '' OR i.status = ?)
            ORDER BY i.id DESC " . $page->limitSql(), [$userId, $status, $status]));

        $orders = $orderPage->rows($this->db->fetchAll(
            "SELECT o.id, o.order_number, o.total_amount_irr, o.status, o.delivery_state,
                    o.payment_method, o.core_invoice_num, o.checkout_key IS NOT NULL AS can_resume,
                    s.id AS service_id, i.status AS invoice_status
             FROM vn_orders o
             LEFT JOIN vn_services s ON s.id = (SELECT MAX(s2.id) FROM vn_services s2 WHERE s2.order_id = o.id AND s2.user_id = o.user_id)
             LEFT JOIN vn_invoices i ON i.id = (SELECT MAX(i2.id) FROM vn_invoices i2
                 WHERE i2.order_id = o.id AND i2.type = 'new_service' AND i2.user_id = o.user_id)
             WHERE o.user_id = ? ORDER BY o.id DESC " . $orderPage->limitSql(), [$userId]
        ));
        $_SESSION['renewal_csrf'] ??= bin2hex(random_bytes(32));
        require_once dirname(__DIR__) . '/views/client/invoices.php';
    }

    public function payRenewal(array $params): void
    {
        $userId = $this->requireAuth();
        $csrf = $_POST['csrf'] ?? null;
        if (!is_string($csrf) || !isset($_SESSION['renewal_csrf'])
            || !hash_equals($_SESSION['renewal_csrf'], $csrf)) {
            http_response_code(403);
            return;
        }

        $this->db->beginTransaction();
        try {
            $invoice = $this->db->fetchOne(
                "SELECT i.*, s.status AS service_status, s.suspend_reason, s.next_due_date, s.is_recurring, s.pending_operation FROM vn_invoices i JOIN vn_services s ON s.id = i.service_id
                 WHERE i.id = ? AND i.user_id = ? AND i.type = 'renewal' AND i.status = 'unpaid'
                   AND s.user_id = i.user_id AND s.next_due_date = i.due_date
                   AND s.status IN ('active', 'suspended') FOR UPDATE",
                [(int)($params['id'] ?? 0), $userId]
            );
            if ($invoice && !\VnServer\Core\RenewalPayment::eligible($invoice)) {
                throw new \DomainException('تمدید این سرویس در وضعیت فعلی ممکن نیست.');
            }
            if ($invoice) {
                $renewal = new \VnServer\Core\RenewalPayment($this->db, $this->coreBridge);
                $amount = (int)$invoice['amount_irr'];
                $previous = $invoice['core_invoice_num'];
                $idempotencyKey = null;
                if ($previous) {
                    $gatewayStatus = $renewal->status($invoice, true);
                    if ($gatewayStatus === 'paid') {
                        $this->db->commit();
                        $this->confirmRenewal($invoice['invoice_number'], $previous);
                    }
                    if ($gatewayStatus === 'pending') {
                        $this->db->commit();
                        header('Location: ' . VENUX_CORE_URL . '/pay.php?' . http_build_query(['invoice' => $previous]), true, 303);
                        exit;
                    }
                    if (!in_array($gatewayStatus, ['cancelled', 'failed', 'expired_unpaid'], true)) {
                        $_SESSION['flash_error'] = 'وضعیت فاکتور قبلی درگاه مشخص نیست. پرداخت را با پشتیبانی پیگیری کنید.';
                        $this->db->commit();
                        header('Location: /client/invoices', true, 303);
                        exit;
                    }
                    if (!$renewal->previousAttemptsClear($invoice)) {
                        $_SESSION['flash_error'] = 'یک پرداخت پیشین نیازمند بررسی است. لطفاً از پرداخت دوباره خودداری کنید.';
                        $this->db->commit();
                        header('Location: /client/invoices', true, 303);
                        exit;
                    }
                    $idempotencyKey = hash('sha256', $invoice['invoice_number'] . ':' . $previous);
                }
                if (PricingEngine::payable($amount, false)) {
                    $response = $this->coreBridge->createInvoice(
                        $amount, $invoice['description'], VNSERVER_BASE_URL . '/order/callback',
                        $invoice['invoice_number'], $_SESSION['venux_token'] ?? null, $userId, $idempotencyKey
                    );
                    $gateway = $response['invoice'] ?? [];
                    if (($response['success'] ?? false) === true && !empty($gateway['invoice_num']) && !empty($gateway['payment_url'])) {
                        if ($previous) {
                            $renewal->remember((int)$invoice['id'], $previous, 'watch');
                        }
                        $updated = $this->db->update('vn_invoices', [
                            'core_invoice_num' => $gateway['invoice_num'], 'check_after' => null,
                            'payment_method' => 'gateway'
                        ], "id = ? AND status = 'unpaid' AND core_invoice_num <=> ?", [$invoice['id'], $previous]);
                        if ($updated === 1 || $this->db->fetchOne(
                            "SELECT id FROM vn_invoices WHERE id = ? AND status = 'unpaid' AND core_invoice_num = ?",
                            [$invoice['id'], $gateway['invoice_num']]
                        )) {
                            $this->db->commit();
                            header('Location: ' . $gateway['payment_url'], true, 303);
                            exit;
                        }
                    }
                }
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Could not start renewal payment: ' . $error->getMessage());
        }

        $_SESSION['flash_error'] = ($error ?? null) instanceof \DomainException
            ? $error->getMessage() : 'درگاه پرداخت این فاکتور در دسترس نیست.';
        header('Location: /client/invoices', true, 303);
        exit;
    }

    public function confirmRenewal(string $orderNumber, string $invoiceNumber): void
    {
        $invoice = $this->db->fetchOne(
            "SELECT * FROM vn_invoices WHERE invoice_number = ? AND type = 'renewal' AND payment_method = 'gateway'",
            [$orderNumber]
        );
        $renewal = new \VnServer\Core\RenewalPayment($this->db, $this->coreBridge);
        if (!$invoice || !$renewal->recordGatewayPayment($invoice, $invoiceNumber)) {
            $_SESSION['flash_error'] = 'پرداخت تمدید هنوز تأیید نشده است.';
        } else {
            $_SESSION['flash_success'] = 'پرداخت تمدید تأیید شد. وضعیت سرویس پس از پردازش به‌روزرسانی می‌شود.';
        }

        header('Location: /client/invoices', true, 303);
        exit;
    }

    /**
     * لیست اخبار و اطلاعیه‌های سامانه برای مشتریان
     */
    public function news(): void
    {
        $userId = !empty($_SESSION['venux_user']['id']) ? (int)$_SESSION['venux_user']['id'] : null;
        $currentUser = $_SESSION['venux_user'] ?? [];

        $newsList = $this->db->fetchAll("
            SELECT * FROM `vn_news` 
            WHERE `is_published` = 1 
            ORDER BY `is_pinned` DESC, `id` DESC
        ");

        $pageTitle = 'اخبار و اطلاعیه‌های سامانه | پرتال مشتریان ونوکس';
        require_once dirname(__DIR__) . '/views/client/news.php';
    }

    /**
     * مشاهده متن کامل یک خبر یا اطلاعیه
     */
    public function newsDetail(array $params): void
    {
        $userId = !empty($_SESSION['venux_user']['id']) ? (int)$_SESSION['venux_user']['id'] : null;
        $currentUser = $_SESSION['venux_user'] ?? [];
        $idOrSlug = $params['id'] ?? '';

        $article = $this->db->fetchOne("
            SELECT * FROM `vn_news` 
            WHERE (`id` = ? OR `slug` = ?) AND `is_published` = 1
        ", [$idOrSlug, $idOrSlug]);

        if (!$article) {
            header('Location: /client/news');
            exit;
        }

        try {
            $this->db->query("UPDATE `vn_news` SET `views_count` = `views_count` + 1 WHERE id = ?", [$article['id']]);
        } catch (\Throwable $t) {}

        $recentNews = $this->db->fetchAll("
            SELECT * FROM `vn_news` 
            WHERE `is_published` = 1 AND id != ? 
            ORDER BY id DESC LIMIT 5
        ", [$article['id']]);

        $pageTitle = $article['title'] . ' | اخبار ونوکس سرور';
        require_once dirname(__DIR__) . '/views/client/news_detail.php';
    }

    public function downloadTicketAttachment(array $params): void
    {
        $userId = (int)($_SESSION['venux_user']['id'] ?? 0);
        [$staffScope, $staffParams] = \VnServer\Core\StaffAccess::ticketScope(
            \VnServer\Core\StaffAccess::account(),
            't.department'
        );
        $attachment = $this->db->fetchOne(
            "SELECT r.attachment_path FROM vn_ticket_replies r JOIN vn_tickets t ON t.id = r.ticket_id
             WHERE r.id = ? AND ((? > 0 AND t.user_id = ?) OR ($staffScope))",
            [(int)$params['id'], $userId, $userId, ...$staffParams]
        );
        $name = basename($attachment['attachment_path'] ?? '');
        if (!preg_match('/^att_[a-f0-9_]+\.[a-z]+$/D', $name)) {
            http_response_code(404);
            return;
        }
        $file = dirname(__DIR__) . '/uploads/tickets/' . $name;
        if (!is_file($file)) {
            http_response_code(404);
            return;
        }
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        readfile($file);
    }

    private function handleFileUpload(): ?string
    {
        $file = $_FILES['attachment'] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $types = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
            'pdf' => 'application/pdf', 'txt' => 'text/plain', 'log' => 'text/plain', 'zip' => 'application/zip',
        ];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] < 1 || $file['size'] > 10485760
            || !isset($types[$ext]) || (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== $types[$ext]) {
            throw new \DomainException('نوع یا حجم پیوست معتبر نیست. سقف حجم ۱۰ مگابایت است.');
        }
        $dir = dirname(__DIR__) . '/uploads/tickets';
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Attachment directory unavailable');
        }
        $name = 'att_' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new \RuntimeException('Attachment could not be saved');
        }
        return '/uploads/tickets/' . $name;
    }

    public function profile(): void
    {
        $userId = $this->requireAuth();
        $currentUser = $_SESSION['venux_user'] ?? [];

        // ایجاد جدول vn_users در صورت عدم وجود جهت ذخیره ایمن تغییرات پروفایل
        try {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `vn_users` (
                    `id` BIGINT UNSIGNED NOT NULL,
                    `username` VARCHAR(100) NULL,
                    `display_name` VARCHAR(150) NULL,
                    `email` VARCHAR(191) NULL,
                    `phone` VARCHAR(50) NULL,
                    `password` VARCHAR(255) NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // بررسی وجود رکورد کاربر در دیتابیس
            $localUser = $this->db->fetchOne("SELECT * FROM `vn_users` WHERE `id` = ?", [$userId]);
            if ($localUser) {
                if (!empty($localUser['display_name'])) $currentUser['display_name'] = $localUser['display_name'];
                if (!empty($localUser['email'])) $currentUser['email'] = $localUser['email'];
                if (!empty($localUser['phone'])) $currentUser['phone'] = $localUser['phone'];
                if (!empty($localUser['username'])) $currentUser['username'] = $localUser['username'];
                $_SESSION['venux_user'] = array_merge($_SESSION['venux_user'], $currentUser);
            } else {
                $this->db->query("
                    INSERT INTO `vn_users` (`id`, `username`, `display_name`, `email`, `phone`, `created_at`, `updated_at`)
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                    ON DUPLICATE KEY UPDATE `updated_at` = NOW()
                ", [
                    $userId,
                    $currentUser['username'] ?? '',
                    $currentUser['display_name'] ?? '',
                    $currentUser['email'] ?? '',
                    $currentUser['phone'] ?? ''
                ]);
            }
        } catch (\Throwable $t) {
            error_log("Profile sync error: " . $t->getMessage());
        }

        $servicesCount = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_services` WHERE `user_id` = ? AND `status` = 'active'", [$userId]);
        $ticketsCount  = (int)$this->db->fetchColumn("SELECT COUNT(*) FROM `vn_tickets` WHERE `user_id` = ? AND `status` != 'closed'", [$userId]);

        $pageTitle = 'مشخصات من و تنظیمات حساب | پرتال مشتریان ونوکس';
        require_once dirname(__DIR__) . '/views/client/profile.php';
    }

    /**
     * به‌روزرسانی مشخصات و تغییر رمز عبور کاربر
     */
    public function updateProfile(): void
    {
        $userId = $this->requireAuth();
        \VnServer\Core\Csrf::check();
        $currentUser = $_SESSION['venux_user'] ?? [];

        $displayName = trim($_POST['display_name'] ?? '');
        if ($displayName === '' || strlen($displayName) > 150) {
            $_SESSION['flash_error'] = 'نام نمایشی معتبر نیست.';
        } else {
            $this->db->query(
                'INSERT INTO vn_users (id, display_name) VALUES (?, ?) ON DUPLICATE KEY UPDATE display_name = VALUES(display_name)',
                [$userId, $displayName]
            );
            $_SESSION['venux_user']['display_name'] = $displayName;
            $_SESSION['flash_success'] = 'نام نمایشی ذخیره شد.';
        }
        header('Location: /client/profile', true, 303);
        exit;
    }
}
