<?php

namespace VnServer\Core;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class VisitorAnalytics
{
    public const CLICKS = [
        'buy' => 'خرید و انتخاب پلن',
        'support' => 'تماس و پشتیبانی',
        'internal' => 'پیوندهای داخلی',
        'external' => 'پیوندهای خارجی',
        'button' => 'سایر دکمه‌ها',
    ];

    public function __construct(private PDO $pdo) {}

    public static function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone('Asia/Tehran'));
    }

    public static function isBot(string $agent): bool
    {
        return (bool) preg_match(
            '/bot|crawler|spider|slurp|headless|lighthouse|facebookexternalhit|preview|uptimerobot|curl\/|wget\/|python-requests|go-http-client/i',
            $agent
        );
    }

    private static function client(string $agent): array
    {
        $os = match (true) {
            preg_match('/iPhone|iPad|iPod/i', $agent) === 1 => 'iOS / iPadOS',
            stripos($agent, 'Android') !== false => 'Android',
            stripos($agent, 'Windows') !== false => 'Windows',
            stripos($agent, 'CrOS') !== false => 'ChromeOS',
            stripos($agent, 'Macintosh') !== false => 'macOS',
            stripos($agent, 'Linux') !== false => 'Linux',
            default => 'نامشخص',
        };
        $browser = match (true) {
            preg_match('/Edg(?:A|iOS)?\//i', $agent) === 1 => 'Edge',
            preg_match('/OPR\/|Opera|OPT\//i', $agent) === 1 => 'Opera',
            stripos($agent, 'SamsungBrowser/') !== false => 'Samsung Internet',
            preg_match('/Firefox\/|FxiOS\//i', $agent) === 1 => 'Firefox',
            preg_match('/Chrome\/|CriOS\//i', $agent) === 1 => 'Chrome',
            stripos($agent, 'Safari/') !== false => 'Safari',
            default => 'نامشخص',
        };
        $device = match (true) {
            preg_match('/iPad|Tablet/i', $agent) === 1 => 'تبلت',
            preg_match('/Mobile|iPhone|iPod/i', $agent) === 1 => 'موبایل',
            $os === 'Android' => 'تبلت',
            $os !== 'نامشخص' => 'رایانه',
            default => 'نامشخص',
        };
        return [$os, $browser, $device];
    }

    public static function captureBot(string $path): void
    {
        $purpose = ($_SERVER['HTTP_SEC_PURPOSE'] ?? '') . ' ' . ($_SERVER['HTTP_PURPOSE'] ?? '');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || stripos($purpose, 'prefetch') !== false
            || !self::isBot($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            return;
        }
        self::collect($path, 'bot', null, '');
    }

    public static function receive(): void
    {
        http_response_code(204);
        $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 512);
        $origin = parse_url($_SERVER['HTTP_ORIGIN'] ?? '');
        $originHost = is_array($origin) ? ($origin['host'] ?? '') : '';
        if (is_array($origin) && isset($origin['port'])) {
            $originHost .= ':' . $origin['port'];
        }
        if (!in_array($origin['scheme'] ?? '', ['https', 'http'], true)
            || strcasecmp($originHost, $_SERVER['HTTP_HOST'] ?? '') !== 0
            || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin'
            || ($_SERVER['CONTENT_TYPE'] ?? '') !== 'application/json' || self::isBot($agent)) {
            return;
        }
        $raw = file_get_contents('php://input', false, null, 0, 513);
        if ($raw === false || strlen($raw) > 512) {
            return;
        }
        $event = json_decode($raw, true, 4);
        $path = $event['path'] ?? null;
        $kind = $event['kind'] ?? null;
        $visitor = $event['visitor'] ?? null;
        if (!is_string($path) || !in_array($path, PublicSite::paths(), true)
            || ($kind !== 'view' && (!is_string($kind) || !isset(self::CLICKS[$kind])))
            || ($visitor !== null && (!is_string($visitor) || $visitor === str_repeat('0', 32)
                || !preg_match('/\A[0-9a-f]{32}\z/', $visitor)))) {
            return;
        }
        self::collect($path, $kind, $kind === 'view' ? $visitor : null, $agent);
    }

    private static function collect(string $path, string $kind, ?string $visitor, string $agent): void
    {
        try {
            $pdo = Database::getInstance(false, 2)->getPdo();
            [$os, $browser, $device] = $kind === 'view' ? self::client($agent) : ['', '', ''];
            $sql = 'INSERT INTO vn_visitor_daily
                (day, page, event, visitor, os, browser, device, hits, identified)
                VALUES (?, ?, ?, UNHEX(?), ?, ?, ?, 1, ?)
                ON DUPLICATE KEY UPDATE hits = hits + 1';
            $pdo->prepare($sql)->execute([
                self::today()->format('Y-m-d'), $path, $kind, $visitor ?? str_repeat('0', 32),
                $os, $browser, $device, (int) ($visitor !== null),
            ]);
        } catch (\Throwable $error) {
            error_log('Visitor analytics write failed (' . $error->getCode() . ')');
        }
    }

    public function report(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $range = [$from->format('Y-m-d'), $to->format('Y-m-d')];
        $where = ' WHERE day BETWEEN ? AND ?';
        $clicks = "event NOT IN ('view', 'bot')";
        $counts = "COALESCE(SUM(CASE WHEN event = 'view' THEN hits ELSE 0 END), 0) AS views,
            COALESCE(SUM(CASE WHEN event = 'bot' THEN hits ELSE 0 END), 0) AS bots,
            COALESCE(SUM(CASE WHEN $clicks THEN hits ELSE 0 END), 0) AS clicks";
        $rows = function (string $sql) use ($range): array {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($range);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        };
        $table = ' FROM vn_visitor_daily' . $where;
        $unique = "COUNT(DISTINCT CASE WHEN event = 'view' AND identified = 1 THEN visitor END) AS visitors";
        $totals = $rows("SELECT $counts, $unique" . $table)[0];
        $daily = array_column($rows("SELECT day, $counts, $unique" . $table . ' GROUP BY day ORDER BY day'), null, 'day');
        $pages = $rows("SELECT page, $counts, $unique" . $table . ' GROUP BY page ORDER BY views DESC, clicks DESC, bots DESC, page LIMIT 12');
        $groups = [];
        foreach (['os', 'browser', 'device'] as $dimension) {
            $groups[$dimension] = $rows("SELECT $dimension AS label, SUM(hits) AS hits" . $table
                . " AND event = 'view' GROUP BY $dimension ORDER BY hits DESC, label");
        }
        $groups['click'] = $rows('SELECT event AS label, SUM(hits) AS hits' . $table
            . " AND $clicks GROUP BY event ORDER BY hits DESC, label");
        return compact('totals', 'daily', 'pages', 'groups');
    }
}
