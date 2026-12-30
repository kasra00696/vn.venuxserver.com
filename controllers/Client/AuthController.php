<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\Csrf;
use VnServer\Core\AccountCaptcha;
use VnServer\Core\ClientSessions;

final class AuthController extends ClientController
{
    private const FORMS = [
        'login' => '/auth/login', 'register' => '/auth/register', 'sms' => '/auth/login/sms',
        'sms-code' => '/auth/login/sms/code',
    ];
    private const CAPTCHA_THRESHOLD = 3;
    private const CAPTCHA_ERROR = 'کد تصویر را وارد کنید. اگر کد قبلی منقضی شده، از تصویر جدید استفاده کنید.';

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
        $form = $register ? 'register' : 'login';
        $view = dirname(__DIR__, 2) . '/views/client/' . $form . '.php';
        if ($this->checkOnFirstVisit($next, $form)) {
            return;
        }
        $fields = [];
        $error = '';
        $errorField = '';
        $notice = $this->takeNotice();
        $mfa = $_SESSION['account_login_mfa'] ?? [];
        $requiresOtp = !$register && ($mfa['expires'] ?? 0) > time();
        if ($requiresOtp) {
            $fields['identifier'] = $mfa['identifier'];
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::check();
            $password = $this->formValue('password');
            if ($register) {
                foreach (['username', 'email', 'phone'] as $name) {
                    $fields[$name] = trim($this->formValue($name));
                }
                $fields['phone'] = self::asciiDigits($fields['phone']);
            } else {
                $fields['identifier'] = trim($this->formValue('identifier'));
                if ($requiresOtp && $mfa['identifier'] !== $fields['identifier']) {
                    $requiresOtp = false;
                    unset($_SESSION['account_login_mfa']);
                }
            }

            if ($this->formValue('refresh_captcha') === '1') {
                $this->consumeCaptcha($form);
                $captcha = $this->captchaFor($form);
                require $view;
                return;
            }
            $handoff = $this->browserHandoff();
            $otp = self::asciiDigits(trim($this->formValue('otp')));
            if (!$this->allowCaptchaAttempt($form)) {
                $result = ['message' => self::CAPTCHA_ERROR];
                $errorField = 'captcha_answer';
            } elseif ($register && $fields['phone'] === '') {
                $result = ['message' => 'شماره موبایل را وارد کنید.'];
                $errorField = 'phone';
            } elseif ($register && !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
                $result = ['message' => 'یک نشانی ایمیل معتبر وارد کنید.'];
                $errorField = 'email';
            } elseif ($handoff === null) {
                $this->retryFromForm($next, $form);
                return;
            } elseif (strlen($password) > ($register ? 72 : 4096) || (!$register && strlen($fields['identifier']) > 764)) {
                $result = ['message' => 'طول نام کاربری یا رمز عبور بیشتر از حد مجاز است.'];
            } elseif (!$register && !$this->validFactor($otp)) {
                $result = ['message' => 'کد شش‌رقمی برنامهٔ رمزساز یا کد بازیابی ۲۰ کاراکتری را وارد کنید.'];
                $errorField = $requiresOtp ? 'otp' : '';
            } elseif ($register && $password !== $this->formValue('password_confirmation')) {
                $result = ['message' => 'رمز عبور و تکرار آن یکسان نیستند.'];
                $errorField = 'password_confirmation';
            } elseif ($register) {
                $result = $this->coreBridge->register(
                    $fields + ['display_name' => $fields['username'], 'password' => $password],
                    $handoff
                );
            } else {
                $result = $this->coreBridge->login($fields['identifier'], $password, $otp, $handoff);
            }

            if (($result['success'] ?? false) === true) {
                $this->finishSignIn($result, $handoff, $next, $form);
                return;
            }
            if (!$register && ($result['error_code'] ?? '') === 'OTP_REQUIRED') {
                $requiresOtp = true;
                $_SESSION['account_login_mfa'] = ['identifier' => $fields['identifier'], 'expires' => time() + 600];
            }
            if ($register && ($result['error_code'] ?? '') === 'CORE_UNAVAILABLE') {
                $this->signInFailed($next, $form);
                return;
            }
            $error = $result['message'] ?? 'درخواست حساب انجام نشد.';
        }
        $captcha = $this->captchaFor($form);
        require $view;
    }

    private function checkOnFirstVisit(string $next, string $form): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !self::acceptsBrowserCallback()
            || !empty($_SESSION['venux_user'])) {
            return false;
        }
        $browser = $_SESSION['venux_browser_check'] ?? null;
        // An empty result records a failed Core check and prevents a redirect loop.
        $expiredLoginCheck = $form !== 'register' && isset($browser['challenge']) && $this->browserChallenge() === null;
        if ($browser !== null && !$expiredLoginCheck) {
            return false;
        }
        $this->checkCoreBrowser($next, $form);
        return true;
    }

    public function restartSignIn(): void
    {
        $form = $_GET['form'] ?? 'login';
        if (!is_string($form) || !isset(self::FORMS[$form])) {
            $form = 'login';
        }
        $next = $this->accountNext();
        if (!self::acceptsBrowserCallback()) {
            $this->redirectToForm($next, $form);
            return;
        }
        $this->checkCoreBrowser($next, $form);
    }

    private function browserHandoff(): ?array
    {
        if (!self::acceptsBrowserCallback()) {
            return [];
        }
        $challenge = $this->browserChallenge();
        if ($challenge === null) {
            return null;
        }
        return ['browser_handoff' => [
            'redirect_uri' => $this->coreBridge->browserCallback(),
            'browser_challenge' => $challenge,
            'state' => bin2hex(random_bytes(32)),
        ]];
    }

    private function browserChallenge(): ?string
    {
        $browser = $_SESSION['venux_browser_check'] ?? [];
        return !empty($browser['challenge']) && ($browser['expires'] ?? 0) > time() ? $browser['challenge'] : null;
    }

    private function retryFromForm(string $next, string $form): void
    {
        $_SESSION['account_notice'] = 'لطفاً فرم را دوباره تکمیل کنید.';
        $this->checkCoreBrowser($next, $form);
    }

    private function finishSignIn(#[\SensitiveParameter] array $result, array $handoff, string $next, string $form): void
    {
        $token = $result['token_data']['token'] ?? '';
        if (is_string($token) && preg_match('/^[a-f0-9]{64}$/iD', $token)) {
            if (!$handoff && $this->openAccountSession($token)) {
                header('Location: ' . $next, true, 303);
                return;
            }
            $code = $result['browser_handoff']['code'] ?? '';
            if ($handoff && !isset($result['browser_handoff_error']) && is_string($code) && preg_match('/^[a-f0-9]{64}$/D', $code)) {
                $state = $handoff['browser_handoff']['state'];
                $expiresIn = min(90, max(1, (int)($result['browser_handoff']['expires_in'] ?? 90)));
                $_SESSION['venux_handoff'] = compact('state', 'token', 'next', 'form') + ['expires' => time() + $expiresIn];
                $this->sendCoreHandoff($code, $state);
                return;
            }
        }
        $this->signInFailed($next, $form);
    }

    private function signInFailed(string $next, string $form): void
    {
        $_SESSION['venux_browser_check'] = [];
        $_SESSION['account_notice'] = $form === 'register'
            ? 'ممکن است حساب ساخته شده باشد. برای ادامه از فرم ورود استفاده کنید.'
            : 'نشست ونوکس تکمیل نشد. دوباره وارد شوید.';
        $this->redirectToForm($next, $form === 'register' ? 'login' : $form);
    }

    private function redirectToForm(string $next, string $form): void
    {
        header('Location: ' . self::FORMS[$form] . '?' . http_build_query(['next' => $next]), true, 303);
    }

    private function takeNotice(): string
    {
        $notice = $_SESSION['account_notice'] ?? '';
        unset($_SESSION['account_notice']);
        return $notice;
    }

    private function consumeCaptcha(string $form): bool
    {
        return AccountCaptcha::consume($form, $this->formValue('captcha_id'),
            self::asciiDigits(trim($this->formValue('captcha_answer'))));
    }

    private function captchaBucket(string $form): string
    {
        return hash('sha256', "client-auth\0" . $form . "\0" . ($_SERVER['REMOTE_ADDR'] ?? ''));
    }

    private function captchaFor(string $form): ?array
    {
        $required = $form === 'register' || (int)$this->db->fetchColumn(
            'SELECT attempts FROM vn_login_limits WHERE bucket = UNHEX(?) AND expires_at > NOW()',
            [$this->captchaBucket($form)]
        ) >= self::CAPTCHA_THRESHOLD;
        return $required ? AccountCaptcha::issue($form) : null;
    }

    private function allowCaptchaAttempt(string $form): bool
    {
        if ($form === 'register') {
            return $this->consumeCaptcha($form);
        }

        $bucket = $this->captchaBucket($form);
        $this->db->beginTransaction();
        try {
            // Reserve a slot while holding the row lock so parallel submissions share the same allowance.
            $this->db->query("INSERT INTO vn_login_limits (bucket, attempts, expires_at)
                VALUES (UNHEX(?), 1, NOW() + INTERVAL 5 MINUTE)
                ON DUPLICATE KEY UPDATE attempts = IF(expires_at <= NOW(), 1, LEAST(attempts + 1, ?)),
                expires_at = IF(expires_at <= NOW(), NOW() + INTERVAL 5 MINUTE, expires_at)",
                [$bucket, self::CAPTCHA_THRESHOLD + 1]);
            $attempts = (int)$this->db->fetchColumn(
                'SELECT attempts FROM vn_login_limits WHERE bucket = UNHEX(?)', [$bucket]
            );
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $attempts <= self::CAPTCHA_THRESHOLD || $this->consumeCaptcha($form);
    }

    private function validFactor(string $otp): bool
    {
        return $otp === '' || preg_match('/^(?:[0-9]{6}|[a-f0-9]{20})$/D', $otp) === 1;
    }

    public function smsLogin(): void
    {
        $this->smsForm();
    }

    public function smsCode(): void
    {
        $this->smsForm(false);
    }

    public function requestSms(): void
    {
        $this->smsForm(true);
    }

    public function verifySms(): void
    {
        $this->smsForm(false);
    }

    private function smsForm(?bool $requestCode = null): void
    {
        header('Cache-Control: no-store');
        $next = $this->accountNext();
        $form = 'sms';
        if ($this->checkOnFirstVisit($next, $requestCode === false ? 'sms-code' : $form)) {
            return;
        }

        $sms = $_SESSION['account_sms'] ?? [];
        $trace = $sms['trace'] ?? '';
        $active = ($sms['expires'] ?? 0) > time();
        $sending = $requestCode !== false || !$active;
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && $requestCode === false && !$active) {
            $this->redirectToForm($next, $form);
            return;
        }
        $phone = $sms['phone'] ?? '';
        $notice = $this->takeNotice();
        $error = '';
        $errorField = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::check();
            $sending = $requestCode;
            $phone = $sending ? trim($this->formValue('phone')) : $phone;
            if (!$sending && !$active) {
                $sending = true;
                $error = 'مهلت کد پیامک تمام شده است. کد تازه بگیرید.';
            } elseif ($this->formValue('refresh_captcha') === '1') {
                $this->consumeCaptcha($form);
                $captcha = $this->captchaFor($form);
                require dirname(__DIR__, 2) . '/views/client/login_sms.php';
                return;
            } elseif (!$this->allowCaptchaAttempt($form)) {
                $error = self::CAPTCHA_ERROR;
                $errorField = 'captcha_answer';
            } elseif ($sending) {
                $error = $this->sendLoginSms($phone, $sms, $trace, $errorField);
                if ($error === '') {
                    $this->redirectToForm($next, 'sms-code');
                    return;
                }
            } elseif (($handoff = $this->browserHandoff()) === null) {
                $this->retryFromForm($next, 'sms-code');
                return;
            } else {
                $code = self::asciiDigits(trim($this->formValue('code')));
                $otp = self::asciiDigits(trim($this->formValue('otp')));
                if (!preg_match('/^[0-9]{6}$/D', $code)) {
                    $error = 'کد پیامک را به‌صورت عدد شش‌رقمی وارد کنید.';
                    $errorField = 'code';
                } elseif (!$this->validFactor($otp)) {
                    $error = 'کد شش‌رقمی برنامهٔ رمزساز یا کد بازیابی ۲۰ کاراکتری را وارد کنید.';
                    $errorField = !empty($sms['mfa']) ? 'otp' : '';
                } else {
                    $result = $this->coreBridge->verifyLoginSms($sms['id'], $code, $otp, $handoff);
                    if (($result['success'] ?? false) === true) {
                        unset($_SESSION['account_sms']);
                        $this->finishSignIn($result, $handoff, $next, $form);
                        return;
                    }
                    if (($result['error_code'] ?? '') === 'OTP_REQUIRED') {
                        $_SESSION['account_sms']['mfa'] = $sms['mfa'] = true;
                    }
                    $error = $result['message'] ?? 'بررسی کد پیامک انجام نشد.';
                }
            }
        }

        $captcha = $this->captchaFor($form);
        require dirname(__DIR__, 2) . '/views/client/login_sms.php';
    }

    private static function normalizeSmsPhone(string $phone): ?string
    {
        $phone = preg_replace('/[\s()-]+/u', '', self::asciiDigits($phone)) ?? '';
        $phone = preg_replace('/^(?:\+98|0098|98)(?=9[0-9]{9}$)/D', '0', $phone) ?? '';
        return preg_match('/^09[0-9]{9}$/D', $phone) === 1 ? $phone : null;
    }

    private function sendLoginSms(string $phone, array $sms, string &$trace, string &$errorField): string
    {
        if (($sms['retry'] ?? 0) > time()) {
            return 'برای درخواست دوباره، ' . ($sms['retry'] - time()) . ' ثانیه صبر کنید.';
        }
        $phone = self::normalizeSmsPhone($phone);
        if ($phone === null) {
            $errorField = 'phone';
            return 'شماره موبایل ایران را با ۰۹ یا ‎+۹۸ وارد کنید.';
        }
        $result = $this->coreBridge->requestLoginSms($phone);
        $trace = $result['core_request_id'] ?? '';
        $id = $result['request_id'] ?? '';
        if (($result['success'] ?? false) !== true || !is_string($id) || !preg_match('/^[a-f0-9]{48}$/D', $id)) {
            return $result['message'] ?? 'درخواست کد پیامک انجام نشد.';
        }
        $now = time();
        $_SESSION['account_sms'] = [
            'id' => $id,
            'phone' => $phone,
            'trace' => $trace,
            'expires' => $now + min(180, max(1, (int)($result['expires_in'] ?? 180))),
            'retry' => $now + max(60, (int)($result['retry_after'] ?? 60)),
        ];
        $_SESSION['account_notice'] = 'اگر این شماره در حساب ونوکس ثبت شده باشد، پیامک ورود را دریافت می‌کنید.';
        return '';
    }

    public static function shouldCheckPublicSession(): bool
    {
        return self::acceptsBrowserCallback() && empty($_SESSION['venux_user']) && empty($_SESSION['venux_sso_paused'])
            && !isset($_SESSION['venux_browser_check'])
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
        $_SESSION['venux_browser_check'] ??= [];
        session_write_close();
        header('Referrer-Policy: no-referrer');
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
        require dirname(__DIR__, 2) . '/views/client/core_handoff.php';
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
        $recoveryMethod = ($_GET['method'] ?? '') === 'account' ? 'account' : 'phone';
        $query = '?' . http_build_query(['next' => $next]);
        $url = '/auth/forgot-password' . $query;
        if ($recoveryMethod === 'account') {
            $url .= '&method=account';
        }
        $flow = $_SESSION['account_reset'] ?? [];
        if (($flow['expires'] ?? 0) <= time()) {
            unset($_SESSION['account_reset']);
            $flow = [];
        }
        $step = isset($flow['token']) ? 'complete_reset' : (isset($flow['id']) ? 'verify_otp' : 'request_otp');
        $trace = $flow['trace'] ?? '';
        $mobileCode = ($flow['channel'] ?? '') === 'sms';
        $error = '';
        $errorField = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::check();
            $action = $this->formValue('action');
            if ($action === 'restart') {
                unset($_SESSION['account_reset']);
                header('Location: ' . $url, true, 303);
                return;
            }
            $password = $this->formValue('new_password');
            $identifier = trim($this->formValue('identifier'));
            if ($this->formValue('refresh_captcha') === '1') {
                $this->consumeCaptcha('reset');
                $captcha = $this->captchaFor('reset');
                require dirname(__DIR__, 2) . '/views/client/forgot_password.php';
                return;
            }
            $captchaRejected = $action === $step && !$this->allowCaptchaAttempt('reset');
            $phone = self::normalizeSmsPhone($identifier);
            $channel = str_contains($identifier, '@') ? 'email'
                : ($phone === null ? 'auto' : 'sms');
            $code = self::asciiDigits(trim($this->formValue('code')));
            $invalidPhone = $step === 'request_otp' && $this->formValue('recovery_method') === 'phone' && $phone === null;
            $invalidCode = $step === 'verify_otp' && !preg_match('/^[0-9]{6}$/D', $code);
            $passwordMismatch = $step === 'complete_reset' && $password !== $this->formValue('password_confirmation');
            $result = match (true) {
                $action !== $step => ['message' => 'مرحلهٔ بازیابی تغییر کرده است. فرم را دوباره تکمیل کنید.'],
                $captchaRejected => ['message' => self::CAPTCHA_ERROR],
                $invalidPhone => ['message' => 'شماره موبایل ایران را با ۰۹ یا ‎+۹۸ وارد کنید.'],
                $step === 'request_otp' => $this->coreBridge->resetPassword($step, [
                    'identifier' => $phone ?? $identifier,
                    'channel' => $channel,
                ]),
                $invalidCode => [
                    'message' => 'کد بازیابی را به‌صورت عدد شش‌رقمی وارد کنید.',
                ],
                $step === 'verify_otp' => $this->coreBridge->resetPassword($step, [
                    'request_id' => $flow['id'],
                    'code' => $code,
                ]),
                $passwordMismatch => [
                    'message' => 'رمز عبور و تکرار آن یکسان نیستند.',
                ],
                default => $this->coreBridge->resetPassword($step, [
                    'reset_token' => $flow['token'],
                    'new_password' => $password,
                ]),
            };

            if ($step === 'request_otp') {
                $trace = $result['core_request_id'] ?? '';
            }
            if (($result['success'] ?? false) === true) {
                if ($step === 'request_otp' && (int)($result['request_id'] ?? 0) > 0) {
                    $_SESSION['account_reset'] = [
                        'id' => (int)$result['request_id'],
                        'trace' => $trace,
                        'channel' => $channel,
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
                    (new ClientSessions($this->db))->forgetCurrent();
                    ClientSessions::clearIdentity();
                    $_SESSION['account_notice'] = 'رمز عبور تغییر کرد. با رمز جدید وارد شوید.';
                    header('Location: /auth/login' . $query, true, 303);
                    return;
                }
            }
            $error = $result['message'] ?? 'بازیابی انجام نشد. دوباره تلاش کنید.';
            if ($action === $step) {
                $errorField = match (true) {
                    $captchaRejected => 'captcha_answer',
                    $invalidPhone => 'identifier',
                    $invalidCode => 'code',
                    $passwordMismatch => 'password_confirmation',
                    default => '',
                };
            }
        }
        $captcha = $this->captchaFor('reset');
        require dirname(__DIR__, 2) . '/views/client/forgot_password.php';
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
            if (($handoff['expires'] ?? 0) > time() && ($_GET['session'] ?? '') === 'created'
                && !isset($_GET['error']) && $this->openAccountSession($handoff['token'] ?? '', issuedForThisClient: true)) {
                header('Location: ' . $handoff['next'], true, 303);
                return;
            }
            $this->signInFailed($handoff['next'], $handoff['form'] ?? 'login');
            return;
        }

        $flow = is_string($state) && preg_match('/^[a-f0-9]{64}$/D', $state)
            ? ($_SESSION['venux_sso_flows'][$state] ?? []) : [];
        if (!$flow) {
            $_SESSION['venux_browser_check'] ??= [];
            $_SESSION['account_notice'] = 'مهلت درخواست ورود تمام شده یا درخواست معتبر نیست. دوباره وارد شوید.';
            $this->redirectToForm('/client', 'login');
            return;
        }
        unset($_SESSION['venux_sso_flows'][$state]);
        $form = $flow['form'];
        $next = $flow['next'];
        if ($flow['expires'] > time() && ($_GET['error'] ?? '') === 'login_required' && !isset($_GET['code'])) {
            $challenge = $_GET['browser_challenge'] ?? '';
            if (is_string($challenge) && preg_match('/^[a-f0-9]{64}$/D', $challenge)) {
                $_SESSION['venux_browser_check'] = ['challenge' => $challenge, 'expires' => time() + 600];
                if ($form === null) {
                    header('Location: ' . $next, true, 303);
                } else {
                    $this->redirectToForm($next, $form);
                }
                return;
            }
        } elseif ($flow['expires'] > time() && !isset($_GET['error'])
            && is_string($code) && preg_match('/^[a-f0-9]{64}$/D', $code)) {
            $exchange = $this->coreBridge->exchangeCode($code, $flow['verifier']);
            $token = $exchange['token_data']['token'] ?? '';
            if (($exchange['success'] ?? false) === true && is_string($token)
                && $this->openAccountSession($token, issuedForThisClient: true)) {
                header('Location: ' . $next, true, 303);
                return;
            }
        }

        $_SESSION['venux_browser_check'] = [];
        $_SESSION['account_notice'] = 'بررسی نشست ونوکس کامل نشد. دوباره وارد شوید.';
        $this->redirectToForm($next, $form ?? 'login');
    }

    private function openAccountSession(#[\SensitiveParameter] string $token, bool $issuedForThisClient = false): bool
    {
        $res = $this->coreBridge->verifyToken($token, $issuedForThisClient);
        if (($res['success'] ?? false) === true) {
            $sessions = new ClientSessions($this->db);
            if (!$sessions->bindIdentity($res['user'])) {
                error_log('Venux SSO: Core identity conflicts with the local account binding.');
                return false;
            }
            if (!session_regenerate_id(true)) {
                return false;
            }
            $sessions->forgetCurrent();
            $signedInAt = time();
            $sessions->open((int)$res['user']['id'], $signedInAt);
            unset($_SESSION['account_reset'], $_SESSION['wallet_topups'], $_SESSION['order_checkouts'], $_SESSION['csrf'],
                $_SESSION['venux_sso_paused'], $_SESSION['venux_sso_flows'], $_SESSION['venux_handoff'],
                $_SESSION['venux_browser_check'], $_SESSION['account_login_mfa'], $_SESSION['account_sms']);
            $_SESSION['venux_core_sso_confirmed_at'] = $signedInAt;
            $_SESSION['venux_identity_bound'] = true;
            $_SESSION['venux_file_identity'] = $res['client_id'] === null;
            $_SESSION['venux_token'] = $token;
            $_SESSION['venux_user']  = $res['user'];
            try {
                $this->db->query(
                    'INSERT INTO vn_users (id, username, display_name, email, phone, last_vnserver_login_at) VALUES (?, ?, ?, ?, ?, NOW())
                     ON DUPLICATE KEY UPDATE username = VALUES(username), display_name = COALESCE(display_name, VALUES(display_name)),
                         email = COALESCE(VALUES(email), email), phone = COALESCE(VALUES(phone), phone), last_vnserver_login_at = NOW()',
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
        $revoked = $this->coreBridge->logout($_SESSION['venux_token'] ?? '');
        if ($revoked === null) {
            $retryLogout = true;
            require dirname(__DIR__, 2) . '/views/client/core_unavailable.php';
            return;
        }
        (new ClientSessions($this->db))->forgetCurrent();
        ClientSessions::clearIdentity();
        if (!$revoked) {
            $_SESSION['venux_browser_check'] = [];
            $_SESSION['account_notice'] = 'نشست قبلی فعال نبود. برای ورود دوباره، بررسی نشست را آغاز کنید.';
            $this->redirectToForm('/client', 'login');
            return;
        }
        header('Location: /', true, 303);
    }

    /**
     * فروشگاه سرویس‌های جدید (Store / New Order)
     */
}
