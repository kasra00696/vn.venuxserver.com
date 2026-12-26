<?php

namespace VnServer\Core;

final class SystemKey
{
    private static function path(): string
    {
        return (getenv('VNSERVER_CONFIG_DIR') ?: dirname(__DIR__) . '/config') . '/system_key.local.php';
    }

    public static function read(): string
    {
        $path = self::path();
        $value = is_file($path) ? require $path : getenv('VENUX_SYSTEM_API_KEY');
        return is_string($value) && self::valid($value) ? $value : '';
    }

    public static function valid(#[\SensitiveParameter] string $value): bool
    {
        return preg_match('/^vns_[a-f0-9]{64}$/D', $value) === 1;
    }

    public static function save(#[\SensitiveParameter] string $key): bool
    {
        return self::valid($key) && PrivatePhpConfig::saveString(self::path(), $key);
    }
}
