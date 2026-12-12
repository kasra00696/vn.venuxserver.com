<?php

namespace VnServer\Core;

final class StaffAccess
{
    public function __construct(private Database $db) {}

    public function authenticate(string $username, string $password): bool
    {
        if (!$this->db->fetchOne('SELECT id FROM vn_admin_users LIMIT 1')) {
            $this->db->query(
                'INSERT IGNORE INTO vn_admin_users (id, username, password_hash, must_change_password) VALUES (1, ?, ?, 1)',
                ['admin', password_hash('admin123', PASSWORD_DEFAULT)]
            );
        }
        $account = $this->db->fetchOne('SELECT * FROM vn_admin_users WHERE username = ?', [$username]);
        if (!$account || !$account['is_active'] || !password_verify($password, $account['password_hash'])) {
            return false;
        }
        $this->startSession((int)$account['id'], (int)$account['session_version']);
        return true;
    }

    private function startSession(int $id, int $version): void
    {
        session_regenerate_id(true);
        $_SESSION['vn_local_admin'] = ['id' => $id, 'version' => $version, 'expires' => time() + 3600];
    }

    public static function account(): ?array
    {
        $session = $_SESSION['vn_local_admin'] ?? null;
        if (!$session || $session['expires'] <= time()) {
            return null;
        }
        return Database::getInstance()->fetchOne(
            'SELECT * FROM vn_admin_users WHERE id = ? AND session_version = ? AND is_active = 1',
            [$session['id'], $session['version']]
        );
    }

    public static function userId(): int
    {
        $account = self::account();
        return empty($account['must_change_password']) ? (int)($account['id'] ?? 0) : 0;
    }

    public static function departmentIds(array $account): array
    {
        return json_decode($account['department_ids'] ?? '[]', true) ?? [];
    }

    // The column is supplied by the calling query, never by request data.
    public static function ticketScope(?array $account, string $departmentColumn): array
    {
        if (!$account || $account['must_change_password']) {
            return ['1 = 0', []];
        }
        if ($account['role'] === 'full') {
            return ['1 = 1', []];
        }
        $ids = self::departmentIds($account);
        if (!$ids) {
            return ['1 = 0', []];
        }
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        return ["$departmentColumn IN (SELECT slug FROM vn_ticket_departments WHERE id IN ($placeholders))", $ids];
    }

    public function save(int $id, string $username, string $password, array $actor, array $input): void
    {
        if (!preg_match('/^[a-z0-9_.-]{3,64}$/D', $username)) {
            throw new \DomainException('نام کاربری باید ۳ تا ۶۴ حرف لاتین، عدد یا یکی از نشانه‌های نقطه، خط تیره و زیرخط باشد.');
        }
        if ((!$id || $actor['must_change_password'] || $password !== '')
            && (strlen($password) < 10 || strlen($password) > 72)) {
            throw new \DomainException('رمز جدید باید ۱۰ تا ۷۲ بایت باشد.');
        }
        if ($actor['role'] !== 'full') {
            throw new \DomainException('دسترسی مدیریت حساب‌ها را ندارید.');
        }
        $isSelf = $id === (int)$actor['id'];
        if ($actor['must_change_password'] && !$isSelf) {
            throw new \DomainException('ابتدا رمز حساب اولیه را تغییر دهید.');
        }
        $role = $isSelf ? 'full' : ($input['role'] ?? '');
        if (!in_array($role, ['full', 'support'], true)) {
            throw new \DomainException('نوع مدیر معتبر نیست.');
        }
        $departmentIds = [];
        if ($role === 'support') {
            $selected = $input['department_ids'] ?? [];
            if (!is_array($selected)) {
                throw new \DomainException('دپارتمان‌های انتخاب‌شده معتبر نیستند.');
            }
            $available = array_map('intval', array_column($this->db->fetchAll('SELECT id FROM vn_ticket_departments'), 'id'));
            foreach ($selected as $value) {
                $departmentId = filter_var($value, FILTER_VALIDATE_INT);
                if (!in_array($departmentId, $available, true)) {
                    throw new \DomainException('دپارتمان‌های انتخاب‌شده معتبر نیستند.');
                }
                $departmentIds[] = $departmentId;
            }
            $departmentIds = array_values(array_unique($departmentIds));
            sort($departmentIds);
        }
        $values = [
            'username' => $username,
            'role' => $role,
            'department_ids' => $departmentIds ? json_encode($departmentIds, JSON_THROW_ON_ERROR) : null,
            'is_active' => (int)(!$id || $isSelf || isset($input['is_active'])),
        ];
        if ($password !== '') {
            $values += ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'must_change_password' => 0];
        }

        $this->db->beginTransaction();
        try {
            $accounts = $this->lockAccountsFor($actor);
            if (!$id) {
                $this->db->insert('vn_admin_users', $values);
                $this->db->commit();
                return;
            }

            $target = $accounts[$id] ?? null;
            if (!$target) {
                throw new \DomainException('مدیر مورد نظر پیدا نشد.');
            }
            if ($password === '' && $username === $target['username'] && $role === $target['role']
                && $departmentIds === self::departmentIds($target) && $values['is_active'] === (int)$target['is_active']) {
                $this->db->commit();
                return;
            }
            $version = (int)$target['session_version'] + 1;
            $this->db->update('vn_admin_users', $values + ['session_version' => $version], 'id = ?', [$id]);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            if ($error instanceof \PDOException && (int)($error->errorInfo[1] ?? 0) === 1062) {
                throw new \DomainException('این نام کاربری قبلاً ثبت شده است.');
            }
            throw $error;
        }
        if ($isSelf) {
            $this->startSession($id, $version);
        }
    }

    public function delete(int $id, array $actor): void
    {
        if ($id === (int)$actor['id']) {
            throw new \DomainException('حسابی را که با آن وارد شده‌اید نمی‌توانید حذف کنید.');
        }
        if ($actor['must_change_password']) {
            throw new \DomainException('ابتدا رمز حساب اولیه را تغییر دهید.');
        }

        $this->db->beginTransaction();
        try {
            $accounts = $this->lockAccountsFor($actor);
            if (!isset($accounts[$id])) {
                throw new \DomainException('مدیر مورد نظر پیدا نشد.');
            }
            $this->db->delete('vn_admin_users', 'id = ?', [$id]);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function lockAccountsFor(array $actor): array
    {
        // Serialize edits and deletions so two full admins cannot revoke each other's access.
        $accounts = array_column($this->db->fetchAll('SELECT id, username, `role`, department_ids, is_active, session_version FROM vn_admin_users ORDER BY id FOR UPDATE'), null, 'id');
        $current = $accounts[$actor['id']] ?? null;
        if (!$current || !$current['is_active'] || $current['role'] !== 'full'
            || (int)$current['session_version'] !== (int)$actor['session_version']) {
            throw new \DomainException('دسترسی حساب تغییر کرده است. دوباره وارد شوید.');
        }
        return $accounts;
    }
}
