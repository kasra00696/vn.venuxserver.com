<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\Csrf;
use VnServer\Core\AccountCaptcha;

final class AuthController extends ClientController
{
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
        $view = dirname(__DIR__, 2) . '/views/client/' . ($register ? 'register.php' : 'login.php');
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
                require $view;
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
        require $view;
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
        require dirname(__DIR__, 2) . '/views/client/core_handoff.php';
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
}
