<?php

namespace VnServer\Core;

final class RenewalPayment
{
    public function __construct(private Database $db, private VenuxCoreBridge $bridge) {}

    public function recordGatewayPayment(array $invoice): bool
    {
        $reference = $invoice['core_invoice_num'];
        if (!$reference) {
            return false;
        }
        $result = $this->bridge->getInvoiceStatus($reference);
        $paid = $result['invoice'] ?? [];
        if (empty($result['success']) || ($paid['status'] ?? '') !== 'paid'
            || ($paid['invoice_num'] ?? '') !== $reference
            || ($paid['client_order_id'] ?? '') !== $invoice['invoice_number']
            || (string)($paid['amount_irr'] ?? '') !== (string)$invoice['amount_irr']) {
            return false;
        }
        $this->db->update('vn_invoices', ['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s')],
            "id = ? AND status = 'unpaid' AND core_invoice_num = ?", [$invoice['id'], $reference]);
        return true;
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
            if (!$confirmed || !$service || !$service['is_recurring'] || $service['next_due_date'] !== $invoice['due_date']
                || !in_array($service['status'], ['active', 'suspended'], true)
                || ($service['status'] === 'suspended' && $service['suspend_reason'] !== 'billing_overdue')) {
                $this->db->commit();
                return false;
            }
            $months = PricingEngine::BILLING_CYCLES[$service['billing_cycle']]['months'];
            $nextDate = BillingDates::advance(max(date('Y-m-d'), $service['next_due_date']), $months);
            $patch = ['next_due_date' => $nextDate, 'current_monthly_rate_irr' => intdiv((int)$invoice['amount_irr'], $months)];
            if ($service['status'] === 'suspended') {
                $driver = (new ModuleRegistry($this->db))->forService($service);
                if (!$driver || empty($driver->onUnsuspend($service)['success'])) {
                    $this->db->commit();
                    return false;
                }
                $patch += ['status' => 'active', 'suspended_at' => null, 'suspend_reason' => null, 'billing_notice_sent_at' => null];
            }
            $this->db->update('vn_services', $patch, 'id = ?', [$service['id']]);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
