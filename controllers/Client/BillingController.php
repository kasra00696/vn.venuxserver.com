<?php

namespace VnServer\Controllers\Client;

use VnServer\Core\Csrf;
use VnServer\Core\PageWindow;
use VnServer\Core\PricingEngine;
use VnServer\Core\WalletTopup;

final class BillingController extends ClientController
{
    public function walletTopup(): void
    {
        $userId = $this->requireAuth();
        header('Cache-Control: no-store');
        $token = (string)($_SESSION['venux_token'] ?? '');
        $error = '';
        $balance = null;
        $invoiceStatus = '';
        $fundingPending = false;
        $resumeFundingUrl = '';
        $invoice = $_GET['invoice'] ?? '';
        $order = $_GET['order'] ?? '';
        if (is_string($invoice) && preg_match('/^INV-[a-f0-9]{32}$/D', $invoice) && is_string($order) && WalletTopup::validRequest($order)) {
            $status = (new WalletTopup($this->db, $this->coreBridge))->status($order, $invoice, $userId);
            if ($status === 'credited') {
                $this->returnToDashboardAfterTopup();
                return;
            }
            $fundingPending = in_array($status, ['pending', 'credit_pending', 'unconfirmed'], true);
            if ($status === 'pending') $resumeFundingUrl = VENUX_CORE_URL . '/pay.php?' . http_build_query(['invoice' => $invoice]);
            $invoiceStatus = match ($status) {
                'credit_pending' => 'پرداخت تأیید شد. ثبت شارژ کیف پول در حال پیگیری است و نیازی به پرداخت دوباره نیست.',
                'pending' => 'این فاکتور هنوز پرداخت نشده است.',
                'expired' => 'مهلت پرداخت فاکتور تمام شده است.',
                'failed' => 'پرداخت انجام نشد.',
                'not_found' => 'رسید شارژ برای این حساب پیدا نشد.',
                default => 'وضعیت پرداخت در حال بررسی است. برای پیگیری همین صفحه را تازه‌سازی کنید.',
            };
        } elseif (is_string($invoice) && is_string($order) && preg_match('/^INV-[a-f0-9]{32}$/D', $invoice)
            && preg_match('/^WALLET-[a-f0-9]{32}$/D', $order) && isset($_SESSION['wallet_topups'][$order]['amount']) && $token !== '') {
            $status = $this->coreBridge->getInvoiceStatus($invoice);
            if (($status['success'] ?? false) === true && ($status['client_order_id'] ?? '') === $order
                && ($status['invoice_num'] ?? '') === $invoice
                && ($status['amount_irr'] ?? null) === 10 * $_SESSION['wallet_topups'][$order]['amount']) {
                if (($status['status'] ?? '') === 'paid') {
                    $this->returnToDashboardAfterTopup();
                    return;
                }
                $invoiceStatus = match ($status['status'] ?? '') {
                    'expired' => 'مهلت پرداخت فاکتور تمام شده است.',
                    'failed', 'canceled', 'cancelled' => 'پرداخت انجام نشد.',
                    default => 'پرداخت هنوز تأیید نشده است.',
                };
            } else {
                $error = 'وضعیت این فاکتور قابل تأیید نیست. برای استعلام دوباره صفحه را تازه‌سازی کنید.';
            }
        }

        $form = $this->walletTopupForm($userId);
        if ($form === null) return;
        $error = $form['error'] ?: $error;

        $balance = $this->coreBridge->balance($userId);
        if ($balance !== null) $_SESSION['venux_user']['balance_irr'] = $balance;
        $showInvoices = ($_GET['history'] ?? '') === 'invoices';
        $before = filter_var($_GET['before'] ?? null, FILTER_VALIDATE_INT);
        $history = $this->coreBridge->history($userId, $showInvoices, $before > 0 ? $before : null);
        require dirname(__DIR__, 2) . '/views/client/wallet_topup.php';
    }

    private function returnToDashboardAfterTopup(): void
    {
        $_SESSION['flash_success'] = 'پرداخت تأیید شد و کیف پول شارژ شد.';
        header('Location: /client', true, 303);
    }

    private function walletTopupForm(int $userId): ?array
    {
        $now = time();
        $intents = array_filter($_SESSION['wallet_topups'] ?? [], static fn(array $intent): bool => $intent['expires'] > $now);
        $key = '';
        $error = '';
        $amount = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::check();
            $key = $this->formValue('request_key');
            $amount = self::asciiDigits(trim($this->formValue('amount')));
            $toman = filter_var($amount, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1000, 'max_range' => intdiv(PHP_INT_MAX, 10)],
            ]);
            if (!WalletTopup::validRequest($key) || !isset($intents[$key])) {
                $key = '';
                $error = 'مهلت این فرم تمام شده است. دوباره مبلغ را وارد کنید.';
            } elseif ($toman === false) {
                $error = 'مبلغ را به تومان کامل و حداقل ۱٬۰۰۰ تومان وارد کنید.';
            } elseif (isset($intents[$key]['amount']) && $intents[$key]['amount'] !== $toman) {
                $key = '';
                $error = 'مبلغ درخواست قبلی تغییر کرده است. برای مبلغ جدید دوباره ادامه دهید.';
            } elseif ((string)($_SESSION['venux_token'] ?? '') === '') {
                $error = 'برای شارژ کیف پول دوباره وارد حساب شوید.';
            } else {
                $intent = $intents[$key];
                unset($intents[$key]);
                $intents[$key] = $intent + ['amount' => $toman];
                $_SESSION['wallet_topups'] = $intents;
                $result = (new WalletTopup($this->db, $this->coreBridge))->checkout($key, $userId, $toman * 10);
                $number = $result['invoice_num'] ?? '';
                if ($number !== '') {
                    $url = !empty($result['show_status'])
                        ? '/client/wallet/topup?' . http_build_query(['order' => $key, 'invoice' => $number])
                        : ($result['payment_url'] ?? VENUX_CORE_URL . '/pay.php?' . http_build_query(['invoice' => $number]));
                    header('Location: ' . $url, true, 303);
                    return null;
                }
                $error = $result['message'] ?? 'فاکتور شارژ صادر نشد. دوباره تلاش کنید.';
            }
        }
        if (!isset($intents[$key])) {
            $key = 'WALLET-CORE-' . bin2hex(random_bytes(16));
            $intents[$key] = ['expires' => $now + 1800];
        }
        // Browsing invoices creates new forms. Keep submitted requests available for payment callbacks.
        $submitted = array_filter($intents, static fn(array $intent): bool => isset($intent['amount']));
        $_SESSION['wallet_topups'] = array_slice($submitted, -10, null, true)
            + array_slice(array_diff_key($intents, $submitted), -10, null, true);
        return compact('key', 'error', 'amount');
    }

    public function invoices(): void
    {
        $userId = $this->requireAuth();
        header('Cache-Control: no-store');
        $form = $this->walletTopupForm($userId);
        if ($form === null) return;

        $balance = $this->coreBridge->balance($userId);
        if ($balance !== null) $_SESSION['venux_user']['balance_irr'] = $balance;
        $page = new PageWindow($_GET['page'] ?? null);
        $status = is_string($_GET['status'] ?? null) && in_array($_GET['status'], ['paid', 'unpaid', 'cancelled', 'refunded'], true)
            ? $_GET['status'] : '';
        $invoices = $page->rows($this->db->fetchAll("
            SELECT i.*, s.server_name, s.status AS service_status, s.next_due_date, s.suspend_reason,
                   s.is_recurring, s.pending_operation, p.name AS product_name
            FROM vn_invoices i
            LEFT JOIN vn_services s ON i.service_id = s.id AND s.user_id = i.user_id
            LEFT JOIN vn_orders o ON i.order_id = o.id AND o.user_id = i.user_id
            LEFT JOIN vn_products p ON p.id = COALESCE(s.product_id, o.product_id)
            WHERE i.user_id = ? AND (? = '' OR i.status = ?)
            ORDER BY i.id DESC " . $page->limitSql(), [$userId, $status, $status]));

        $_SESSION['renewal_csrf'] ??= bin2hex(random_bytes(32));
        require dirname(__DIR__, 2) . '/views/client/invoices.php';
    }

    public function orders(): void
    {
        $userId = $this->requireAuth();
        $page = new PageWindow($_GET['page'] ?? null);
        $orders = $page->rows($this->db->fetchAll(
            "SELECT o.id, o.order_number, o.total_amount_irr, o.status, o.delivery_state,
                    o.payment_method, o.core_invoice_num, o.checkout_key IS NOT NULL AS can_resume,
                    s.id AS service_id, s.status AS service_status, s.cancellation,
                    i.status AS invoice_status, p.name AS product_name
             FROM vn_orders o
             LEFT JOIN vn_products p ON p.id = o.product_id
             LEFT JOIN vn_services s ON s.id = (SELECT s2.id FROM vn_services s2
                 WHERE s2.order_id = o.id AND s2.user_id = o.user_id
                 ORDER BY (s2.status = 'terminated'), s2.id DESC LIMIT 1)
             LEFT JOIN vn_invoices i ON i.id = (SELECT MAX(i2.id) FROM vn_invoices i2
                 WHERE i2.order_id = o.id AND i2.type = 'new_service' AND i2.user_id = o.user_id)
             WHERE o.user_id = ? ORDER BY o.id DESC " . $page->limitSql(), [$userId]
        ));
        require dirname(__DIR__, 2) . '/views/client/orders.php';
    }

    public function payRenewal(array $params): void
    {
        $userId = $this->requireAuth();
        $csrf = $_POST['csrf'] ?? null;
        if (!is_string($csrf) || !isset($_SESSION['renewal_csrf'])
            || !hash_equals($_SESSION['renewal_csrf'], $csrf)) {
            http_response_code(403);
            return;
        }

        $this->db->beginTransaction();
        try {
            $invoice = $this->db->fetchOne(
                "SELECT i.*, s.status AS service_status, s.suspend_reason, s.next_due_date, s.is_recurring, s.pending_operation FROM vn_invoices i JOIN vn_services s ON s.id = i.service_id
                 WHERE i.id = ? AND i.user_id = ? AND i.type = 'renewal' AND i.status = 'unpaid'
                   AND s.user_id = i.user_id AND s.next_due_date = i.due_date
                   AND s.status IN ('active', 'suspended') FOR UPDATE",
                [(int)($params['id'] ?? 0), $userId]
            );
            if ($invoice && !\VnServer\Core\RenewalPayment::eligible($invoice)) {
                throw new \DomainException('تمدید این سرویس در وضعیت فعلی ممکن نیست.');
            }
            if ($invoice && \VnServer\Core\RenewalPayment::walletPending($invoice)) {
                throw new \DomainException('پرداخت از کیف پول در حال بررسی است. کمی بعد دوباره وضعیت فاکتور را بررسی کنید.');
            }
            if ($invoice) {
                $renewal = new \VnServer\Core\RenewalPayment($this->db, $this->coreBridge);
                $amount = (int)$invoice['amount_irr'];
                $previous = $invoice['core_invoice_num'];
                $idempotencyKey = null;
                if ($previous) {
                    $gatewayStatus = $renewal->status($invoice, true);
                    if ($gatewayStatus === 'paid') {
                        $this->db->commit();
                        $this->confirmRenewal($invoice['invoice_number'], $previous);
                    }
                    if ($gatewayStatus === 'pending') {
                        $this->db->commit();
                        header('Location: ' . VENUX_CORE_URL . '/pay.php?' . http_build_query(['invoice' => $previous]), true, 303);
                        exit;
                    }
                    if (!in_array($gatewayStatus, ['cancelled', 'failed', 'expired_unpaid'], true)) {
                        $_SESSION['flash_error'] = 'وضعیت فاکتور قبلی درگاه مشخص نیست. پرداخت را با پشتیبانی پیگیری کنید.';
                        $this->db->commit();
                        header('Location: /client/invoices', true, 303);
                        exit;
                    }
                    if (!$renewal->previousAttemptsClear($invoice)) {
                        $_SESSION['flash_error'] = 'یک پرداخت پیشین نیازمند بررسی است. لطفاً از پرداخت دوباره خودداری کنید.';
                        $this->db->commit();
                        header('Location: /client/invoices', true, 303);
                        exit;
                    }
                    $idempotencyKey = hash('sha256', $invoice['invoice_number'] . ':' . $previous);
                }
                if (PricingEngine::payable($amount, false)) {
                    $response = $this->coreBridge->createInvoice(
                        $amount, $invoice['description'], VNSERVER_BASE_URL . '/order/callback',
                        $invoice['invoice_number'], $userId, $idempotencyKey
                    );
                    $gateway = $response['invoice'] ?? [];
                    if (($response['success'] ?? false) === true && !empty($gateway['invoice_num']) && !empty($gateway['payment_url'])) {
                        if ($previous) {
                            $renewal->remember((int)$invoice['id'], $previous, 'watch');
                        }
                        $updated = $this->db->update('vn_invoices', [
                            'core_invoice_num' => $gateway['invoice_num'], 'check_after' => null,
                            'payment_method' => 'gateway'
                        ], "id = ? AND status = 'unpaid' AND core_invoice_num <=> ?", [$invoice['id'], $previous]);
                        if ($updated === 1 || $this->db->fetchOne(
                            "SELECT id FROM vn_invoices WHERE id = ? AND status = 'unpaid' AND core_invoice_num = ?",
                            [$invoice['id'], $gateway['invoice_num']]
                        )) {
                            $this->db->commit();
                            header('Location: ' . $gateway['payment_url'], true, 303);
                            exit;
                        }
                    }
                }
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Could not start renewal payment: ' . $error->getMessage());
        }

        $_SESSION['flash_error'] = ($error ?? null) instanceof \DomainException
            ? $error->getMessage() : 'درگاه پرداخت این فاکتور در دسترس نیست.';
        header('Location: /client/invoices', true, 303);
        exit;
    }

    public function confirmRenewal(string $orderNumber, string $invoiceNumber): void
    {
        $invoice = $this->db->fetchOne(
            "SELECT * FROM vn_invoices WHERE invoice_number = ? AND type = 'renewal' AND payment_method = 'gateway'",
            [$orderNumber]
        );
        $renewal = new \VnServer\Core\RenewalPayment($this->db, $this->coreBridge);
        if (!$invoice || !$renewal->recordGatewayPayment($invoice, $invoiceNumber)) {
            $_SESSION['flash_error'] = 'پرداخت تمدید هنوز تأیید نشده است.';
        } else {
            $_SESSION['flash_success'] = 'پرداخت تمدید تأیید شد. وضعیت سرویس پس از پردازش به‌روزرسانی می‌شود.';
        }

        header('Location: /client/invoices', true, 303);
        exit;
    }

    /**
     * لیست اخبار و اطلاعیه‌های سامانه برای مشتریان
     */
}
