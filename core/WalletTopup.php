<?php

namespace VnServer\Core;

final class WalletTopup
{
    public function __construct(private Database $db, private VenuxCoreBridge $bridge) {}

    public static function validRequest(string $key): bool
    {
        return preg_match('/^WALLET-(?:FUND|CORE)-[a-f0-9]{32}$/D', $key) === 1;
    }

    public function checkout(string $key, int $user, int $amount): array
    {
        $direct = str_starts_with($key, 'WALLET-CORE-');
        // Persist the account and amount before Core can issue a payable invoice.
        $this->db->query('INSERT INTO vn_wallet_topups (request_key, user_id, amount_irr)
            VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE request_key = request_key', [$key, $user, $amount]);
        $topup = $this->db->fetchOne('SELECT * FROM vn_wallet_topups WHERE request_key = ?', [$key]);
        if (!$topup || (int)$topup['user_id'] !== $user || (int)$topup['amount_irr'] !== $amount) {
            return ['message' => 'اطلاعات درخواست شارژ تغییر کرده است. فرم را دوباره باز کنید.'];
        }
        if ($topup['core_invoice_num'] !== null) {
            return ['invoice_num' => $topup['core_invoice_num'], 'show_status' => $direct || $topup['credited_at'] !== null];
        }

        $result = $direct ? $this->bridge->createWalletTopupInvoice($user, $amount, $key)
            : $this->bridge->createLegacyWalletTopupInvoice($user, $amount, $key);
        $invoice = $result['invoice_num'] ?? '';
        if (($result['success'] ?? false) !== true || !is_string($invoice)
            || !preg_match('/^INV-[a-f0-9]{32}$/D', $invoice) || ($result['amount_irr'] ?? null) !== $amount) {
            $message = $result['message'] ?? null;
            return ['message' => is_string($message) && $message !== '' ? $message : 'فاکتور شارژ صادر نشد. دوباره تلاش کنید.'];
        }
        $this->db->query('UPDATE vn_wallet_topups SET core_invoice_num = ?, check_after = NOW() + INTERVAL 2 MINUTE
            WHERE request_key = ? AND core_invoice_num IS NULL', [$invoice, $key]);
        if ($this->db->fetchColumn('SELECT core_invoice_num FROM vn_wallet_topups WHERE request_key = ?', [$key]) !== $invoice) {
            return ['message' => 'شماره فاکتور شارژ قابل تأیید نیست.'];
        }
        return [
            'invoice_num' => $invoice,
            'payment_url' => $direct ? ($result['payment_url'] ?? null) : null,
            'show_status' => $direct && ($result['payable'] ?? false) !== true,
        ];
    }

    public function status(string $key, string $invoice, int $user): string
    {
        $topup = $this->db->fetchOne('SELECT * FROM vn_wallet_topups
            WHERE request_key = ? AND core_invoice_num = ? AND user_id = ?', [$key, $invoice, $user]);
        return $topup ? $this->reconcile($topup) : 'not_found';
    }

    public function reconcileCallback(string $key, string $invoice): ?string
    {
        $topup = $this->db->fetchOne('SELECT * FROM vn_wallet_topups WHERE core_invoice_num = ?', [$invoice]);
        if (!$topup) return null;

        $request = $topup['request_key'];
        // Core sends only the invoice number for direct top-ups.
        if ($key === '' ? !str_starts_with($request, 'WALLET-CORE-') : $key !== $request) {
            return null;
        }
        try {
            $this->reconcile($topup);
        } catch (\Throwable) {
            error_log('Wallet top-up requires reconciliation: ' . $request);
        }
        return $request;
    }

    public function reconcile(array $topup): string
    {
        if ($topup['credited_at'] !== null) return 'credited';
        $key = $topup['request_key'];
        $invoice = $topup['core_invoice_num'];
        // In case a request stops mid-processing, leave the invoice due for another attempt.
        $this->db->query('UPDATE vn_wallet_topups SET check_after = NOW() + INTERVAL 2 MINUTE
            WHERE request_key = ? AND credited_at IS NULL', [$key]);
        $user = (int)$topup['user_id'];
        $amount = (int)$topup['amount_irr'];
        $status = str_starts_with($key, 'WALLET-CORE-')
            ? $this->bridge->reconcileCoreTopup($invoice, $user, $amount)
            : $this->bridge->settleLegacyWalletTopup($invoice, $key, $user, $amount);
        if ($status === 'credited') {
            $this->db->query('UPDATE vn_wallet_topups SET credited_at = NOW(), check_after = NULL
                WHERE request_key = ? AND credited_at IS NULL', [$key]);
        } elseif (in_array($status, ['expired', 'failed'], true)) {
            $this->db->query('UPDATE vn_wallet_topups
                SET check_after = IF(created_at > NOW() - INTERVAL 7 DAY, NOW() + INTERVAL 1 DAY, NULL)
                WHERE request_key = ? AND credited_at IS NULL', [$key]);
        }
        return $status;
    }
}
