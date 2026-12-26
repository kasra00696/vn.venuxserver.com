<?php

namespace VnServer\Core;

final class SsoServiceKey
{
    private static function path(): string
    {
        return (getenv('VNSERVER_CONFIG_DIR') ?: dirname(__DIR__) . '/config') . '/core_secrets.local.php';
    }

    public static function valid(#[\SensitiveParameter] string $key): bool
    {
        return preg_match('/^[a-f0-9]{64}$/D', $key) === 1;
    }

    public static function read(): string
    {
        $path = self::path();
        $local = is_readable($path) ? require $path : null;
        if (is_string($local) && self::valid(trim($local))) {
            return trim($local);
        }
        $environment = trim((string)getenv('VENUX_API_SECRET'));
        return self::valid($environment) ? $environment : '';
    }

    public static function save(#[\SensitiveParameter] string $key): bool
    {
        return self::valid($key) && PrivatePhpConfig::saveString(self::path(), $key);
    }
}
