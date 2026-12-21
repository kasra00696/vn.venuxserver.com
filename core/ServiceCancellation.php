<?php
namespace VnServer\Core;

final class ServiceCancellation
{
    // Use the group recorded at checkout even if an admin moves the base plan.
    public const POLICY_JOINS = "LEFT JOIN vn_orders cancellation_order ON cancellation_order.id = s.order_id
        LEFT JOIN vn_product_groups cancellation_group
            ON cancellation_group.id = COALESCE(
                NULLIF(JSON_UNQUOTE(JSON_EXTRACT(cancellation_order.product_snapshot, '$.group_id')), 'null'), p.group_id
            )";
    public const POLICY_COLUMN = "COALESCE(cancellation_group.custom_cancel_policy,
        IF(cancellation_group.id IS NULL, p.cancel_policy, 'admin')) AS cancel_policy";

    public function __construct(private Database $db, private VenuxCoreBridge $bridge) {}

    public static function remaining(int $paid, string $start, string $end, string $today): int
    {
        if ($paid <= 0 || $end <= $start || $today >= $end) return 0;
        if ($today < $start) return intdiv($paid, 10) * 10;
        $first = new \DateTimeImmutable($start);
        $days = $first->diff(new \DateTimeImmutable($end))->days;
        $used = $first->diff(new \DateTimeImmutable($today))->days + 1;
        // Round down once per invoice to whole tomans, without floating point arithmetic.
        $left = $days - $used;
        return intdiv(intdiv($paid, $days) * $left + intdiv(($paid % $days) * $left, $days), 10) * 10;
    }

    public function quote(array $service, bool $lock = false): array
    {
        $pending = $service['status'] === 'pending';
        $invoices = $this->db->fetchAll(
            "SELECT * FROM vn_invoices WHERE user_id = ? AND status = 'paid'
             AND ((service_id = ? AND type IN ('new_service','renewal'))
               OR (order_id = ? AND type = 'new_service' AND service_id IS NULL))
             ORDER BY due_date, id" . ($lock ? ' FOR UPDATE' : ''),
            [$service['user_id'], $service['id'], $service['order_id']]
        );
        $today = date('Y-m-d');
        $parts = [];
        foreach ($invoices as $index => $invoice) {
            $amount = (int)$invoice['amount_irr'];
            if ($pending) {
                if ($invoice['type'] !== 'new_service') continue;
                $credit = $amount;
            } else {
                // Older invoices predate the period columns. Renewals retain their original due date.
                $end = $invoice['period_end'] ?? $invoices[$index + 1]['due_date'] ?? $service['next_due_date'];
                $start = $invoice['period_start'];
                if (!$start) {
                    $months = PricingEngine::BILLING_CYCLES[$service['billing_cycle']]['months'] ?? 1;
                    $previous = (new \DateTimeImmutable($end))->modify('first day of this month')->modify("-$months months");
                    $day = min((int)($service['billing_day'] ?: substr($end, -2)), (int)$previous->format('t'));
                    $start = $previous->format('Y-m-') . sprintf('%02d', $day);
                    if ($invoice['type'] === 'renewal') {
                        $start = max($invoice['due_date'], substr($invoice['paid_at'] ?? '', 0, 10));
                    }
                }
                $credit = self::remaining($amount, $start, $end, $today);
            }
            if ($credit > 0) {
                $parts[] = ['invoice' => $invoice['id'], 'reference' => $invoice['core_invoice_num'], 'amount' => $credit,
                    'start' => $pending ? null : $start, 'end' => $pending ? null : $end];
            }
        }
        if (!$pending) {
            $parts = ServiceResize::refundableParts($this->db, $service, $parts, $today);
        }
        return ['amount' => array_sum(array_column($parts, 'amount')), 'parts' => $parts];
    }

    public static function customerAllowed(array $service): bool
    {
        return empty($service['pending_operation']) && in_array($service['status'], ['active', 'suspended'], true)
            && in_array($service['cancel_policy'] ?? null, ['cancel', 'refund'], true);
    }

    public function cancelOrder(int $orderId, int $staff, array $input): string
    {
        if (!$staff || ($input['confirmed'] ?? '') !== '1' || !in_array($input['mode'] ?? '', ['cancel', 'refund'], true)) {
            throw new \DomainException('روش لغو و تأیید سفارش الزامی است.');
        }
        $this->db->beginTransaction();
        try {
            $order = $this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$order || !in_array($order['status'], ['processing', 'failed', 'pending_payment'], true)
                || in_array($order['delivery_state'], ['creating', 'issuing', 'delivered', 'refunded', 'cancelling'], true)) {
                throw new \DomainException('وضعیت سفارش تغییر کرده است. صف تحویل را بررسی کنید.');
            }
            $invoice = $this->db->fetchOne("SELECT * FROM vn_invoices WHERE order_id = ? AND type = 'new_service' FOR UPDATE", [$orderId]);
            $paid = ($invoice['status'] ?? '') === 'paid';
            $amount = $paid ? (int)$invoice['amount_irr'] : 0;
            if ((string)$amount !== ($input['amount'] ?? '') || ($paid && (int)$invoice['user_id'] !== (int)$order['user_id'])) {
                throw new \DomainException('وضعیت پرداخت تغییر کرده است. سفارش را دوباره بررسی کنید.');
            }
            if (!$paid && $order['core_invoice_num']) {
                $status = (new RenewalPayment($this->db, $this->bridge))->status([
                    'invoice_number' => $order['order_number'], 'core_invoice_num' => $order['core_invoice_num'],
                    'amount_irr' => $order['total_amount_irr'],
                ], true);
                if (!in_array($status, ['cancelled', 'expired_unpaid', 'failed'], true)) {
                    throw new \DomainException('ابتدا وضعیت پرداخت را استعلام کنید یا منتظر پایان مهلت پرداخت بمانید.');
                }
            }
            $services = $this->db->fetchAll("SELECT * FROM vn_services WHERE order_id = ? AND status <> 'terminated' FOR UPDATE", [$orderId]);
            if ($services) {
                if (count($services) !== 1 || $services[0]['status'] !== 'pending'
                    || (int)$services[0]['user_id'] !== (int)$order['user_id']) {
                    throw new \DomainException('وضعیت سرویس تغییر کرده است. لغو را از صفحهٔ مدیریت سرویس انجام دهید.');
                }
                return $this->cancelLocked($services[0], 0, $staff, $input);
            }
            if ($order['delivery_attempts'] && ($input['external_confirmed'] ?? '') !== '1') {
                throw new \DomainException('نبود سرور در پنل مقصد را تأیید کنید.');
            }
            $refund = $input['mode'] === 'refund' && $amount > 0;
            if ($refund && (!$invoice['core_invoice_num'] || !$this->bridge->refundServiceInvoice(
                $invoice['core_invoice_num'], (int)$order['user_id'], $amount, true
            ))) {
                throw new \DomainException('امکان بازپرداخت تأیید نشد. سفارش لغو نشد.');
            }
            $this->db->update('vn_orders', [
                'status' => 'cancelled', 'delivery_state' => $refund ? 'refund_pending' : 'cancelled',
                'notes' => trim($order['notes'] . "\nStaff $staff: cancel order"),
            ], 'id = ?', [$orderId]);
            $this->db->update('vn_invoices', ['status' => 'cancelled'],
                "order_id = ? AND type = 'new_service' AND status = 'unpaid'", [$orderId]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        if (!$refund) return 'سفارش لغو شد.';
        return $this->settleOrder($orderId) ? 'سفارش لغو و وجه به کیف پول واریز شد.' : 'سفارش لغو شد. واریز در انتظار تأیید است.';
    }

    public function settleOrder(int $id): bool
    {
        $invoice = $this->db->fetchOne("SELECT i.* FROM vn_orders o JOIN vn_invoices i ON i.order_id = o.id
            AND i.user_id = o.user_id AND i.type = 'new_service' AND i.status = 'paid'
            WHERE o.id = ? AND o.legacy_refund_hold = 0 AND o.status = 'cancelled' AND o.delivery_state = 'refund_pending'", [$id]);
        if (!$invoice || !$this->bridge->refundServiceInvoice($invoice['core_invoice_num'], (int)$invoice['user_id'], (int)$invoice['amount_irr'])) {
            $this->db->query("UPDATE vn_orders SET updated_at = NOW() WHERE id = ? AND delivery_state = 'refund_pending'", [$id]);
            return false;
        }
        $this->db->query("UPDATE vn_orders o JOIN vn_invoices i ON i.order_id = o.id
            SET o.delivery_state = 'refunded', i.status = 'refunded'
            WHERE o.id = ? AND i.id = ? AND o.delivery_state = 'refund_pending'", [$id, $invoice['id']]);
        return true;
    }

    public function cancel(int $id, int $user, int $staff, array $input): string
    {
        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$id]);
            return $this->cancelLocked($service, $user, $staff, $input);
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function cancelLocked(?array $service, int $user, int $staff, array $input): string
    {
        $id = (int)($service['id'] ?? 0);
        if (!$service || (!$staff && (!$user || (int)$service['user_id'] !== $user))
            || $service['status'] === 'terminated' || ($input['confirmed'] ?? '') !== '1') {
            throw new \DomainException('سرویس قابل لغو نیست یا لغو را تأیید نکرده‌اید.');
        }
        ServiceOperation::guard($service);
        if (ServiceResize::busy($this->db, $id)) {
            throw new \DomainException('ابتدا تسویهٔ تغییر منابع را کامل کنید.');
        }
        $pending = $service['status'] === 'pending';
        $mode = $input['mode'] ?? '';
        if (!in_array($mode, ['cancel', 'refund'], true)) {
            throw new \DomainException('روش لغو را انتخاب کنید.');
        }
        if (!$staff) {
            $policy = $this->db->fetchColumn('SELECT ' . self::POLICY_COLUMN . '
                FROM vn_services s JOIN vn_products p ON p.id = s.product_id
                ' . self::POLICY_JOINS . ' WHERE s.id = ? FOR UPDATE', [$id]);
            if (!self::customerAllowed($service + ['cancel_policy' => $policy]) || $policy !== $mode) {
                throw new \DomainException('لغو با این روش برای سرویس شما مجاز نیست.');
            }
        }
        if ($pending && $service['order_id']) {
            $order = $this->db->fetchOne('SELECT * FROM vn_orders WHERE id = ? FOR UPDATE', [$service['order_id']]);
            if (!$order || $order['delivery_state'] === 'creating' || $order['delivery_state'] === 'refunded') {
                throw new \DomainException('ابتدا وضعیت ساخت یا بازپرداخت سفارش را در صف تحویل بررسی کنید.');
            }
        }
        $this->checkRenewals($service);
        $record = $mode === 'refund' ? $this->quote($service, true) : ['amount' => 0, 'parts' => []];
        if ($mode === 'refund' && (string)$record['amount'] !== ($input['amount'] ?? '')) {
            throw new \DomainException('مبلغ بازپرداخت تغییر کرده است. مبلغ تازه را بررسی کنید.');
        }
        $external = $service['module'] === 'manual' || !$service['server_identifier'];
        if ($external && $staff && ($input['external_confirmed'] ?? '') !== '1') {
            throw new \DomainException('حذف یا نبود سرور در مقصد را تأیید کنید.');
        }
        foreach ($record['parts'] as $part) {
            if (!$part['reference'] || !$this->bridge->refundServiceInvoice(
                $part['reference'], (int)$service['user_id'], $part['amount'], true
            )) {
                throw new \DomainException('امکان واریز وجه به کیف پول تأیید نشد. سرویس لغو نشد.');
            }
        }
        $record += ['mode' => $mode, 'staff' => $staff, 'user' => $user, 'manual' => $external && !$staff,
            'state' => $record['amount'] ? 'pending' : 'none'];
        if ($pending && $service['order_id']) {
            $record['previous_delivery'] = $order['delivery_state'];
            $this->db->update('vn_orders', ['delivery_state' => 'cancelling'], 'id = ?', [$service['order_id']]);
        }
        $patch = ['status' => 'terminated', 'terminated_at' => date('Y-m-d H:i:s'), 'auto_renew' => 0,
            'cancellation' => json_encode($record, JSON_THROW_ON_ERROR)];
        if ($external) {
            $this->db->update('vn_services', $patch, 'id = ?', [$id]);
            $this->db->update('vn_invoices', ['status' => 'cancelled'],
                "service_id = ? AND type = 'renewal' AND status = 'unpaid'", [$id]);
            $this->db->insert('vn_service_logs', ['service_id' => $id, 'module' => $service['module'],
                'action' => 'cancel', 'status' => 'success', 'message' => "Staff $staff, customer $user"]);
        } else {
            ServiceOperation::lifecycle($this->db, $service, 'onTerminate', $patch, $staff);
        }
        if ($external && $pending && $service['order_id']) {
            $this->db->update('vn_orders', ['status' => 'cancelled', 'delivery_state' => 'cancelled'],
                'id = ?', [$service['order_id']]);
        }
        $this->db->commit();
        if (!$record['amount']) return 'سرویس لغو شد.';
        return $this->settle($id)
            ? 'سرویس لغو شد و ' . number_format($record['amount'] / 10) . ' تومان به کیف پول برگشت.'
            : 'سرویس لغو شد. واریز به کیف پول در انتظار تأیید است.';
    }

    public function settle(int $id): bool
    {
        $service = $this->db->fetchOne("SELECT user_id, cancellation FROM vn_services
            WHERE id = ? AND legacy_refund_hold = 0 AND status = 'terminated'", [$id]);
        $record = json_decode($service['cancellation'] ?? '', true);
        if (($record['state'] ?? '') !== 'pending') return false;
        // Each part has a deterministic System reference. A timeout can safely replay the same amounts.
        foreach ($record['parts'] as $part) {
            if (!$part['reference'] || !$this->bridge->refundServiceInvoice(
                $part['reference'], (int)$service['user_id'], (int)$part['amount']
            )) {
                $this->db->query("UPDATE vn_services SET updated_at = NOW() WHERE id = ?", [$id]);
                return false;
            }
        }
        $this->db->query("UPDATE vn_services SET cancellation = JSON_SET(cancellation, '$.state', 'credited')
            WHERE id = ? AND JSON_UNQUOTE(JSON_EXTRACT(cancellation, '$.state')) = 'pending'", [$id]);
        return true;
    }

    private function checkRenewals(array $service): void
    {
        $renewals = $this->db->fetchAll("SELECT * FROM vn_invoices WHERE service_id = ? AND type = 'renewal'
            AND (status = 'unpaid' OR (status = 'paid' AND due_date >= ?)) FOR UPDATE",
            [$service['id'], $service['next_due_date']]);
        $payments = new RenewalPayment($this->db, $this->bridge);
        foreach ($renewals as $invoice) {
            if ($invoice['status'] === 'paid' || !$payments->safeToClose($invoice)) {
                throw new \DomainException('ابتدا وضعیت پرداخت یا اعمال تمدید را مشخص کنید.');
            }
        }
    }
}
