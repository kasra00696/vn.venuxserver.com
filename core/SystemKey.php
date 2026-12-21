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
        if (!self::valid($key)) return false;
        $path = self::path();
        $temp = $path . '.' . bin2hex(random_bytes(12)) . '.local.php';
        $body = "<?php\nreturn " . var_export($key, true) . ";\n";
        $mask = umask(0077);
        try {
            if (@file_put_contents($temp, $body, LOCK_EX) !== strlen($body) || !@rename($temp, $path)) {
                return false;
            }
            if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
            return true;
        } finally {
            umask($mask);
            if (is_file($temp)) @unlink($temp);
        }
    }
}
