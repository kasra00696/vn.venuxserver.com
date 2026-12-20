<?php
/**
 * vnserver - Database Singleton & Query Helper
 * فراهم‌کننده دسترسی شی‌گرا، سریع و ایمن به پایگاه داده با Prepared Statements
 */

namespace VnServer\Core;

use PDO;
use PDOStatement;
use Exception;

class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct(?bool $redirectOnFailure = null, ?int $connectTimeout = null)
    {
        require_once dirname(__DIR__) . '/config/database.php';
        $this->pdo = getVnDatabaseConnection($redirectOnFailure ?? (PHP_SAPI !== 'cli'), $connectTimeout);
    }

    public static function getInstance(?bool $redirectOnFailure = null, ?int $connectTimeout = null): self
    {
        if (self::$instance === null) {
            self::$instance = new self($redirectOnFailure, $connectTimeout);
        }
        return self::$instance;
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * اجرای یک کوئری با مقادیر آماده (Prepared Statement)
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (Exception $e) {
            error_log("Database Query Error: " . $e->getMessage() . " | SQL: " . $sql);
            throw $e;
        }
    }

    /**
     * دریافت یک رکورد
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * دریافت لیست رکوردها
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * دریافت مقدار یک ستون واحد
     */
    public function fetchColumn(string $sql, array $params = [], int $colIndex = 0)
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn($colIndex);
    }

    /**
     * درج سریع یک سطر در جدول و بازگرداندن شناسه ثبت‌شده
     */
    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $fields = implode('`, `', $columns);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = "INSERT INTO `{$table}` (`{$fields}`) VALUES ({$placeholders})";
        $this->query($sql, array_values($data));

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * به‌روزرسانی سطرها در جدول با شرط
     */
    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $setClauses = [];
        $values = [];

        foreach ($data as $column => $value) {
            $setClauses[] = "`{$column}` = ?";
            $values[] = $value;
        }

        $sql = "UPDATE `{$table}` SET " . implode(', ', $setClauses) . " WHERE {$where}";
        $stmt = $this->query($sql, array_merge($values, $whereParams));

        return $stmt->rowCount();
    }

    /**
     * حذف سطرها
     */
    public function delete(string $table, string $where, array $whereParams = []): int
    {
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        $stmt = $this->query($sql, $whereParams);
        return $stmt->rowCount();
    }

    /**
     * شروع تراکنش مالی/سیستمی
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * اطمینان از وجود جداول پایه vnserver در صورت راه‌اندازی تازه
     */
}
