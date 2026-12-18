<?php

namespace VnServer\Core;

final class RenewalPayment
{
    public function __construct(private Database $db, private VenuxCoreBridge $bridge) {}

    public static function eligible(array $row): bool
    {
        return !empty($row['is_recurring']) && empty($row['pending_operation'])
            && ($row['service_status'] === 'active'
                || ($row['service_status'] === 'suspended' && $row['suspend_reason'] === 'billing_overdue'))
            && $row['due_date'] === $row['next_due_date'];
    }

    public function status(array $invoice, bool $verifyExpired = false): ?string
    {
        $ref = $invoice['core_invoice_num'];
        if (!$ref) return null;
        $result = $this->bridge->getInvoiceStatus($ref);
        if ($verifyExpired && ($result['invoice']['status'] ?? '') === 'expired') {
            $result = $this->bridge->verifyInvoice($ref);
        }
        $row = $result['invoice'] ?? [];
        if (($result['success'] ?? false) !== true || ($row['invoice_num'] ?? '') !== $ref
            || ($row['client_order_id'] ?? '') !== $invoice['invoice_number']
            || (string)($row['amount_irr'] ?? '') !== (string)$invoice['amount_irr']) {
            return null;
        }
        if (($row['status'] ?? '') === 'expired') {
            return $verifyExpired && ($row['verification_status'] ?? null) === 'not_confirmed'
                ? 'expired_unpaid' : null;
        }
        return in_array($row['status'] ?? '', ['paid', 'cancelled', 'failed', 'pending'], true) ? $row['status'] : null;
    }

    public function safeToClose(array $invoice): bool
    {
        return !self::walletPending($invoice)
            && (!$invoice['core_invoice_num'] || in_array($this->status($invoice, true), ['cancelled', 'failed', 'expired_unpaid'], true))
            && $this->previousAttemptsClear($invoice);
    }

    public static function walletPending(array $invoice): bool
    {
        return ($invoice['payment_method'] ?? null) === 'wallet_pending';
    }

    // Returns true when the caller can immediately process a newly persisted intent.
    public function payFromWallet(int $serviceId, int $invoiceId, int $leadDays): bool
    {
        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$serviceId]);
            $invoice = $this->db->fetchOne("SELECT * FROM vn_invoices WHERE id = ? AND service_id = ?
                AND type = 'renewal' AND status = 'unpaid' AND (check_after IS NULL OR check_after <= NOW())
                FOR UPDATE", [$invoiceId, $serviceId]);
            if (!$service || !$invoice || (int)$invoice['user_id'] !== (int)$service['user_id']
                || !self::eligible(['service_status' => $service['status'], 'due_date' => $invoice['due_date']] + $service)
                || $invoice['core_invoice_num']) {
                $this->db->commit();
                return false;
            }
            $amount = (int)$invoice['amount_irr'];
            if (!self::walletPending($invoice)) {
                if (!$service['auto_renew'] || $amount > (int)$service['auto_renew_limit_irr']
                    || !PricingEngine::payable($amount, false) || !$this->previousAttemptsClear($invoice)) {
                    $this->db->commit();
                    return false;
                }
                // Persist the intent before contacting Core, so an uncertain response cannot allow another payment.
                $this->db->update('vn_invoices', ['payment_method' => 'wallet_pending', 'check_after' => null], 'id = ?', [$invoiceId]);
                $this->db->commit();
                return true;
            }

            $request = [
                'user_id' => (int)$service['user_id'], 'service_id' => $serviceId,
                'due_date' => $invoice['due_date'], 'amount_irr' => $amount,
            ];
            $response = $this->bridge->walletRenewal('verify', $request);
            $charge = [];
            if (($response['error_code'] ?? '') === 'RENEWAL_NOT_FOUND') {
                if (!empty($invoice['created_at'])) {
                    $issued = new \DateTimeImmutable(substr($invoice['created_at'], 0, 10));
                    $originalWindow = (int)$issued->diff(new \DateTimeImmutable($invoice['due_date']))->format('%r%a');
                    $leadDays = max($leadDays, min($originalWindow, BillingDates::MAX_RENEWAL_DAYS));
                }
                $charge = $this->bridge->walletRenewal('charge', $request + ['lead_days' => $leadDays]);
                $response = $this->bridge->walletRenewal('verify', $request);
            }
            $number = $response['invoice_num'] ?? '';
            if (($response['success'] ?? false) === true && ($response['status'] ?? null) === 'paid'
                && ($response['user_id'] ?? null) === $request['user_id']
                && ($response['service_id'] ?? null) === $serviceId
                && ($response['due_date'] ?? null) === $request['due_date']
                && ($response['amount_irr'] ?? null) === $amount
                && is_string($number) && preg_match('/^INV-[a-f0-9]{32}$/D', $number)) {
                $this->db->update('vn_invoices', ['status' => 'paid', 'payment_method' => 'wallet',
                    'core_invoice_num' => $number, 'paid_at' => date('Y-m-d H:i:s'), 'check_after' => null], 'id = ?', [$invoiceId]);
            } else {
                $safe = ($response['error_code'] ?? '') === 'RENEWAL_NOT_FOUND' && in_array($charge['error_code'] ?? '', [
                    'INSUFFICIENT_BALANCE', 'RENEWAL_DISABLED', 'RENEWAL_LIMIT', 'RENEWAL_PERIOD', 'RENEWAL_TOO_EARLY',
                ], true);
                $this->db->update('vn_invoices', [
                    'payment_method' => $safe ? null : 'wallet_pending',
                    'check_after' => date('Y-m-d H:i:s', time() + ($safe ? 6 * 3600 : 60)),
                ], 'id = ?', [$invoiceId]);
            }
            $this->db->commit();
            return false;
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function previousAttemptsClear(array $invoice): bool
    {
        $refs = array_column($this->db->fetchAll("SELECT reference FROM vn_renewal_attempts
            WHERE invoice_id = ? AND state = 'watch'", [$invoice['id']]), 'reference');
        foreach (array_unique($refs) as $ref) {
            $invoice['core_invoice_num'] = $ref;
            if (!in_array($this->status($invoice, true), ['cancelled', 'failed', 'expired_unpaid'], true)) {
                return false;
            }
        }
        return true;
    }

    public function remember(int $id, string $ref, string $state): void
    {
        $this->db->query("INSERT INTO vn_renewal_attempts (invoice_id, reference, state, checked_at)
            VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE checked_at = NOW(), state = VALUES(state)",
            [$id, $ref, $state]);
    }

    public function recordGatewayPayment(array $invoice, ?string $reference = null): bool
    {
        $reference ??= $invoice['core_invoice_num'];
        if (!$reference) return false;
        if ($reference !== $invoice['core_invoice_num'] && !$this->db->fetchColumn(
            'SELECT 1 FROM vn_renewal_attempts WHERE invoice_id = ? AND reference = ?', [$invoice['id'], $reference]
        )) {
            return false;
        }
        $invoice['core_invoice_num'] = $reference;
        if ($this->status($invoice) !== 'paid') return false;
        $id = (int)$invoice['id'];
        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$invoice['service_id']]);
            $current = $this->db->fetchOne("SELECT * FROM vn_invoices WHERE id = ? AND type = 'renewal' FOR UPDATE", [$id]);
            $attempt = $this->db->fetchColumn('SELECT state FROM vn_renewal_attempts WHERE invoice_id = ? AND reference = ?', [$id, $reference]);
            if (!$current || ($current['core_invoice_num'] !== $reference && !$attempt)
                || $current['invoice_number'] !== $invoice['invoice_number'] || $current['amount_irr'] != $invoice['amount_irr']) {
                $this->db->commit();
                return false;
            }
            if ($attempt === 'resolved' || ($current['status'] === 'paid' && $current['core_invoice_num'] === $reference)) {
                $this->db->commit();
                return true;
            }
            $accept = $current['status'] === 'unpaid';
            if ($accept) {
                if ($current['core_invoice_num'] && $current['core_invoice_num'] !== $reference) {
                    $this->remember($id, $current['core_invoice_num'], 'watch');
                }
                $this->db->update('vn_invoices', ['status' => 'paid', 'check_after' => null, 'paid_at' => date('Y-m-d H:i:s'),
                    'core_invoice_num' => $reference], 'id = ?', [$id]);
            }
            $review = !$accept || !$service || !self::eligible(['service_status' => $service['status'],
                'due_date' => $current['due_date']] + $service);
            if ($review && $attempt !== 'review') {
                $this->db->insert('vn_system_logs', ['channel' => 'billing', 'level' => 'error',
                    'message' => "پرداخت تمدید نیازمند بررسی مالی است. فاکتور #$id / $reference",
                    'user_id' => $current['user_id']]);
            }
            $this->remember($id, $reference, $review ? 'review' : 'paid');
            $this->db->commit();
            return $accept;
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function checkOldAttempts(): void
    {
        $deadline = microtime(true) + 10;
        foreach ($this->db->fetchAll("SELECT i.*, a.reference FROM vn_renewal_attempts a
            JOIN vn_invoices i ON i.id = a.invoice_id WHERE a.state = 'watch'
            AND a.checked_at < NOW() - INTERVAL 10 MINUTE ORDER BY a.checked_at LIMIT 20") as $item) {
            if (microtime(true) >= $deadline) break;
            $this->db->query('UPDATE vn_renewal_attempts SET checked_at = NOW() WHERE reference = ?', [$item['reference']]);
            $this->recordGatewayPayment($item, $item['reference']);
        }
    }

    public function apply(array $invoice): bool
    {
        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne(
                'SELECT * FROM vn_services WHERE id = ? AND user_id = ? FOR UPDATE',
                [$invoice['service_id'], $invoice['user_id']]
            );
            $confirmed = $this->db->fetchOne(
                "SELECT id FROM vn_invoices WHERE id = ? AND type = 'renewal' AND status = 'paid'
                 AND service_id = ? AND user_id = ? AND due_date = ? AND amount_irr = ? FOR UPDATE",
                [$invoice['id'], $invoice['service_id'], $invoice['user_id'], $invoice['due_date'], $invoice['amount_irr']]
            );
            if (!$confirmed || !$service || !empty($service['pending_operation']) || !$service['is_recurring'] || $service['next_due_date'] !== $invoice['due_date']
                || !in_array($service['status'], ['active', 'suspended'], true)
                || ($service['status'] === 'suspended' && $service['suspend_reason'] !== 'billing_overdue')) {
                $this->db->commit();
                return false;
            }
            $months = PricingEngine::BILLING_CYCLES[$service['billing_cycle']]['months'];
            $base = max(date('Y-m-d'), $service['next_due_date']);
            $anchor = $base === $service['next_due_date'] && $service['billing_day']
                ? (int)$service['billing_day'] : (int)substr($base, -2);
            $nextDate = BillingDates::advance($base, $months, $anchor);
            $this->db->update('vn_invoices', ['period_start' => $base, 'period_end' => $nextDate],
                'id = ?', [$invoice['id']]);
            $patch = ['billing_day' => $anchor, 'next_due_date' => $nextDate, 'current_monthly_rate_irr' => intdiv((int)$invoice['amount_irr'], $months)];
            if ($service['status'] === 'suspended') {
                $patch += ['status' => 'active', 'suspended_at' => null, 'suspend_reason' => null, 'billing_notice_sent_at' => null];
                ServiceOperation::lifecycle($this->db, $service, 'onUnsuspend', $patch);
            } else {
                $this->db->update('vn_services', $patch, 'id = ?', [$service['id']]);
            }
            $this->db->query("UPDATE vn_renewal_attempts SET state = 'paid'
                WHERE invoice_id = ? AND reference = ? AND state = 'review'", [$invoice['id'], $invoice['core_invoice_num']]);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
