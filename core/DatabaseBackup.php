<?php

namespace VnServer\Core;

use DomainException;
use PDO;
use RuntimeException;

final class DatabaseBackup
{
    private const FORMAT = 'vnserver-backup-v1';

    public function __construct(private PDO $pdo) {}

    public function export($file): void
    {
        $schema = $this->schema();
        $this->write($file, [self::FORMAT, $schema]);
        $buffered = $this->pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
        $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->pdo->beginTransaction();
        try {
            $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            foreach ($schema as $table => $columns) {
                $fields = implode(', ', array_map(self::identifier(...), array_keys($columns)));
                $rows = $this->pdo->query('SELECT ' . $fields . ' FROM ' . self::identifier($table));
                try {
                    while (($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
                        // Base64 preserves binary values as well as text and exact numeric strings.
                        $this->write($file, array_map(
                            static fn ($value) => $value === null ? null : base64_encode((string)$value),
                            $row
                        ));
                    }
                } finally {
                    $rows->closeCursor();
                }
                $this->write($file, null);
            }
            $this->pdo->commit();
        } finally {
            $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
        }
    }

    public function restore($file): void
    {
        $schema = $this->schema();
        if ($this->read($file) !== [self::FORMAT, $schema]) {
            throw new DomainException('فایل پشتیبان با ساختار فعلی دیتابیس سازگار نیست.');
        }

        $previousMode = $this->pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
        $modes = array_filter(explode(',', $previousMode));
        $modes = array_unique(array_merge($modes, ['STRICT_ALL_TABLES', 'NO_AUTO_VALUE_ON_ZERO']));
        $this->pdo->exec('SET SESSION sql_mode = ' . $this->pdo->quote(implode(',', $modes)));
        try {
            $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->pdo->beginTransaction();
            $lastSession = (int)$this->pdo->query('SELECT MAX(session_version) FROM vn_admin_users')->fetchColumn();
            foreach (array_reverse(array_keys($schema)) as $table) {
                $this->pdo->exec('DELETE FROM ' . self::identifier($table));
            }
            foreach ($schema as $table => $columns) {
                $fields = implode(', ', array_map(self::identifier(...), array_keys($columns)));
                $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                $insert = $this->pdo->prepare(
                    'INSERT INTO ' . self::identifier($table) . " ($fields) VALUES ($placeholders)"
                );
                while (($row = $this->read($file)) !== null) {
                    if (!is_array($row) || !array_is_list($row) || count($row) !== count($columns)) {
                        throw new DomainException('ردیف نامعتبر در فایل پشتیبان.');
                    }
                    $values = array_map(static function ($value) {
                        if ($value === null) {
                            return null;
                        }
                        if (!is_string($value) || ($decoded = base64_decode($value, true)) === false) {
                            throw new DomainException('مقدار نامعتبر در فایل پشتیبان.');
                        }
                        return $decoded;
                    }, $row);
                    $insert->execute($values);
                }
            }
            if (fgetc($file) !== false || !feof($file)) {
                throw new DomainException('پایان فایل پشتیبان نامعتبر است.');
            }
            if (!$this->pdo->query("SELECT 1 FROM vn_admin_users WHERE role = 'full' AND is_active = 1 LIMIT 1")->fetchColumn()) {
                throw new DomainException('فایل پشتیبان باید دست‌کم یک حساب مدیریت فعال داشته باشد.');
            }
            $invalidate = $this->pdo->prepare('UPDATE vn_admin_users SET session_version = GREATEST(session_version, ?) + 1');
            $invalidate->bindValue(1, $lastSession, PDO::PARAM_INT);
            $invalidate->execute();
            $this->pdo->exec('DELETE FROM vn_client_sessions');
            $this->pdo->commit();
        } finally {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->pdo->exec('SET SESSION sql_mode = ' . $this->pdo->quote($previousMode));
        }
    }

    private function schema(): array
    {
        $schema = [];
        $rows = $this->pdo->query("SELECT t.TABLE_NAME, t.ENGINE, c.COLUMN_NAME, c.COLUMN_TYPE, c.IS_NULLABLE
            FROM information_schema.TABLES t JOIN information_schema.COLUMNS c
                ON c.TABLE_SCHEMA = t.TABLE_SCHEMA AND c.TABLE_NAME = t.TABLE_NAME
            WHERE t.TABLE_SCHEMA = DATABASE() AND LEFT(t.TABLE_NAME, 3) = 'vn_'
                AND t.TABLE_NAME <> 'vn_schema_migrations' AND t.TABLE_TYPE = 'BASE TABLE'
            ORDER BY t.TABLE_NAME, c.ORDINAL_POSITION");
        foreach ($rows->fetchAll(PDO::FETCH_NUM) as [$table, $engine, $column, $type, $nullable]) {
            if ($engine !== 'InnoDB') {
                throw new RuntimeException('Backup requires transactional tables.');
            }
            $schema[$table][$column] = [$type, $nullable];
        }
        if (!isset($schema['vn_admin_users'], $schema['vn_client_sessions'])) {
            throw new RuntimeException('Database backup schema is incomplete.');
        }

        $parents = [];
        $keys = $this->pdo->query('SELECT TABLE_SCHEMA, TABLE_NAME, REFERENCED_TABLE_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE REFERENCED_TABLE_NAME IS NOT NULL AND REFERENCED_TABLE_SCHEMA = DATABASE()')
            ->fetchAll(PDO::FETCH_NUM);
        $database = $this->pdo->query('SELECT DATABASE()')->fetchColumn();
        foreach ($keys as [$childSchema, $child, $parent]) {
            if (!isset($schema[$parent])) {
                continue;
            }
            if ($childSchema !== $database || !isset($schema[$child])) {
                throw new RuntimeException('Backup tables are referenced by an external table.');
            }
            $parents[$child][$parent] = true;
        }

        $ordered = [];
        while ($schema) {
            $count = count($schema);
            foreach ($schema as $table => $columns) {
                if (!array_diff_key($parents[$table] ?? [], $ordered)) {
                    $ordered[$table] = $columns;
                    unset($schema[$table]);
                }
            }
            if (count($schema) === $count) {
                throw new RuntimeException('Backup tables have circular dependencies.');
            }
        }
        return $ordered;
    }

    private static function identifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function write($file, mixed $value): void
    {
        $line = json_encode($value, JSON_THROW_ON_ERROR) . "\n";
        if (fwrite($file, $line) !== strlen($line)) {
            throw new RuntimeException('Could not write database backup.');
        }
    }

    private function read($file): mixed
    {
        $line = fgets($file);
        if ($line === false || !str_ends_with($line, "\n")) {
            throw new DomainException('فایل پشتیبان ناقص است.');
        }
        try {
            return json_decode($line, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new DomainException('فرمت فایل پشتیبان نامعتبر است.', 0, $error);
        }
    }
}
