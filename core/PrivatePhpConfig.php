<?php

namespace VnServer\Core;

final class PrivatePhpConfig
{
    public static function saveString(string $path, #[\SensitiveParameter] string $value): bool
    {
        $temp = $path . '.' . bin2hex(random_bytes(12)) . '.local.php';
        $body = "<?php\nreturn " . var_export($value, true) . ";\n";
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
