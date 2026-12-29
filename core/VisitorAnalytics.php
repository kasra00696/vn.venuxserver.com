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
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || preg_match('/prefetch|prerender/i', $purpose)
            || !self::isBot($_SERVER['HTTP_USER_AGENT'] ?? '')) {
            return;
        }
        // The front controller already emitted the complete landing response.
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            flush();
        }
        self::collect($path, ['bot' => 1], null, '');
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
        $payload = json_decode($raw, true, 4);
        $path = $payload['path'] ?? null;
        $events = $payload['events'] ?? null;
        $visitor = $payload['visitor'] ?? null;
        // Cached versions of the public script may still send individual events.
        if ($events === null && is_string($payload['kind'] ?? null)) {
            $events = [$payload['kind'] => 1];
        }
        if (!is_string($path) || !in_array($path, PublicSite::paths(), true)
            || !is_array($events) || !$events || count($events) > count(self::CLICKS) + 1
            || ($visitor !== null && (!is_string($visitor) || $visitor === str_repeat('0', 32)
                || !preg_match('/\A[0-9a-f]{32}\z/', $visitor)))) {
            return;
        }
        foreach ($events as $kind => $hits) {
            if (($kind !== 'view' && !isset(self::CLICKS[$kind])) || !is_int($hits)
                || $hits < 1 || $hits > ($kind === 'view' ? 1 : 20)) {
                return;
            }
        }
        self::collect($path, $events, $visitor, $agent);
    }

    private static function collect(string $path, array $events, ?string $visitor, string $agent): void
    {
        try {
            $pdo = Database::getInstance(false, 2)->getPdo();
            $day = self::today()->format('Y-m-d');
            $params = [];
            $values = [];
            // Take locks in primary key order for overlapping batches on the same page.
            ksort($events);
            foreach ($events as $kind => $hits) {
                [$os, $browser, $device] = $kind === 'view' ? self::client($agent) : ['', '', ''];
                $id = $kind === 'view' ? $visitor : null;
                $values[] = '(?, ?, ?, UNHEX(?), ?, ?, ?, ?, ?)';
                array_push($params, $day, $path, $kind, $id ?? str_repeat('0', 32), $os, $browser, $device, $hits, (int) ($id !== null));
            }
            $sql = 'INSERT INTO vn_visitor_daily
                (day, page, event, visitor, os, browser, device, hits, identified)
                VALUES ' . implode(', ', $values) . ' ON DUPLICATE KEY UPDATE hits = hits + VALUES(hits)';
            $pdo->prepare($sql)->execute($params);
        } catch (\Throwable $error) {
            error_log('Visitor analytics write failed (' . $error->getCode() . ')');
        }
    }

    public function report(DateTimeImmutable $from, DateTimeImmutable $to, ?string $page, string $metric): array
    {
        $range = [$from->format('Y-m-d'), $to->format('Y-m-d')];
        $where = ' WHERE day BETWEEN ? AND ?';
        if ($page !== null) {
            $where .= ' AND page = ?';
            $range[] = $page;
        }
        $clicks = "event NOT IN ('view', 'bot')";
        $counts = "COALESCE(SUM(CASE WHEN event = 'view' THEN hits ELSE 0 END), 0) AS views,
            COALESCE(SUM(CASE WHEN event = 'bot' THEN hits ELSE 0 END), 0) AS bots,
            COALESCE(SUM(CASE WHEN $clicks THEN hits ELSE 0 END), 0) AS clicks";
        $rows = function (string $sql, array $params = []) use ($range): array {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($params ?: $range);
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        };
        $table = ' FROM vn_visitor_daily' . $where;
        $unique = "COUNT(DISTINCT CASE WHEN event = 'view' AND identified = 1 THEN visitor END) AS visitors";
        $totals = $rows("SELECT $counts, $unique" . $table)[0];
        $daily = array_column($rows("SELECT day, $counts, $unique" . $table . ' GROUP BY day ORDER BY day'), null, 'day');
        $sort = match ($metric) {
            'visitors' => 'visitors',
            'clicks' => 'clicks',
            'bots' => 'bots',
            default => 'views',
        };
        $pages = $page === null
            ? $rows("SELECT page, $counts, $unique" . $table . " GROUP BY page ORDER BY $sort DESC, page LIMIT 12")
            : [];
        $days = (int) $from->diff($to)->days + 1;
        $previousFrom = $from->modify("-$days days");
        $previousTo = $from->modify('-1 day');
        $previous = null;
        if ($previousFrom >= $to->modify('-89 days')) {
            $start = $previousFrom->format('Y-m-d');
            $oldest = $this->pdo->query('SELECT MIN(day) FROM vn_visitor_daily')->fetchColumn();
            if ($oldest !== null && $oldest <= $start) {
                $previousRange = [$start, $previousTo->format('Y-m-d')];
                if ($page !== null) {
                    $previousRange[] = $page;
                }
                $previous = $rows("SELECT $counts, $unique" . $table, $previousRange)[0];
            }
        }
        $groups = [];
        foreach (['os', 'browser', 'device'] as $dimension) {
            $groups[$dimension] = $rows("SELECT $dimension AS label, SUM(hits) AS hits" . $table
                . " AND event = 'view' GROUP BY $dimension ORDER BY hits DESC, label");
        }
        $groups['click'] = $rows('SELECT event AS label, SUM(hits) AS hits' . $table
            . " AND $clicks GROUP BY event ORDER BY hits DESC, label");
        return compact('totals', 'previous', 'previousFrom', 'previousTo', 'daily', 'pages', 'groups');
    }
}
