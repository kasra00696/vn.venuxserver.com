<?php
/**
 * vnserver - Daily Billing & Automation Runner (Cron Job)
 * وظایف: محاسبه تمدید با نرخ روز، کسر از کیف پول، ساسپند سرویس‌های منقضی، پاکسازی و ارسال پیامک
 * نحوه اجرا در کران‌تب سرور:
 * * * * * * flock -n /tmp/vnserver-billing.lock php /path/to/vnserver/cron/billing_runner.php >> /var/log/vn_cron.log 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('VNSERVER_EXEC', true);

require_once dirname(__DIR__) . '/core/bootstrap.php';

use VnServer\Core\Database;
use VnServer\Core\BillingDates;
use VnServer\Core\PricingEngine;
use VnServer\Core\SystemHealth;
use VnServer\Core\VenuxCoreBridge;
use VnServer\Core\VisitorAnalytics;

$db = Database::getInstance();
if ((int)$db->fetchColumn("SELECT GET_LOCK(CONCAT('vnserver-billing:', SHA1(DATABASE())), 0)") !== 1) {
    exit(0);
}
SystemHealth::recordBillingRun($db);
$pricingEngine = new PricingEngine();
$coreBridge = new VenuxCoreBridge();

$today = date('Y-m-d');
$nowTime = date('Y-m-d H:i:s');
echo "[{$nowTime}] === شروع پردازش کران‌جاب زمان‌بندی مالی و زیرساخت vnserver ===\n";

\VnServer\Core\ServiceCredentials::migrateLegacy($db);

try {
    $cutoff = VisitorAnalytics::today()->modify('-89 days')->format('Y-m-d');
    $db->getPdo()->prepare('DELETE FROM vn_visitor_daily WHERE day < ? ORDER BY day LIMIT 1000')->execute([$cutoff]);
} catch (Throwable $error) {
    error_log('Visitor analytics cleanup failed (' . $error->getCode() . ')');
}

$delivery = new \VnServer\Core\OrderDelivery($db, $coreBridge);
$errors = 0;
$topups = new \VnServer\Core\WalletTopup($db, $coreBridge);
$topupDeadline = microtime(true) + 10;
foreach ($db->fetchAll('SELECT * FROM vn_wallet_topups
    WHERE check_after <= NOW() AND credited_at IS NULL AND core_invoice_num IS NOT NULL
    ORDER BY check_after, request_key LIMIT 10') as $topup) {
    if (microtime(true) >= $topupDeadline) break;
    try {
        if ($topups->reconcile($topup) !== 'credit_pending') continue;
    } catch (Throwable) {
        // The invoice stays scheduled even if verification or receipt recording fails.
    }
    ++$errors;
    error_log('Wallet top-up requires reconciliation: ' . $topup['request_key']);
}
$delivery->expireReservations();
foreach ($db->fetchAll("SELECT id FROM vn_orders WHERE payment_method = 'wallet' AND status = 'pending_payment'
    AND delivery_state IN ('issuing', 'payment_expired') AND core_invoice_num IS NULL
    AND (check_after IS NULL OR check_after <= NOW())
    ORDER BY check_after, id LIMIT 6") as $pending) {
    try {
        $delivery->walletPayment((int)$pending['id']);
    } catch (Throwable $error) {
        ++$errors;
        error_log("Wallet order {$pending['id']} needs reconciliation");
    }
}
$resizes = new \VnServer\Core\ServiceResize($db, $coreBridge);
foreach ($db->fetchAll("SELECT id FROM vn_service_resizes WHERE legacy_refund_hold = 0 AND status IN ('awaiting','credit','reverse')
    AND updated_at < NOW() - INTERVAL 1 MINUTE ORDER BY updated_at, id LIMIT 20") as $resize) {
    try {
        $resizes->process((int)$resize['id']);
    } catch (Throwable $error) {
        error_log('Resize requires review: ' . $resize['id']);
        $errors++;
    }
}
$cancellations = new \VnServer\Core\ServiceCancellation($db, $coreBridge);
foreach ($db->fetchAll("SELECT id FROM vn_orders WHERE legacy_refund_hold = 0 AND status = 'cancelled'
    AND delivery_state = 'refund_pending' AND updated_at < NOW() - INTERVAL 5 MINUTE
    ORDER BY updated_at, id LIMIT 10") as $orderRefund) {
    try {
        if (!$cancellations->settleOrder((int)$orderRefund['id'])) $errors++;
    } catch (Throwable $error) {
        error_log('Order refund pending for order ' . (int)$orderRefund['id']);
        $errors++;
    }
}
foreach ($db->fetchAll("SELECT id FROM vn_services WHERE legacy_refund_hold = 0 AND status = 'terminated'
    AND JSON_UNQUOTE(JSON_EXTRACT(cancellation, '$.state')) = 'pending' AND updated_at < NOW() - INTERVAL 5 MINUTE
    ORDER BY updated_at, id LIMIT 10") as $refund) {
    try {
        if (!$cancellations->settle((int)$refund['id'])) $errors++;
    } catch (Throwable $error) {
        error_log('Cancellation settlement pending for service ' . (int)$refund['id']);
        $errors++;
    }
}
$db->query('DELETE FROM vn_login_limits WHERE expires_at <= NOW() LIMIT 500');
$db->query('DELETE FROM vn_client_sessions WHERE expires_at <= UNIX_TIMESTAMP() LIMIT 500');
$fresh = $db->fetchAll("SELECT * FROM vn_orders WHERE (check_after IS NULL OR check_after <= NOW())
    AND delivery_state IS NULL AND ((status = 'pending_payment' AND (core_invoice_num IS NOT NULL OR payment_method = 'free'))
    OR (status IN ('processing','failed') AND core_invoice_num IS NOT NULL AND payment_method = 'gateway'))
    ORDER BY check_after, id LIMIT 80");
$late = $db->fetchAll("SELECT * FROM vn_orders WHERE status = 'pending_payment' AND delivery_state = 'payment_expired'
    AND core_invoice_num IS NOT NULL AND (check_after IS NULL OR check_after <= NOW())
    ORDER BY check_after, id LIMIT 10");
$processPayments = static function (array $orders, int $seconds) use ($db, $delivery, &$errors): void {
    $deadline = microtime(true) + $seconds;
    foreach ($orders as $order) {
        if (microtime(true) >= $deadline) break;
        try {
            $gatewayStatus = $order['payment_method'] === 'gateway' ? $delivery->gatewayStatus($order, verifyPending: true) : null;
            if ($order['payment_method'] === 'free' || $gatewayStatus === 'paid') {
                $delivery->recordPayment((int)$order['id']);
            } elseif ($gatewayStatus === 'expired') {
                $db->update('vn_orders', ['delivery_state' => 'payment_expired'], "id = ? AND status = 'pending_payment'", [$order['id']]);
            } elseif (in_array($gatewayStatus, ['canceled', 'cancelled', 'failed'], true)) {
                $db->update('vn_orders', ['status' => 'cancelled'], "id = ? AND status = 'pending_payment'", [$order['id']]);
            }
        } catch (\Throwable $error) {
            ++$errors;
            error_log("Payment reconciliation {$order['id']}: " . $error->getMessage());
        }
        $db->query("UPDATE vn_orders SET check_after = TIMESTAMPADD(SECOND,
            IF(delivery_state = 'payment_expired', 300 * POW(2, LEAST(check_count, 8)), 60), NOW()),
            check_count = check_count + 1 WHERE id = ? AND (delivery_state IS NULL OR delivery_state = 'payment_expired')", [$order['id']]);
    }
};
$processPayments($fresh, 20);
$db->query("UPDATE vn_orders SET delivery_state = 'review' WHERE status = 'processing'
    AND delivery_state = 'creating' AND updated_at < NOW() - INTERVAL 15 MINUTE");

foreach ($db->fetchAll("SELECT id, delivery_state FROM vn_orders WHERE status = 'processing' AND delivery_state IN ('queued', 'verifying', 'review') ORDER BY updated_at LIMIT 100") as $order) {
    try {
        if ($order['delivery_state'] === 'queued') {
            $delivery->deliver((int)$order['id']);
        } elseif ($order['delivery_state'] !== 'review' || $delivery->reconcile((int)$order['id'])) {
            $delivery->finish((int)$order['id']);
        }
    } catch (\Throwable $error) {
        ++$errors;
        error_log("Delivery {$order['id']}: " . $error->getMessage());
    }
    $db->query("UPDATE vn_orders SET updated_at = NOW() WHERE id = ? AND delivery_state <> 'creating'", [$order['id']]);
}

$renewal = new \VnServer\Core\RenewalPayment($db, $coreBridge);
$renewalDeadline = microtime(true) + 20;
foreach ($db->fetchAll("SELECT i.* FROM vn_invoices i JOIN vn_services s ON i.service_id = s.id
    WHERE i.type = 'renewal' AND ((i.payment_method = 'gateway' AND i.core_invoice_num IS NOT NULL)
        OR (i.payment_method IN ('free', 'wallet') AND i.status = 'paid'))
      AND s.next_due_date = i.due_date AND s.status IN ('active', 'suspended')
      AND i.status IN ('unpaid', 'paid') AND (i.check_after IS NULL OR i.check_after <= NOW())
      ORDER BY i.check_after, i.id LIMIT 80") as $invoice) {
    if (microtime(true) >= $renewalDeadline) break;
    $db->query("UPDATE vn_invoices SET check_after = NOW() + INTERVAL 1 MINUTE WHERE id = ?", [$invoice['id']]);
    try {
        if ($invoice['status'] === 'paid' || $renewal->recordGatewayPayment($invoice)) {
            if (!$renewal->apply($invoice)) {
                ++$errors;
                error_log("Paid renewal {$invoice['id']} needs reconciliation");
            }
        }
    } catch (\Throwable $error) {
        ++$errors;
        error_log("Renewal {$invoice['id']}: " . $error->getMessage());
    }
}

$invoiceDays = BillingDates::renewalDays($db);
$invoiceCutoff = (new DateTimeImmutable($today))->modify("+$invoiceDays days")->format('Y-m-d');
// Issue payable renewal invoices when the service enters the renewal window.
$dueServices = $db->fetchAll("
    SELECT s.*, p.name as product_name
    FROM `vn_services` s
    JOIN `vn_products` p ON s.product_id = p.id
    WHERE s.status = 'active' AND s.is_recurring = 1 AND s.pending_operation IS NULL
      AND (s.module_server_id IS NOT NULL OR p.is_onetime = 0) AND s.next_due_date <= ?
      AND NOT EXISTS (SELECT 1 FROM vn_invoices i WHERE i.service_id = s.id AND i.due_date = s.next_due_date
          AND i.type = 'renewal' AND i.status IN ('unpaid', 'paid'))
", [$invoiceCutoff]);

echo "تعداد سرویس‌های فعال در آستانه سررسید: " . count($dueServices) . "\n";

foreach ($dueServices as $service) {
    $db->beginTransaction();
    try {
        $serviceId = (int)$service['id'];
        $service = $db->fetchOne(
            "SELECT s.*, p.name AS product_name FROM vn_services s JOIN vn_products p ON p.id = s.product_id
             WHERE s.id = ? AND s.pending_operation IS NULL AND s.status = 'active' AND s.is_recurring = 1 AND (s.module_server_id IS NOT NULL OR p.is_onetime = 0) AND s.next_due_date <= ? FOR UPDATE",
            [$serviceId, $invoiceCutoff]
        );
        if (!$service || $db->fetchOne(
            "SELECT id FROM vn_invoices WHERE service_id = ? AND due_date = ? AND type = 'renewal' AND status IN ('unpaid', 'paid')",
            [$serviceId, $service['next_due_date']]
        )) {
            $db->commit();
            continue;
        }
        $userId = (int)$service['user_id'];
        $renewalPricing = $pricingEngine->renewalQuote($service);
        $renewalTotalIrr = $renewalPricing['total_irr'];
        if ($renewalTotalIrr === 0 && empty($renewalPricing['is_free'])) {
            throw new \RuntimeException("Renewal pricing is incomplete for service $serviceId");
        }

        echo "سرویس #{$serviceId} ({$service['server_name']}): مبلغ تمدید: " . number_format($renewalTotalIrr / 10) . " تومان\n";

        $free = $renewalTotalIrr === 0;
        if ($free && $service['next_due_date'] > $today) {
            $db->commit();
            continue;
        }
        if (!PricingEngine::payable($renewalTotalIrr, $free)) {
            throw new \RuntimeException("Renewal amount cannot be paid via gateway for service $serviceId");
        }
        $invoiceNumber = 'INV-REN-' . str_replace('-', '', $service['next_due_date']) . "-{$serviceId}";
        $previousInvoiceId = $db->fetchColumn(
            "SELECT MAX(id) FROM vn_invoices WHERE service_id = ? AND due_date = ? AND type = 'renewal'",
            [$serviceId, $service['next_due_date']]
        );
        if ($previousInvoiceId !== null) {
            // Each replacement needs its own payment reference.
            $invoiceNumber .= "-{$previousInvoiceId}";
        }
        $db->insert('vn_invoices', [
            'invoice_number' => $invoiceNumber,
            'user_id' => $userId,
            'service_id' => $serviceId,
            'type' => 'renewal',
            'description' => "تمدید سرویس {$service['server_name']}",
            'amount_irr' => $renewalTotalIrr,
            'status' => $free ? 'paid' : 'unpaid',
            'payment_method' => $free ? 'free' : null,
            'due_date' => $service['next_due_date'],
            'paid_at' => $free ? $nowTime : null,
        ]);
        $db->commit();
    } catch (\Throwable $error) {
        ++$errors;
        if ($db->getPdo()->inTransaction()) $db->rollBack();
        error_log("Renewal failed: " . $error->getMessage());
    }
}


$walletDeadline = microtime(true) + 20;
foreach ($db->fetchAll("SELECT i.id, i.service_id FROM vn_invoices i JOIN vn_services s ON s.id = i.service_id
    WHERE i.type = 'renewal' AND i.status = 'unpaid' AND i.core_invoice_num IS NULL
      AND i.due_date = s.next_due_date AND s.is_recurring = 1 AND s.pending_operation IS NULL
      AND (s.status = 'active' OR (s.status = 'suspended' AND s.suspend_reason = 'billing_overdue'))
      AND (i.check_after IS NULL OR i.check_after <= NOW())
      AND ((i.payment_method = 'wallet_pending' AND i.wallet_reference IS NOT NULL) OR (i.payment_method IS NULL AND s.auto_renew = 1 AND s.auto_renew_limit_irr >= i.amount_irr))
    ORDER BY (i.payment_method <=> 'wallet_pending') DESC, i.check_after, i.id LIMIT 12") as $invoice) {
    if (microtime(true) >= $walletDeadline) break;
    try {
        $serviceId = (int)$invoice['service_id'];
        $invoiceId = (int)$invoice['id'];
        if ($renewal->payFromWallet($serviceId, $invoiceId, $invoiceDays)) {
            $renewal->payFromWallet($serviceId, $invoiceId, $invoiceDays);
        }
    } catch (Throwable $error) {
        ++$errors;
        error_log("Wallet renewal {$invoice['id']} needs reconciliation");
    }
}

// ۲. تعلیق خودکار سرویس‌های منقضی‌شده که از مهلت قانونی (Grace Period) عبور کرده‌اند
// پیش‌فرض مهلت: ۲ روز بعد از سررسید
$graceDays = 2;
$suspendCutoffDate = date('Y-m-d', strtotime("-{$graceDays} days"));

$expiredServices = $db->fetchAll("
    SELECT s.*, p.name as product_name
    FROM `vn_services` s
    JOIN `vn_products` p ON s.product_id = p.id
    WHERE s.status = 'active' AND s.module <> 'manual' AND s.is_recurring = 1 AND s.skip_auto_suspend = 0
      AND (s.module_server_id IS NOT NULL OR p.is_onetime = 0) AND s.next_due_date < ?
", [$suspendCutoffDate]);

echo "تعداد سرویس‌های واجد شرایط تعلیق (Suspend): " . count($expiredServices) . "\n";

foreach ($expiredServices as $expService) {
    $db->beginTransaction();
    try {
        $serviceId = (int)$expService['id'];
        $expService = $db->fetchOne(
            "SELECT * FROM vn_services WHERE id = ? AND pending_operation IS NULL AND status = 'active' AND module <> 'manual'
             AND is_recurring = 1 AND skip_auto_suspend = 0 AND next_due_date < ? FOR UPDATE",
            [$serviceId, $suspendCutoffDate]
        );
        if (!$expService) {
            $db->commit();
            continue;
        }
        $payment = $db->fetchOne("SELECT * FROM vn_invoices WHERE service_id = ? AND due_date = ? AND type = 'renewal' ORDER BY id DESC LIMIT 1", [$serviceId, $expService['next_due_date']]);
        if (!$payment) {
            $db->commit();
            continue;
        }
        if ($payment['status'] === 'paid' || !$renewal->safeToClose($payment)) {
            $db->commit();
            continue;
        }
        \VnServer\Core\ServiceOperation::lifecycle($db, $expService, 'onSuspend', [
            'status'         => 'suspended',
            'suspended_at'   => $nowTime,
            'suspend_reason' => 'billing_overdue',
            'billing_notice_sent_at' => null
        ]);

        echo "-> سرویس #{$serviceId} به علت عدم پرداخت تعلیق گردید.\n";
        $db->commit();
    } catch (\Throwable $error) {
        ++$errors;
        if ($db->getPdo()->inTransaction()) $db->rollBack();
        error_log("Infrastructure state update failed: " . $error->getMessage());
    }
}

// Retry delivery of notices independently of the already completed suspension.
foreach ($db->fetchAll("SELECT s.id, s.user_id, u.phone FROM vn_services s JOIN vn_users u ON u.id = s.user_id
    WHERE s.status = 'suspended' AND s.suspend_reason = 'billing_overdue' AND s.billing_notice_sent_at IS NULL
      AND u.phone IS NOT NULL AND u.phone <> '' ORDER BY s.updated_at LIMIT 25") as $item) {
    $id = (int)$item['id'];
    $notice = $coreBridge->sendSms($item['phone'], "سرویس #$id به‌دلیل سررسید تعلیق شده است. برای پرداخت به پنل مراجعه کنید.", (int)$item['user_id']);
    if (($notice['success'] ?? false) === true) {
        $db->update('vn_services', ['billing_notice_sent_at' => date('Y-m-d H:i:s')],
            "id = ? AND status = 'suspended' AND suspend_reason = 'billing_overdue' AND billing_notice_sent_at IS NULL", [$id]);
    } else {
        $db->query("UPDATE vn_services SET updated_at = NOW() WHERE id = ? AND status = 'suspended'", [$id]);
        ++$errors;
    }
}

// ۳. پاکسازی و حذف کامل سرورهایی که بیش از ۷ روز در وضعیت تعلیق مانده‌اند (Termination)
$terminateDays = 7;
$terminateCutoffDate = date('Y-m-d H:i:s', strtotime("-{$terminateDays} days"));

$servicesToTerminate = $db->fetchAll("
    SELECT * FROM `vn_services` 
    WHERE `status` = 'suspended' AND suspend_reason = 'billing_overdue' AND skip_auto_terminate = 0
      AND billing_notice_sent_at <= ? AND `suspended_at` <= ?
", [$terminateCutoffDate, $terminateCutoffDate]);

echo "تعداد سرورهای واجد شرایط پاکسازی دائمی (Terminate): " . count($servicesToTerminate) . "\n";

foreach ($servicesToTerminate as $termService) {
    $db->beginTransaction();
    try {
        $serviceId = (int)$termService['id'];
        $termService = $db->fetchOne(
            "SELECT * FROM vn_services WHERE id = ? AND pending_operation IS NULL AND status = 'suspended' AND suspend_reason = 'billing_overdue'
             AND skip_auto_terminate = 0 AND billing_notice_sent_at <= ? AND suspended_at <= ? FOR UPDATE",
            [$serviceId, $terminateCutoffDate, $terminateCutoffDate]
        );
        if (!$termService) {
            $db->commit();
            continue;
        }
        $lastInvoice = $db->fetchOne(
            "SELECT * FROM vn_invoices
             WHERE service_id = ? AND due_date = ? AND type = 'renewal' AND status IN ('unpaid', 'paid')
               ORDER BY id DESC LIMIT 1",
            [$serviceId, $termService['next_due_date']]
        );
        if (!$lastInvoice || $lastInvoice['status'] === 'paid' || !$renewal->safeToClose($lastInvoice)) {
            $db->commit();
            continue;
        }
        \VnServer\Core\ServiceOperation::lifecycle($db, $termService, 'onTerminate', [
            'status' => 'terminated', 'terminated_at' => date('Y-m-d H:i:s'),
        ]);

        echo "-> سرور #{$serviceId} به طور کامل پاکسازی و آزاد شد.\n";
        $db->commit();
    } catch (\Throwable $error) {
        ++$errors;
        if ($db->getPdo()->inTransaction()) $db->rollBack();
        error_log("Infrastructure state update failed: " . $error->getMessage());
    }
}

$processPayments($late, 10);
$renewal->checkOldAttempts();
SystemHealth::recordBillingRun($db, $errors);
echo '[' . date('Y-m-d H:i:s') . "] === پایان عملیات کران‌جاب billing_runner.php. تعداد خطاها: {$errors} ===\n";

exit($errors > 0 ? 1 : 0);
