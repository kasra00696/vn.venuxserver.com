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
        if (!$account || !password_verify($password, $account['password_hash'])) {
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
            'SELECT * FROM vn_admin_users WHERE id = ? AND session_version = ?',
            [$session['id'], $session['version']]
        );
    }

    public static function userId(): int
    {
        $account = self::account();
        return empty($account['must_change_password']) ? (int)($account['id'] ?? 0) : 0;
    }

    public function save(int $id, string $username, string $password, array $actor): void
    {
        if (!preg_match('/^[a-z0-9_.-]{3,64}$/D', $username)) {
            throw new \DomainException('نام کاربری باید ۳ تا ۶۴ حرف لاتین، عدد یا یکی از نشانه‌های نقطه، خط تیره و زیرخط باشد.');
        }
        if ((!$id || $actor['must_change_password'] || $password !== '')
            && (strlen($password) < 10 || strlen($password) > 72)) {
            throw new \DomainException('رمز جدید باید ۱۰ تا ۷۲ بایت باشد.');
        }
        if ($actor['must_change_password'] && $id !== (int)$actor['id']) {
            throw new \DomainException('ابتدا رمز حساب اولیه را تغییر دهید.');
        }
        try {
            if (!$id) {
                $this->db->insert('vn_admin_users', ['username' => $username, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
                return;
            }

            $target = $this->db->fetchOne('SELECT id, username, session_version FROM vn_admin_users WHERE id = ?', [$id]);
            if (!$target) {
                throw new \DomainException('مدیر مورد نظر پیدا نشد.');
            }
            if ($password === '' && $username === $target['username']) {
                return;
            }
            $version = (int)$target['session_version'] + 1;
            $values = ['username' => $username, 'session_version' => $version];
            if ($password !== '') {
                $values += ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'must_change_password' => 0];
            }
            if ($this->db->update('vn_admin_users', $values, 'id = ? AND session_version = ?', [$id, $target['session_version']]) !== 1) {
                throw new \DomainException('حساب هم‌زمان تغییر کرده است. دوباره تلاش کنید.');
            }
            if ($id === (int)$actor['id']) {
                $this->startSession($id, $version);
            }
        } catch (\PDOException $error) {
            if ((int)($error->errorInfo[1] ?? 0) === 1062) {
                throw new \DomainException('این نام کاربری قبلاً ثبت شده است.');
            }
            throw $error;
        }
    }
}
