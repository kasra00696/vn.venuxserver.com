<?php
namespace VnServer\Core;

final class PublicSite
{
    public const DEFAULT_ENAMAD_URL = 'https://trustseal.enamad.ir/?id=645375&Code=2TRBYhwukDUrKTybgpdtk0MrPTKFyM6P';
    public const COMING_SOON = ['database', 'sinusbot', 'rust-ryzen'];

    public static function catalog(): array
    {
        static $catalog;
        return $catalog ??= require dirname(__DIR__) . '/catalog/services.php';
    }

    public static function paths(): array
    {
        static $paths;
        if ($paths !== null) {
            return $paths;
        }
        $paths = ['/'];
        foreach (self::catalog() as $slug => $group) {
            $paths[] = '/' . $slug;
            foreach (array_keys($group[3]) as $product) {
                $paths[] = '/' . $product;
            }
        }
        return $paths;
    }

    public static function urls(): array
    {
        $urls = [];
        foreach (self::paths() as $path) {
            if (!in_array(ltrim($path, '/'), self::COMING_SOON, true)) {
                $urls[] = VNSERVER_BASE_URL . $path;
            }
        }
        return $urls;
    }

    public static function compressLanding(string $html): string
    {
        if (!function_exists('gzencode')) {
            return $html;
        }

        $acceptEncoding = strtolower($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '');
        preg_match_all('/(?:^|,)\s*(gzip|\*)\s*(?:;\s*q\s*=\s*(0(?:\.\d{0,3})?|1(?:\.0{0,3})?))?\s*(?=,|$)/',
            $acceptEncoding, $encodings, PREG_SET_ORDER);
        $quality = [];
        foreach ($encodings as $encoding) {
            $quality[$encoding[1]] = isset($encoding[2]) ? (float) $encoding[2] : 1;
        }
        if (($quality['gzip'] ?? $quality['*'] ?? 0) <= 0) {
            return $html;
        }

        $compressed = gzencode($html, 5);
        if ($compressed === false) {
            return $html;
        }
        header('Content-Encoding: gzip');
        return $compressed;
    }

    public static function robots(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\nAllow: /\n\nSitemap: " . VNSERVER_BASE_URL . "/sitemap.xml\n";
    }

    public static function sitemap(): void
    {
        header('Content-Type: application/xml; charset=UTF-8');
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach (self::urls() as $url) {
            echo '  <url><loc>' . htmlspecialchars($url, ENT_XML1, 'UTF-8') . "</loc></url>\n";
        }
        echo "</urlset>\n";
    }

    public static function validEnamadUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        return ($parts['scheme'] ?? '') === 'https'
            && ($host === 'enamad.ir' || str_ends_with($host, '.enamad.ir'))
            && !isset($parts['user']) && !isset($parts['pass']);
    }

    public static function enamadUrl(): string
    {
        try {
            $query = \getVnDatabaseConnection(false)->prepare('SELECT setting_value FROM vn_settings WHERE setting_key = ?');
            $query->execute(['enamad_url']);
            $value = $query->fetchColumn();
            if (is_string($value)) {
                return self::validEnamadUrl($value) ? $value : '';
            }
        } catch (\Throwable $error) {
            // The public footer is also available while the application database is offline.
        }
        return self::DEFAULT_ENAMAD_URL;
    }
}
