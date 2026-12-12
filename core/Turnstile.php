<?php

namespace VnServer\Core;

final class Turnstile
{
    private string $siteKey;
    private string $secretKey;

    public function __construct()
    {
        $path = (getenv('VNSERVER_CONFIG_DIR') ?: dirname(__DIR__) . '/config') . '/turnstile.local.php';
        $config = is_file($path) ? require $path : [];
        $this->siteKey = trim(getenv('VNSERVER_TURNSTILE_SITE_KEY') ?: ($config['site_key'] ?? ''));
        $this->secretKey = trim(getenv('VNSERVER_TURNSTILE_SECRET_KEY') ?: ($config['secret_key'] ?? ''));
    }

    public function siteKey(): string
    {
        return $this->siteKey;
    }

    public function error(mixed $token, string $action): ?string
    {
        if ($this->siteKey === '' && $this->secretKey === '') {
            return null;
        }

        $unavailable = 'بررسی امنیتی موقتاً در دسترس نیست. کمی بعد دوباره تلاش کنید.';
        if ($this->siteKey === '' || $this->secretKey === '') {
            return $unavailable;
        }
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            return 'لطفاً بررسی امنیتی را کامل کنید.';
        }

        $request = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($request, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['secret' => $this->secretKey, 'response' => $token]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
        ]);
        $body = curl_exec($request);
        $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
        curl_close($request);

        $result = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($result)) {
            return $unavailable;
        }

        $hostname = parse_url(VNSERVER_BASE_URL, PHP_URL_HOST);
        if (($result['success'] ?? false) === true
            && ($result['action'] ?? '') === $action
            && is_string($hostname)
            && strcasecmp((string) ($result['hostname'] ?? ''), $hostname) === 0) {
            return null;
        }

        return 'بررسی امنیتی تأیید نشد. دوباره تلاش کنید.';
    }
}
