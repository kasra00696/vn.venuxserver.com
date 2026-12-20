<?php

namespace VnServer\Core;

final class ServiceCredentials
{
    private const FIELDS = ['root_password', 'vnc_password'];

    // Old rows must still be migrated after the original provider is uninstalled.
    public static function migrateLegacy(Database $db): void
    {
        if (!self::available()) return;
        foreach ($db->fetchAll("SELECT id, module_data FROM vn_services
            WHERE JSON_CONTAINS_PATH(module_data, 'one', '$.root_password', '$.vnc_password', '$.ptero_password')
            ORDER BY id LIMIT 100") as $legacy) {
            $data = json_decode($legacy['module_data'], true, 512, JSON_THROW_ON_ERROR);
            unset($data['ptero_password']);
            $sealed = self::seal($data);
            $db->update('vn_services', ['module_data' => json_encode($sealed, JSON_THROW_ON_ERROR)],
                'id = ? AND module_data = ?', [$legacy['id'], $legacy['module_data']]);
        }
    }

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

    public static function seal(array $data, array $extraFields = []): array
    {
        $credentials = array_intersect_key($data, array_flip(array_merge(self::FIELDS, $extraFields)));
        if (!$credentials) {
            return $data;
        }
        if (!self::available()) {
            throw new \RuntimeException('Service credential key is unavailable');
        }
        if (isset($data['credentials'])) {
            $stored = self::reveal(['credentials' => $data['credentials']]);
            unset($stored['credentials']);
            if (!$stored) throw new \RuntimeException('Stored service credentials are unreadable');
            $credentials += $stored;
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
