<?php
use VnServer\Core\ServiceCancellation;

check(ServiceCancellation::remaining(300000, '2026-04-01', '2026-05-01', '2026-04-11') === 190000, 'charge the cancellation day');
check(ServiceCancellation::remaining(300000, '2026-04-01', '2026-05-01', '2026-04-30') === 0, 'last service day');
check(ServiceCancellation::remaining(300000, '2026-04-01', '2026-05-01', '2026-03-31') === 300000, 'prepaid future period');
$refundBridge = new class extends TestBridge {
    public int $calls = 0;
    public bool $available = false;
    public function refundServiceInvoice(string $number, int $user, int $amount, bool $preview = false): bool
    {
        check($number === 'core-cancel' && $user === 7 && $amount === 190000, 'refund tied to paid invoice');
        return $preview ? $this->available : ++$this->calls > 1;
    }
};
$canceller = new ServiceCancellation($db, $refundBridge);
$cancelId = $db->insert('vn_services', ['module' => 'manual', 'next_due_date' => date('Y-m-d', strtotime('+20 days'))] + $baseService);
$db->insert('vn_invoices', ['type' => 'new_service', 'invoice_number' => 'INV-cancel', 'amount_irr' => 300000,
    'user_id' => 7, 'service_id' => $cancelId, 'status' => 'paid', 'description' => 'test', 'due_date' => date('Y-m-d'),
    'core_invoice_num' => 'core-cancel', 'period_start' => date('Y-m-d', strtotime('-10 days')),
    'period_end' => date('Y-m-d', strtotime('+20 days'))]);
$input = ['mode' => 'refund', 'confirmed' => '1', 'amount' => '190000'];
check(rejected(fn() => $canceller->cancel($cancelId, 7, 0, $input)), 'default admin only');
$db->update('vn_products', ['cancel_policy' => 'refund'], 'id = ?', [$product['id']]);
check(rejected(fn() => $canceller->cancel($cancelId, 8, 0, $input)), 'reject another customer');
check(rejected(fn() => $canceller->cancel($cancelId, 7, 0, ['amount' => '200000'] + $input)), 'reject stale quote');
check(rejected(fn() => $canceller->cancel($cancelId, 7, 0, $input)) && $service($cancelId)['status'] === 'active',
    'unavailable wallet leaves service active');
$refundBridge->available = true;
$canceller->cancel($cancelId, 7, 0, $input);
check($service($cancelId)['status'] === 'terminated' && $canceller->settle($cancelId), 'retry unconfirmed refund');
check(!$canceller->settle($cancelId) && $refundBridge->calls === 2, 'skip settled refund');
check(rejected(fn() => $canceller->cancel($cancelId, 7, 0, $input)), 'reject duplicate cancellation');
$db->update('vn_products', ['cancel_policy' => 'cancel'], 'id = ?', [$product['id']]);
$simpleId = $db->insert('vn_services', ['module' => 'manual', 'status' => 'suspended'] + $baseService);
check(rejected(fn() => $canceller->cancel($simpleId, 7, 0, $input)), 'cannot upgrade policy by POST');
$simple = ['mode' => 'cancel', 'confirmed' => '1'];
$canceller->cancel($simpleId, 7, 0, $simple);
check($service($simpleId)['status'] === 'terminated' && $refundBridge->calls === 2, 'cancel after suspension without refund');
$pendingId = $db->insert('vn_services', ['module' => 'manual', 'status' => 'pending'] + $baseService);
check(rejected(fn() => $canceller->cancel($pendingId, 7, 0, $simple)), 'customer cannot cancel before activation');
$db->update('vn_products', ['cancel_policy' => 'admin'], 'id = ?', [$product['id']]);
$canceller->cancel($pendingId, 0, 1, ['external_confirmed' => '1'] + $simple);
check($service($pendingId)['status'] === 'terminated', 'admin can cancel pending service');
