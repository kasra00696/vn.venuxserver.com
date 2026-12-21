<?php
namespace VnServer\Core;

/** Keep the intended local change durable while a provider call is in flight. */
final class ServiceOperation
{
    public static function guard(array $service): void
    {
        if (!empty($service['pending_operation'])) {
            throw new \DomainException('نتیجهٔ عملیات قبلی در پنل مقصد باید بررسی شود.');
        }
    }

    // Caller owns the service row lock on entry and commits the final transaction.
    public static function run(Database $db, array $service, string $action, array $patch, callable $send, int $staff = 0, ?int $resizeId = null): void
    {
        self::guard($service);
        $id = (int)$service['id'];
        $op = [
            'key' => bin2hex(random_bytes(16)), 'action' => $action, 'patch' => $patch,
            'started' => time(), 'staff' => $staff, 'version' => self::version($service),
        ];
        if ($resizeId !== null) $op['resize_id'] = $resizeId;
        if (!$db->getPdo()->inTransaction() || $db->update('vn_services', [
            'pending_operation' => json_encode($op, JSON_THROW_ON_ERROR),
        ], 'id = ? AND pending_operation IS NULL', [$id]) !== 1) {
            throw new \DomainException('ثبت درخواست عملیات انجام نشد.');
        }
        $db->commit();
        try {
            if (!$send()) {
                throw new \DomainException('نتیجهٔ عملیات در مقصد قطعی نیست.');
            }
            $db->beginTransaction();
            self::resolve($db, $id, $op['key'], true, $staff, false);
        } catch (\Throwable $error) {
            if ($db->getPdo()->inTransaction()) {
                $db->rollBack();
            }
            error_log("Service operation $id $action requires reconciliation: " . $error->getMessage());
            throw new \DomainException('نتیجهٔ عملیات قطعی نیست. پیش از هر تلاش دیگر وضعیت مقصد را در صفحهٔ سرویس تطبیق دهید.', 0, $error);
        }
    }

    private static function version(array $s): string
    {
        ksort($s);
        return hash('sha256', json_encode(array_intersect_key($s, array_flip([
            'id', 'status', 'module', 'module_server_id', 'server_identifier', 'specs',
            'billing_cycle', 'next_due_date', 'suspend_reason', 'skip_auto_terminate', 'skip_auto_suspend',
        ])), JSON_THROW_ON_ERROR));
    }

    public const REVIEW_WAIT_SECONDS = 300;

    public static function reconcile(Database $db, int $id, string $key, bool $applied, int $staff): void
    {
        self::resolve($db, $id, $key, $applied, $staff, true);
    }

    private static function resolve(Database $db, int $id, string $key, bool $applied, int $staff, bool $manual): void
    {
        $service = $db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$id]);
        $op = json_decode($service['pending_operation'] ?? '', true);
        if (!$db->getPdo()->inTransaction() || !$op || !hash_equals($op['key'], $key) || $op['version'] !== self::version($service)
            || ($manual && !$staff)) {
            throw new \DomainException('تطبیق ممکن نیست. صفحه را به‌روز کنید و وضعیت سرویس را بررسی کنید.');
        }
        if ($manual && time() - $op['started'] < self::REVIEW_WAIT_SECONDS) {
            throw new \DomainException('پس از گذشت پنج دقیقه از شروع عملیات، نتیجه را ثبت کنید.');
        }
        if (isset($op['resize_id'])) {
            ServiceResize::resolved($db, $id, $op['resize_id'], $applied);
        }
        $patch = $applied ? $op['patch'] : [];
        if ($service['status'] === 'pending' && $service['order_id'] && isset($op['patch']['cancellation'])) {
            $record = json_decode($op['patch']['cancellation'], true, 512, JSON_THROW_ON_ERROR);
            $orderPatch = $applied ? ['status' => 'cancelled', 'delivery_state' => 'cancelled']
                : ['delivery_state' => $record['previous_delivery']];
            $db->update('vn_orders', $orderPatch, "id = ? AND delivery_state = 'cancelling'", [$service['order_id']]);
        }
        if (($patch['status'] ?? '') === 'terminated') {
            $db->update('vn_invoices', ['status' => 'cancelled'],
                "service_id = ? AND type = 'renewal' AND status = 'unpaid'", [$id]);
        }
        if (isset($patch['next_due_date'])) {
            $db->query("UPDATE vn_renewal_attempts a JOIN vn_invoices i ON i.id = a.invoice_id
                SET a.state = 'paid' WHERE i.service_id = ? AND i.due_date = ? AND i.status = 'paid'
                AND BINARY a.reference = BINARY i.core_invoice_num AND a.state = 'review'", [$id, $service['next_due_date']]);
        }
        $db->update('vn_services', $patch + ['pending_operation' => null], 'id = ?', [$id]);
        $db->insert('vn_service_logs', [
            'service_id' => $id, 'module' => $service['module'], 'action' => $op['action'],
            'status' => $applied ? 'success' : 'failed',
            'message' => 'Initiator ' . $op['staff'] . ', confirmed by ' . $staff . ': ' . ($manual ? 'staff verification' : 'provider'),
        ]);
    }

    public static function lifecycle(Database $db, array $service, string $method, array $patch, int $staff = 0): void
    {
        $driver = (new ModuleRegistry($db))->forService($service);
        if (!$driver || !$service['server_identifier']) {
            throw new \DomainException('اتصال به سرویس مقصد برقرار نیست.');
        }
        self::run($db, $service, $method, $patch, static function () use ($driver, $service, $method) {
            $result = $driver->$method($service);
            return !empty($result['success']) && $driver->confirmsLifecycle($service, $method);
        }, $staff);
    }
}
