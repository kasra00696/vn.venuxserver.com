<?php
/**
 * vnserver - Venux Core Bridge Client
 * لایه متمرکز ارتباطی با هسته ونوکس (https://core.venuxserver.com)
 * وظایف: احراز هویت SSO، اعتبارسنجی توکن، تراکنش‌های کیف پول، صدور فاکتور درگاه و ارسال پیامک
 */

namespace VnServer\Core;

class VenuxCoreBridge
{
    private const OTP_REQUEST_TIMEOUT = 25;

    private string $coreUrl;
    private string $clientId;
    private string $apiSecret;
    private int $timeout;
    private int $systemRetryAfter = 0;

    public function __construct()
    {
        require_once dirname(__DIR__) . '/config/core_config.php';
        $this->coreUrl   = defined('VENUX_CORE_URL') ? VENUX_CORE_URL : 'https://core.venuxserver.com';
        $this->clientId  = defined('VENUX_CLIENT_ID') ? VENUX_CLIENT_ID : 'vnserver';
        $this->apiSecret = defined('VENUX_API_SECRET') ? VENUX_API_SECRET : '';
        $this->timeout   = defined('VENUX_CORE_TIMEOUT') ? VENUX_CORE_TIMEOUT : 15;
    }

    public function exchangeCode(#[\SensitiveParameter] string $code, #[\SensitiveParameter] string $verifier): array
    {
        return $this->callApi('POST', '/api/auth.php?action=exchange_code', [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->browserCallback(),
            'code' => $code,
            'code_verifier' => $verifier,
        ], sendServiceAuth: false) ?? ['success' => false];
    }

    public function browserCallback(): string
    {
        return rtrim(VNSERVER_BASE_URL, '/') . '/auth/callback';
    }

    public function browserSessionUrl(): string
    {
        return rtrim($this->coreUrl, '/') . '/sso_session.php';
    }

    public function checkSsoServiceKey(#[\SensitiveParameter] string $key, ?string &$smsStatus = null): int
    {
        $response = $this->callApi('POST', '/api/auth.php?action=service_check',
            ['redirect_uri' => $this->browserCallback()], httpStatus: $status, serviceKey: $key);
        $smsStatus = match (true) {
            ($response['sms_login_enabled'] ?? null) === false => 'disabled',
            ($response['sms_gateway_ready'] ?? null) === false => 'gateway_unavailable',
            ($response['sms_login_enabled'] ?? null) === true && ($response['sms_gateway_ready'] ?? null) === true => 'ready',
            default => null,
        };
        return $status === 200 && ($response['success'] ?? false) !== true ? 0 : $status;
    }

    public function login(string $identifier, #[\SensitiveParameter] string $password, #[\SensitiveParameter] string $otp, array $browser): array
    {
        $fields = compact('identifier', 'password');
        if ($otp !== '') {
            $fields['otp'] = $otp;
        }
        return $this->identityRequest('login', $fields + $browser);
    }

    public function register(#[\SensitiveParameter] array $fields, array $browser): array
    {
        return $this->identityRequest('register', $fields + $browser);
    }

    public function requestLoginSms(string $phone): array
    {
        return $this->identityRequest('sms_request', ['phone' => $phone]);
    }

    public function verifyLoginSms(string $requestId, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $otp, array $browser): array
    {
        $fields = ['request_id' => $requestId, 'code' => $code];
        if ($otp !== '') {
            $fields['otp'] = $otp;
        }
        return $this->identityRequest('sms_verify', $fields + $browser);
    }

    private function identityRequest(string $action, #[\SensitiveParameter] array $fields): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $this->apiSecret)) {
            error_log('Venux SSO: VENUX_API_SECRET is missing or malformed.');
            return ['success' => false, 'message' => 'ورود و ثبت‌نام ونوکس موقتاً در دسترس نیست.'];
        }
        return $this->accountRequest('/api/auth.php?action=' . $action, $fields,
            $action === 'sms_request' ? max($this->timeout, self::OTP_REQUEST_TIMEOUT) : null);
    }

    public function resetPassword(string $action, #[\SensitiveParameter] array $fields): array
    {
        return $this->accountRequest('/forgot_password.php?format=json', ['action' => $action] + $fields,
            $action === 'request_otp' ? max($this->timeout, self::OTP_REQUEST_TIMEOUT) : null);
    }

    private function accountRequest(string $endpoint, #[\SensitiveParameter] array $fields, ?int $timeout = null): array
    {
        $response = $this->callApi('POST', $endpoint, $fields, httpStatus: $status, sendClientIp: true, timeout: $timeout, requestId: $requestId);
        $trace = $requestId === '' ? [] : ['core_request_id' => $requestId];
        $operation = match (true) {
            $endpoint === '/api/auth.php?action=sms_request' => 'sms_request',
            $endpoint === '/forgot_password.php?format=json' && $fields['action'] === 'request_otp' => 'recovery_request',
            default => null,
        };
        if ($operation !== null) {
            $outcome = match (true) {
                $status >= 200 && $status < 300 && ($response['success'] ?? null) === true => 'accepted',
                $status >= 400 && $status < 500 && ($response['success'] ?? null) === false => 'rejected',
                default => 'unavailable',
            };
            error_log(sprintf('Venux identity %s %s HTTP %d, X-Request-ID %s',
                $operation, $outcome, $status, $requestId === '' ? 'unavailable' : $requestId));
        }
        if (is_bool($response['success'] ?? null) && $response['success'] === ($status < 300)) {
            if (isset($response['message']) && !is_string($response['message'])) {
                unset($response['message']);
            }
            return $trace + $response;
        }
        return [
            'success' => false,
            'error_code' => 'CORE_UNAVAILABLE',
            'message' => 'سرویس حساب ونوکس موقتاً در دسترس نیست. دوباره تلاش کنید.',
        ] + $trace;
    }

    /**
     * استعلام و اعتبارسنجی توکن کاربر (verify_token)
     * مشخصات کاربر، وضعیت احراز هویت و مانده زنده کیف پول را بازمی‌گرداند
     */
    public function verifyToken(#[\SensitiveParameter] string $token, bool $issuedForThisClient = false): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/iD', $token)) {
            return ['success' => false, 'error_code' => 'INVALID_TOKEN'];
        }

        $response = $this->callApi('POST', '/api/auth.php?action=verify_token', bearerToken: $token, httpStatus: $status);
        if ($status === 401 && ($response['success'] ?? null) === false) {
            return ['success' => false, 'error_code' => 'INVALID_TOKEN'];
        }
        if ($status !== 200 || ($response['success'] ?? null) !== true) {
            return ['success' => false, 'error_code' => 'CORE_UNAVAILABLE'];
        }
        // Core omits the audience value for file-configured clients, even after a client-bound exchange.
        $clientMatches = ($response['client_id'] ?? null) === $this->clientId;
        $legacyToken = $issuedForThisClient && array_key_exists('client_id', $response) && $response['client_id'] === null;
        if (!$clientMatches && !$legacyToken) {
            return ['success' => false, 'error_code' => 'INVALID_TOKEN'];
        }
        $user = $response['user'] ?? null;
        if (!is_array($user)
            || filter_var($user['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            || !is_string($user['uuid'] ?? null) || !preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD', $user['uuid'])) {
            return ['success' => false, 'error_code' => 'CORE_UNAVAILABLE'];
        }
        $response['user']['uuid'] = strtolower($user['uuid']);

        return $response;
    }

    public function logout(#[\SensitiveParameter] string $token): ?bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/iD', $token)) {
            return false;
        }
        $response = $this->callApi('POST', '/api/auth.php?action=logout', bearerToken: $token, httpStatus: $status);
        if ($status === 401 && ($response['success'] ?? null) === false) {
            return false;
        }
        return $status === 200 && ($response['success'] ?? null) === true
            && ($response['scope'] ?? null) === 'global' && is_bool($response['revoked'] ?? null)
            ? $response['revoked'] : null;
    }

    public function acceptsSystemKey(#[\SensitiveParameter] string $key): bool
    {
        if (!SystemKey::valid($key)) return false;
        // A missing random receipt verifies read access without moving funds or reading a user account.
        $result = $this->system('wallet', 'transaction_status', [
            'reference_id' => 'probe.' . bin2hex(random_bytes(16)),
        ], key: $key);
        return ($result['error_code'] ?? '') === 'TRANSACTION_NOT_FOUND';
    }

    private function system(string $resource, string $action, array $fields, ?int &$status = null,
        #[\SensitiveParameter] ?string $key = null): array
    {
        if ($this->systemRetryAfter > time()) return ['success' => false, 'error_code' => 'RATE_LIMITED'];
        $key ??= SystemKey::read();
        if ($key === '') return ['success' => false, 'error_code' => 'SYSTEM_KEY_MISSING'];
        $response = $this->callApi('POST', '/api/system.php?resource=' . $resource,
            ['action' => $action, 'client_id' => $this->clientId] + $fields, httpStatus: $status, systemKey: $key);
        if ($status === 429) $this->systemRetryAfter = time() + 60;
        return $response ?? ['success' => false, 'error_code' => 'CORE_UNAVAILABLE'];
    }

    public function balance(int $user): ?int
    {
        $result = $this->system('wallet', 'balance', ['user_id' => $user]);
        return ($result['success'] ?? false) === true && ($result['user_id'] ?? null) === $user
            && is_int($result['balance_irr'] ?? null) ? $result['balance_irr'] : null;
    }

    public function history(int $user, bool $invoices, ?int $before = null): array
    {
        $params = ['user_id' => $user, 'limit' => 15];
        if ($before !== null) $params['before_id'] = $before;
        $result = $invoices ? $this->system('invoices', 'list', $params)
            : $this->system('wallet', 'transactions', $params);
        return ($result['success'] ?? false) === true && ($result['user_id'] ?? null) === $user
            ? $result : ['success' => false];
    }

    public function transfer(string $action, int $user, int $amount, string $reference, bool $lookupOnly = false,
        #[\SensitiveParameter] ?string $key = null): array
    {
        $unknown = ['success' => false, 'error_code' => 'UNCONFIRMED'];
        if (!in_array($action, ['withdraw', 'deposit'], true) || $user <= 0 || $amount <= 0
            || !preg_match('/^[A-Za-z0-9_.:-]{1,100}$/D', $reference)) return $unknown;

        $params = ['user_id' => $user, 'reference_id' => $reference];
        $key ??= SystemKey::read();
        $receipt = $this->system('wallet', 'transaction_status', $params, key: $key);
        if (($receipt['error_code'] ?? '') === 'TRANSACTION_NOT_FOUND' && !$lookupOnly) {
            if (Database::getInstance()->fetchColumn('SELECT 1 FROM vn_wallet_receipts WHERE reference_id = ?', [$reference])) {
                return $unknown;
            }
            $result = $this->system('wallet', $action, $params + [
                'amount_irr' => $amount, 'description' => 'VenuxServer ' . $reference,
            ], key: $key);
            if (($result['error_code'] ?? '') === 'INSUFFICIENT_BALANCE') return $result;
            if (($result['success'] ?? false) !== true) return $unknown;
            $receipt = $this->system('wallet', 'transaction_status', $params, key: $key);
            if (($receipt['transaction_id'] ?? null) !== ($result['transaction_id'] ?? null)) return $unknown;
        }
        if (($receipt['success'] ?? false) !== true || ($receipt['action'] ?? '') !== $action
            || ($receipt['status'] ?? '') !== 'posted' || ($receipt['user_id'] ?? null) !== $user
            || ($receipt['reference_id'] ?? '') !== $reference || ($receipt['amount_irr'] ?? null) !== $amount
            || !is_int($receipt['transaction_id'] ?? null) || $receipt['transaction_id'] <= 0) return $unknown;
        $db = Database::getInstance();
        $values = [$reference, $receipt['transaction_id'], $user, $action, $amount];
        $db->query('INSERT INTO vn_wallet_receipts (reference_id, transaction_id, user_id, direction, amount_irr)
            VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE transaction_id = transaction_id', $values);
        if (!$db->fetchColumn('SELECT 1 FROM vn_wallet_receipts WHERE reference_id = ? AND transaction_id = ?
            AND user_id = ? AND direction = ? AND amount_irr = ?', $values)) return $unknown;
        return $receipt;
    }

    public function createPurchase(int $user, int $amount, string $order): array
    {
        return $this->createPayment('purchase', $user, $amount, $order, ['order_id' => $order]);
    }

    public function createWalletTopupInvoice(int $user, int $amount, string $order): array
    {
        return $this->createPayment('topup', $user, $amount, $order);
    }

    private function createPayment(string $action, int $user, int $amount, string $request, array $fields = []): array
    {
        if (!PricingEngine::payable($amount, false) || $user <= 0) return ['success' => false];
        $key = SystemKey::read();
        // Confirm the same key can read the resulting payment before issuing a payable invoice.
        $probe = $this->system('payments', 'status', [
            'user_id' => $user, 'invoice_num' => 'INV-' . bin2hex(random_bytes(16)),
        ], $status, $key);
        if ($status !== 404 || ($probe['message'] ?? null) !== 'Payment not found') {
            return ['success' => false, 'message' => 'پرداخت آنلاین فعلاً در دسترس نیست. لطفاً بعداً دوباره تلاش کنید.'];
        }
        $response = $this->system('payments', $action, [
            'user_id' => $user,
            'amount_irr' => $amount,
            'return_url' => VNSERVER_BASE_URL . '/order/callback',
            'idempotency_key' => $request,
        ] + $fields, key: $key);
        if (($response['success'] ?? false) !== true) return $response;

        $number = $response['invoice_num'] ?? null;
        if (!is_string($number) || !preg_match('/^INV-[a-f0-9]{32}$/D', $number)
            || ($response['amount_irr'] ?? null) !== $amount || ($response['type'] ?? null) !== $action
            || !array_key_exists('order_id', $response) || $response['order_id'] !== ($fields['order_id'] ?? null)) {
            return ['success' => false];
        }

        $url = $response['payment_url'] ?? null;
        $response['payment_url'] = is_string($url)
            && preg_match('~^https://(?:payment|sandbox)\.zarinpal\.com/pg/StartPay/[A-Za-z0-9_-]+$~D', $url)
            ? $url : null;
        return $response;
    }

    public function paymentStatus(int $user, string $invoice): array
    {
        return $this->system('payments', 'status', ['user_id' => $user, 'invoice_num' => $invoice]);
    }

    public function reconcileCoreTopup(string $invoice, int $user, int $amount): string
    {
        $payment = $this->paymentStatus($user, $invoice);
        if (($payment['success'] ?? false) !== true || ($payment['invoice_num'] ?? null) !== $invoice
            || ($payment['amount_irr'] ?? null) !== $amount || ($payment['type'] ?? null) !== 'topup') {
            return 'unconfirmed';
        }
        $status = $payment['status'] ?? '';
        if ($status === 'paid') return !empty($payment['payment_ref_id']) ? 'credited' : 'unconfirmed';
        if (in_array($status, ['failed', 'canceled'], true)) return 'failed';
        if (!in_array($status, ['pending', 'expired'], true)) return 'unconfirmed';

        // Recover gateway payments even when the browser never returns.
        $response = $this->verifyInvoice($invoice)['invoice'];
        if (($response['success'] ?? false) !== true || ($response['invoice_num'] ?? null) !== $invoice
            || ($response['amount_irr'] ?? null) !== $amount) {
            return 'unconfirmed';
        }
        $status = $response['status'] ?? '';
        if ($status === 'paid') return !empty($response['payment_ref_id']) ? 'credited' : 'unconfirmed';
        if ($status === 'pending') return 'pending';
        return $status === 'expired' && ($response['verification_status'] ?? null) === 'not_confirmed'
            ? 'expired' : 'unconfirmed';
    }

    public function createLegacyWalletTopupInvoice(int $user, int $amount, string $order): array
    {
        $key = SystemKey::read();
        if ($key === '' || !$this->canSettleWalletTopup($user, $key)) {
            return ['success' => false, 'message' => 'شارژ آنلاین فعلاً در دسترس نیست. لطفاً بعداً دوباره تلاش کنید.'];
        }
        return $this->createInvoice($amount, 'شارژ کیف پول ونوکس سرور', VNSERVER_BASE_URL . '/order/callback',
            $order, $user, $order, systemKey: $key);
    }

    private function canSettleWalletTopup(int $user, #[\SensitiveParameter] string $key): bool
    {
        // Core checks the System scope before validating the missing amount or invoice.
        // These requests cannot create a transfer or verify an actual invoice.
        $probe = $this->system('wallet', 'deposit', ['user_id' => $user], $status, $key);
        if ($status !== 400 || ($probe['message'] ?? '') !== 'Invalid amount_irr' || !$this->acceptsSystemKey($key)) {
            return false;
        }
        $probe = $this->system('invoices', 'verify', [], $status, $key);
        return $status === 400 && ($probe['message'] ?? '') === 'شماره فاکتور یا شناسه درگاه لازم است.';
    }

    public function settleLegacyWalletTopup(string $invoice, string $order, int $user, int $amount): string
    {
        // A permission change or key rotation must not split verification and credit across services.
        $key = SystemKey::read();
        $response = $this->system('invoices', 'verify', ['invoice_num' => $invoice], key: $key);
        if (($response['success'] ?? false) !== true || ($response['invoice_num'] ?? '') !== $invoice
            || ($response['client_order_id'] ?? '') !== $order || ($response['amount_irr'] ?? null) !== $amount) {
            return 'unconfirmed';
        }
        $status = $response['status'] ?? '';
        if ($status === 'paid' && !empty($response['payment_ref_id'])) {
            $receipt = $this->transfer('deposit', $user, $amount, 'vns.topup.' . $invoice, key: $key);
            return $receipt['success'] === true ? 'credited' : 'credit_pending';
        }
        if (($response['verification_status'] ?? null) === 'not_confirmed') {
            return match ($status) {
                'pending', 'expired' => $status,
                'failed', 'canceled', 'cancelled' => 'failed',
                default => 'unconfirmed',
            };
        }
        return 'unconfirmed';
    }

    private function credit(string $number, int $user, int $amount, string $purpose, bool $preview): bool
    {
        if ($number === '' || $user <= 0 || $amount <= 0 || SystemKey::read() === '') return false;
        $ref = 'vns.refund.' . hash('sha256', $purpose . ':' . $number);
        return $preview || $this->transfer('deposit', $user, $amount, $ref)['success'] === true;
    }

    public function refundServiceInvoice(string $number, int $user, int $amount, bool $preview = false): bool
    {
        return $this->credit($number, $user, $amount, 'cancel', $preview);
    }

    public function resizeRefund(string $number, int $user, int $amount, string $key, bool $preview): bool
    {
        return $this->credit($number, $user, $amount, 'resize:' . $key, $preview);
    }

    public function createInvoice(int $amountIrr, string $description, string $callbackUrl, string $clientOrderId, int $userId,
        ?string $idempotencyKey = null, string $paymentKind = 'order', #[\SensitiveParameter] ?string $systemKey = null): array
    {
        if (!PricingEngine::payable($amountIrr, false)) {
            return ['success' => false, 'message' => 'مبلغ درگاه باید حداقل ۱٬۰۰۰ تومان و به تومان کامل باشد.'];
        }
        if ($userId < 1) return ['success' => false];
        $payload = [
            'amount_irr'      => $amountIrr,
            'description'     => $description,
            'callback_url'    => $callbackUrl,
            'client_order_id' => $clientOrderId,
            'payment_kind'    => $paymentKind,
            'user_id'         => $userId
        ];
        if ($idempotencyKey !== null) {
            $payload['idempotency_key'] = $idempotencyKey;
        }

        $systemKey ??= SystemKey::read();
        $res = $this->system('invoices', 'create', $payload, key: $systemKey);
        // Only recover first attempts. Replacement invoices share the local order number.
        if (($res['error_code'] ?? '') === 'CORE_UNAVAILABLE' && $clientOrderId
            && ($idempotencyKey === null || $idempotencyKey === $clientOrderId)) {
            $found = $this->system('invoices', 'status', ['client_order_id' => $clientOrderId], key: $systemKey);
            if (($found['error_code'] ?? '') === 'AMBIGUOUS_CLIENT_ORDER_ID') {
                return ['success' => false, 'message' => 'چند فاکتور برای این سفارش پیدا شد. با پشتیبانی تماس بگیرید.'];
            }
            if (($found['success'] ?? false) === true && ($found['client_order_id'] ?? '') === $clientOrderId
                && ($found['amount_irr'] ?? null) === $amountIrr && ($found['status'] ?? '') === 'pending'
                && preg_match('/^INV-[a-f0-9]{32}$/D', $found['invoice_num'] ?? '')) {
                $res = $found;
                $res['payment_url'] = $this->coreUrl . '/pay.php?invoice=' . $found['invoice_num'];
            }
        }

        if (($res['success'] ?? false) === true) {
            $res['invoice'] = $res['invoice'] ?? $res;
        }
        return $res;
    }

    public function verifyInvoice(string $reference): array
    {
        $response = $this->system('invoices', 'verify', ['invoice_num' => $reference]);
        return ['success' => $response['success'] ?? false, 'invoice' => $response['invoice'] ?? $response ?? []];
    }

    public function getInvoiceStatus(string $invoiceNum): array
    {
        $res = $this->system('invoices', 'status', ['invoice_num' => $invoiceNum]);

        if (!$res) {
            return ['success' => false, 'message' => 'امکان استعلام وضعیت فاکتور وجود ندارد.'];
        }

        if (($res['success'] ?? false) === true) {
            $res['invoice'] = $res['invoice'] ?? $res;
        }
        return $res;
    }

    /**
     * ارسال پیامک ساده به کاربر از طریق درگاه پیامک هسته ونوکس (send_sms)
     */
    public function sendSms(string $receptor, string $message, ?int $userId = null): array
    {
        $endpoint = '/api/sms.php?action=send';
        $payload = [
            'receptor' => $receptor,
            'message'  => $message,
            'user_id'  => $userId
        ];

        $res = $this->callApi('POST', $endpoint, $payload);
        return $res ?: ['success' => false, 'message' => 'ارسال پیامک با شکست مواجه شد.'];
    }

    /**
     * ارسال پیامک اعتبارسنجی با الگو / OTP (عبور از بلک‌لیست)
     */
    public function sendOtp(string $receptor, string $template, string $token1, ?string $token2 = null, ?string $token3 = null): array
    {
        $endpoint = '/api/sms.php?action=send_otp';
        $payload = [
            'receptor' => $receptor,
            'template' => $template,
            'token'    => $token1,
            'token2'   => $token2,
            'token3'   => $token3
        ];

        $res = $this->callApi('POST', $endpoint, $payload);
        return $res ?: ['success' => false, 'message' => 'ارسال پیامک OTP ناموفق بود.'];
    }

    /**
     * متد مشترک ارسال درخواست HTTP cURL با استانداردهای امنیتی
     */
    private function callApi(string $method, string $endpoint, #[\SensitiveParameter] array $data = [], #[\SensitiveParameter] ?string $bearerToken = null, ?int &$httpStatus = null, bool $sendServiceAuth = true, bool $sendClientIp = false, #[\SensitiveParameter] ?string $systemKey = null, ?int $timeout = null, #[\SensitiveParameter] ?string $serviceKey = null, ?string &$requestId = null): ?array
    {
        $url = rtrim($this->coreUrl, '/') . '/' . ltrim($endpoint, '/');

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: VenuxServer-VnServer/1.0'
        ];

        if ($systemKey !== null) {
            $headers[] = 'Authorization: System ' . $systemKey;
        } elseif ($bearerToken) {
            $headers[] = 'Authorization: Bearer ' . $bearerToken;
        } elseif ($sendServiceAuth && ($serviceKey ?? $this->apiSecret) !== '') {
            $headers[] = 'Authorization: Service ' . $this->clientId . ':' . ($serviceKey ?? $this->apiSecret);
            $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
            if ($sendClientIp && filter_var($clientIp, FILTER_VALIDATE_IP)) {
                $headers[] = 'X-Venux-Client-IP: ' . $clientIp;
            }
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(5, $this->timeout));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout ?? $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        $requestId = '';
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($handle, string $line) use (&$requestId): int {
            if (preg_match('/^X-Request-ID:\s*([a-z0-9_.-]{1,80})\s*$/iD', $line, $match)) {
                $requestId = $match[1];
            }
            return strlen($line);
        });
        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            $json = json_encode((object)$data, JSON_UNESCAPED_UNICODE);
            if ($json === false) {
                $httpStatus = 0;
                return null;
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        $response = curl_exec($ch);
        $httpStatus = $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            error_log("VenuxCoreBridge transport failure for {$endpoint} (cURL " . curl_errno($ch) . ')');
            return null;
        }

        $decoded = json_decode($response, true);
        if (!($endpoint === '/api/auth.php?action=sms_request'
              || ($endpoint === '/forgot_password.php?format=json' && ($data['action'] ?? null) === 'request_otp'))
            && (str_starts_with($endpoint, '/api/auth.php?') || str_starts_with($endpoint, '/forgot_password.php?'))
            && ($httpCode >= 400 || ($decoded['success'] ?? null) !== true) && $requestId !== '') {
            error_log("Venux identity: {$endpoint} HTTP {$httpCode}, X-Request-ID {$requestId}");
        }
        if ($decoded === null && !empty($response)) {
            error_log("VenuxCoreBridge Non-JSON response for {$endpoint} (HTTP {$httpCode})");
        }

        $validStatus = ($httpCode >= 200 && $httpCode < 300)
            || ($httpCode >= 400 && $httpCode < 500 && ($decoded['success'] ?? null) === false);
        return is_array($decoded) && $validStatus ? $decoded : null;
    }

}
