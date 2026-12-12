<?php

namespace VnServer\Core;

final class ServiceCredentials
{
    private const FIELDS = ['root_password', 'vnc_password'];

    public static function available(): bool
    {
        return function_exists('sodium_crypto_secretbox') && strlen(self::key()) === 32;
    }

    private static function key(): string
    {
        $encoded = getenv('VNSERVER_CREDENTIAL_KEY');
        if ($encoded === false || $encoded === '') {
            $file = (getenv('VNSERVER_CONFIG_DIR') ?: dirname(__DIR__) . '/config') . '/service_credentials.local.php';
            $encoded = is_readable($file) ? require $file : '';
        }
        return is_string($encoded) ? (base64_decode($encoded, true) ?: '') : '';
    }

    public static function seal(array $data): array
    {
        $credentials = array_intersect_key($data, array_flip(self::FIELDS));
        if (!$credentials) {
            return $data;
        }
        if (!self::available()) {
            throw new \RuntimeException('Service credential key is unavailable');
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $data['credentials'] = base64_encode($nonce . sodium_crypto_secretbox(
            json_encode($credentials, JSON_THROW_ON_ERROR), $nonce, self::key()
        ));
        return array_diff_key($data, $credentials);
    }

    public static function reveal(array $data): array
    {
        if (!isset($data['credentials']) || !self::available()) {
            return $data;
        }
        $bytes = base64_decode($data['credentials'], true);
        $length = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if ($bytes === false || strlen($bytes) < $length + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            return $data;
        }
        $value = sodium_crypto_secretbox_open(substr($bytes, $length), substr($bytes, 0, $length), self::key());
        return $value === false ? $data : array_replace($data, json_decode($value, true, 512, JSON_THROW_ON_ERROR));
    }
}
