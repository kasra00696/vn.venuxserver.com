<?php

namespace VnServer\Core;

final class OrderDelivery
{
    public function __construct(private Database $db, private VenuxCoreBridge $bridge) {}

    // The caller holds the order and invoice locks throughout external refund recording.
    public function closeRefundedServices(int $orderId): void
    {
        $services = $this->db->fetchAll('SELECT * FROM vn_services WHERE order_id = ? FOR UPDATE', [$orderId]);
        foreach ($services as $service) {
            if ($service['status'] === 'terminated') continue;
            $driver = (new ModuleRegistry($this->db))->forService($service);
            if ($service['status'] !== 'pending' || $service['server_identifier'] || !$driver?->confirmsAbsence($service)) {
                throw new \DomainException('نبود سرور در پنل مقصد تأیید نشد. سفارش برای بررسی باز ماند.');
            }
        }
        $this->db->query("UPDATE vn_services SET status = 'terminated', terminated_at = NOW()
            WHERE order_id = ? AND status = 'pending' AND COALESCE(server_identifier, '') = ''", [$orderId]);
    }

    public function expireReservations(): void
    {
        // A checkout link is only returned after the reference has been persisted.
        $this->db->query("UPDATE vn_orders SET delivery_state = 'payment_expired'
            WHERE status = 'pending_payment' AND core_invoice_num IS NULL
              AND ((payment_method = 'gateway' AND (delivery_state IS NULL OR delivery_state = 'issuing'))
                OR (payment_method = 'wallet' AND delivery_state = 'issuing'))
              AND COALESCE(reservation_until, DATE_ADD(created_at, INTERVAL 30 MINUTE)) <= NOW()");
    }

    public function beginIssuance(int $id): bool
    {
        $this->db->query("UPDATE vn_orders SET delivery_state = 'issuing'
            WHERE id = ? AND status = 'pending_payment' AND payment_method = 'gateway'
              AND core_invoice_num IS NULL AND reservation_until > NOW() AND delivery_state IS NULL", [$id]);
        return (bool)$this->db->fetchColumn("SELECT 1 FROM vn_orders WHERE id = ? AND status = 'pending_payment'
            AND payment_method = 'gateway' AND core_invoice_num IS NULL AND delivery_state = 'issuing' AND reservation_until > NOW()", [$id]);
    }

    public function attachInvoice(int $id, string $reference): bool
    {
        $this->db->query("UPDATE vn_orders SET core_invoice_num = ?, delivery_state = NULL
            WHERE id = ? AND status = 'pending_payment' AND delivery_state = 'issuing'
              AND core_invoice_num IS NULL AND reservation_until > NOW()", [$reference, $id]);
        return (bool)$this->db->fetchColumn("SELECT 1 FROM vn_orders WHERE id = ? AND status = 'pending_payment'
            AND core_invoice_num = ? AND delivery_state IS NULL", [$id, $reference]);
    }

    public function confirmCallback(array $order, string $reference): bool
    {
        if ($order['core_invoice_num'] === null) {
            // Recover a lost create response only after Core verifies order, amount and payment.
            $order['core_invoice_num'] = $reference;
            if (!$this->gatewayPaid($order)) {
                return false;
            }
            $this->db->query("UPDATE vn_orders SET core_invoice_num = ?,
                delivery_state = IF(reservation_until IS NULL OR reservation_until <= NOW(), 'payment_expired', NULL)
                WHERE id = ? AND status = 'pending_payment' AND core_invoice_num IS NULL", [$reference, $order['id']]);
            return $this->db->fetchColumn('SELECT core_invoice_num FROM vn_orders WHERE id = ?', [$order['id']]) === $reference;
        }
        return $order['core_invoice_num'] === $reference && $this->gatewayPaid($order);
    }

    public function gatewayPaid(array $order): bool
    {
        return $this->gatewayStatus($order) === 'paid';
    }

    public function gatewayStatus(array $order, bool $verifyPending = false): ?string
    {
        if (empty($order['core_invoice_num'])) {
            return null;
        }
        if (!empty($order['direct_checkout'])) {
            $payment = $this->bridge->paymentStatus((int)$order['user_id'], $order['core_invoice_num']);
            if (($payment['success'] ?? false) !== true || ($payment['invoice_num'] ?? null) !== $order['core_invoice_num']
                || ($payment['order_id'] ?? null) !== $order['order_number'] || ($payment['type'] ?? null) !== 'purchase'
                || ($payment['amount_irr'] ?? null) !== (int)$order['total_amount_irr']
                || (($payment['status'] ?? null) === 'paid' && empty($payment['payment_ref_id']))) {
                return null;
            }
            $status = $payment['status'] ?? null;
            if ($verifyPending && in_array($status, ['pending', 'expired'], true)) {
                // Core's payment status endpoint only reads the invoice. Recover a missed gateway callback.
                $verified = $this->bridge->verifyInvoice($order['core_invoice_num'])['invoice'];
                if (($verified['success'] ?? false) === true && ($verified['status'] ?? null) === 'paid'
                    && ($verified['invoice_num'] ?? null) === $order['core_invoice_num']
                    && ($verified['client_order_id'] ?? null) === $order['order_number']
                    && ($verified['amount_irr'] ?? null) === (int)$order['total_amount_irr']
                    && !empty($verified['payment_ref_id'])) {
                    return 'paid';
                }
            }
            return $status;
        }
        $result = $this->bridge->getInvoiceStatus($order['core_invoice_num']);
        $invoice = $result['invoice'] ?? [];
        if (($result['success'] ?? false) !== true
            || ($invoice['invoice_num'] ?? '') !== $order['core_invoice_num']
            || ($invoice['client_order_id'] ?? $invoice['order_id'] ?? '') !== $order['order_number']
            || (string)($invoice['amount_irr'] ?? '') !== (string)$order['total_amount_irr']) {
            return null;
        }
        return $invoice['status'] ?? null;
    }

    public function walletPayment(int $id): string
    {
        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchOne("SELECT *,
                (delivery_state = 'issuing' AND COALESCE(reservation_until, DATE_ADD(created_at, INTERVAL 30 MINUTE)) > NOW()) AS current_reservation
                FROM vn_orders WHERE id = ? AND status = 'pending_payment' AND payment_method = 'wallet'
                AND delivery_state IN ('issuing', 'payment_expired') AND core_invoice_num IS NULL FOR UPDATE", [$id]);
            if (!$order) return 'pending';
            $receipt = $this->bridge->transfer('withdraw', (int)$order['user_id'], (int)$order['total_amount_irr'],
                'vns.order.' . $order['order_number'], !$order['current_reservation']);
            if ($receipt['success'] === true) {
                $this->db->update('vn_orders', ['core_invoice_num' => 'WALLET-' . $receipt['transaction_id'],
                    'delivery_state' => $order['current_reservation'] ? null : 'payment_expired'], 'id = ?', [$id]);
                $this->recordLockedPayment($id);
                $this->db->commit();
                return 'paid';
            }
            if (!$order['current_reservation']) {
                $this->db->query("UPDATE vn_orders SET delivery_state = 'payment_expired',
                    check_after = NOW() + INTERVAL 1 HOUR WHERE id = ?", [$id]);
                $this->db->commit();
                return 'expired';
            }
            $short = ($receipt['error_code'] ?? '') === 'INSUFFICIENT_BALANCE';
            if ($short) {
                $this->db->update('vn_orders', ['payment_method' => 'gateway', 'delivery_state' => null], 'id = ?', [$id]);
            } else {
                $this->db->query("UPDATE vn_orders SET check_after = NOW() + INTERVAL 2 MINUTE WHERE id = ?", [$id]);
            }
            $this->db->commit();
            return $short ? 'insufficient' : 'pending';
        } finally {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
        }
    }

    public function recordPayment(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $ok = $this->recordLockedPayment($id);
            $this->db->commit();
            return $ok;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function recordLockedPayment(int $id): bool
    {
        $order = $this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ? FOR UPDATE', [$id]);
        if (!$order || ($order['payment_method'] === 'wallet' && !$order['core_invoice_num']) || !($order['status'] === 'pending_payment'
            || ($order['payment_method'] === 'gateway' && !$order['delivery_state'] && in_array($order['status'], ['failed', 'processing'], true)))) {
            return false;
        }
        $this->db->insert('vn_invoices', [
            'invoice_number' => 'INV-' . $order['order_number'],
            'user_id' => $order['user_id'],
            'order_id' => $id,
            'type' => 'new_service',
            'description' => 'Order ' . $order['order_number'],
            'amount_irr' => $order['total_amount_irr'],
            'status' => 'paid',
            'payment_method' => $order['payment_method'],
            'core_invoice_num' => $order['core_invoice_num'],
            'due_date' => date('Y-m-d'),
            'paid_at' => date('Y-m-d H:i:s'),
        ]);
        if ($order['discount_id'] && $order['product_snapshot']) {
            $this->db->query('UPDATE vn_discounts SET times_used = times_used + 1 WHERE id = ?', [$order['discount_id']]);
        }
        $snapshot = json_decode($order['product_snapshot'] ?? '', true);
        $state = match (true) {
            $order['delivery_state'] === 'payment_expired' => 'review',
            ($snapshot['module'] ?? null) === 'manual' => 'manual_pending',
            (bool)$order['product_snapshot'] => 'queued',
            default => 'review',
        };
        $this->db->update('vn_orders', [
            'status' => 'processing',
            'delivery_since' => $this->db->fetchColumn('SELECT NOW()'),
            'delivery_state' => $state,
        ], 'id = ?', [$id]);
        return true;
    }

    public function deliver(int $id): ?int
    {
        $claimed = $this->db->query(
            "UPDATE vn_orders SET delivery_state = 'creating', delivery_error = NULL, delivery_attempts = delivery_attempts + 1
             WHERE id = ? AND status = 'processing' AND delivery_state = 'queued'
               AND EXISTS (SELECT 1 FROM vn_invoices i WHERE i.order_id = vn_orders.id AND i.type = 'new_service'
                   AND i.status = 'paid' AND i.user_id = vn_orders.user_id AND i.amount_irr = vn_orders.total_amount_irr)",
            [$id]
        )->rowCount();
        if ($claimed !== 1) {
            return null;
        }

        $channel = 'module';
        $reason = 'ثبت نتیجهٔ ساخت کامل نشد. وضعیت سرور در پنل مقصد بررسی شود.';
        try {
            $order = $this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ?', [$id]);
            $product = json_decode($order['product_snapshot'], true, 512, JSON_THROW_ON_ERROR);
            $specs = json_decode($order['specs'], true, 512, JSON_THROW_ON_ERROR);
            $channel = isset(ModuleRegistry::classes()[$product['module']]) ? $product['module'] : 'module';
            $registry = new ModuleRegistry($this->db);
            $driver = $registry->forService(['module' => $product['module'], 'module_server_id' => $product['server_id']]);
            if (!$driver) {
                $reason = 'پنل مقصد یا تنظیمات درایور در دسترس نیست.';
                throw new \RuntimeException('Provisioning target unavailable');
            }

            $months = PricingEngine::BILLING_CYCLES[$order['billing_cycle']]['months'];
            $service = $this->db->fetchOne('SELECT id FROM vn_services WHERE order_id = ?', [$id]);
            $serviceId = $service ? (int)$service['id'] : $this->db->insert('vn_services', [
                'order_id' => $id,
                'user_id' => $order['user_id'],
                'product_id' => $order['product_id'],
                'module' => $product['module'],
                'module_server_id' => $product['server_id'],
                'server_name' => $specs['server_name'],
                'hostname' => $specs['hostname'],
                'status' => 'pending',
                'specs' => $order['specs'],
                'billing_cycle' => $order['billing_cycle'],
                'is_recurring' => empty($product['is_onetime']) ? 1 : 0,
                'current_monthly_rate_irr' => intdiv((int)$order['subtotal_irr'], $months),
                'billing_day' => (int)date('j'), 'next_due_date' => BillingDates::advance(date('Y-m-d'), $months),
                'auto_renew' => 0,
            ]);
            if (!ModuleCheckout::for($product['module'], $this->db)->ready()) {
                $reason = 'پیش‌نیازهای تحویل ماژول فراهم نیست.';
                throw new \RuntimeException('Module checkout is not ready');
            }
            $result = $driver->onProvision([
                'id' => $serviceId,
                'user_id' => $order['user_id'],
                'server_name' => $specs['server_name'],
                'hostname' => $specs['hostname'],
                'os_template' => $specs['os_template'] ?? null,
                'specs' => $specs,
                'product' => $product,
            ]);
            if (empty($result['success']) || empty($result['server_identifier'])) {
                $reason = 'پنل مقصد ساخت سرور را تأیید نکرد. پیش از تلاش مجدد، وجود سرور را بررسی کنید.';
                if ($channel !== 'module'
                    && empty($result['success']) && !empty($result['message'])) {
                    $reason = $result['message'];
                }
                throw new \RuntimeException('Provisioning outcome needs reconciliation');
            }
            // Persist provider identity before finalizing so a failed local commit never repeats creation.
            $this->db->update('vn_services', [
                'server_identifier' => $result['server_identifier'],
                'module_data' => json_encode(ServiceCredentials::seal($result['module_data'] ?? [], $driver::CREDENTIAL_FIELDS), JSON_THROW_ON_ERROR),
                'ip_address' => $result['ip'] ?? null,
            ], 'id = ?', [$serviceId]);
            $this->db->update('vn_orders', ['delivery_state' => 'verifying'], 'id = ?', [$id]);
            return $this->finish($id) ? $serviceId : null;
        } catch (\Throwable $error) {
            error_log("Order delivery $id: " . $error->getMessage());
            $this->db->update('vn_orders', ['delivery_state' => 'review', 'delivery_error' => $reason], "id = ? AND delivery_state = 'creating'", [$id]);
            try {
                $this->db->insert('vn_system_logs', [
                    'channel' => $channel,
                    'level' => 'error',
                    'message' => "شکست ساخت سرویس سفارش #$id",
                    'details' => $reason,
                    'user_id' => $order['user_id'] ?? null,
                ]);
            } catch (\Throwable $logError) {
                error_log("Order delivery $id: system log could not be saved");
            }
            return null;
        }
    }

    public function reconcile(int $id): bool
    {
        $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE order_id = ?', [$id]);
        if (!$service) {
            return false;
        }
        if (!$service['server_identifier']) {
            $driver = (new ModuleRegistry($this->db))->forService($service);
            $found = $driver?->recoverProvision($service);
            if (!$found) {
                return false;
            }
        }

        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ? FOR UPDATE', [$id]);
            if (!$order || $order['status'] !== 'processing' || $order['delivery_state'] !== 'review') {
                $this->db->commit();
                return false;
            }
            if (isset($found)) {
                $this->db->update('vn_services', [
                    'server_identifier' => $found['identifier'],
                    'module_data' => json_encode(ServiceCredentials::seal($found['data'], $driver::CREDENTIAL_FIELDS), JSON_THROW_ON_ERROR),
                ], 'id = ? AND server_identifier IS NULL', [$service['id']]);
            }
            $this->db->update('vn_orders', ['delivery_state' => 'verifying'], 'id = ?', [$id]);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function finish(int $id, ?string &$reason = null): bool
    {
        $service = $this->db->fetchOne(
            "SELECT s.* FROM vn_services s JOIN vn_orders o ON o.id = s.order_id
             WHERE o.id = ? AND o.delivery_state = 'verifying' AND s.status = 'pending'",
            [$id]
        );
        if (!$service || !$service['server_identifier']) {
            return false;
        }
        $driver = (new ModuleRegistry($this->db))->forService($service);
        $ready = $driver?->readiness($service);
        if (empty($ready['ready'])) {
            $reason = $ready['reason'] ?? null;
            $reason = $driver?->onPendingReadiness($service, $ready ?? []) ?? $reason;
            return false;
        }

        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ? FOR UPDATE', [$id]);
            $current = $this->db->fetchOne('SELECT status, server_identifier, module_server_id FROM vn_services WHERE id = ? FOR UPDATE', [$service['id']]);
            if (!$order || $order['delivery_state'] !== 'verifying' || !$current || $current['status'] !== 'pending'
                || $current['server_identifier'] !== $service['server_identifier'] || $current['module_server_id'] !== $service['module_server_id']) {
                $this->db->commit();
                return false;
            }

            $months = PricingEngine::BILLING_CYCLES[$order['billing_cycle']]['months'];
            $start = date('Y-m-d');
            $end = BillingDates::advance($start, $months);
            $this->db->update('vn_services', [
                'status' => 'active',
                'ip_address' => $ready['ip'] ?? $service['ip_address'],
                'module_data' => isset($ready['module_data'])
                    ? json_encode(ServiceCredentials::seal($ready['module_data'], $driver::CREDENTIAL_FIELDS), JSON_THROW_ON_ERROR)
                    : $service['module_data'],
                'billing_day' => (int)substr($start, -2), 'next_due_date' => $end,
            ], 'id = ?', [$service['id']]);
            $this->db->update('vn_invoices', [
                'service_id' => $service['id'], 'period_start' => $start, 'period_end' => $end,
            ], "order_id = ? AND type = 'new_service'", [$id]);
            $this->db->update('vn_orders', ['status' => 'completed', 'delivery_state' => 'delivered', 'delivery_error' => null], 'id = ?', [$id]);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
