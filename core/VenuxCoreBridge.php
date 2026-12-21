<?php
/**
 * vnserver - Venux Core Bridge Client
 * لایه متمرکز ارتباطی با هسته ونوکس (https://core.venuxserver.com)
 * وظایف: احراز هویت SSO، اعتبارسنجی توکن، تراکنش‌های کیف پول، صدور فاکتور درگاه و ارسال پیامک
 */

namespace VnServer\Core;

class VenuxCoreBridge
{
    private string $coreUrl;
    private string $clientId;
    private string $apiSecret;
    private int $timeout;

    public function __construct()
    {
        require_once dirname(__DIR__) . '/config/core_config.php';
        $this->coreUrl   = defined('VENUX_CORE_URL') ? VENUX_CORE_URL : 'https://core.venuxserver.com';
        $this->clientId  = defined('VENUX_CLIENT_ID') ? VENUX_CLIENT_ID : 'vnserver';
        $this->apiSecret = defined('VENUX_API_SECRET') ? VENUX_API_SECRET : '';
        $this->timeout   = defined('VENUX_CORE_TIMEOUT') ? VENUX_CORE_TIMEOUT : 15;
    }

    public function exchangeCode(string $code, ?string $verifier = null): array
    {
        if ($verifier === null && !preg_match('/^[a-f0-9]{64}$/D', $this->apiSecret)) {
            error_log('Venux SSO: VENUX_API_SECRET is missing or malformed.');
            return ['success' => false];
        }

        $data = ['code' => $code, 'redirect_uri' => $this->browserCallback()];
        if ($verifier !== null) {
            $data['client_id'] = $this->clientId;
            $data['code_verifier'] = $verifier;
        }
        $response = $this->callApi('POST', '/api/auth.php?action=exchange_code', $data,
            httpStatus: $httpStatus, sendServiceAuth: $verifier === null);
        if (($response['success'] ?? false) !== true) {
            error_log('Venux SSO: Core rejected code exchange (HTTP ' . $httpStatus . ').');
        }
        return $response ?? ['success' => false];
    }

    public function browserCallback(): string
    {
        return rtrim(VNSERVER_BASE_URL, '/') . '/auth/callback';
    }

    public function browserSessionUrl(): string
    {
        return rtrim($this->coreUrl, '/') . '/sso_session.php';
    }

    public function canCreateBrowserSession(): bool
    {
        return preg_match('/^[a-f0-9]{64}$/D', $this->apiSecret) === 1;
    }

    public function login(string $identifier, string $password, array $browser = []): array
    {
        return $this->accountRequest('/api/auth.php?action=login', compact('identifier', 'password') + $browser);
    }

    public function register(array $fields, array $browser = []): array
    {
        return $this->accountRequest('/api/auth.php?action=register', $fields + $browser);
    }

    public function resetPassword(string $action, array $fields): array
    {
        return $this->accountRequest('/forgot_password.php?format=json', ['action' => $action] + $fields);
    }

    private function accountRequest(string $endpoint, array $fields): array
    {
        return $this->callApi('POST', $endpoint, $fields, sendClientIp: true) ?? [
            'success' => false,
            'message' => 'سرویس حساب ونوکس موقتاً در دسترس نیست. دوباره تلاش کنید.',
        ];
    }

    /**
     * استعلام و اعتبارسنجی توکن کاربر (verify_token)
     * مشخصات کاربر، وضعیت احراز هویت و مانده زنده کیف پول را بازمی‌گرداند
     */
    public function verifyToken(string $token): array
    {
        if (empty($token)) {
            return ['success' => false, 'message' => 'توکن ارائه نشده است.'];
        }

        $endpoint = '/api/auth.php?action=verify_token';
        $payload = ['token' => $token];

        $response = $this->callApi('POST', $endpoint, $payload, $token);

        if (!$response) {
            return ['success' => false, 'message' => 'عدم پاسخگویی از سرور هسته ونوکس (Core Connection Failed).'];
        }

        return $response;
    }

    /**
     * کسر مبلغ از موجودی کیف پول کاربر برای خرید سرویس یا تمدید (deduct_wallet)
     * در صورتی که موجودی کافی نباشد، false برمی‌گرداند تا فرآیند صدور فاکتور درگاه آغاز شود
     */
    public function deductWallet(int $userId, int $amountIrr, string $description, string $orderId, ?string $userToken = null): array
    {
        if ($amountIrr === 0) {
            return [
                'success'        => true,
                'transaction_id' => 'FREE-' . strtoupper(substr(md5($orderId . time()), 0, 10)),
                'amount_irr'     => 0,
                'message'        => 'سفارش رایگان بدون نیاز به کسر وجه.'
            ];
        }

        if ($amountIrr < 0) {
            return ['success' => false, 'message' => 'مبلغ کسر از کیف پول نامعتبر است.'];
        }

        // ۱. ابتدا مانده لحظه‌ای کیف پول کاربر را از هسته دریافت می‌کنیم
        $userData = null;
        if ($userToken) {
            $verifyRes = $this->verifyToken($userToken);
            if (!empty($verifyRes['success']) && !empty($verifyRes['user'])) {
                $userData = $verifyRes['user'];
            }
        }

        $currentBalance = isset($userData['balance_irr']) ? (int)$userData['balance_irr'] : null;

        // اگر از طریق توکن مستقیم مانده مشخص بود و کمتر از نیاز بود
        if ($currentBalance !== null && $currentBalance < $amountIrr) {
            return [
                'success' => false,
                'error_code' => 'INSUFFICIENT_BALANCE',
                'current_balance_irr' => $currentBalance,
                'required_amount_irr' => $amountIrr,
                'shortage_irr' => $amountIrr - $currentBalance,
                'message' => 'موجودی کیف پول شما کافی نیست. لطفاً کیف پول خود را شارژ کنید یا مستقیم از درگاه بانکی پرداخت نمایید.'
            ];
        }

        // ۲. ارسال درخواست کسر وجه به اندپوینت هسته مرکزی
        $endpoint = '/api/invoices.php?action=wallet_deduct';
        $payload = [
            'user_id'         => $userId,
            'amount_irr'      => $amountIrr,
            'description'     => $description,
            'client_id'       => $this->clientId,
            'client_order_id' => $orderId,
            'token'           => $userToken
        ];

        $res = $this->callApi('POST', $endpoint, $payload);

        // اگر اندپوینت رسمی پاسخ مستقیم داد
        if ($res && is_bool($res['success'] ?? null)) {
            return $res;
        }

        return ['success' => false, 'error_code' => 'PAYMENT_UNCONFIRMED', 'message' => 'کسر وجه از کیف پول تأیید نشد.'];
    }

    /**
     * عودت وجه به کیف پول کاربر در صورت شکست عملیات ساخت سرور (refund_wallet)
     */
    public function refundWallet(int $userId, int $amountIrr, string $reason, string $orderId): array
    {
        $endpoint = '/api/invoices.php?action=wallet_refund';
        $payload = [
            'user_id'         => $userId,
            'amount_irr'      => $amountIrr,
            'reason'          => $reason,
            'client_id'       => $this->clientId,
            'client_order_id' => $orderId
        ];

        $res = $this->callApi('POST', $endpoint, $payload);
        if ($res && isset($res['success'])) {
            return $res;
        }

        return ['success' => false, 'message' => 'بازگشت وجه به کیف پول تأیید نشد.'];
    }

    /**
     * صدور فاکتور رسمی درگاه بانکی ۱۰ دقیقه‌ای شاپرک (create_invoice)
     */
    public function createInvoice(int $amountIrr, string $description, string $callbackUrl, ?string $clientOrderId = null, ?string $userToken = null, ?int $userId = null, ?string $idempotencyKey = null, string $paymentKind = 'order'): array
    {
        if (!PricingEngine::payable($amountIrr, false)) {
            return ['success' => false, 'message' => 'مبلغ درگاه باید حداقل ۱٬۰۰۰ تومان و به تومان کامل باشد.'];
        }
        $endpoint = '/api/invoices.php?action=create';
        $payload = [
            'amount_irr'      => $amountIrr,
            'description'     => $description,
            'callback_url'    => $callbackUrl,
            'client_id'       => $this->clientId,
            'client_order_id' => $clientOrderId,
            'payment_kind'    => $paymentKind,
            'user_token'      => $userToken
        ];
        if ($idempotencyKey !== null) {
            $payload['idempotency_key'] = $idempotencyKey;
        }

        $res = $this->callApi('POST', $endpoint, $payload);
        if (!$res) {
            return [
                'success' => false,
                'message' => 'خطا در ارتباط با درگاه پرداخت هسته ونوکس.'
            ];
        }

        if (($res['success'] ?? false) === true) {
            $res['invoice'] = $res['invoice'] ?? $res;
        }
        return $res;
    }

    public function walletRenewal(string $action, array $request): array
    {
        $response = $this->callApi('POST', '/api/invoices.php?action=wallet_renewal_' . $action, $request,
            httpStatus: $httpStatus);
        // Older Core deployments have no machine-readable error for an unknown invoice action.
        if ($httpStatus === 400 && ($response['success'] ?? null) === false
            && ($response['message'] ?? null) === 'عملیات فاکتور نامعتبر است.') {
            return ['success' => false, 'error_code' => 'RENEWAL_UNSUPPORTED'];
        }
        return $response ?? [];
    }

    public function refundServiceInvoice(string $number, int $user, int $amount, bool $preview = false): bool
    {
        $action = $preview ? 'service_refund_preview' : 'service_refund';
        $response = $this->callApi('POST', '/api/invoices.php?action=' . $action,
            ['invoice_num' => $number, 'user_id' => $user, 'amount_irr' => $amount]);
        return ($response['success'] ?? false) === true && ($response['preview'] ?? false) === $preview
            && ($response['invoice_num'] ?? null) === $number
            && ($response['amount_irr'] ?? null) === $amount && ($response['user_id'] ?? null) === $user;
    }

    public function resizeRefund(string $number, int $user, int $amount, string $key, bool $preview): bool
    {
        $action = $preview ? 'resize_refund_preview' : 'resize_refund';
        $expected = ['invoice_num' => $number, 'user_id' => $user, 'amount_irr' => $amount, 'resize_key' => $key];
        $response = $this->callApi('POST', '/api/invoices.php?action=' . $action, $expected);
        foreach ($expected as $field => $value) {
            if (($response[$field] ?? null) !== $value) return false;
        }
        return ($response['success'] ?? false) === true && ($response['preview'] ?? false) === $preview;
    }

    public function verifyInvoice(string $reference): array
    {
        $response = $this->callApi('POST', '/api/invoices.php?action=verify', ['invoice_num' => $reference]);
        return ['success' => $response['success'] ?? false, 'invoice' => $response['invoice'] ?? $response ?? []];
    }

    public function getInvoiceStatus(string $invoiceNum, ?string $userToken = null): array
    {
        $endpoint = '/api/invoices.php?action=status&invoice_num=' . urlencode($invoiceNum);
        $res = $this->callApi('GET', $endpoint, bearerToken: $userToken);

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
    private function callApi(string $method, string $endpoint, array $data = [], ?string $bearerToken = null, ?int &$httpStatus = null, bool $sendServiceAuth = true, bool $sendClientIp = false): ?array
    {
        $url = rtrim($this->coreUrl, '/') . '/' . ltrim($endpoint, '/');

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: VenuxServer-VnServer/1.0'
        ];

        if ($bearerToken) {
            $headers[] = 'Authorization: Bearer ' . $bearerToken;
        } elseif ($sendServiceAuth && $this->apiSecret !== '') {
            $headers[] = 'Authorization: Service ' . $this->clientId . ':' . $this->apiSecret;
            $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
            if ($sendClientIp && filter_var($clientIp, FILTER_VALIDATE_IP)) {
                $headers[] = 'X-Venux-Client-IP: ' . $clientIp;
            }
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
        }

        $response = curl_exec($ch);
        $httpStatus = $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        if ($response === false) {
            error_log("VenuxCoreBridge Error calling {$url}: {$curlError}");
            return null;
        }

        $decoded = json_decode($response, true);
        if ($decoded === null && !empty($response)) {
            error_log("VenuxCoreBridge Non-JSON response from {$url} (HTTP {$httpCode})");
        }

        $validStatus = ($httpCode >= 200 && $httpCode < 300)
            || ($httpCode >= 400 && $httpCode < 500 && ($decoded['success'] ?? null) === false);
        return is_array($decoded) && $validStatus ? $decoded : null;
    }

}
