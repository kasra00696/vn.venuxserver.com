<?php
namespace VnServer\Core;

final class ServiceCancellation
{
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
                $parts[] = ['invoice' => $invoice['id'], 'reference' => $invoice['core_invoice_num'], 'amount' => $credit];
            }
        }
        return ['amount' => array_sum(array_column($parts, 'amount')), 'parts' => $parts];
    }

    public function cancel(int $id, int $user, int $staff, array $input): string
    {
        $this->db->beginTransaction();
        try {
            $service = $this->db->fetchOne('SELECT * FROM vn_services WHERE id = ? FOR UPDATE', [$id]);
            if (!$service || (!$staff && (!$user || (int)$service['user_id'] !== $user))
                || $service['status'] === 'terminated' || ($input['confirmed'] ?? '') !== '1') {
                throw new \DomainException('سرویس قابل لغو نیست یا لغو را تأیید نکرده‌اید.');
            }
            ServiceOperation::guard($service);
            $pending = $service['status'] === 'pending';
            $mode = $input['mode'] ?? '';
            if (!in_array($mode, ['cancel', 'refund'], true)) {
                throw new \DomainException('روش لغو را انتخاب کنید.');
            }
            if (!$staff) {
                $policy = $this->db->fetchColumn('SELECT cancel_policy FROM vn_products WHERE id = ? FOR UPDATE', [$service['product_id']]);
                if ($pending || $policy !== $mode) {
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
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        if (!$record['amount']) return 'سرویس لغو شد.';
        return $this->settle($id)
            ? 'سرویس لغو شد و ' . number_format($record['amount'] / 10) . ' تومان به کیف پول برگشت.'
            : 'سرویس لغو شد. واریز به کیف پول در انتظار تأیید است.';
    }

    public function settle(int $id): bool
    {
        $service = $this->db->fetchOne("SELECT user_id, cancellation FROM vn_services
            WHERE id = ? AND status = 'terminated'", [$id]);
        $record = json_decode($service['cancellation'] ?? '', true);
        if (($record['state'] ?? '') !== 'pending') return false;
        // Core serializes refunds per invoice. A timeout can safely replay the same amounts.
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
