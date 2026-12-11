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

// بارگذاری فایل‌های اصلی
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/core_config.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/BaseServiceModule.php';
require_once dirname(__DIR__) . '/core/PricingEngine.php';
require_once dirname(__DIR__) . '/core/ModuleCheckout.php';
require_once dirname(__DIR__) . '/core/ModuleRegistry.php';
require_once dirname(__DIR__) . '/core/OrderDelivery.php';
require_once dirname(__DIR__) . '/core/ServiceCredentials.php';
require_once dirname(__DIR__) . '/core/RenewalPayment.php';
require_once dirname(__DIR__) . '/core/BillingDates.php';
require_once dirname(__DIR__) . '/core/VenuxCoreBridge.php';
require_once dirname(__DIR__) . '/modules/pterodactyl/PterodactylModule.php';
require_once dirname(__DIR__) . '/modules/pterodactyl/Checkout.php';
require_once dirname(__DIR__) . '/modules/virtualizor/VirtualizorModule.php';
require_once dirname(__DIR__) . '/modules/virtualizor/Checkout.php';

use VnServer\Core\Database;
use VnServer\Core\PricingEngine;
use VnServer\Core\VenuxCoreBridge;
use VnServer\Modules\Pterodactyl\PterodactylModule;
use VnServer\Modules\Virtualizor\VirtualizorModule;

$db = Database::getInstance();
$pricingEngine = new PricingEngine();
$coreBridge = new VenuxCoreBridge();

$today = date('Y-m-d');
$nowTime = date('Y-m-d H:i:s');
echo "[{$nowTime}] === شروع پردازش کران‌جاب زمان‌بندی مالی و زیرساخت vnserver ===\n";

if (\VnServer\Core\ServiceCredentials::available()) {
    foreach ($db->fetchAll("SELECT id, module_data FROM vn_services
        WHERE JSON_CONTAINS_PATH(module_data, 'one', '$.root_password', '$.vnc_password', '$.ptero_password')
        ORDER BY id LIMIT 100") as $legacy) {
        $data = json_decode($legacy['module_data'], true, 512, JSON_THROW_ON_ERROR);
        unset($data['ptero_password']);
        $sealed = \VnServer\Core\ServiceCredentials::seal($data);
        $db->update('vn_services', ['module_data' => json_encode($sealed, JSON_THROW_ON_ERROR)],
            'id = ? AND module_data = ?', [$legacy['id'], $legacy['module_data']]);
    }
}

$delivery = new \VnServer\Core\OrderDelivery($db, $coreBridge);
$errors = 0;
foreach ($db->fetchAll("SELECT * FROM vn_orders WHERE (status = 'pending_payment' AND (core_invoice_num IS NOT NULL OR payment_method = 'free'))
    OR (status IN ('processing', 'failed') AND delivery_state IS NULL AND core_invoice_num IS NOT NULL AND payment_method = 'gateway')
    ORDER BY updated_at LIMIT 100") as $order) {
    try {
        $gatewayStatus = $order['payment_method'] === 'gateway' ? $delivery->gatewayStatus($order) : null;
        if ($order['payment_method'] === 'free' || $gatewayStatus === 'paid') {
            $delivery->recordPayment((int)$order['id']);
        } elseif ($gatewayStatus === 'expired') {
            $db->update('vn_orders', ['delivery_state' => 'payment_expired'], "id = ? AND status = 'pending_payment'", [$order['id']]);
        } elseif (in_array($gatewayStatus, ['cancelled', 'failed'], true)) {
            $db->update('vn_orders', ['status' => 'cancelled'], "id = ? AND status = 'pending_payment'", [$order['id']]);
        }
    } catch (\Throwable $error) {
        ++$errors;
        error_log("Payment reconciliation {$order['id']}: " . $error->getMessage());
    }
    $db->query("UPDATE vn_orders SET updated_at = NOW() WHERE id = ? AND (delivery_state IS NULL OR delivery_state = 'payment_expired')", [$order['id']]);
}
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
foreach ($db->fetchAll("SELECT i.* FROM vn_invoices i JOIN vn_services s ON i.service_id = s.id
    WHERE i.type = 'renewal' AND ((i.payment_method = 'gateway' AND i.core_invoice_num IS NOT NULL)
        OR (i.payment_method = 'free' AND i.status = 'paid'))
      AND s.next_due_date = i.due_date AND s.status IN ('active', 'suspended')
      AND i.status IN ('unpaid', 'paid')") as $invoice) {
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

// ۱. بررسی سرویس‌های فعال که سررسید آن‌ها امروز یا گذشته است (Due or Overdue)
$dueServices = $db->fetchAll("
    SELECT s.*, p.name as product_name
    FROM `vn_services` s
    JOIN `vn_products` p ON s.product_id = p.id
    WHERE s.status = 'active' AND s.is_recurring = 1 AND (s.module_server_id IS NOT NULL OR p.is_onetime = 0) AND s.next_due_date <= ?
", [$today]);

echo "تعداد سرویس‌های فعال در آستانه سررسید: " . count($dueServices) . "\n";

foreach ($dueServices as $service) {
    $db->beginTransaction();
    try {
        $serviceId = (int)$service['id'];
        $service = $db->fetchOne(
            "SELECT s.*, p.name AS product_name FROM vn_services s JOIN vn_products p ON p.id = s.product_id
             WHERE s.id = ? AND s.status = 'active' AND s.is_recurring = 1 AND (s.module_server_id IS NOT NULL OR p.is_onetime = 0) AND s.next_due_date <= ? FOR UPDATE",
            [$serviceId, $today]
        );
        if (!$service || $db->fetchOne(
            "SELECT id FROM vn_invoices WHERE service_id = ? AND due_date = ? AND type = 'renewal' AND status IN ('unpaid', 'paid')",
            [$serviceId, $service['next_due_date']]
        )) {
            $db->commit();
            continue;
        }
        $userId = (int)$service['user_id'];
        $specs = json_decode($service['specs'] ?? '{}', true) ?: [];
        $billingCycle = $service['billing_cycle'] ?: 'monthly';

        // محاسبه زنده مبلغ تمدید بر اساس «آخرین نرخ روز منابع» از جدول vn_resource_rates
        $renewalPricing = $pricingEngine->calculatePrice($service['product_id'], $specs, $billingCycle, null, $userId);
        $renewalTotalIrr = $renewalPricing['total_irr'];
        if ($renewalTotalIrr === 0 && empty($renewalPricing['is_free'])) {
            throw new \RuntimeException("Renewal pricing is incomplete for service $serviceId");
        }

        echo "سرویس #{$serviceId} ({$service['server_name']}): مبلغ تمدید با نرخ روز: " . number_format($renewalTotalIrr / 10) . " تومان\n";

        $free = $renewalTotalIrr === 0;
        if (!$free && ($renewalTotalIrr < 10000 || $renewalTotalIrr % 10 !== 0)) {
            throw new \RuntimeException("Renewal amount cannot be paid via gateway for service $serviceId");
        }
        $db->insert('vn_invoices', [
            'invoice_number' => 'INV-REN-' . str_replace('-', '', $service['next_due_date']) . "-{$serviceId}",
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
        $db->rollBack();
        error_log("Renewal failed: " . $error->getMessage());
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
    WHERE s.status = 'active' AND s.module <> 'manual' AND s.is_recurring = 1 AND (s.module_server_id IS NOT NULL OR p.is_onetime = 0) AND s.next_due_date < ?
", [$suspendCutoffDate]);

echo "تعداد سرویس‌های واجد شرایط تعلیق (Suspend): " . count($expiredServices) . "\n";

foreach ($expiredServices as $expService) {
    $db->beginTransaction();
    try {
        $serviceId = (int)$expService['id'];
        $expService = $db->fetchOne("SELECT * FROM vn_services WHERE id = ? AND status = ? AND next_due_date < ? FOR UPDATE", [$serviceId, 'active', $suspendCutoffDate]);
        if (!$expService) {
            $db->commit();
            continue;
        }
        $payment = $db->fetchOne("SELECT status, core_invoice_num FROM vn_invoices WHERE service_id = ? AND due_date = ? AND type = 'renewal' ORDER BY id DESC LIMIT 1", [$serviceId, $expService['next_due_date']]);
        if (!$payment) {
            $db->commit();
            continue;
        }
        if ($payment['status'] === 'paid' || !empty($payment['core_invoice_num'])) {
            $gateway = !empty($payment['core_invoice_num']) ? $coreBridge->getInvoiceStatus($payment['core_invoice_num']) : [];
            if (($payment['status'] ?? '') === 'paid' || empty($gateway['success'])
                || !in_array($gateway['invoice']['status'] ?? '', ['cancelled', 'failed'], true)) {
                $db->commit();
                continue;
            }
        }
        $moduleKey = $expService['module'];
        $expService['module_data'] = json_decode($expService['module_data'] ?? '{}', true) ?: [];

        // فراخوانی درایور ماژول برای ساسپند سرور با مشخصات نود اصلی
        $module = (new \VnServer\Core\ModuleRegistry($db))->forService($expService);
        if (!$module || empty($module->onSuspend($expService)['success'])) {
            ++$errors;
            error_log("Infrastructure operation not confirmed for service {$serviceId}");
            $db->commit();
            continue;
        }

        $db->update('vn_services', [
            'status'         => 'suspended',
            'suspended_at'   => $nowTime,
            'suspend_reason' => 'billing_overdue',
            'billing_notice_sent_at' => null
        ], 'id = ?', [$serviceId]);

        echo "-> سرویس #{$serviceId} به علت عدم پرداخت تعلیق گردید.\n";
        $db->commit();
    } catch (\Throwable $error) {
        ++$errors;
        $db->rollBack();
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
    WHERE `status` = 'suspended' AND suspend_reason = 'billing_overdue' AND billing_notice_sent_at <= ? AND `suspended_at` <= ?
", [$terminateCutoffDate, $terminateCutoffDate]);

echo "تعداد سرورهای واجد شرایط پاکسازی دائمی (Terminate): " . count($servicesToTerminate) . "\n";

foreach ($servicesToTerminate as $termService) {
    $db->beginTransaction();
    try {
        $serviceId = (int)$termService['id'];
        $termService = $db->fetchOne("SELECT * FROM vn_services WHERE id = ? AND status = ? AND suspend_reason = 'billing_overdue' AND billing_notice_sent_at <= ? AND suspended_at <= ? FOR UPDATE", [$serviceId, 'suspended', $terminateCutoffDate, $terminateCutoffDate]);
        if (!$termService) {
            $db->commit();
            continue;
        }
        $renewal = $db->fetchOne(
            "SELECT status, core_invoice_num FROM vn_invoices
             WHERE service_id = ? AND due_date = ? AND type = 'renewal' AND status IN ('unpaid', 'paid')
               ORDER BY id DESC LIMIT 1",
            [$serviceId, $termService['next_due_date']]
        );
        if (!$renewal || $renewal['status'] === 'paid') {
            $db->commit();
            continue;
        }
        if ($renewal['core_invoice_num']) {
            $gateway = $coreBridge->getInvoiceStatus($renewal['core_invoice_num']);
            if (($gateway['success'] ?? false) !== true
                || !in_array($gateway['invoice']['status'] ?? '', ['cancelled', 'failed'], true)) {
                error_log("Termination deferred while renewal payment is unresolved for service {$serviceId}");
                $db->commit();
                continue;
            }
        }
        $moduleKey = $termService['module'];
        $termService['module_data'] = json_decode($termService['module_data'] ?? '{}', true) ?: [];

        $module = (new \VnServer\Core\ModuleRegistry($db))->forService($termService);
        if (!$module || empty($module->onTerminate($termService)['success'])) {
            ++$errors;
            error_log("Infrastructure operation not confirmed for service {$serviceId}");
            $db->commit();
            continue;
        }

        $db->update('vn_services', [
            'status'        => 'terminated',
            'terminated_at' => $nowTime
        ], 'id = ?', [$serviceId]);

        echo "-> سرور #{$serviceId} به طور کامل پاکسازی و آزاد شد.\n";
        $db->commit();
    } catch (\Throwable $error) {
        ++$errors;
        $db->rollBack();
        error_log("Infrastructure state update failed: " . $error->getMessage());
    }
}

echo "[{$nowTime}] === پایان عملیات کران‌جاب billing_runner.php. تعداد خطاها: {$errors} ===\n";

exit($errors > 0 ? 1 : 0);
