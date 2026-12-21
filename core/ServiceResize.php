<?php
namespace VnServer\Core;

use DomainException;

final class ServiceResize
{
    public const LABELS = [
        'awaiting' => 'منتظر پرداخت', 'applying' => 'در حال اعمال یا بررسی پنل',
        'credit' => 'در انتظار واریز به کیف پول', 'reverse' => 'در انتظار برگشت پرداخت',
        'done' => 'انجام شد', 'cancelled' => 'لغو شد', 'refunded' => 'پرداخت برگشت خورد',
    ];

    public function __construct(private Database $db, private VenuxCoreBridge $bridge) {}

    public static function history(Database $db, int $id, int $user): array
    {
        return $db->fetchAll('SELECT r.*, i.core_invoice_num FROM vn_service_resizes r
            LEFT JOIN vn_invoices i ON i.id = r.invoice_id WHERE r.service_id = ? AND r.user_id = ?
            ORDER BY r.id DESC LIMIT 10', [$id, $user]);
    }

    public static function busy(Database $db, int $id): bool
    {
        return (bool)$db->fetchColumn("SELECT id FROM vn_service_resizes WHERE service_id = ?
            AND status IN ('awaiting','applying','credit','reverse') LIMIT 1", [$id]);
    }

    public static function refundableParts(Database $db, array $service, array $parts, string $today): array
    {
        $parts = array_column($parts, null, 'invoice');
        $rows = $db->fetchAll("SELECT r.quote, r.invoice_id, i.core_invoice_num, r.amount_irr
            FROM vn_service_resizes r LEFT JOIN vn_invoices i ON i.id = r.invoice_id
            WHERE r.service_id = ? AND r.user_id = ? AND r.status IN ('done','credit') ORDER BY r.id",
            [$service['id'], $service['user_id']]);
        foreach ($rows as $row) {
            $quote = json_decode($row['quote'], true, 512, JSON_THROW_ON_ERROR);
            if ($quote['end'] <= $today) continue;
            $invoice = $row['invoice_id'];
            if ($invoice) {
                $amount = ServiceCancellation::remaining((int)$row['amount_irr'], $quote['today'], $quote['end'], $today);
                $parts[$invoice] = ['invoice' => $invoice, 'reference' => $row['core_invoice_num'], 'amount' => $amount,
                    'start' => $quote['today'], 'end' => $quote['end']];
            }
            // The downgrade credit starts after the day already charged.
            $start = (new \DateTimeImmutable($quote['today']))->modify('+1 day')->format('Y-m-d');
            foreach ($quote['parts'] as $part) {
                $number = $part['invoice'];
                if (isset($parts[$number])) {
                    $parts[$number]['amount'] -= ServiceCancellation::remaining(
                        $part['amount'], max($part['start'], $start), $part['end'], $today
                    );
                }
            }
        }
        return array_values(array_filter($parts, static fn($part) => $part['amount'] > 0));
    }

    public function submit(int $id, int $user, array $input, string $signature, string $token): ?string
    {
        $this->db->beginTransaction();
        try {
            $pricing = new ResizeQuote($this->db, $this->bridge);
            $context = $pricing->context($id, $user, true);
            if (self::busy($this->db, $id)) throw new DomainException('درخواست قبلی هنوز بسته نشده است.');
            $quote = $pricing->calculate($context, array_intersect_key($input, CustomBuild::RESOURCES));
            if ($quote['new'] === $quote['old'] || !hash_equals(self::signature($id, $quote), $signature)) {
                throw new DomainException('منابع یا هزینه تغییر کرده است. قیمت جدید را تأیید کنید.');
            }
            $recent = $this->db->fetchOne("SELECT COUNT(*) AS changes, MAX(created_at) > NOW() - INTERVAL 30 MINUTE AS cooling FROM vn_service_resizes
                WHERE service_id = ? AND status = 'done' AND created_at > NOW() - INTERVAL 1 DAY", [$id]);
            if ($recent['changes'] >= 5 || $recent['cooling']) {
                throw new DomainException('بین دو تغییر ۳۰ دقیقه فاصله لازم است. در هر ۲۴ ساعت تا ۵ تغییر مجاز است.');
            }

            $this->checkProvider($context, $quote);
            $key = bin2hex(random_bytes(16));
            $amount = $quote['amount'];
            $invoiceId = $url = null;
            if ($amount > 0) {
                if ($token === '') throw new DomainException('برای پرداخت دوباره وارد حساب شوید.');
                $number = 'INV-RSZ-' . $key;
                $description = "تغییر منابع سرویس #$id";
                $result = $this->bridge->createInvoice($amount, $description, VNSERVER_BASE_URL . '/order/callback',
                    $number, $user, $number);
                $ref = $result['invoice']['invoice_num'] ?? '';
                if (empty($result['success']) || !is_string($ref) || !preg_match('/^INV-[a-f0-9]{32}$/D', $ref)) {
                    throw new DomainException('صدور فاکتور انجام نشد. دوباره تلاش کنید.');
                }
                $invoiceId = $this->db->insert('vn_invoices', [
                    'invoice_number' => $number, 'service_id' => $id, 'user_id' => $user, 'type' => 'upgrade',
                    'description' => $description, 'amount_irr' => $amount, 'core_invoice_num' => $ref,
                    'payment_method' => 'gateway', 'due_date' => $quote['today'], 'period_start' => $quote['today'],
                    'period_end' => $quote['end'],
                ]);
                $url = VENUX_CORE_URL . '/pay.php?invoice=' . $ref;
            }
            foreach ($quote['parts'] as $part) {
                if (!$this->bridge->resizeRefund($part['reference'], $user, $part['amount'], $key, true)) {
                    throw new DomainException('امکان بازپرداخت به کیف پول تأیید نشد. منابع تغییر نکرد.');
                }
            }
            $request = $this->db->insert('vn_service_resizes', [
                'operation_key' => $key, 'service_id' => $id, 'user_id' => $user, 'invoice_id' => $invoiceId,
                'status' => $invoiceId ? 'awaiting' : 'applying', 'amount_irr' => $amount,
                'quote' => json_encode($quote, JSON_THROW_ON_ERROR),
            ]);
            if ($invoiceId) $this->db->commit();
            else $this->apply($context, $quote, $request);
            return $url;
        } finally {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
        }
    }

    public static function signature(int $id, array $quote): string
    {
        return hash('sha256', json_encode([$id, $quote], JSON_THROW_ON_ERROR));
    }

    private function checkProvider(array $context, array $quote): void
    {
        $service = $context['service'];
        $driver = (new ModuleRegistry($this->db))->forService($service);
        if (!$driver) throw new DomainException('اتصال به پنل سرویس برقرار نیست.');
        $driver->validateResourceResize($service, array_diff_assoc($quote['new'], $quote['old']));
    }

    private function apply(array $context, array $quote, int $request): void
    {
        $service = $context['service'];
        $driver = (new ModuleRegistry($this->db))->forService($service);
        $patch = [
            'specs' => json_encode($quote['new'] + $quote['base'] + $context['specs'], JSON_THROW_ON_ERROR),
            'current_monthly_rate_irr' => intdiv($quote['after'], PricingEngine::BILLING_CYCLES[$service['billing_cycle']]['months']),
        ];
        ServiceOperation::run($this->db, $service, 'resize', $patch, static function () use ($driver, $service, $quote) {
            $driver->resizeResources($service, array_diff_assoc($quote['new'], $quote['old']));
            return true;
        }, 0, $request);
        $this->db->commit();
        if ($quote['amount'] < 0) $this->process($request);
    }

    // Also called when staff reconcile a provider timeout.
    public static function resolved(Database $db, int $id, int $request, bool $applied): void
    {
        $status = $applied ? "IF(amount_irr < 0, 'credit', 'done')" : "IF(amount_irr > 0, 'reverse', 'cancelled')";
        if ($db->query("UPDATE vn_service_resizes SET status = $status
            WHERE id = ? AND service_id = ? AND status = 'applying'", [$request, $id])->rowCount() !== 1) {
            throw new DomainException('وضعیت درخواست تغییر کرده است.');
        }
    }

    public function process(int $request): void
    {
        $this->db->beginTransaction();
        try {
            $id = $this->db->fetchColumn('SELECT service_id FROM vn_service_resizes WHERE id = ?', [$request]);
            $this->db->fetchOne('SELECT id FROM vn_services WHERE id = ? FOR UPDATE', [$id]);
            $row = $this->db->fetchOne('SELECT * FROM vn_service_resizes WHERE id = ? FOR UPDATE', [$request]);
            if (!$row || $row['legacy_refund_hold'] || !in_array($row['status'], ['awaiting','credit','reverse'], true)) return;
            $user = (int)$row['user_id'];
            $quote = json_decode($row['quote'], true, 512, JSON_THROW_ON_ERROR);
            $invoice = $this->db->fetchOne('SELECT * FROM vn_invoices WHERE id = ? FOR UPDATE', [$row['invoice_id']]);
            $status = $row['status'];
            if ($status === 'awaiting') {
                $payment = (new RenewalPayment($this->db, $this->bridge))->status($invoice, true);
                if (in_array($payment, ['cancelled','failed','expired_unpaid'], true)) {
                    $this->db->update('vn_invoices', ['status' => 'cancelled'], 'id = ?', [$invoice['id']]);
                    $status = 'cancelled';
                } elseif ($payment === 'paid') {
                    $this->db->update('vn_invoices', ['status' => 'paid', 'paid_at' => date('Y-m-d H:i:s')], 'id = ?', [$invoice['id']]);
                    $pricing = new ResizeQuote($this->db, $this->bridge);
                    try {
                        $context = $pricing->context((int)$id, $user, true);
                        // MySQL can reorder JSON object keys on storage.
                        $valid = $pricing->calculate($context, $quote['new']) == $quote;
                        if ($valid) $this->checkProvider($context, $quote);
                    } catch (DomainException) {
                        $valid = false;
                    }
                    if ($valid) {
                        $this->db->update('vn_service_resizes', ['status' => 'applying'], 'id = ?', [$request]);
                        $this->apply($context, $quote, $request);
                        return;
                    }
                    $status = 'reverse';
                }
            }
            if ($status === 'reverse' && $this->bridge->refundServiceInvoice($invoice['core_invoice_num'], $user, (int)$row['amount_irr'])) {
                $this->db->update('vn_invoices', ['status' => 'refunded'], 'id = ?', [$invoice['id']]);
                $status = 'refunded';
            }
            if ($status === 'credit') {
                $status = 'done';
                foreach ($quote['parts'] as $part) {
                    if (!$this->bridge->resizeRefund($part['reference'], $user, $part['amount'], $row['operation_key'], false)) {
                        $status = 'credit';
                        break;
                    }
                }
            }
            $this->db->query('UPDATE vn_service_resizes SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $request]);
            $this->db->commit();
        } finally {
            if ($this->db->getPdo()->inTransaction()) $this->db->rollBack();
        }
    }
}
