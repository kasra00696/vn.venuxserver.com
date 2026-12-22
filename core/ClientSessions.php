<?php

namespace VnServer\Core;

final class ClientSessions
{
    public function __construct(private Database $db) {}

    public static function refreshCurrent(): void
    {
        $userId = (int)($_SESSION['venux_user']['id'] ?? 0);
        $signedInAt = (int)($_SESSION['venux_core_sso_confirmed_at'] ?? 0);
        if ($userId <= 0 || $signedInAt <= 0) {
            return;
        }

        $sessions = new self(Database::getInstance());
        $sessionId = self::currentId();
        if ($sessionId === 0) {
            // Existing PHP sessions are registered on their first request after deployment.
            $sessions->open($userId, $signedInAt);
            return;
        }

        $now = time();
        $lastSeen = $sessions->db->fetchColumn(
            'SELECT last_seen_at FROM vn_client_sessions WHERE id = ? AND user_id = ? AND expires_at > ?',
            [$sessionId, $userId, $now]
        );
        if ($lastSeen !== false) {
            $lifetime = self::idleLifetime();
            $interval = max(1, min(60, intdiv($lifetime, 4)));
            if ($now - (int)$lastSeen < $interval || $sessions->db->update('vn_client_sessions', [
                'last_seen_at' => $now,
                'expires_at' => $now + $lifetime,
            ], 'id = ? AND user_id = ? AND expires_at > ?', [$sessionId, $userId, time()]) === 1) {
                return;
            }
        }

        self::clearIdentity();
    }

    public static function clearIdentity(): void
    {
        unset($_SESSION['venux_user'], $_SESSION['venux_token'], $_SESSION['venux_core_sso_confirmed_at'],
            $_SESSION['venux_client_session_id'], $_SESSION['venux_identity_bound'], $_SESSION['venux_file_identity'], $_SESSION['wallet_topups'],
            $_SESSION['order_checkouts'], $_SESSION['venux_sso'], $_SESSION['venux_sso_flows'], $_SESSION['venux_handoff'],
            $_SESSION['venux_browser_check'], $_SESSION['account_sms'], $_SESSION['account_login_mfa'],
            $_SESSION['account_reset'], $_SESSION['csrf']);
        $_SESSION['venux_sso_paused'] = true;
        session_regenerate_id(true);
    }

    public static function verifyCurrent(): string
    {
        $local = $_SESSION['venux_user'] ?? [];
        if (empty($local['id'])) {
            return 'guest';
        }

        $identity = (new VenuxCoreBridge())->verifyToken($_SESSION['venux_token'] ?? '', !empty($_SESSION['venux_file_identity']));
        if (($identity['error_code'] ?? '') === 'CORE_UNAVAILABLE') {
            return 'unavailable';
        }
        $sessions = new self(Database::getInstance());
        $user = $identity['user'] ?? [];
        if (empty($_SESSION['venux_core_sso_confirmed_at']) || ($identity['success'] ?? false) !== true
            || (int)$user['id'] !== (int)$local['id']
            || (isset($local['uuid']) && strcasecmp($local['uuid'], $user['uuid']) !== 0)
            || (empty($_SESSION['venux_identity_bound']) && !$sessions->bindIdentity($user))) {
            $sessions->forgetCurrent();
            self::clearIdentity();
            return 'guest';
        }
        $_SESSION['venux_identity_bound'] = true;
        $_SESSION['venux_user']['uuid'] = $user['uuid'];
        $_SESSION['venux_user']['is_verified'] = $user['is_verified'] ?? null;
        return 'active';
    }

    public function bindIdentity(array $user): bool
    {
        // A legacy row can claim its UUID once. A duplicate UUID on another row cannot change either owner.
        $this->db->query(
            'INSERT INTO vn_users (id, core_uuid) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE core_uuid = IF(id = VALUES(id), COALESCE(core_uuid, VALUES(core_uuid)), core_uuid)',
            [(int)$user['id'], $user['uuid']]
        );
        return (int)$this->db->fetchColumn('SELECT id FROM vn_users WHERE core_uuid = ?', [$user['uuid']]) === (int)$user['id'];
    }

    public function open(int $userId, int $signedInAt): void
    {
        $now = time();
        $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP);
        $_SESSION['venux_client_session_id'] = $this->db->insert('vn_client_sessions', [
            'user_id' => $userId,
            'device' => self::deviceLabel($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'ip_address' => $ip === false ? null : $ip,
            'created_at' => $signedInAt,
            'last_seen_at' => $now,
            'expires_at' => $now + self::idleLifetime(),
        ]);
    }

    public static function currentId(): int
    {
        return (int)($_SESSION['venux_client_session_id'] ?? 0);
    }

    public function activeFor(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT id, device, ip_address, created_at, last_seen_at FROM vn_client_sessions
             WHERE user_id = ? AND expires_at > ? ORDER BY (id = ?) DESC, last_seen_at DESC, id DESC',
            [$userId, time(), self::currentId()]
        );
    }

    public function revoke(int $userId, int $id): bool
    {
        return $this->db->delete('vn_client_sessions', 'id = ? AND user_id = ?', [$id, $userId]) === 1;
    }

    public function forgetCurrent(): void
    {
        $id = self::currentId();
        if ($id > 0) {
            $this->revoke((int)($_SESSION['venux_user']['id'] ?? 0), $id);
            unset($_SESSION['venux_client_session_id']);
        }
    }

    private static function idleLifetime(): int
    {
        return max(1, (int)ini_get('session.gc_maxlifetime'));
    }

    private static function deviceLabel(string $agent): string
    {
        $browser = match (true) {
            preg_match('~(?:Edg|EdgA|EdgiOS)/~', $agent) === 1 => 'Edge',
            preg_match('~(?:OPR|OPT)/~', $agent) === 1 => 'Opera',
            preg_match('~(?:Firefox|FxiOS)/~', $agent) === 1 => 'Firefox',
            str_contains($agent, 'SamsungBrowser/') => 'Samsung Internet',
            preg_match('~(?:Chrome|CriOS)/~', $agent) === 1 => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => '',
        };
        $platform = match (true) {
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'CrOS') => 'ChromeOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => '',
        };
        return implode(' · ', array_filter([$browser, $platform]));
    }
}
